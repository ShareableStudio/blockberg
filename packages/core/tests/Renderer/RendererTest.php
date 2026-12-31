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

use Blockberg\Core\Parser\Block;
use Blockberg\Core\Parser\BlockParser;
use Blockberg\Core\Renderer\LayoutSupport;
use Blockberg\Core\Renderer\Renderer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RendererTest extends TestCase
{
    private function renderMarkup(string $markup): string
    {
        return (new Renderer())->render((new BlockParser())->parse($markup));
    }

    /**
     * Layout classes are not what these tests are about: render with layout support off.
     */
    private function renderMarkupWithoutLayout(string $markup): string
    {
        return (new Renderer(null, new LayoutSupport([])))->render((new BlockParser())->parse($markup));
    }

    public function testEmptyListRendersEmptyString(): void
    {
        self::assertSame('', (new Renderer())->render([]));
    }

    public function testStaticBlockOutputsSavedHtmlWithoutDelimiters(): void
    {
        $html = $this->renderMarkup('<!-- wp:paragraph {"align":"center"} --><p class="has-text-align-center">Hello</p><!-- /wp:paragraph -->');

        self::assertSame('<p class="has-text-align-center">Hello</p>', $html);
        self::assertStringNotContainsString('<!-- wp:', $html);
        self::assertStringNotContainsString('<!-- /wp:', $html);
    }

    public function testNamespacedBlockOutputsSavedHtmlWithoutDelimiters(): void
    {
        self::assertSame(
            '<div class="hero">x</div>',
            $this->renderMarkup('<!-- wp:acme/hero --><div class="hero">x</div><!-- /wp:acme/hero -->'),
        );
    }

    public function testRendersInnerBlockInPlace(): void
    {
        $markup = '<!-- wp:group --><div class="wp-block-group">'
            . '<!-- wp:paragraph --><p>Inside</p><!-- /wp:paragraph -->'
            . '</div><!-- /wp:group -->';

        self::assertSame('<div class="wp-block-group"><p>Inside</p></div>', $this->renderMarkupWithoutLayout($markup));
    }

    public function testRendersInnerBlockBetweenTwoHtmlStrings(): void
    {
        $markup = '<!-- wp:group -->before <!-- wp:paragraph --><p>mid</p><!-- /wp:paragraph --> after<!-- /wp:group -->';

        self::assertSame('before <p>mid</p> after', $this->renderMarkup($markup));
    }

    public function testRendersAdjacentInnerBlocksInOrder(): void
    {
        $markup = '<!-- wp:group --><div>'
            . '<!-- wp:paragraph --><p>one</p><!-- /wp:paragraph -->'
            . '<!-- wp:paragraph --><p>two</p><!-- /wp:paragraph -->'
            . '<!-- wp:paragraph --><p>three</p><!-- /wp:paragraph -->'
            . '</div><!-- /wp:group -->';

        self::assertSame('<div><p>one</p><p>two</p><p>three</p></div>', $this->renderMarkupWithoutLayout($markup));
    }

    public function testRendersDeeplyNestedBlocks(): void
    {
        $markup = '<!-- wp:columns --><div class="wp-block-columns">'
            . '<!-- wp:column --><div class="wp-block-column">'
            . '<!-- wp:image {"id":1} --><figure class="wp-block-image"><img src="/a.jpg" alt=""/></figure><!-- /wp:image -->'
            . '</div><!-- /wp:column -->'
            . '<!-- wp:column --><div class="wp-block-column">'
            . '<!-- wp:paragraph --><p>B</p><!-- /wp:paragraph -->'
            . '</div><!-- /wp:column -->'
            . '</div><!-- /wp:columns -->';

        self::assertSame(
            '<div class="wp-block-columns"><div class="wp-block-column">'
            . '<figure class="wp-block-image"><img src="/a.jpg" alt=""/></figure>'
            . '</div><div class="wp-block-column"><p>B</p></div></div>',
            $this->renderMarkupWithoutLayout($markup),
        );
    }

    public function testKeepsFreeformHtmlAndWhitespaceBetweenBlocksExactly(): void
    {
        $markup = "<p>lead</p>\n\n<!-- wp:paragraph --><p>A</p><!-- /wp:paragraph -->\n\n<!-- wp:paragraph --><p>B</p><!-- /wp:paragraph -->\n";

        self::assertSame("<p>lead</p>\n\n<p>A</p>\n\n<p>B</p>\n", $this->renderMarkup($markup));
    }

    public function testFreeformHtmlOutputAsIs(): void
    {
        $markup = "  <div class=\"x\">plain & <b>html</b></div>\n\t";

        self::assertSame($markup, $this->renderMarkup($markup));
    }

    public function testVoidBlockOutputsNothing(): void
    {
        self::assertSame('', $this->renderMarkup('<!-- wp:separator /-->'));
    }

    public function testVoidBlockWithAttributesOutputsNothing(): void
    {
        self::assertSame('', $this->renderMarkup('<!-- wp:acme/callout {"tone":"info"} /-->'));
    }

    public function testVoidBlockBetweenFreeformKeepsOnlyTheSurroundingText(): void
    {
        self::assertSame("a\n\n\n\nb", $this->renderMarkup("a\n\n<!-- wp:spacer /-->\n\nb"));
    }

    public function testVoidBlockNestedInsideAnotherBlockOutputsNothing(): void
    {
        $markup = '<!-- wp:group --><div><!-- wp:separator /--></div><!-- /wp:group -->';

        self::assertSame('<div></div>', $this->renderMarkupWithoutLayout($markup));
    }

    public function testEmptyBlockPairOutputsNothing(): void
    {
        self::assertSame('', $this->renderMarkup('<!-- wp:x --><!-- /wp:x -->'));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function malformedMarkupProvider(): iterable
    {
        yield 'unclosed opener' => ['<p>before</p><!-- wp:paragraph --><p>never closed</p>'];
        yield 'unclosed outer with valid inner' => [
            '<!-- wp:group --><div><!-- wp:paragraph --><p>x</p><!-- /wp:paragraph --></div>',
        ];
        yield 'stray closer' => ['<p>a</p><!-- /wp:paragraph --><p>b</p>'];
        yield 'invalid JSON delimiter' => [
            '<!-- wp:paragraph {"align":} --><p>x</p><!-- /wp:paragraph -->',
        ];
        yield 'closer with attributes' => [
            '<!-- wp:paragraph --><p>x</p><!-- /wp:paragraph {"a":1} -->',
        ];
    }

    #[DataProvider('malformedMarkupProvider')]
    public function testMalformedContentIsOutputVerbatimOrWithoutLoss(string $markup): void
    {
        $blocks = (new BlockParser())->parse($markup);
        $html = (new Renderer())->render($blocks);

        // Everything the parser kept as freeform must come out untouched, delimiters included.
        $freeform = '';
        foreach ($blocks as $block) {
            if ($block->isFreeform()) {
                $freeform .= $block->innerHtml;
            }
        }
        self::assertNotSame('', $freeform);
        self::assertStringContainsString($freeform, $html);
    }

    public function testUnclosedOpenerIsOutputVerbatim(): void
    {
        $markup = '<p>before</p><!-- wp:paragraph --><p>never closed</p>';

        self::assertSame($markup, $this->renderMarkup($markup));
    }

    public function testStrayCloserIsOutputVerbatim(): void
    {
        $markup = '<p>a</p><!-- /wp:paragraph --><p>b</p>';

        self::assertSame($markup, $this->renderMarkup($markup));
    }

    public function testInvalidJsonDelimiterIsOutputVerbatim(): void
    {
        $markup = '<!-- wp:paragraph {"align":} --><p>x</p><!-- /wp:paragraph -->';

        self::assertSame($markup, $this->renderMarkup($markup));
    }

    public function testKeepsOrdinaryHtmlCommentsInsideBlock(): void
    {
        $markup = '<!-- wp:html --><!-- a note --><p>x</p><!-- /wp:html -->';

        self::assertSame('<!-- a note --><p>x</p>', $this->renderMarkup($markup));
    }

    public function testMultibyteTextIsUnchanged(): void
    {
        $text = 'Grüße aus Zürich — 日本語 ✓ 😀';

        self::assertSame(
            '<p>' . $text . '</p>',
            $this->renderMarkup('<!-- wp:paragraph --><p>' . $text . '</p><!-- /wp:paragraph -->'),
        );
    }

    public function testRendersHandBuiltBlocks(): void
    {
        $inner = new Block('core/paragraph', [], [], ['<p>Hand built</p>']);
        $outer = new Block('core/group', ['x' => 1], [$inner], ['<div>', null, '</div>']);
        $void = new Block('core/separator');

        self::assertSame(
            "<div><p>Hand built</p></div>\n<hr/>",
            (new Renderer(null, new LayoutSupport([])))->render([$outer, Block::freeform("\n"), new Block('core/html', [], [], ['<hr/>']), $void]),
        );
    }

    public function testHandBuiltBlockMatchesParsedBlock(): void
    {
        $parsed = (new BlockParser())->parse('<!-- wp:group --><div><!-- wp:paragraph --><p>x</p><!-- /wp:paragraph --></div><!-- /wp:group -->');
        $built = [new Block('core/group', [], [new Block('core/paragraph', [], [], ['<p>x</p>'])], ['<div>', null, '</div>'])];

        self::assertSame((new Renderer())->render($parsed), (new Renderer())->render($built));
    }

    public function testRenderBlockRendersOneBlock(): void
    {
        $blocks = (new BlockParser())->parse('<!-- wp:paragraph --><p>x</p><!-- /wp:paragraph -->');

        self::assertSame('<p>x</p>', (new Renderer())->renderBlock($blocks[0]));
    }

    public function testRenderEqualsConcatenatedRenderBlock(): void
    {
        $renderer = new Renderer();
        $blocks = (new BlockParser())->parse((string) file_get_contents(__DIR__ . '/../Fixtures/article.html'));

        $expected = '';
        foreach ($blocks as $block) {
            $expected .= $renderer->renderBlock($block);
        }

        self::assertGreaterThan(1, count($blocks));
        self::assertSame($expected, $renderer->render($blocks));
    }

    public function testRendersArticleFixture(): void
    {
        $source = (string) file_get_contents(__DIR__ . '/../Fixtures/article.html');
        $expected = (string) file_get_contents(__DIR__ . '/../Fixtures/article.rendered.html');

        self::assertNotSame('', $expected);
        self::assertSame($expected, $this->renderMarkup($source));
    }

    public function testRenderingTheSameBlocksTwiceGivesTheSameHtml(): void
    {
        $renderer = new Renderer();
        $blocks = (new BlockParser())->parse('<!-- wp:group --><div><!-- wp:paragraph --><p>x</p><!-- /wp:paragraph --></div><!-- /wp:group -->');

        self::assertSame($renderer->render($blocks), $renderer->render($blocks));
    }
}
