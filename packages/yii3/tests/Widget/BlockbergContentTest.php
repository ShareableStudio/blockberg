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

namespace Blockberg\Yii3\Tests\Widget;

use Blockberg\Yii3\Tests\Fixtures\UppercaseSanitizer;
use Blockberg\Yii3\Tests\Support\TestCase;
use Blockberg\Yii3\Widget\BlockbergContent;
use PHPUnit\Framework\Attributes\DataProvider;

final class BlockbergContentTest extends TestCase
{
    private const MARKUP = "<!-- wp:paragraph -->\n<p>Hello</p>\n<!-- /wp:paragraph -->";

    /**
     * @return iterable<string, array{string|null}>
     */
    public static function blankProvider(): iterable
    {
        yield 'null' => [null];
        yield 'empty' => [''];
        yield 'whitespace' => [" \n\t"];
    }

    #[DataProvider('blankProvider')]
    public function testBlankContentRendersNothingAndRegistersNoAsset(?string $content): void
    {
        $container = $this->container();

        $html = BlockbergContent::widget()->content($content)->render();

        self::assertSame('', $html);
        self::assertSame([], self::cssFiles($container));
    }

    public function testWithoutContentItRendersNothing(): void
    {
        $this->container();

        self::assertSame('', BlockbergContent::widget()->render());
    }

    public function testWrapsTheRenderedBlocks(): void
    {
        $this->container();

        $html = BlockbergContent::widget()->content(self::MARKUP)->render();

        self::assertSame('<div class="blockberg-content"><p>Hello</p></div>', str_replace("\n", '', $html));
    }

    public function testAcceptsAStringableContent(): void
    {
        $this->container();
        $content = new class (self::MARKUP) implements \Stringable {
            public function __construct(private readonly string $value)
            {
            }

            public function __toString(): string
            {
                return $this->value;
            }
        };

        self::assertStringContainsString('<p>Hello</p>', BlockbergContent::widget()->content($content)->render());
    }

    public function testAppliesTheConfiguredSanitizer(): void
    {
        $this->container(['sanitizer' => 'app.sanitizer'], ['app.sanitizer' => new UppercaseSanitizer()]);

        self::assertStringContainsString('<P>HELLO</P>', BlockbergContent::widget()->content(self::MARKUP)->render());
    }

    public function testRegistersTheRtlContentStylesheetForARightToLeftEditorLocale(): void
    {
        $container = $this->container(['editor' => ['locale' => 'fa']]);

        BlockbergContent::widget()->content(self::MARKUP)->render();

        self::assertSame(['frontend-rtl.css'], self::cssFiles($container));
    }

    public function testRegistersTheLtrContentStylesheetForALeftToRightEditorLocale(): void
    {
        $container = $this->container(['editor' => ['locale' => 'de']]);

        BlockbergContent::widget()->content(self::MARKUP)->render();

        self::assertSame(['frontend.css'], self::cssFiles($container));
    }

    public function testRtlFalseForcesTheLtrContentStylesheet(): void
    {
        $container = $this->container(['rtl' => false, 'editor' => ['locale' => 'he']]);

        BlockbergContent::widget()->content(self::MARKUP)->render();

        self::assertSame(['frontend.css'], self::cssFiles($container));
    }

    public function testRtlTrueForcesTheRtlContentStylesheet(): void
    {
        $container = $this->container(['rtl' => true, 'editor' => ['locale' => 'en']]);

        BlockbergContent::widget()->content(self::MARKUP)->render();

        self::assertSame(['frontend-rtl.css'], self::cssFiles($container));
    }

    public function testRegistersTheContentStylesheetOnly(): void
    {
        $container = $this->container();

        BlockbergContent::widget()->content(self::MARKUP)->render();

        self::assertSame(['frontend.css'], self::cssFiles($container));
        self::assertSame([], self::jsFiles($container));
    }

    public function testContentReturnsAClone(): void
    {
        $this->container();
        $base = BlockbergContent::widget();

        $withContent = $base->content(self::MARKUP);

        self::assertNotSame($base, $withContent);
        self::assertSame('', $base->render());
    }
}
