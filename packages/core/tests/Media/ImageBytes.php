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

/**
 * Hand-built image files for the media tests. Each has a valid header with the given pixel size, which is all
 * fileinfo and getimagesize() read; the pixel data is only real for 1×1 PNGs and not present for the others.
 */
final class ImageBytes
{
    public static function png(int $width = 1, int $height = 1): string
    {
        $ihdr = pack('NNCCCCC', $width, $height, 8, 2, 0, 0, 0);

        return "\x89PNG\r\n\x1a\n"
            . self::pngChunk('IHDR', $ihdr)
            . self::pngChunk('IDAT', (string) gzcompress("\x00\xff\xff\xff"))
            . self::pngChunk('IEND', '');
    }

    public static function gif(int $width = 1, int $height = 1): string
    {
        return 'GIF89a' . pack('vv', $width, $height) . "\x00\x00\x00" . ';';
    }

    public static function jpeg(int $width = 1, int $height = 1): string
    {
        return "\xff\xd8"
            . "\xff\xe0\x00\x10JFIF\x00\x01\x01\x00\x00\x01\x00\x01\x00\x00"
            . "\xff\xc0\x00\x11\x08" . pack('nn', $height, $width) . "\x03\x01\x22\x00\x02\x11\x01\x03\x11\x01"
            . "\xff\xd9";
    }

    public static function webp(int $width = 1, int $height = 1): string
    {
        $vp8x = "\x00\x00\x00\x00"
            . substr(pack('V', $width - 1), 0, 3)
            . substr(pack('V', $height - 1), 0, 3);
        $body = 'WEBP' . 'VP8X' . pack('V', strlen($vp8x)) . $vp8x;

        return 'RIFF' . pack('V', strlen($body)) . $body;
    }

    private static function pngChunk(string $type, string $data): string
    {
        return pack('N', strlen($data)) . $type . $data . pack('N', crc32($type . $data));
    }
}
