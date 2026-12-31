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

// Overrides of the adapter's config (packages/laravel/config/blockberg.php) for this demo.
return [
    // This local demo has no login, so uploads are open too. A real app keeps "auth" (the default) here.
    'route' => [
        'prefix' => 'blockberg',
        'middleware' => ['web'],
    ],

    // A block of this app: links to the newest posts.
    'floes' => [App\Floes\NewestPosts::class],
];
