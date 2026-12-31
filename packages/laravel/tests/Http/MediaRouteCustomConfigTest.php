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

namespace Blockberg\Laravel\Tests\Http;

use Blockberg\Laravel\Tests\TestCase;
use Illuminate\Support\Facades\Route;

final class MediaRouteCustomConfigTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        $app['config']->set('blockberg.route.prefix', 'cms');
        $app['config']->set('blockberg.route.middleware', ['web']);
    }

    public function testUsesTheConfiguredPrefixAndMiddleware(): void
    {
        $route = Route::getRoutes()->getByName('blockberg.media');

        $this->assertNotNull($route);
        $this->assertSame('cms/media', $route->uri());
        $this->assertSame(['web'], $route->gatherMiddleware());
    }
}
