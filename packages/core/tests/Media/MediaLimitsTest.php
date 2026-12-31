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

namespace Blockberg\Core\Tests\Media;

use Blockberg\Core\Exception\InvalidMediaException;
use Blockberg\Core\Media\MediaLimits;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MediaLimitsTest extends TestCase
{
    public function testDefaultsAllowCommonRasterImagesUpToTenMebibytesAndTenThousandPixels(): void
    {
        $limits = new MediaLimits();

        self::assertSame(['image/jpeg', 'image/png', 'image/gif', 'image/webp'], $limits->allowedMimeTypes);
        self::assertSame(10 * 1024 * 1024, $limits->maxSize);
        self::assertSame(10000, $limits->maxWidth);
        self::assertSame(10000, $limits->maxHeight);
    }

    public function testDefaultsDoNotAllowSvg(): void
    {
        self::assertFalse((new MediaLimits())->allows('image/svg+xml'));
    }

    public function testKeepsTheGivenValues(): void
    {
        $limits = new MediaLimits(['application/pdf'], 2048, 800, 600);

        self::assertSame(['application/pdf'], $limits->allowedMimeTypes);
        self::assertSame(2048, $limits->maxSize);
        self::assertSame(800, $limits->maxWidth);
        self::assertSame(600, $limits->maxHeight);
    }

    public function testAllowsNullDimensionLimits(): void
    {
        $limits = new MediaLimits(['image/png'], 1024, null, null);

        self::assertNull($limits->maxWidth);
        self::assertNull($limits->maxHeight);
    }

    public function testRemovesDuplicateMimeTypesKeepingOrder(): void
    {
        $limits = new MediaLimits(['image/png', 'image/jpeg', 'image/png']);

        self::assertSame(['image/png', 'image/jpeg'], $limits->allowedMimeTypes);
    }

    public function testAllowsOnlyTheListedMimeTypes(): void
    {
        $limits = new MediaLimits(['image/png', 'application/pdf']);

        self::assertTrue($limits->allows('image/png'));
        self::assertTrue($limits->allows('application/pdf'));
        self::assertFalse($limits->allows('image/jpeg'));
        self::assertFalse($limits->allows('IMAGE/PNG'));
        self::assertFalse($limits->allows(''));
    }

    public function testRejectsAnEmptyMimeTypeList(): void
    {
        $this->expectException(InvalidMediaException::class);
        $this->expectExceptionMessage('at least one');

        new MediaLimits([]);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidMimeTypes(): iterable
    {
        yield 'wildcard subtype' => ['image/*'];
        yield 'wildcard everything' => ['*/*'];
        yield 'uppercase' => ['IMAGE/PNG'];
        yield 'no subtype' => ['png'];
        yield 'empty' => [''];
        yield 'missing type' => ['/png'];
        yield 'trailing slash' => ['image/'];
        yield 'surrounding space' => [' image/png'];
        yield 'parameter' => ['image/png; charset=utf-8'];
        yield 'two slashes' => ['image/png/extra'];
    }

    #[DataProvider('invalidMimeTypes')]
    public function testRejectsAMalformedMimeType(string $mimeType): void
    {
        $this->expectException(InvalidMediaException::class);
        $this->expectExceptionMessage('Invalid MIME type');

        new MediaLimits(['image/jpeg', $mimeType]);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function validMimeTypes(): iterable
    {
        yield 'svg' => ['image/svg+xml'];
        yield 'office document' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
        yield 'plain text' => ['text/plain'];
        yield 'vendor type' => ['application/x-tar'];
    }

    #[DataProvider('validMimeTypes')]
    public function testAcceptsAnExactMimeType(string $mimeType): void
    {
        self::assertTrue((new MediaLimits([$mimeType]))->allows($mimeType));
    }

    /**
     * @return iterable<string, array{int}>
     */
    public static function nonPositiveNumbers(): iterable
    {
        yield 'zero' => [0];
        yield 'negative' => [-1];
    }

    #[DataProvider('nonPositiveNumbers')]
    public function testRejectsANonPositiveMaxSize(int $value): void
    {
        $this->expectException(InvalidMediaException::class);
        $this->expectExceptionMessage('size');

        new MediaLimits(['image/png'], $value);
    }

    #[DataProvider('nonPositiveNumbers')]
    public function testRejectsANonPositiveMaxWidth(int $value): void
    {
        $this->expectException(InvalidMediaException::class);
        $this->expectExceptionMessage('width');

        new MediaLimits(['image/png'], 1024, $value);
    }

    #[DataProvider('nonPositiveNumbers')]
    public function testRejectsANonPositiveMaxHeight(int $value): void
    {
        $this->expectException(InvalidMediaException::class);
        $this->expectExceptionMessage('height');

        new MediaLimits(['image/png'], 1024, 100, $value);
    }
}
