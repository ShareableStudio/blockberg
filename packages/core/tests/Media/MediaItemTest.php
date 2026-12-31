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
use Blockberg\Core\Media\MediaItem;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MediaItemTest extends TestCase
{
    public function testKeepsAllValues(): void
    {
        $item = new MediaItem('123', 'https://example.com/a.jpg', 'image/jpeg', 'A cat', 1200, 800);

        self::assertSame('123', $item->id);
        self::assertSame('https://example.com/a.jpg', $item->url);
        self::assertSame('image/jpeg', $item->mime);
        self::assertSame('A cat', $item->alt);
        self::assertSame(1200, $item->width);
        self::assertSame(800, $item->height);
    }

    public function testAltDefaultsToEmptyAndDimensionsToNull(): void
    {
        $item = new MediaItem('1', 'https://example.com/a.pdf', 'application/pdf');

        self::assertSame('', $item->alt);
        self::assertNull($item->width);
        self::assertNull($item->height);
    }

    /**
     * @return iterable<string, array{array{id: string, url: string, mime: string}, string}>
     */
    public static function missingRequiredFieldProvider(): iterable
    {
        yield 'empty id' => [['id' => '', 'url' => 'https://example.com/a.jpg', 'mime' => 'image/jpeg'], 'id'];
        yield 'empty url' => [['id' => '1', 'url' => '', 'mime' => 'image/jpeg'], 'URL'];
        yield 'empty mime' => [['id' => '1', 'url' => 'https://example.com/a.jpg', 'mime' => ''], 'MIME'];
    }

    /**
     * @param array{id: string, url: string, mime: string} $values
     */
    #[DataProvider('missingRequiredFieldProvider')]
    public function testRejectsAnEmptyRequiredField(array $values, string $fieldName): void
    {
        $this->expectException(InvalidMediaException::class);
        $this->expectExceptionMessage($fieldName);

        new MediaItem($values['id'], $values['url'], $values['mime']);
    }

    /**
     * @return iterable<string, array{string, int}>
     */
    public static function nonPositiveDimensionProvider(): iterable
    {
        foreach (['width', 'height'] as $dimension) {
            yield $dimension . ' zero' => [$dimension, 0];
            yield $dimension . ' negative' => [$dimension, -5];
        }
    }

    #[DataProvider('nonPositiveDimensionProvider')]
    public function testRejectsANonPositiveDimension(string $dimension, int $value): void
    {
        $this->expectException(InvalidMediaException::class);
        $this->expectExceptionMessage($dimension);

        new MediaItem('1', 'https://example.com/a.jpg', 'image/jpeg', '', ...[$dimension => $value]);
    }

    public function testAcceptsPositiveDimensions(): void
    {
        $item = new MediaItem('1', 'https://example.com/a.jpg', 'image/jpeg', '', 1, 1);

        self::assertSame(1, $item->width);
        self::assertSame(1, $item->height);
    }

    public function testAcceptsEachDimensionWithoutTheOther(): void
    {
        $widthOnly = new MediaItem('1', 'https://example.com/a.jpg', 'image/jpeg', '', 640, null);
        $heightOnly = new MediaItem('1', 'https://example.com/a.jpg', 'image/jpeg', '', null, 480);

        self::assertSame(640, $widthOnly->width);
        self::assertNull($widthOnly->height);
        self::assertNull($heightOnly->width);
        self::assertSame(480, $heightOnly->height);
    }

    public function testImplementsJsonSerializable(): void
    {
        self::assertInstanceOf(
            \JsonSerializable::class,
            new MediaItem('1', 'https://example.com/a.jpg', 'image/jpeg'),
        );
    }

    public function testToArrayIsTheUploadResponseContractInOrder(): void
    {
        $item = new MediaItem('123', 'https://example.com/a.jpg', 'image/jpeg', '', 1200, 800);

        $array = $item->toArray();

        self::assertSame(['id', 'url', 'alt', 'width', 'height', 'mime'], array_keys($array));
        self::assertSame(
            [
                'id' => '123',
                'url' => 'https://example.com/a.jpg',
                'alt' => '',
                'width' => 1200,
                'height' => 800,
                'mime' => 'image/jpeg',
            ],
            $array,
        );
    }

    public function testJsonEncodesTheUploadResponseContract(): void
    {
        $item = new MediaItem('123', 'https://example.com/a.jpg', 'image/jpeg', '', 1200, 800);

        $json = json_encode($item, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);

        self::assertSame(
            '{"id":"123","url":"https://example.com/a.jpg","alt":"","width":1200,"height":800,"mime":"image/jpeg"}',
            $json,
        );
        self::assertSame($item->toArray(), json_decode($json, true, 512, JSON_THROW_ON_ERROR));
    }

    public function testDimensionsEncodeAsNullForAPdf(): void
    {
        $item = new MediaItem('9', 'https://example.com/doc.pdf', 'application/pdf');

        $json = json_encode($item, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);

        self::assertSame(
            '{"id":"9","url":"https://example.com/doc.pdf","alt":"","width":null,"height":null,"mime":"application/pdf"}',
            $json,
        );
        self::assertSame(
            [
                'id' => '9',
                'url' => 'https://example.com/doc.pdf',
                'alt' => '',
                'width' => null,
                'height' => null,
                'mime' => 'application/pdf',
            ],
            json_decode($json, true, 512, JSON_THROW_ON_ERROR),
        );
    }

    public function testJsonSerializeEqualsToArray(): void
    {
        $item = new MediaItem('123', 'https://example.com/a.jpg', 'image/jpeg', 'A cat', 10, 20);

        self::assertSame($item->toArray(), $item->jsonSerialize());
    }
}
