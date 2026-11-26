<?php

declare(strict_types=1);

use Blockberg\Core\Media\MediaLimits;
use Yiisoft\Csrf\CsrfTokenMiddleware;

// Blockberg for Yii3. Override any key in the app's params: ['blockberg/yii3' => ['media' => [...]]].

return [
    'blockberg/yii3' => [
        // The media upload endpoint: POST {prefix}/media, route name "blockberg/media". The middlewares run before
        // the upload: CSRF by default (the editor sends the X-CSRF-Token header). Add the app's authentication
        // middleware here so only logged-in users can upload.
        'route' => [
            'prefix' => '/blockberg',
            'middlewares' => [CsrfTokenMiddleware::class],
        ],

        // Where uploads are stored (a local directory) and the URL it is served at. Aliases are resolved.
        'media' => [
            'directory' => '@public/uploads/blockberg',
            'url' => '@baseUrl/uploads/blockberg',
            'maxUploadSize' => MediaLimits::DEFAULT_MAX_SIZE,
            'allowedMimeTypes' => MediaLimits::DEFAULT_MIME_TYPES,
            'maxWidth' => MediaLimits::DEFAULT_MAX_DIMENSION,
            'maxHeight' => MediaLimits::DEFAULT_MAX_DIMENSION,
        ],

        // Optional container id of a Blockberg\Core\Renderer\SanitizerInterface, applied by BlockbergContent.
        // See docs/output-safety.md.
        'sanitizer' => null,

        // Default options for Blockberg.init() in every BlockbergInput, e.g. ['locale' => 'de', 'blocks' => [...]].
        'editor' => [],
    ],
];
