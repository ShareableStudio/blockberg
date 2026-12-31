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

namespace Blockberg\Yii3\Tests\Storage;

use Blockberg\Core\Exception\MediaStorageException;
use Blockberg\Core\Media\ValidatedMedia;
use Blockberg\Yii3\Storage\YiiMediaStorage;
use Blockberg\Yii3\Tests\Fixtures\Png;
use Blockberg\Yii3\Tests\Support\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Yiisoft\Aliases\Aliases;

final class YiiMediaStorageTest extends TestCase
{
    public function testStoresUnderYearMonthAndAContentHashPrefix(): void
    {
        $bytes = Png::bytes();

        $item = $this->storage()->store($this->media('image/png', 'photo.png', $bytes));

        $expected = date('Y') . '/' . date('m') . '/' . substr(hash('sha256', $bytes), 0, 32) . '.png';
        self::assertSame($expected, $item->id);
        self::assertMatchesRegularExpression('#^\d{4}/\d{2}/[0-9a-f]{32}\.png$#', $item->id);
        self::assertSame($bytes, file_get_contents($this->directory . '/public/uploads/' . $expected));
    }

    public function testBuildsTheUrlFromTheResolvedAlias(): void
    {
        $item = $this->storage()->store($this->media('image/png', 'photo.png'));

        self::assertSame('https://example.test/files/' . $item->id, $item->url);
    }

    public function testCarriesMimeAndDimensionsOver(): void
    {
        $item = $this->storage()->store($this->media('image/png', 'photo.png', Png::bytes(), 2, 3));

        self::assertSame('image/png', $item->mime);
        self::assertSame(2, $item->width);
        self::assertSame(3, $item->height);
    }

    public function testTrailingSlashesAreTrimmedFromDirectoryAndUrl(): void
    {
        $storage = $this->storage('@public/uploads///', '@baseUrl/files/');

        $item = $storage->store($this->media('image/png', 'photo.png'));

        self::assertSame('https://example.test/files/' . $item->id, $item->url);
        self::assertFileExists($this->directory . '/public/uploads/' . $item->id);
    }

    public function testDirectoryAndUrlMayBePlainValues(): void
    {
        $storage = new YiiMediaStorage($this->aliases(), $this->directory . '/plain', '/media');

        $item = $storage->store($this->media('image/png', 'photo.png'));

        self::assertSame('/media/' . $item->id, $item->url);
        self::assertFileExists($this->directory . '/plain/' . $item->id);
    }

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function extensionProvider(): iterable
    {
        yield 'jpeg' => ['image/jpeg', 'photo.jpeg', 'jpg'];
        yield 'png' => ['image/png', 'photo.bmp', 'png'];
        yield 'gif' => ['image/gif', 'anim', 'gif'];
        yield 'webp' => ['image/webp', 'a.png', 'webp'];
        yield 'pdf named as php' => ['application/pdf', 'x.php', 'pdf'];
        yield 'bmp named as phtml' => ['image/bmp', 'x.phtml', 'bmp'];
        yield 'pdf with an unsafe client name' => ['application/pdf', 'report.p-h/p', 'pdf'];
        yield 'pdf with an empty client filename' => ['application/pdf', '', 'pdf'];
        yield 'unknown mime named as php' => ['application/x-unknown', 'x.php', 'bin'];
        yield 'unknown mime and no extension' => ['application/octet-stream', 'report', 'bin'];
    }

    #[DataProvider('extensionProvider')]
    public function testPicksTheExtension(string $mime, string $clientFilename, string $extension): void
    {
        $item = $this->storage()->store($this->media($mime, $clientFilename));

        self::assertStringEndsWith('.' . $extension, $item->id);
    }

    public function testTheSameFileStoredTwiceLandsOnTheSamePath(): void
    {
        $storage = $this->storage();

        $first = $storage->store($this->media('image/png', 'a.png'));
        $second = $storage->store($this->media('image/png', 'b.png'));

        self::assertSame($first->id, $second->id);
        self::assertSame($first->url, $second->url);
    }

    public function testDifferentFilesGetDifferentPaths(): void
    {
        $storage = $this->storage();

        $first = $storage->store($this->media('image/png', 'a.png', Png::bytes(2, 3)));
        $second = $storage->store($this->media('image/png', 'a.png', Png::bytes(4, 5)));

        self::assertNotSame($first->id, $second->id);
    }

    public function testThrowsWhenTheSourceFileCannotBeRead(): void
    {
        $media = new ValidatedMedia($this->directory . '/missing.png', 'image/png', 1, 'a.png');

        $this->expectException(MediaStorageException::class);

        $this->storage()->store($media);
    }

    public function testThrowsWhenTheDirectoryCannotBeCreated(): void
    {
        file_put_contents($this->directory . '/blocker', 'a file, not a directory');
        $storage = new YiiMediaStorage($this->aliases(), $this->directory . '/blocker/uploads', '/media');

        $this->expectException(MediaStorageException::class);

        $storage->store($this->media('image/png', 'a.png'));
    }

    public function testThrowsWhenTheFileCannotBeWritten(): void
    {
        $bytes = Png::bytes();
        $path = date('Y') . '/' . date('m') . '/' . substr(hash('sha256', $bytes), 0, 32) . '.png';
        mkdir($this->directory . '/public/uploads/' . $path, 0777, true);

        $this->expectException(MediaStorageException::class);

        $this->storage()->store($this->media('image/png', 'a.png', $bytes));
    }

    private function aliases(): Aliases
    {
        return new Aliases([
            '@public' => $this->directory . '/public',
            '@baseUrl' => 'https://example.test',
        ]);
    }

    private function storage(string $directory = '@public/uploads', string $url = '@baseUrl/files'): YiiMediaStorage
    {
        return new YiiMediaStorage($this->aliases(), $directory, $url);
    }

    private function media(
        string $mime,
        string $clientFilename,
        ?string $bytes = null,
        ?int $width = null,
        ?int $height = null,
    ): ValidatedMedia {
        $bytes ??= Png::bytes();
        $path = $this->directory . '/source-' . bin2hex(random_bytes(4));
        file_put_contents($path, $bytes);

        return new ValidatedMedia($path, $mime, strlen($bytes), $clientFilename, $width, $height);
    }
}
