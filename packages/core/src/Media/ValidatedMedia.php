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

namespace Blockberg\Core\Media;

/**
 * An upload that passed MediaValidator, with the facts read from the file itself: its real MIME type, size and,
 * for images, dimensions. This is what MediaStorageInterface::store() receives, so storage can trust every value
 * except `clientFilename` (still the browser's; never use it as a path without cleaning it).
 */
final class ValidatedMedia
{
    public function __construct(
        public readonly string $path,
        public readonly string $mime,
        public readonly int $size,
        public readonly string $clientFilename,
        public readonly ?int $width = null,
        public readonly ?int $height = null,
    ) {
    }

    public function isImage(): bool
    {
        return $this->width !== null && $this->height !== null;
    }
}
