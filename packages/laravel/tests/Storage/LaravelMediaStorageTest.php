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

namespace Blockberg\Laravel\Tests\Storage;

use Blockberg\Core\Exception\MediaStorageException;
use Blockberg\Core\Media\ValidatedMedia;
use Blockberg\Laravel\Storage\LaravelMediaStorage;
use Blockberg\Laravel\Tests\Fixtures\Png;
use Blockberg\Laravel\Tests\TestCase;
use Illuminate\Contracts\Filesystem\Cloud;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;

final class LaravelMediaStorageTest extends TestCase
{
    /** @var list<string> */
    private array $tempFiles = [];

    protected function tearDown(): void
    {
        foreach ($this->tempFiles as $file) {
            @unlink($file);
        }

        parent::tearDown();
    }

    public function testStoresTheFileUnderDirectoryYearMonthAndHashPrefix(): void
    {
        $disk = Storage::fake('public');
        $bytes = Png::bytes();

        $item = (new LaravelMediaStorage($disk, 'blockberg'))->store($this->media('image/png', 'photo.png', $bytes));

        $expected = 'blockberg/' . date('Y') . '/' . date('m') . '/' . substr(hash('sha256', $bytes), 0, 32) . '.png';
        $this->assertSame($expected, $item->id);
        $this->assertSame($bytes, $disk->get($expected));
    }

    #[DataProvider('directoryProvider')]
    public function testTrimsSlashesFromTheDirectory(string $directory, string $prefix): void
    {
        $disk = Storage::fake('public');

        $item = (new LaravelMediaStorage($disk, $directory))->store($this->media('image/png', 'photo.png'));

        $this->assertStringStartsWith($prefix . date('Y') . '/' . date('m') . '/', $item->id);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function directoryProvider(): iterable
    {
        yield 'plain' => ['uploads', 'uploads/'];
        yield 'surrounding slashes' => ['/uploads/media/', 'uploads/media/'];
        yield 'empty' => ['', ''];
        yield 'only a slash' => ['/', ''];
    }

    #[DataProvider('extensionProvider')]
    public function testChoosesTheExtension(string $mime, string $clientFilename, string $extension): void
    {
        $disk = Storage::fake('public');

        $item = (new LaravelMediaStorage($disk, 'blockberg'))->store($this->media($mime, $clientFilename));

        $this->assertStringEndsWith('.' . $extension, $item->id);
    }

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function extensionProvider(): iterable
    {
        yield 'jpeg' => ['image/jpeg', 'x.jpeg', 'jpg'];
        yield 'png' => ['image/png', 'x.PNG', 'png'];
        yield 'gif' => ['image/gif', 'x.bin', 'gif'];
        yield 'webp' => ['image/webp', 'x', 'webp'];
        yield 'pdf named as php' => ['application/pdf', 'x.php', 'pdf'];
        yield 'bmp named as phtml' => ['image/bmp', 'x.phtml', 'bmp'];
        yield 'pdf without a client extension' => ['application/pdf', 'report', 'pdf'];
        yield 'pdf with a path-like client name' => ['application/pdf', 'a.b/../c', 'pdf'];
        yield 'unknown mime named as php' => ['application/x-unknown', 'x.php', 'bin'];
        yield 'unknown mime and no extension' => ['application/octet-stream', 'report', 'bin'];
    }

    public function testTheSameContentTwiceLandsOnTheSamePath(): void
    {
        $disk = Storage::fake('public');
        $storage = new LaravelMediaStorage($disk, 'blockberg');

        $first = $storage->store($this->media('image/png', 'one.png'));
        $second = $storage->store($this->media('image/png', 'two.png'));

        $this->assertSame($first->id, $second->id);
        $this->assertCount(1, $disk->allFiles());
    }

    public function testStoresTheFileWithPublicVisibility(): void
    {
        $disk = Storage::fake('public');

        $item = (new LaravelMediaStorage($disk, 'blockberg'))->store($this->media('image/png', 'photo.png'));

        $this->assertSame(Filesystem::VISIBILITY_PUBLIC, $disk->getVisibility($item->id));
    }

    public function testReturnsAnItemFromTheValidatedMedia(): void
    {
        $disk = Storage::fake('public');

        $item = (new LaravelMediaStorage($disk, 'blockberg'))->store($this->media('image/png', 'photo.png'));

        $this->assertSame('image/png', $item->mime);
        $this->assertSame(2, $item->width);
        $this->assertSame(3, $item->height);
        $this->assertSame('', $item->alt);
        $this->assertSame($disk->url($item->id), $item->url);
    }

    public function testKeepsDimensionsNullForANonImage(): void
    {
        $disk = Storage::fake('public');
        $path = $this->tempFile('%PDF-1.4');
        $media = new ValidatedMedia($path, 'application/pdf', 8, 'doc.pdf');

        $item = (new LaravelMediaStorage($disk, 'blockberg'))->store($media);

        $this->assertNull($item->width);
        $this->assertNull($item->height);
    }

    public function testThrowsWhenTheDiskRefusesTheFile(): void
    {
        $disk = $this->createMock(Cloud::class);
        $disk->method('put')->willReturn(false);
        $disk->expects($this->never())->method('url');

        $this->expectException(MediaStorageException::class);

        (new LaravelMediaStorage($disk, 'blockberg'))->store($this->media('image/png', 'photo.png'));
    }

    public function testWrapsADiskExceptionAndKeepsThePreviousOne(): void
    {
        $failure = new \RuntimeException('disk exploded');
        $disk = $this->createMock(Cloud::class);
        $disk->method('put')->willThrowException($failure);

        try {
            (new LaravelMediaStorage($disk, 'blockberg'))->store($this->media('image/png', 'photo.png'));
            $this->fail('A MediaStorageException was expected.');
        } catch (MediaStorageException $e) {
            $this->assertSame($failure, $e->getPrevious());
        }
    }

    public function testThrowsBeforeWritingWhenTheDiskCannotGiveUrls(): void
    {
        $disk = $this->createMock(Filesystem::class);
        $disk->expects($this->never())->method('put');

        $this->expectException(MediaStorageException::class);

        (new LaravelMediaStorage($disk, 'blockberg'))->store($this->media('image/png', 'photo.png'));
    }

    private function media(string $mime, string $clientFilename, ?string $bytes = null): ValidatedMedia
    {
        $bytes ??= Png::bytes();

        return new ValidatedMedia($this->tempFile($bytes), $mime, strlen($bytes), $clientFilename, 2, 3);
    }

    private function tempFile(string $bytes): string
    {
        return $this->tempFiles[] = Png::tempFile($bytes);
    }
}
