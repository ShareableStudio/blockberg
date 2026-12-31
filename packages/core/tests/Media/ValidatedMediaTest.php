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

use Blockberg\Core\Media\ValidatedMedia;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ValidatedMediaTest extends TestCase
{
    public function testKeepsItsValues(): void
    {
        $media = new ValidatedMedia('/tmp/php8fK3a', 'image/png', 2048, 'photo.png', 640, 480);

        self::assertSame('/tmp/php8fK3a', $media->path);
        self::assertSame('image/png', $media->mime);
        self::assertSame(2048, $media->size);
        self::assertSame('photo.png', $media->clientFilename);
        self::assertSame(640, $media->width);
        self::assertSame(480, $media->height);
    }

    public function testDimensionsDefaultToNull(): void
    {
        $media = new ValidatedMedia('/tmp/php8fK3a', 'application/pdf', 10, 'a.pdf');

        self::assertNull($media->width);
        self::assertNull($media->height);
    }

    public function testIsAnImageWithBothDimensions(): void
    {
        self::assertTrue((new ValidatedMedia('/tmp/a', 'image/png', 10, 'a.png', 1, 1))->isImage());
    }

    public function testIsNotAnImageWithoutDimensions(): void
    {
        self::assertFalse((new ValidatedMedia('/tmp/a', 'application/pdf', 10, 'a.pdf'))->isImage());
    }

    public function testIsNotAnImageWithOnlyOneDimension(): void
    {
        self::assertFalse((new ValidatedMedia('/tmp/a', 'image/png', 10, 'a.png', 5, null))->isImage());
        self::assertFalse((new ValidatedMedia('/tmp/a', 'image/png', 10, 'a.png', null, 5))->isImage());
    }

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function extensions(): iterable
    {
        yield 'jpeg' => ['image/jpeg', 'photo.jpeg', 'jpg'];
        yield 'png named as jpg' => ['image/png', 'photo.jpg', 'png'];
        yield 'svg' => ['image/svg+xml', 'logo', 'svg'];
        yield 'pdf' => ['application/pdf', 'report.pdf', 'pdf'];
        yield 'pdf named as php' => ['application/pdf', 'x.php', 'pdf'];
        yield 'bmp named as phtml' => ['image/bmp', 'x.phtml', 'bmp'];
        yield 'bmp by its other type' => ['image/x-ms-bmp', 'x.php5', 'bmp'];
        yield 'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'a', 'docx'];
        yield 'mp4' => ['video/mp4', 'clip.php', 'mp4'];
        yield 'unknown type named as php' => ['application/x-httpd-php', 'x.php', 'bin'];
        yield 'unknown type with a known client extension' => ['application/octet-stream', 'photo.png', 'bin'];
        yield 'empty type' => ['', 'x.php', 'bin'];
        yield 'type in another case is unknown' => ['IMAGE/PNG', 'x.png', 'bin'];
    }

    #[DataProvider('extensions')]
    public function testExtensionComesFromTheMimeTypeOnly(string $mime, string $clientFilename, string $expected): void
    {
        self::assertSame($expected, (new ValidatedMedia('/tmp/a', $mime, 10, $clientFilename))->extension());
    }
}
