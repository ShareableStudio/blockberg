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

namespace Blockberg\Yii3\Tests\Config;

use Blockberg\Core\Media\MediaLimits;
use Blockberg\Yii3\Action\DenyUploads;
use Blockberg\Yii3\Tests\Support\TestApp;
use PHPUnit\Framework\TestCase;
use Yiisoft\Csrf\CsrfTokenMiddleware;

final class ParamsTest extends TestCase
{
    public function testDefaults(): void
    {
        $params = TestApp::params()['blockberg/yii3'];

        self::assertSame('/blockberg', $params['route']['prefix']);
        self::assertSame(['csrf' => CsrfTokenMiddleware::class, 'auth' => DenyUploads::class], $params['route']['middlewares']);
        self::assertSame('@public/uploads/blockberg', $params['media']['directory']);
        self::assertSame('@baseUrl/uploads/blockberg', $params['media']['url']);
        self::assertNull($params['sanitizer']);
        self::assertSame([], $params['editor']);
    }

    public function testMediaLimitsDefaultToTheCoreDefaults(): void
    {
        $media = TestApp::params()['blockberg/yii3']['media'];

        self::assertSame(MediaLimits::DEFAULT_MAX_SIZE, $media['maxUploadSize']);
        self::assertSame(array_fill_keys(MediaLimits::DEFAULT_MIME_TYPES, true), $media['allowedMimeTypes']);
        self::assertSame(MediaLimits::DEFAULT_MAX_DIMENSION, $media['maxWidth']);
        self::assertSame(MediaLimits::DEFAULT_MAX_DIMENSION, $media['maxHeight']);
    }
}
