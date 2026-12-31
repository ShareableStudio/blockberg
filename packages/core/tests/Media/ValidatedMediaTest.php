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
}
