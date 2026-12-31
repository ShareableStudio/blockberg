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

use Blockberg\Core\Exception\MediaStorageException;
use Blockberg\Core\Media\MediaItem;
use Blockberg\Core\Media\MediaStorageInterface;
use Blockberg\Core\Media\ValidatedMedia;
use PHPUnit\Framework\TestCase;

final class MediaStorageContractTest extends TestCase
{
    public function testStoreReturnsTheMediaItemBuiltFromTheValidatedFile(): void
    {
        $storage = new class () implements MediaStorageInterface {
            /** @var list<ValidatedMedia> */
            public array $stored = [];

            public function store(ValidatedMedia $media): MediaItem
            {
                $this->stored[] = $media;

                return new MediaItem(
                    (string) count($this->stored),
                    'https://example.com/uploads/' . $media->clientFilename,
                    $media->mime,
                    '',
                    $media->width,
                    $media->height,
                );
            }
        };
        $media = new ValidatedMedia('/tmp/php8fK3a', 'image/jpeg', 2048, 'photo.jpg', 640, 480);

        $item = $storage->store($media);

        self::assertSame([$media], $storage->stored);
        self::assertSame('1', $item->id);
        self::assertSame('https://example.com/uploads/photo.jpg', $item->url);
        self::assertSame('image/jpeg', $item->mime);
        self::assertSame(640, $item->width);
        self::assertSame(480, $item->height);
    }

    public function testStorageFailureIsARuntimeExceptionThatPropagates(): void
    {
        $storage = new class () implements MediaStorageInterface {
            public function store(ValidatedMedia $media): MediaItem
            {
                throw new MediaStorageException('The disk is full.');
            }
        };
        $media = new ValidatedMedia('/tmp/php8fK3a', 'image/jpeg', 2048, 'photo.jpg', 640, 480);

        try {
            $storage->store($media);
            self::fail('Expected a MediaStorageException.');
        } catch (MediaStorageException $e) {
            self::assertInstanceOf(\RuntimeException::class, $e);
            self::assertSame('The disk is full.', $e->getMessage());
        }
    }
}
