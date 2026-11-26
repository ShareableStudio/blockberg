<?php

declare(strict_types=1);

namespace Blockberg\Symfony\Tests\Fixtures;

use Blockberg\Core\Exception\MediaStorageException;
use Blockberg\Core\Media\MediaItem;
use Blockberg\Core\Media\MediaStorageInterface;
use Blockberg\Core\Media\ValidatedMedia;

final class FailingStorage implements MediaStorageInterface
{
    public function store(ValidatedMedia $media): MediaItem
    {
        throw new MediaStorageException('Disk is on fire.');
    }
}
