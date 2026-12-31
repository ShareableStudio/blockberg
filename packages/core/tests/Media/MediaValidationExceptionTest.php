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

use Blockberg\Core\Exception\MediaValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MediaValidationExceptionTest extends TestCase
{
    /**
     * @return iterable<string, array{int, int, string}>
     */
    public static function sizes(): iterable
    {
        yield 'bytes' => [1023, 10, 'The file is too large (1023 B). The maximum is 10 B.'];
        yield 'kilobytes' => [1536, 1024, 'The file is too large (1.5 KB). The maximum is 1 KB.'];
        yield 'megabytes' => [3 * 1024 * 1024, 2 * 1024 * 1024, 'The file is too large (3 MB). The maximum is 2 MB.'];
    }

    #[DataProvider('sizes')]
    public function testTooLargeFormatsSizesInReadableUnits(int $size, int $max, string $message): void
    {
        $e = MediaValidationException::tooLarge($size, $max);

        self::assertSame($message, $e->getMessage());
        self::assertSame(MediaValidationException::TOO_LARGE, $e->reason);
    }

    public function testDimensionsTooLargeNamesAnyForAnUnlimitedSide(): void
    {
        $e = MediaValidationException::dimensionsTooLarge(200, 50, 100, null);

        self::assertStringContainsString('200', $e->getMessage());
        self::assertStringContainsString('100 × any', $e->getMessage());
    }

    public function testIsARuntimeException(): void
    {
        self::assertInstanceOf(\RuntimeException::class, MediaValidationException::notAnImage());
    }
}
