<?php

declare(strict_types=1);

namespace Blockberg\Laravel\Tests\Http;

use Blockberg\Laravel\Tests\TestCase;
use Illuminate\Support\Facades\Route;

final class MediaRouteTest extends TestCase
{
    public function testRegistersThePostRouteWithTheDefaultPrefixAndMiddleware(): void
    {
        $route = Route::getRoutes()->getByName('blockberg.media');

        $this->assertNotNull($route);
        $this->assertSame('blockberg/media', $route->uri());
        $this->assertSame(['POST'], $route->methods());
        $this->assertSame(['web', 'auth'], $route->gatherMiddleware());
    }
}
