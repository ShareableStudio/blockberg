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

use App\Floes\NewestPosts;
use Blockberg\Core\Media\MediaLimits;

// Overrides of the adapter's config (packages/laravel/config/blockberg.php) for this demo.
return [
    // This local demo has no login, so uploads are open too. A real app keeps "auth" (the default) here.
    'route' => [
        'prefix' => 'blockberg',
        'middleware' => ['web'],
    ],

    // Pictures are the default; the video, audio and file blocks upload too.
    'allowed_mime_types' => [
        ...MediaLimits::DEFAULT_MIME_TYPES,
        'video/mp4', 'video/webm', 'audio/mpeg', 'audio/ogg', 'application/pdf',
    ],

    // A block of this app: links to the newest posts.
    'floes' => [NewestPosts::class],
];
