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

namespace Blockberg\Core\Tests\Asset;

use Blockberg\Core\Asset\TextDirection;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class TextDirectionTest extends TestCase
{
    #[DataProvider('rightToLeftLocaleProvider')]
    public function testRecognisesRightToLeftLocales(string $locale): void
    {
        self::assertTrue(TextDirection::isRightToLeft($locale));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function rightToLeftLocaleProvider(): iterable
    {
        yield 'language only' => ['he'];
        yield 'underscore region' => ['he_IL'];
        yield 'hyphen region' => ['ar-EG'];
        yield 'region and charset' => ['fa_IR.UTF-8'];
        yield 'urdu' => ['ur'];
        yield 'three letter code' => ['ckb'];
        yield 'trimmed and case-insensitive' => [' AR '];
    }

    #[DataProvider('leftToRightLocaleProvider')]
    public function testTreatsOtherLocalesAsLeftToRight(string $locale): void
    {
        self::assertFalse(TextDirection::isRightToLeft($locale));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function leftToRightLocaleProvider(): iterable
    {
        yield 'english' => ['en'];
        yield 'german with region' => ['de_DE'];
        yield 'hausa (written in Latin script here)' => ['ha'];
        yield 'kurdish (Kurmanji, Latin)' => ['ku'];
        yield 'empty' => [''];
        yield 'whitespace only' => ['  '];
        yield 'a code that is not listed' => ['heb'];
    }

    public function testTrueForcesRightToLeftWhateverTheLocale(): void
    {
        self::assertTrue(TextDirection::resolve(true, 'en'));
        self::assertTrue(TextDirection::resolve(true, null));
    }

    public function testFalseForcesLeftToRightWhateverTheLocale(): void
    {
        self::assertFalse(TextDirection::resolve(false, 'ar'));
        self::assertFalse(TextDirection::resolve(false, null));
    }

    public function testWithoutASettingTheLocaleDecides(): void
    {
        self::assertTrue(TextDirection::resolve(null, 'ar'));
        self::assertFalse(TextDirection::resolve(null, 'en'));
    }

    public function testWithoutASettingOrALocaleItIsLeftToRight(): void
    {
        self::assertFalse(TextDirection::resolve(null, null));
    }
}
