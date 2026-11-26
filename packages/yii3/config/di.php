<?php

declare(strict_types=1);

use Blockberg\Core\Media\MediaLimits;
use Blockberg\Core\Media\MediaStorageInterface;
use Blockberg\Core\Media\MediaValidator;
use Blockberg\Yii3\ContentRenderer;
use Blockberg\Yii3\Settings;
use Blockberg\Yii3\Storage\YiiMediaStorage;
use Yiisoft\Definitions\Reference;

/** @var array $params */

$blockberg = $params['blockberg/yii3'];
$media = $blockberg['media'];

if (!is_array($blockberg['editor'])) {
    throw new InvalidArgumentException(sprintf(
        'Params blockberg/yii3.editor must be an array of Blockberg.init() options, got %s.',
        get_debug_type($blockberg['editor']),
    ));
}

return [
    // Media: the core validator with the configured limits, and the local storage. Apps replace the storage by
    // defining MediaStorageInterface in their own config.
    MediaLimits::class => [
        '__construct()' => [
            'allowedMimeTypes' => array_values($media['allowedMimeTypes']),
            'maxSize' => (int) $media['maxUploadSize'],
            'maxWidth' => $media['maxWidth'] === null ? null : (int) $media['maxWidth'],
            'maxHeight' => $media['maxHeight'] === null ? null : (int) $media['maxHeight'],
        ],
    ],
    MediaValidator::class => [
        '__construct()' => ['limits' => Reference::to(MediaLimits::class)],
    ],
    MediaStorageInterface::class => [
        'class' => YiiMediaStorage::class,
        '__construct()' => [
            'directory' => $media['directory'],
            'url' => $media['url'],
        ],
    ],

    // Widgets: the settings BlockbergInput reads its defaults from.
    Settings::class => [
        '__construct()' => [
            'editorDefaults' => $blockberg['editor'],
            'limits' => Reference::to(MediaLimits::class),
        ],
    ],

    // Rendering: core's renderer with the configured sanitizer.
    ContentRenderer::class => [
        '__construct()' => [
            'sanitizer' => $blockberg['sanitizer'] === null ? null : Reference::to($blockberg['sanitizer']),
        ],
    ],
];
