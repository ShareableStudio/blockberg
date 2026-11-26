<?php

declare(strict_types=1);

namespace Blockberg\Yii3\Tests\Config;

use Blockberg\Yii3\Action\MediaUploadAction;
use Blockberg\Yii3\Tests\Support\TestCase;
use Yiisoft\Csrf\CsrfTokenMiddleware;
use Yiisoft\Router\RouteCollectionInterface;
use Yiisoft\Router\UrlGeneratorInterface;

final class RoutesTest extends TestCase
{
    public function testRegistersThePostMediaRouteUnderTheDefaultPrefix(): void
    {
        $route = $this->container()->get(RouteCollectionInterface::class)->getRoute('blockberg/media');

        self::assertSame('/blockberg/media', $route->getData('pattern'));
        self::assertSame(['POST'], $route->getData('methods'));
    }

    public function testRunsTheConfiguredMiddlewaresBeforeTheUploadAction(): void
    {
        $route = $this->container()->get(RouteCollectionInterface::class)->getRoute('blockberg/media');

        self::assertSame([CsrfTokenMiddleware::class, MediaUploadAction::class], $route->getData('enabledMiddlewares'));
    }

    public function testUsesACustomPrefixAndMiddlewares(): void
    {
        $container = $this->container(['route' => ['prefix' => '/admin/editor', 'middlewares' => ['App\Auth', 'App\Audit']]]);

        $route = $container->get(RouteCollectionInterface::class)->getRoute('blockberg/media');

        self::assertSame('/admin/editor/media', $route->getData('pattern'));
        self::assertSame(['App\Auth', 'App\Audit', MediaUploadAction::class], $route->getData('enabledMiddlewares'));
        self::assertSame('/admin/editor/media', $container->get(UrlGeneratorInterface::class)->generate('blockberg/media'));
    }
}
