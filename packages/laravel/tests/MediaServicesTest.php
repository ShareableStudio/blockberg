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

namespace Blockberg\Laravel\Tests;

use Blockberg\Core\Media\MediaStorageInterface;
use Blockberg\Core\Media\MediaValidator;
use Blockberg\Laravel\Storage\LaravelMediaStorage;

final class MediaServicesTest extends TestCase
{
    public function testValidatorIsASingletonWithTheDefaultLimits(): void
    {
        $validator = $this->app->make(MediaValidator::class);
        $limits = $validator->limits();

        $this->assertSame($validator, $this->app->make(MediaValidator::class));
        $this->assertSame(['image/jpeg', 'image/png', 'image/gif', 'image/webp'], $limits->allowedMimeTypes);
        $this->assertSame(10 * 1024 * 1024, $limits->maxSize);
        $this->assertSame(10000, $limits->maxWidth);
        $this->assertSame(10000, $limits->maxHeight);
    }

    public function testValidatorLimitsFollowConfig(): void
    {
        config([
            'blockberg.allowed_mime_types' => ['image/png'],
            'blockberg.max_upload_size' => '2048',
            'blockberg.max_width' => 640,
            'blockberg.max_height' => 480,
        ]);

        $limits = $this->app->make(MediaValidator::class)->limits();

        $this->assertSame(['image/png'], $limits->allowedMimeTypes);
        $this->assertSame(2048, $limits->maxSize);
        $this->assertSame(640, $limits->maxWidth);
        $this->assertSame(480, $limits->maxHeight);
    }

    public function testValidatorLimitsAcceptNullDimensions(): void
    {
        config(['blockberg.max_width' => null, 'blockberg.max_height' => null]);

        $limits = $this->app->make(MediaValidator::class)->limits();

        $this->assertNull($limits->maxWidth);
        $this->assertNull($limits->maxHeight);
    }

    public function testStorageResolvesToTheLaravelStorage(): void
    {
        $this->assertInstanceOf(LaravelMediaStorage::class, $this->app->make(MediaStorageInterface::class));
    }
}
