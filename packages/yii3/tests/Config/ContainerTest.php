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

use Blockberg\Core\Media\MediaLimits;
use Blockberg\Core\Media\MediaStorageInterface;
use Blockberg\Core\Media\MediaValidator;
use Blockberg\Yii3\ContentRenderer;
use Blockberg\Yii3\Settings;
use Blockberg\Yii3\Storage\YiiMediaStorage;
use Blockberg\Yii3\Tests\Fixtures\UppercaseSanitizer;
use Blockberg\Yii3\Tests\Support\TestApp;
use Blockberg\Yii3\Tests\Support\TestCase;

final class ContainerTest extends TestCase
{
    public function testBuildsMediaLimitsFromTheDefaultParams(): void
    {
        $limits = $this->container()->get(MediaLimits::class);

        self::assertSame(MediaLimits::DEFAULT_MAX_SIZE, $limits->maxSize);
        self::assertSame(MediaLimits::DEFAULT_MIME_TYPES, $limits->allowedMimeTypes);
        self::assertSame(MediaLimits::DEFAULT_MAX_DIMENSION, $limits->maxWidth);
        self::assertSame(MediaLimits::DEFAULT_MAX_DIMENSION, $limits->maxHeight);
    }

    public function testBuildsMediaLimitsAndValidatorFromOverriddenParams(): void
    {
        $container = $this->container(['media' => [
            'maxUploadSize' => 2048,
            'allowedMimeTypes' => ['image/avif' => true, 'image/gif' => false],
            'maxWidth' => 640,
            'maxHeight' => 480,
        ]]);

        $limits = $container->get(MediaValidator::class)->limits();

        self::assertSame(2048, $limits->maxSize);
        // A map merges into the defaults: avif is added, gif is switched off.
        self::assertSame(['image/jpeg', 'image/png', 'image/webp', 'image/avif'], $limits->allowedMimeTypes);
        self::assertSame(640, $limits->maxWidth);
        self::assertSame(480, $limits->maxHeight);
    }

    public function testAMimeTypeSwitchedOffIsNotAllowed(): void
    {
        $limits = $this->container(['media' => ['allowedMimeTypes' => ['image/gif' => false]]])->get(MediaLimits::class);

        self::assertSame(['image/jpeg', 'image/png', 'image/webp'], $limits->allowedMimeTypes);
    }

    public function testOnlyTrueEntriesOfTheMimeMapAreAllowed(): void
    {
        $limits = $this->container(['media' => ['allowedMimeTypes' => ['image/avif' => 'yes', 'image/bmp' => true]]])
            ->get(MediaLimits::class);

        self::assertSame(['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/bmp'], $limits->allowedMimeTypes);
    }

    public function testRejectsAMimeTypeListInsteadOfAMap(): void
    {
        $params = TestApp::params();
        $params['blockberg/yii3']['media']['allowedMimeTypes'] = ['image/png'];

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('blockberg/yii3.media.allowedMimeTypes must be a map');

        TestApp::packageDefinitions($params);
    }

    public function testRejectsAnAppMimeTypeListMergedIntoTheDefaultMap(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('blockberg/yii3.media.allowedMimeTypes must be a map');

        $this->container(['media' => ['allowedMimeTypes' => ['image/png']]]);
    }

    public function testNullDimensionsMeanNoLimit(): void
    {
        $limits = $this->container(['media' => ['maxWidth' => null, 'maxHeight' => null]])->get(MediaLimits::class);

        self::assertNull($limits->maxWidth);
        self::assertNull($limits->maxHeight);
    }

    public function testResolvesTheMediaStorageToTheLocalStorage(): void
    {
        self::assertInstanceOf(YiiMediaStorage::class, $this->container()->get(MediaStorageInterface::class));
    }

    public function testStorageUsesTheConfiguredDirectoryAndUrl(): void
    {
        $container = $this->container(['media' => [
            'directory' => '@public/files',
            'url' => '@baseUrl/files',
        ]]);

        $media = new \Blockberg\Core\Media\ValidatedMedia($this->png(), 'image/png', 1, 'a.png', 2, 3);
        $item = $container->get(MediaStorageInterface::class)->store($media);

        self::assertStringStartsWith('https://example.test/files/', $item->url);
        self::assertFileExists($this->directory . '/public/files/' . $item->id);
    }

    public function testSettingsCarryTheEditorDefaultsAndTheLimits(): void
    {
        $container = $this->container(['editor' => ['locale' => 'de'], 'media' => ['maxUploadSize' => 4096]]);

        $settings = $container->get(Settings::class);

        self::assertSame(['locale' => 'de'], $settings->editorDefaults);
        self::assertSame(4096, $settings->limits->maxSize);
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function invalidEditorProvider(): iterable
    {
        yield 'true' => [true];
        yield 'string' => ['dark'];
        yield 'int' => [1];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('invalidEditorProvider')]
    public function testRejectsAnEditorParamThatIsNotAnArray(mixed $editor): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('blockberg/yii3.editor must be an array');

        $this->container(['editor' => $editor]);
    }

    public function testPassesTheEditorArrayThroughUnchanged(): void
    {
        $editor = ['locale' => 'de', 'blocks' => ['core/paragraph'], 'nested' => ['a' => null]];

        $settings = $this->container(['editor' => $editor])->get(Settings::class);

        self::assertSame($editor, $settings->editorDefaults);
    }

    public function testASanitizerIdInTheParamsReachesTheContentRenderer(): void
    {
        $sanitizer = new UppercaseSanitizer();
        $container = $this->container(['sanitizer' => 'app.sanitizer'], ['app.sanitizer' => $sanitizer]);

        $html = $container->get(ContentRenderer::class)->render("<!-- wp:paragraph -->\n<p>hi</p>\n<!-- /wp:paragraph -->");

        self::assertStringContainsString('<P>HI</P>', $html);
        self::assertNotSame([], $sanitizer->seen);
    }

    public function testWithoutASanitizerContentIsRenderedAsSaved(): void
    {
        $html = $this->container()->get(ContentRenderer::class)->render("<!-- wp:paragraph -->\n<p>hi</p>\n<!-- /wp:paragraph -->");

        self::assertStringContainsString('<p>hi</p>', $html);
    }

    private function png(): string
    {
        $path = $this->directory . '/source.png';
        file_put_contents($path, \Blockberg\Yii3\Tests\Fixtures\Png::bytes());

        return $path;
    }
}
