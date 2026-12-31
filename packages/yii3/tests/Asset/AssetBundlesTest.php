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

namespace Blockberg\Yii3\Tests\Asset;

use Blockberg\Yii3\Asset\BlockbergAsset;
use Blockberg\Yii3\Asset\BlockbergContentAsset;
use Blockberg\Yii3\Tests\Support\TestCase;
use Yiisoft\Assets\AssetManager;

final class AssetBundlesTest extends TestCase
{
    public function testTheEditorBundleListsTheEditorScriptAndStylesheet(): void
    {
        $bundle = new BlockbergAsset();

        self::assertSame(['blockberg.min.js'], $bundle->js);
        self::assertSame(['blockberg.css'], $bundle->css);
    }

    public function testTheContentBundleListsOnlyTheFrontendStylesheet(): void
    {
        $bundle = new BlockbergContentAsset();

        self::assertSame(['frontend.css'], $bundle->css);
        self::assertSame([], $bundle->js);
    }

    public function testBothBundlesPublishFromTheSameDirectoryToTheAssetsAlias(): void
    {
        $editor = new BlockbergAsset();
        $content = new BlockbergContentAsset();

        self::assertSame($editor->sourcePath, $content->sourcePath);
        self::assertSame('@assets', $editor->basePath);
        self::assertSame('@assetsUrl', $editor->baseUrl);
        self::assertSame('@assets', $content->basePath);
        self::assertSame('@assetsUrl', $content->baseUrl);
        self::assertStringEndsWith('/dist', str_replace('\\', '/', (string) $editor->sourcePath));
    }

    public function testRegisteringTheEditorBundlePublishesItsFiles(): void
    {
        $container = $this->container();

        $container->get(AssetManager::class)->register(BlockbergAsset::class);

        [$js] = array_keys($container->get(AssetManager::class)->getJsFiles());
        [$css] = array_keys($container->get(AssetManager::class)->getCssFiles());
        self::assertStringStartsWith('/assets/', $js);
        self::assertStringEndsWith('/blockberg.min.js', $js);
        self::assertStringEndsWith('/blockberg.css', $css);
        self::assertFileExists($this->directory . '/public' . $js);
        self::assertFileExists($this->directory . '/public' . $css);
    }

    public function testRegisteringTheContentBundlePublishesTheFrontendStylesheet(): void
    {
        $container = $this->container();

        $container->get(AssetManager::class)->register(BlockbergContentAsset::class);

        [$css] = array_keys($container->get(AssetManager::class)->getCssFiles());
        self::assertStringEndsWith('/frontend.css', $css);
        self::assertFileExists($this->directory . '/public' . $css);
    }

    public function testBothBundlesShareOnePublishedDirectory(): void
    {
        $container = $this->container();
        $manager = $container->get(AssetManager::class);

        $manager->register(BlockbergAsset::class);
        $manager->register(BlockbergContentAsset::class);

        $directories = array_unique(array_map(
            'dirname',
            [...array_keys($manager->getJsFiles()), ...array_keys($manager->getCssFiles())],
        ));
        self::assertCount(1, $directories);
    }
}
