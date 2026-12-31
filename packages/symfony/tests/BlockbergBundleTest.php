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

namespace Blockberg\Symfony\Tests;

use Blockberg\Core\Media\MediaLimits;
use Blockberg\Core\Media\MediaStorageInterface;
use Blockberg\Core\Media\MediaValidator;
use Blockberg\Symfony\Storage\SymfonyMediaStorage;
use Blockberg\Symfony\Tests\Fixtures\FailingStorage;
use Blockberg\Symfony\Tests\Support\BootsTestKernel;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;

final class BlockbergBundleTest extends KernelTestCase
{
    use BootsTestKernel;

    public function testDefaultsMatchTheDocumentedConfiguration(): void
    {
        static::bootKernel();
        $container = static::getContainer();

        self::assertSame(
            $container->getParameter('kernel.project_dir') . '/public/uploads/blockberg',
            $container->getParameter('blockberg.media.directory'),
        );
        self::assertSame('/uploads/blockberg', $container->getParameter('blockberg.media.url_prefix'));
        self::assertSame('IS_AUTHENTICATED', $container->getParameter('blockberg.media.access'));
        self::assertSame(MediaLimits::DEFAULT_MAX_SIZE, $container->getParameter('blockberg.media.max_upload_size'));
        self::assertSame(MediaLimits::DEFAULT_MIME_TYPES, $container->getParameter('blockberg.media.allowed_mime_types'));
        self::assertSame(MediaLimits::DEFAULT_MAX_DIMENSION, $container->getParameter('blockberg.media.max_width'));
        self::assertSame(MediaLimits::DEFAULT_MAX_DIMENSION, $container->getParameter('blockberg.media.max_height'));
        self::assertSame([], $container->getParameter('blockberg.editor'));
    }

    public function testCustomValuesReachTheParameters(): void
    {
        static::bootKernel(['blockberg' => [
            'media' => [
                'directory' => '/srv/uploads',
                'url_prefix' => '/media/',
                'access' => 'ROLE_EDITOR',
                'max_upload_size' => 2048,
                'allowed_mime_types' => ['image/png'],
                'max_width' => 800,
                'max_height' => 600,
            ],
            'editor' => ['blocks' => ['core/paragraph']],
        ]]);
        $container = static::getContainer();

        self::assertSame('/srv/uploads', $container->getParameter('blockberg.media.directory'));
        self::assertSame('/media/', $container->getParameter('blockberg.media.url_prefix'));
        self::assertSame('ROLE_EDITOR', $container->getParameter('blockberg.media.access'));
        self::assertSame(2048, $container->getParameter('blockberg.media.max_upload_size'));
        self::assertSame(['image/png'], $container->getParameter('blockberg.media.allowed_mime_types'));
        self::assertSame(800, $container->getParameter('blockberg.media.max_width'));
        self::assertSame(600, $container->getParameter('blockberg.media.max_height'));
        self::assertSame(['blocks' => ['core/paragraph']], $container->getParameter('blockberg.editor'));
    }

    public function testNullDimensionLimitsMeanNoLimit(): void
    {
        static::bootKernel(['blockberg' => ['media' => ['max_width' => null, 'max_height' => null]]]);
        $container = static::getContainer();

        self::assertNull($container->getParameter('blockberg.media.max_width'));
        self::assertNull($container->getParameter('blockberg.media.max_height'));
        $validator = $container->get(MediaValidator::class);
        self::assertInstanceOf(MediaValidator::class, $validator);
        self::assertNull($validator->limits()->maxWidth);
        self::assertNull($validator->limits()->maxHeight);
    }

    public function testAccessCanBeSwitchedOff(): void
    {
        static::bootKernel(['blockberg' => ['media' => ['access' => null]]]);

        self::assertNull(static::getContainer()->getParameter('blockberg.media.access'));
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function invalidConfigurationProvider(): iterable
    {
        yield 'no allowed mime types' => [['media' => ['allowed_mime_types' => []]]];
        yield 'zero max upload size' => [['media' => ['max_upload_size' => 0]]];
        yield 'zero max width' => [['media' => ['max_width' => 0]]];
        yield 'zero max height' => [['media' => ['max_height' => 0]]];
        yield 'negative max width' => [['media' => ['max_width' => -1]]];
        yield 'negative max height' => [['media' => ['max_height' => -1]]];
        yield 'string max width' => [['media' => ['max_width' => '10']]];
        yield 'string max height' => [['media' => ['max_height' => '10']]];
        yield 'float max width' => [['media' => ['max_width' => 1.5]]];
        yield 'float max height' => [['media' => ['max_height' => 1.5]]];
        yield 'editor true' => [['editor' => true]];
        yield 'editor string' => [['editor' => 'dark']];
        yield 'empty directory' => [['media' => ['directory' => '']]];
        yield 'empty url prefix' => [['media' => ['url_prefix' => '']]];
    }

    /**
     * @param array<string, mixed> $config
     */
    #[DataProvider('invalidConfigurationProvider')]
    public function testRejectsInvalidConfiguration(array $config): void
    {
        $this->expectException(InvalidConfigurationException::class);

        static::bootKernel(['blockberg' => $config]);
    }

    public function testRegistersTheFormThemeInTwig(): void
    {
        static::bootKernel();

        self::assertContains(
            '@Blockberg/form/blockberg_theme.html.twig',
            static::getContainer()->getParameter('twig.form.resources'),
        );
    }

    public function testResolvesTheMediaServicesToTheBundlesServices(): void
    {
        static::bootKernel(['blockberg' => ['media' => ['max_upload_size' => 4096]]]);
        $container = static::getContainer();

        self::assertInstanceOf(SymfonyMediaStorage::class, $container->get(MediaStorageInterface::class));
        $validator = $container->get(MediaValidator::class);
        self::assertInstanceOf(MediaValidator::class, $validator);
        self::assertSame(4096, $validator->limits()->maxSize);
    }

    public function testAnAppCanReplaceTheStorage(): void
    {
        static::bootKernel([
            'services' => ['app.storage' => FailingStorage::class],
            'aliases' => [MediaStorageInterface::class => 'app.storage'],
        ]);

        self::assertInstanceOf(FailingStorage::class, static::getContainer()->get(MediaStorageInterface::class));
    }
}
