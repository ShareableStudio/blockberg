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

namespace Blockberg\Symfony\Tests\Twig;

use Blockberg\Symfony\ContentRenderer;
use Blockberg\Symfony\Sanitizer\HtmlSanitizerSanitizer;
use Blockberg\Symfony\Tests\Fixtures\UppercaseSanitizer;
use Blockberg\Symfony\Tests\Support\BootsTestKernel;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class ContentRendererTest extends KernelTestCase
{
    use BootsTestKernel;

    private const PARAGRAPH = "<!-- wp:paragraph -->\n<p>Hello &amp; <em>bye</em></p>\n<!-- /wp:paragraph -->";
    private const SCRIPTED = "<!-- wp:paragraph -->\n<p>Hi<script>alert(1)</script></p>\n<!-- /wp:paragraph -->";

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

    #[DataProvider('blankMarkupProvider')]
    public function testFilterRendersNothingForBlankMarkup(?string $markup): void
    {
        static::bootKernel();

        self::assertSame('', $this->filter($markup));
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

    public function testTheFilterOutputIsNotEscapedByTwig(): void
    {
        static::bootKernel();

        $html = $this->filter(self::PARAGRAPH);

        self::assertStringStartsWith('<div class="blockberg-content">', $html);
        self::assertStringContainsString('<p>Hello &amp; <em>bye</em></p>', $html);
        self::assertStringNotContainsString('&lt;', $html);
    }

    public function testWithoutASanitizerSavedHtmlIsOutputAsStored(): void
    {
        static::bootKernel();

        self::assertStringContainsString('<script>alert(1)</script>', $this->filter(self::SCRIPTED));
    }

    public function testTheConfiguredSanitizerServiceCleansTheFilterOutput(): void
    {
        static::bootKernel([
            'blockberg' => ['sanitizer' => 'app.blockberg_sanitizer'],
            'framework' => ['html_sanitizer' => ['sanitizers' => ['app.sanitizer' => ['allow_safe_elements' => true]]]],
            'services' => ['app.blockberg_sanitizer' => [
                HtmlSanitizerSanitizer::class,
                ['@html_sanitizer.sanitizer.app.sanitizer'],
            ]],
        ]);

        $html = $this->filter(self::SCRIPTED);

        self::assertStringContainsString('<p>Hi', $html);
        self::assertStringNotContainsString('<script', $html);
        self::assertStringNotContainsString('alert(1)', $html);
        self::assertStringStartsWith('<div class="blockberg-content">', $html);
    }

    private function filter(?string $markup): string
    {
        return static::getContainer()->get('test.twig')
            ->createTemplate('{{ content|blockberg_render }}')
            ->render(['content' => $markup]);
    }
}
