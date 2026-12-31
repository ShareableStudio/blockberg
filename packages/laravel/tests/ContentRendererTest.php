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

use Blockberg\Laravel\ContentRenderer;
use Blockberg\Laravel\Tests\Fixtures\UppercaseSanitizer;
use PHPUnit\Framework\Attributes\DataProvider;

final class ContentRendererTest extends TestCase
{
    private const PARAGRAPH = "<!-- wp:paragraph -->\n<p>Hello</p>\n<!-- /wp:paragraph -->";

    /**
     * @return iterable<string, array{string}>
     */
    public static function blankMarkupProvider(): iterable
    {
        yield 'empty' => [''];
        yield 'spaces' => ['   '];
        yield 'newlines and tabs' => ["\n\t \r\n"];
    }

    #[DataProvider('blankMarkupProvider')]
    public function testRendersNothingForBlankMarkup(string $markup): void
    {
        self::assertSame('', (new ContentRenderer())->render($markup));
    }

    public function testWrapsRenderedBlocksInTheContentScope(): void
    {
        $html = (new ContentRenderer())->render(self::PARAGRAPH);

        self::assertStringStartsWith('<div class="blockberg-content">', $html);
        self::assertStringEndsWith('</div>', $html);
        self::assertStringContainsString('<p>Hello</p>', $html);
        self::assertStringNotContainsString('wp:paragraph', $html);
    }

    public function testAppliesTheSanitizer(): void
    {
        $sanitizer = new UppercaseSanitizer();

        $html = (new ContentRenderer($sanitizer))->render(self::PARAGRAPH);

        self::assertStringContainsString('<P>HELLO</P>', $html);
        self::assertStringStartsWith('<div class="blockberg-content">', $html);
        self::assertNotSame([], $sanitizer->seen);
    }
}
