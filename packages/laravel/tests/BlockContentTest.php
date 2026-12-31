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

namespace Blockberg\Laravel\Tests;

use Blockberg\Core\Parser\Block;
use Blockberg\Laravel\BlockContent;
use Blockberg\Laravel\ContentRenderer;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\DataProvider;

final class BlockContentTest extends TestCase
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function markupProvider(): iterable
    {
        yield 'paragraph' => ["<!-- wp:paragraph -->\n<p>Hello</p>\n<!-- /wp:paragraph -->"];
        yield 'unknown block with attributes' => [
            "<!-- wp:acme/widget {\"title\":\"Caf\\u00e9 \\\"x\\\"\"} -->\n<div>w</div>\n<!-- /wp:acme/widget -->",
        ];
        yield 'surrounding whitespace' => ["\n\n  <!-- wp:paragraph -->\n<p>A</p>\n<!-- /wp:paragraph -->  \n\n"];
        yield 'freeform html' => ["<p>just html</p>\r\n"];
    }

    #[DataProvider('markupProvider')]
    public function testKeepsTheStoredMarkupExactly(string $markup): void
    {
        $content = $this->content($markup);

        self::assertSame($markup, $content->markup());
        self::assertSame($markup, (string) $content);
        self::assertSame(json_encode($markup), json_encode($content));
    }

    public function testToHtmlIsTheRendererOutput(): void
    {
        $markup = "<!-- wp:paragraph -->\n<p>Hello</p>\n<!-- /wp:paragraph -->";
        $renderer = new ContentRenderer();

        self::assertSame($renderer->render($markup), (new BlockContent($markup, $renderer))->toHtml());
    }

    public function testIsHtmlable(): void
    {
        self::assertInstanceOf(Htmlable::class, $this->content(''));
    }

    public function testBladeOutputsTheRenderedHtmlUnescaped(): void
    {
        $content = $this->content("<!-- wp:paragraph -->\n<p>Hello</p>\n<!-- /wp:paragraph -->");

        $output = Blade::render('{{ $c }}', ['c' => $content]);

        self::assertStringStartsWith('<div class="blockberg-content">', $output);
        self::assertStringContainsString('<p>Hello</p>', $output);
    }

    public function testBlocksReturnsParsedCoreBlocks(): void
    {
        $blocks = $this->content("<!-- wp:paragraph -->\n<p>Hello</p>\n<!-- /wp:paragraph -->")->blocks();

        self::assertCount(1, $blocks);
        self::assertInstanceOf(Block::class, $blocks[0]);
        self::assertSame('core/paragraph', $blocks[0]->name);
    }

    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function emptinessProvider(): iterable
    {
        yield 'empty' => ['', true];
        yield 'whitespace' => [" \n\t", true];
        yield 'content' => ['<p>x</p>', false];
    }

    #[DataProvider('emptinessProvider')]
    public function testIsEmpty(string $markup, bool $expected): void
    {
        self::assertSame($expected, $this->content($markup)->isEmpty());
    }

    private function content(string $markup): BlockContent
    {
        return new BlockContent($markup, new ContentRenderer());
    }
}
