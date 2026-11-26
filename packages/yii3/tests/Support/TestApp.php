<?php

declare(strict_types=1);

namespace Blockberg\Yii3\Tests\Support;

use HttpSoft\Message\ResponseFactory;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Yiisoft\Aliases\Aliases;
use Yiisoft\Assets\AssetLoader;
use Yiisoft\Assets\AssetLoaderInterface;
use Yiisoft\Assets\AssetManager;
use Yiisoft\Assets\AssetPublisher;
use Yiisoft\Assets\AssetPublisherInterface;
use Yiisoft\Csrf\CsrfTokenInterface;
use Yiisoft\Csrf\StubCsrfToken;
use Yiisoft\Definitions\Reference;
use Yiisoft\Di\Container;
use Yiisoft\Di\ContainerConfig;
use Yiisoft\Router\CurrentRoute;
use Yiisoft\Router\FastRoute\UrlGenerator;
use Yiisoft\Router\RouteCollection;
use Yiisoft\Router\RouteCollectionInterface;
use Yiisoft\Router\RouteCollector;
use Yiisoft\Router\UrlGeneratorInterface;
use Yiisoft\Widget\WidgetFactory;

/**
 * A container built from the package's real config files (params.php, di.php, routes.php) plus the pieces a
 * Yii3 application provides around them: aliases, the asset manager, a URL generator, a CSRF token and a PSR-7
 * response factory. The editor build is replaced by tests/Fixtures/dist so tests never depend on the real dist/.
 */
final class TestApp
{
    public const CSRF_TOKEN = 'test-csrf-token';

    private const CONFIG = __DIR__ . '/../../config';

    /**
     * @param string $directory a writable directory that becomes `@public` (uploads) and `@assets` (published assets)
     * @param array<string, mixed> $blockberg overrides of the `blockberg/yii3` params, merged over the defaults
     * @param array<string, mixed> $definitions extra container definitions, replacing the ones set here
     */
    public static function container(
        string $directory,
        array $blockberg = [],
        array $definitions = [],
    ): ContainerInterface {
        $params = self::params($blockberg);

        $definitions += self::packageDefinitions($params) + [
            Aliases::class => ['__construct()' => [[
                '@public' => $directory . '/public',
                '@baseUrl' => 'https://example.test',
                '@assets' => $directory . '/public/assets',
                '@assetsUrl' => '/assets',
            ]]],
            AssetLoaderInterface::class => ['class' => AssetLoader::class],
            AssetPublisherInterface::class => ['class' => AssetPublisher::class],
            AssetManager::class => [
                '__construct()' => [
                    'customizedBundles' => [
                        \Blockberg\Yii3\Asset\BlockbergAsset::class => ['sourcePath' => __DIR__ . '/../Fixtures/dist'],
                        \Blockberg\Yii3\Asset\BlockbergContentAsset::class => ['sourcePath' => __DIR__ . '/../Fixtures/dist'],
                    ],
                ],
                'withPublisher()' => [Reference::to(AssetPublisherInterface::class)],
            ],
            RouteCollectionInterface::class => static fn (): RouteCollection => new RouteCollection(
                (new RouteCollector())->addRoute(...self::routes($params)),
            ),
            UrlGeneratorInterface::class => UrlGenerator::class,
            CurrentRoute::class => CurrentRoute::class,
            CsrfTokenInterface::class => new StubCsrfToken(self::CSRF_TOKEN),
            ResponseFactoryInterface::class => ResponseFactory::class,
        ];

        $container = new Container(ContainerConfig::create()->withDefinitions($definitions));
        WidgetFactory::initialize($container);

        return $container;
    }

    /**
     * The `params.php` of the package with overrides applied. This is the test helper's own override: maps merge,
     * lists and scalars are replaced (real yiisoft/config merges app params recursively and adds list items).
     *
     * @param array<string, mixed> $blockberg
     *
     * @return array<string, mixed>
     */
    public static function params(array $blockberg = []): array
    {
        $params = require self::CONFIG . '/params.php';
        $params['blockberg/yii3'] = self::merge($params['blockberg/yii3'], $blockberg);

        return $params;
    }

    /**
     * The definitions of the package's `di.php` for the given params.
     *
     * @param array<string, mixed> $params
     *
     * @return array<string, mixed>
     */
    public static function packageDefinitions(array $params): array
    {
        return self::load('di.php', $params);
    }

    /**
     * The groups of the package's `routes.php` for the given params.
     *
     * @param array<string, mixed> $params
     *
     * @return list<\Yiisoft\Router\Group>
     */
    public static function routes(array $params): array
    {
        return self::load('routes.php', $params);
    }

    /**
     * @param array<string, mixed> $params
     *
     * @return array<mixed>
     */
    private static function load(string $file, array $params): array
    {
        // The config files read $params from their scope, as the config plugin provides it.
        return require self::CONFIG . '/' . $file;
    }

    /**
     * @param array<mixed> $base
     * @param array<mixed> $override
     *
     * @return array<mixed>
     */
    private static function merge(array $base, array $override): array
    {
        foreach ($override as $key => $value) {
            $isMap = is_array($value) && !array_is_list($value);
            $baseValue = $base[$key] ?? null;
            $base[$key] = $isMap && is_array($baseValue) && !array_is_list($baseValue)
                ? self::merge($baseValue, $value)
                : $value;
        }

        return $base;
    }
}
