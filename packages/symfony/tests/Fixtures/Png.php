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

namespace Blockberg\Symfony\Tests\Fixtures;

/**
 * Builds small, valid grayscale PNG files without GD, which the test image does not ship.
 */
final class Png
{
    public static function bytes(int $width = 2, int $height = 3): string
    {
        $row = "\x00" . str_repeat("\x80", $width);

        return "\x89PNG\r\n\x1a\n"
            . self::chunk('IHDR', pack('NNCCCCC', $width, $height, 8, 0, 0, 0, 0))
            . self::chunk('IDAT', (string) gzcompress(str_repeat($row, $height)))
            . self::chunk('IEND', '');
    }

    /**
     * Writes bytes to a new temporary file and returns its path; the caller removes it.
     */
    public static function tempFile(?string $bytes = null): string
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'bbg');
        file_put_contents($path, $bytes ?? self::bytes());

        return $path;
    }

    private static function chunk(string $type, string $data): string
    {
        return pack('N', strlen($data)) . $type . $data . pack('N', crc32($type . $data));
    }
}
