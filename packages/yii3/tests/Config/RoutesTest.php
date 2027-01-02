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

use Blockberg\Yii3\Action\DenyUploads;
use Blockberg\Yii3\Action\MediaUploadAction;
use Blockberg\Yii3\Tests\Support\TestApp;
use Blockberg\Yii3\Tests\Support\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Yiisoft\Csrf\CsrfTokenMiddleware;
use Yiisoft\Di\BuildingException;
use Yiisoft\Router\Route;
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

        self::assertSame([CsrfTokenMiddleware::class, DenyUploads::class, MediaUploadAction::class], $route->getData('enabledMiddlewares'));
    }

    public function testUsesACustomPrefix(): void
    {
        $container = $this->container(['route' => ['prefix' => '/admin/editor']]);

        $route = $container->get(RouteCollectionInterface::class)->getRoute('blockberg/media');

        self::assertSame('/admin/editor/media', $route->getData('pattern'));
        self::assertSame('/admin/editor/media', $container->get(UrlGeneratorInterface::class)->generate('blockberg/media'));
    }

    public function testAnAppMiddlewareRunsAfterCsrfAndBeforeTheAction(): void
    {
        $route = $this->routeWith(['auth' => 'App\Auth']);

        self::assertSame([CsrfTokenMiddleware::class, 'App\Auth', MediaUploadAction::class], $route->getData('enabledMiddlewares'));
    }

    public function testSettingCsrfToNullLeavesOnlyTheAppMiddleware(): void
    {
        $route = $this->routeWith(['csrf' => null, 'auth' => 'App\Auth']);

        self::assertSame(['App\Auth', MediaUploadAction::class], $route->getData('enabledMiddlewares'));
    }

    public function testAnAppCanReplaceTheCsrfMiddlewareByItsKey(): void
    {
        $route = $this->routeWith(['csrf' => 'App\Csrf']);

        self::assertSame(['App\Csrf', DenyUploads::class, MediaUploadAction::class], $route->getData('enabledMiddlewares'));
    }

    public function testSwitchingEveryMiddlewareOffLeavesOnlyTheAction(): void
    {
        $route = $this->routeWith(['csrf' => null, 'auth' => null]);

        self::assertSame([MediaUploadAction::class], $route->getData('enabledMiddlewares'));
    }

    public function testAnEmptyMiddlewareMapIsAccepted(): void
    {
        $params = TestApp::params();
        $params['blockberg/yii3']['route']['middlewares'] = [];

        self::assertCount(1, TestApp::routes($params));
    }

    public function testMiddlewaresKeepTheirKeyOrder(): void
    {
        $route = $this->routeWith(['b' => 'App\B', 'a' => 'App\A']);

        self::assertSame(
            [CsrfTokenMiddleware::class, DenyUploads::class, 'App\B', 'App\A', MediaUploadAction::class],
            $route->getData('enabledMiddlewares'),
        );
    }

    #[DataProvider('invalidMiddlewaresProvider')]
    public function testRejectsMiddlewaresThatAreNotAMap(mixed $middlewares): void
    {
        $params = TestApp::params();
        $params['blockberg/yii3']['route']['middlewares'] = $middlewares;

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('blockberg/yii3.route.middlewares must be a map');

        TestApp::routes($params);
    }

    public function testRejectsAnAppMiddlewareListMergedIntoTheDefaultMap(): void
    {
        // The container wraps what a definition closure throws while building the route collection.
        $this->expectException(BuildingException::class);
        $this->expectExceptionMessage('blockberg/yii3.route.middlewares must be a map');

        $this->container(['route' => ['middlewares' => ['App\Auth']]])->get(RouteCollectionInterface::class);
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function invalidMiddlewaresProvider(): iterable
    {
        yield 'list' => [[CsrfTokenMiddleware::class]];
        yield 'string' => ['App\Auth'];
        yield 'null' => [null];
    }

    /**
     * @param array<string, string|null> $middlewares
     */
    private function routeWith(array $middlewares): Route
    {
        return $this->container(['route' => ['middlewares' => $middlewares]])
            ->get(RouteCollectionInterface::class)
            ->getRoute('blockberg/media');
    }
}
