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

namespace Blockberg\Symfony\Tests\Sanitizer;

use Blockberg\Core\Blockberg;
use Blockberg\Symfony\Sanitizer\HtmlSanitizerSanitizer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * The sanitizer configuration of docs/output-safety.md, with the real renderer: inner blocks are put back after
 * cleaning, so where they land decides whether the output is safe.
 */
final class HtmlSanitizerOutputSafetyTest extends TestCase
{
    private const GROUP = '<!-- wp:group --><div class="x onmouseover=alert(1) y">i</div><!-- /wp:group -->';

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
    public function testOutputHasNoEventHandlerAttribute(string $markup): void
    {
        $output = Blockberg::render($markup, null, $this->sanitizer());

        $document = \Dom\HTMLDocument::createFromString('<!DOCTYPE html><body>' . $output, LIBXML_NOERROR);
        $found = [];
        foreach ($document->querySelectorAll('*') as $element) {
            foreach ($element->attributes as $attribute) {
                if (str_starts_with($attribute->name, 'on')) {
                    $found[] = $element->localName . ' ' . $attribute->name;
                }
            }
        }

        self::assertSame([], $found, 'Output: ' . $output);
    }

    public function testKeepsAnInnerBlockBetweenTagsInPlace(): void
    {
        $html = Blockberg::render(
            '<!-- wp:quote --><blockquote class="q">a <b>b</b>'
            . '<!-- wp:paragraph --><p>in</p><!-- /wp:paragraph --> 1 < 2</blockquote><!-- /wp:quote -->',
            null,
            $this->sanitizer(),
        );

        self::assertStringContainsString('a <b>b</b><p', $html);
        self::assertMatchesRegularExpression('~<p[^>]*>in</p> 1 &lt; 2</blockquote>~', $html);
        self::assertStringNotContainsString('blockberg-inner-', $html);
    }

    private function sanitizer(): HtmlSanitizerSanitizer
    {
        return new HtmlSanitizerSanitizer(new HtmlSanitizer(
            (new HtmlSanitizerConfig())->allowSafeElements()->allowAttribute('class', '*'),
        ));
    }
}
