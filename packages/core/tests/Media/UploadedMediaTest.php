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
use Blockberg\Core\Media\UploadedMedia;
use PHPUnit\Framework\TestCase;

final class UploadedMediaTest extends TestCase
{
    public function testKeepsItsFourValues(): void
    {
        $upload = new UploadedMedia('/tmp/php8fK3a', 'photo.jpg', 'image/jpeg', 2048);

        self::assertSame('/tmp/php8fK3a', $upload->path);
        self::assertSame('photo.jpg', $upload->clientFilename);
        self::assertSame('image/jpeg', $upload->clientMimeType);
        self::assertSame(2048, $upload->size);
    }

    public function testRejectsAnEmptyPath(): void
    {
        $this->expectException(InvalidMediaException::class);
        $this->expectExceptionMessage('path');

        new UploadedMedia('', 'photo.jpg', 'image/jpeg', 10);
    }

    public function testRejectsANegativeSize(): void
    {
        $this->expectException(InvalidMediaException::class);
        $this->expectExceptionMessage('-1');

        new UploadedMedia('/tmp/php8fK3a', 'photo.jpg', 'image/jpeg', -1);
    }

    public function testInvalidMediaExceptionIsAnInvalidArgumentException(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new UploadedMedia('', 'photo.jpg', 'image/jpeg', 10);
    }

    public function testAllowsAnEmptyFile(): void
    {
        $upload = new UploadedMedia('/tmp/php8fK3a', 'empty.txt', 'text/plain', 0);

        self::assertSame(0, $upload->size);
    }

    public function testStoresClientValuesAsGiven(): void
    {
        $filename = "r\u{00E9}sum\u{00E9} \u{2013} \u{65E5}\u{672C}\u{8A9E}.pdf";

        $upload = new UploadedMedia('/tmp/php8fK3a', $filename, '', 5);

        self::assertSame($filename, $upload->clientFilename);
        self::assertSame('', $upload->clientMimeType);
    }
}
