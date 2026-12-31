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

namespace Blockberg\Yii3\Tests\Support;

use Psr\Container\ContainerInterface;
use PHPUnit\Framework\TestCase as PhpUnitTestCase;
use Yiisoft\Assets\AssetManager;

/**
 * Base class of the adapter tests: a fresh temporary directory per test (`@public`, `@assets`), removed afterwards.
 */
abstract class TestCase extends PhpUnitTestCase
{
    protected string $directory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = sys_get_temp_dir() . '/blockberg-yii3-' . bin2hex(random_bytes(6));
        mkdir($this->directory . '/public', 0777, true);
    }

    protected function tearDown(): void
    {
        self::removeDirectory($this->directory);

        parent::tearDown();
    }

    /**
     * @param array<string, mixed> $blockberg overrides of the `blockberg/yii3` params
     * @param array<string, mixed> $definitions extra container definitions
     */
    protected function container(array $blockberg = [], array $definitions = []): ContainerInterface
    {
        return TestApp::container($this->directory, $blockberg, $definitions);
    }

    /**
     * @return list<string> the file names of the registered scripts
     */
    protected static function jsFiles(ContainerInterface $container): array
    {
        return array_map('basename', array_keys($container->get(AssetManager::class)->getJsFiles()));
    }

    /**
     * @return list<string> the file names of the registered stylesheets
     */
    protected static function cssFiles(ContainerInterface $container): array
    {
        return array_map('basename', array_keys($container->get(AssetManager::class)->getCssFiles()));
    }

    private static function removeDirectory(string $directory): void
    {
        if (!is_dir($directory)) {
            return;
        }

        foreach (new \FilesystemIterator($directory) as $entry) {
            if ($entry->isDir() && !$entry->isLink()) {
                self::removeDirectory($entry->getPathname());
            } else {
                @unlink($entry->getPathname());
            }
        }
        @chmod($directory, 0777);
        @rmdir($directory);
    }
}
