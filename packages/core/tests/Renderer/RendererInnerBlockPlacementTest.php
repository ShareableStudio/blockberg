<?php

/**
 * This file is part of Blockberg.
 *
 * @copyright 2026 Shareable.Studio
 * @author    Yang <yang@shareable.studio>
 * @link      https://blockberg.dev
 * @license   MIT (see LICENSE)
 */

declare(strict_types=1);

namespace Blockberg\Core\Tests\Renderer;

use Blockberg\Core\Blockberg;
use Blockberg\Core\Parser\BlockParser;
use Blockberg\Core\Renderer\LayoutSupport;
use Blockberg\Core\Renderer\Renderer;
use Blockberg\Core\Renderer\SanitizerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * An inner block is put back after the sanitizer ran, so it may only land between tags. Where it was saved inside
 * a tag, a comment, CDATA or an element whose content is not markup, it is dropped: there its quotes or tags would
 * turn text the sanitizer left alone into live markup.
 */
final class RendererInnerBlockPlacementTest extends TestCase
{
    private const GROUP = '<!-- wp:group --><div class="x onmouseover=alert(1) y">i</div><!-- /wp:group -->';

    // The attribute value holds markup, which is only text as long as it stays inside its quotes.
    private const PARAGRAPH = '<!-- wp:paragraph --><p title="</textarea></title></style>--><img src=x onerror=alert(1)>">i</p>'
        . '<!-- /wp:paragraph -->';

    /**
     * @return iterable<string, array{string}>
     */
    public static function attacks(): iterable
    {
        yield 'class text in a value, with layout styles' => [
            '<!-- wp:group {"style":{"spacing":{"blockGap":"1px"}}} --><div class="a style=b onmouseover=alert(1) x">hi</div>'
            . '<!-- /wp:group -->',
        ];
        yield 'style text in a value, with layout styles' => [
            '<!-- wp:group {"style":{"spacing":{"blockGap":"1px"}}} --><div title="a class=b onmouseover=alert(1) x">hi</div>'
            . '<!-- /wp:group -->',
        ];

        $places = [
            'double-quoted attribute' => '<p title="%s">x</p>',
            'single-quoted attribute' => "<p title='%s'>x</p>",
            'unquoted attribute' => '<p title=%s>x</p>',
            'comment' => '<!-- %s -->',
            'textarea' => '<textarea>%s</textarea>',
            'textarea after a tag with an end tag in a value' => '<textarea title="</textarea>">%s</textarea>',
            'title' => '<title>%s</title>',
            'style' => '<style>%s</style>',
            'svg style' => '<svg><style>%s</style></svg>',
            'svg CDATA' => '<svg><![CDATA[ > %s ]]></svg>',
            'svg title' => '<svg><title>%s</title></svg>',
            'noscript' => '<noscript>%s</noscript>',
            'iframe' => '<iframe>%s</iframe>',
            'xmp' => '<xmp>%s</xmp>',
            'tag that is never closed' => '<a b="%s',
            'inside a tag, between attributes' => '<p %s>x</p>',
            'math' => '<math><mi>%s</mi></math>',
        ];
        foreach (['group' => self::GROUP, 'paragraph' => self::PARAGRAPH] as $inner => $block) {
            foreach ($places as $place => $template) {
                [$before, $after] = explode('%s', $template) + [1 => ''];

                yield $inner . ' block in a ' . $place => [
                    '<!-- wp:quote -->' . $before . $block . $after . '<!-- /wp:quote -->',
                ];
            }
        }
    }

    #[DataProvider('attacks')]
    public function testOutputOfADomSanitizerHasNoEventHandlerAttribute(string $markup): void
    {
        self::assertNoEventHandler(Blockberg::render($markup, null, self::domSanitizer()));
    }

    #[DataProvider('attacks')]
    public function testOutputWithoutASanitizerHasNoEventHandlerAttributeFromLayoutEdits(string $markup): void
    {
        // The saved HTML is trusted when there is no sanitizer: only attributes it already has may be in the output.
        $output = Blockberg::render($markup);

        self::assertSame(
            self::eventHandlers($markup, true),
            self::eventHandlers($output, true),
            'The renderer added an event handler attribute that the saved HTML did not have.',
        );
    }

    public function testDropsAnInnerBlockSavedInsideAnAttributeValue(): void
    {
        $html = self::plain(
            '<!-- wp:quote --><p title="' . self::GROUP . '">x</p><!-- /wp:quote -->',
            SanitizerFakes::recorder(),
        );

        self::assertSame('<p title="">x</p>', $html);
    }

    #[DataProvider('rawTextElements')]
    public function testDropsAnInnerBlockSavedInsideAnElementWhoseContentIsText(string $before, string $after): void
    {
        $html = self::plain(
            '<!-- wp:quote -->' . $before . self::GROUP . $after . '<!-- /wp:quote -->',
            SanitizerFakes::recorder(),
        );

        self::assertSame($before . $after, $html);
        self::assertStringNotContainsString('blockberg-inner-', $html);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function rawTextElements(): iterable
    {
        foreach (['textarea', 'title', 'style', 'script', 'xmp', 'iframe', 'noscript'] as $name) {
            yield $name => ['<' . $name . '>', '</' . $name . '>'];
        }
        yield 'comment' => ['<!--', '-->'];
        yield 'CDATA' => ['<svg><![CDATA[', ']]></svg>'];
    }

    public function testDropsAnInnerBlockSavedInsideAnUnclosedComment(): void
    {
        $html = self::plain(
            '<!-- wp:quote --><p>a</p><!-- ' . self::GROUP . '<!-- /wp:quote -->',
            SanitizerFakes::recorder(),
        );

        self::assertSame('<p>a</p><!-- ', $html);
    }

    public function testKeepsInnerBlocksBetweenTagsInPlace(): void
    {
        $markup = '<!-- wp:group --><div class="wp-block-group"><p>before</p>'
            . '<!-- wp:paragraph --><p>one</p><!-- /wp:paragraph -->'
            . '<span title="a > b">between</span>'
            . '<!-- wp:paragraph --><p>two</p><!-- /wp:paragraph -->'
            . '</div><!-- /wp:group -->';

        self::assertSame(
            '<div class="wp-block-group"><p>before</p><p>one</p><span title="a > b">between</span><p>two</p></div>',
            self::plain($markup, SanitizerFakes::recorder()),
        );
    }

    public function testKeepsAnInnerBlockInTextNextToTextAndComments(): void
    {
        $markup = '<!-- wp:quote --><blockquote>a <b>b</b><!-- note -->'
            . '<!-- wp:paragraph --><p>in</p><!-- /wp:paragraph --> 1 < 2</blockquote><!-- /wp:quote -->';

        self::assertSame(
            '<blockquote>a <b>b</b><!-- note --><p>in</p> 1 < 2</blockquote>',
            self::plain($markup, SanitizerFakes::recorder()),
        );
    }

    public function testKeepsTheOutputOfADomSanitizerForInnerBlocksBetweenTags(): void
    {
        $markup = '<!-- wp:group --><div class="wp-block-group">'
            . '<!-- wp:paragraph --><p onclick="x()">one</p><!-- /wp:paragraph -->'
            . '</div><!-- /wp:group -->';

        self::assertSame(
            '<div class="wp-block-group"><p>one</p></div>',
            self::plain($markup, self::domSanitizer()),
        );
    }

    public function testNormalClassAndStyleMergingIsUnchanged(): void
    {
        $markup = '<!-- wp:group {"layout":{"type":"constrained"}} -->'
            . '<div class="wp-block-group" style="color:red">x</div><!-- /wp:group -->';

        self::assertSame(
            '<div class="wp-block-group is-layout-constrained wp-block-group-is-layout-constrained" style="color:red">x</div>',
            Blockberg::render($markup),
        );
        self::assertSame(Blockberg::render($markup), Blockberg::render($markup, null, SanitizerFakes::recorder()));
    }

    /**
     * Without layout classes, so that the expected HTML is the saved HTML.
     */
    private static function plain(string $markup, SanitizerInterface $sanitizer): string
    {
        return (new Renderer(null, new LayoutSupport([]), $sanitizer))->render((new BlockParser())->parse($markup));
    }

    /**
     * Drops scripts and on* attributes, then writes the DOM out again. Written attributes keep a raw "=".
     */
    private static function domSanitizer(): SanitizerInterface
    {
        return SanitizerFakes::sanitizer(static function (string $html): string {
            $document = \Dom\HTMLDocument::createFromString('<!DOCTYPE html><body>' . $html, LIBXML_NOERROR);
            foreach ($document->querySelectorAll('script') as $script) {
                $script->remove();
            }
            foreach ($document->querySelectorAll('*') as $element) {
                foreach ([...$element->attributes] as $attribute) {
                    if (str_starts_with($attribute->name, 'on')) {
                        $element->removeAttribute($attribute->name);
                    }
                }
            }

            return $document->body->innerHTML;
        });
    }

    private static function assertNoEventHandler(string $output): void
    {
        self::assertSame([], self::eventHandlers($output, false), 'Output: ' . $output);
    }

    /**
     * @return list<string> "element on* attribute" for each event handler attribute a browser would see
     */
    private static function eventHandlers(string $html, bool $ignoreBlockComments): array
    {
        if ($ignoreBlockComments) {
            $html = (string) preg_replace('~<!--\s+/?wp:.*?-->~s', '', $html);
        }

        $document = \Dom\HTMLDocument::createFromString('<!DOCTYPE html><body>' . $html, LIBXML_NOERROR);
        $found = [];
        foreach ($document->querySelectorAll('*') as $element) {
            foreach ($element->attributes as $attribute) {
                if (str_starts_with($attribute->name, 'on')) {
                    $found[] = $element->localName . ' ' . $attribute->name;
                }
            }
        }
        sort($found);

        return $found;
    }
}
