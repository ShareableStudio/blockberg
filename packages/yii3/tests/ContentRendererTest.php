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

namespace Blockberg\Yii3\Tests;

use Blockberg\Yii3\ContentRenderer;
use Blockberg\Yii3\Tests\Fixtures\UppercaseSanitizer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ContentRendererTest extends TestCase
{
    private const PARAGRAPH = "<!-- wp:paragraph -->\n<p>Hello &amp; <em>bye</em></p>\n<!-- /wp:paragraph -->";

    /**
     * @return iterable<string, array{string|null}>
     */
    public static function blankMarkupProvider(): iterable
    {
        yield 'null' => [null];
        yield 'empty' => [''];
        yield 'spaces' => ['   '];
        yield 'newlines and tabs' => ["\n\t \r\n"];
    }

    #[DataProvider('blankMarkupProvider')]
    public function testRendersNothingForBlankMarkup(?string $markup): void
    {
        self::assertSame('', (new ContentRenderer())->render($markup));
    }

    public function testWrapsRenderedBlocksInTheContentScope(): void
    {
        $html = (new ContentRenderer())->render(self::PARAGRAPH);

        self::assertStringStartsWith('<div class="blockberg-content">', $html);
        self::assertStringEndsWith('</div>', $html);
        self::assertStringContainsString('<p>Hello &amp; <em>bye</em></p>', $html);
        self::assertStringNotContainsString('wp:paragraph', $html);
    }

    public function testAppliesTheSanitizerGiven(): void
    {
        $sanitizer = new UppercaseSanitizer();

        $html = (new ContentRenderer($sanitizer))->render(self::PARAGRAPH);

        self::assertStringContainsString('<P>HELLO &AMP; <EM>BYE</EM></P>', $html);
        self::assertNotSame([], $sanitizer->seen);
    }

    public function testWithoutASanitizerSavedHtmlIsOutputAsStored(): void
    {
        $html = (new ContentRenderer())->render("<!-- wp:paragraph -->\n<p>Hi<script>alert(1)</script></p>\n<!-- /wp:paragraph -->");

        self::assertStringContainsString('<script>alert(1)</script>', $html);
    }
}
