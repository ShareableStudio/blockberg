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

namespace Blockberg\Symfony\Tests\Storage;

use Blockberg\Core\Exception\MediaStorageException;
use Blockberg\Core\Media\ValidatedMedia;
use Blockberg\Symfony\Storage\SymfonyMediaStorage;
use Blockberg\Symfony\Tests\Fixtures\Png;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;

final class SymfonyMediaStorageTest extends TestCase
{
    private string $directory;

    /** @var list<string> */
    private array $tempFiles = [];

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . '/blockberg-storage-' . bin2hex(random_bytes(6));
    }

    protected function tearDown(): void
    {
        (new Filesystem())->remove($this->directory);
        foreach ($this->tempFiles as $file) {
            @unlink($file);
        }
    }

    public function testStoresTheFileUnderYearMonthAndHashPrefix(): void
    {
        $bytes = Png::bytes();

        $item = (new SymfonyMediaStorage($this->directory, '/uploads'))->store($this->media('image/png', 'photo.png', $bytes));

        $expected = date('Y') . '/' . date('m') . '/' . substr(hash('sha256', $bytes), 0, 32) . '.png';
        self::assertSame($expected, $item->id);
        self::assertMatchesRegularExpression('~^\d{4}/\d{2}/[0-9a-f]{32}\.png$~', $item->id);
        self::assertSame($bytes, file_get_contents($this->directory . '/' . $expected));
    }

    public function testDescribesTheStoredFile(): void
    {
        $item = (new SymfonyMediaStorage($this->directory, '/uploads'))
            ->store($this->media('image/png', 'photo.png', Png::bytes(), 2, 3));

        self::assertSame('image/png', $item->mime);
        self::assertSame(2, $item->width);
        self::assertSame(3, $item->height);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function urlPrefixProvider(): iterable
    {
        yield 'plain' => ['/uploads/blockberg', '/uploads/blockberg/'];
        yield 'trailing slash' => ['/uploads/blockberg/', '/uploads/blockberg/'];
        yield 'absolute url' => ['https://cdn.example.test/m/', 'https://cdn.example.test/m/'];
    }

    #[DataProvider('urlPrefixProvider')]
    public function testBuildsTheUrlFromThePrefixWithoutADoubleSlash(string $prefix, string $expectedStart): void
    {
        $item = (new SymfonyMediaStorage($this->directory, $prefix))->store($this->media('image/png', 'a.png', Png::bytes()));

        self::assertSame($expectedStart . $item->id, $item->url);
    }

    public function testTrimsATrailingSeparatorOfTheDirectory(): void
    {
        $item = (new SymfonyMediaStorage($this->directory . '/', '/u'))->store($this->media('image/png', 'a.png', Png::bytes()));

        self::assertFileExists($this->directory . '/' . $item->id);
    }

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function extensionProvider(): iterable
    {
        yield 'jpeg' => ['image/jpeg', 'x.png', 'jpg'];
        yield 'png' => ['image/png', 'x.jpg', 'png'];
        yield 'gif' => ['image/gif', 'x', 'gif'];
        yield 'webp' => ['image/webp', 'x', 'webp'];
        yield 'pdf named as php' => ['application/pdf', 'x.php', 'pdf'];
        yield 'bmp named as phtml' => ['image/bmp', 'x.phtml', 'bmp'];
        yield 'pdf without a client extension' => ['application/pdf', 'document', 'pdf'];
        yield 'unknown mime named as php' => ['application/x-unknown', 'x.php', 'bin'];
        yield 'unknown mime and no extension' => ['application/octet-stream', 'document', 'bin'];
    }

    #[DataProvider('extensionProvider')]
    public function testPicksTheExtension(string $mime, string $clientName, string $expected): void
    {
        $item = (new SymfonyMediaStorage($this->directory, '/u'))->store($this->media($mime, $clientName, 'bytes'));

        self::assertStringEndsWith('.' . $expected, $item->id);
    }

    public function testTheSameFileTwiceLandsOnTheSamePath(): void
    {
        $storage = new SymfonyMediaStorage($this->directory, '/u');

        $first = $storage->store($this->media('image/png', 'a.png', Png::bytes()));
        $second = $storage->store($this->media('image/png', 'b.png', Png::bytes()));

        self::assertSame($first->id, $second->id);
        self::assertCount(1, glob($this->directory . '/*/*/*') ?: []);
    }

    public function testDifferentFilesGetDifferentPaths(): void
    {
        $storage = new SymfonyMediaStorage($this->directory, '/u');

        $first = $storage->store($this->media('image/png', 'a.png', Png::bytes(2, 3)));
        $second = $storage->store($this->media('image/png', 'a.png', Png::bytes(4, 5)));

        self::assertNotSame($first->id, $second->id);
    }

    public function testThrowsWhenTheSourceFileCannotBeRead(): void
    {
        $media = new ValidatedMedia($this->directory . '/missing.png', 'image/png', 1, 'missing.png');

        $this->expectException(MediaStorageException::class);
        $this->expectExceptionMessage('could not be read');

        (new SymfonyMediaStorage($this->directory, '/u'))->store($media);
    }

    public function testThrowsWhenTheDirectoryCannotBeWritten(): void
    {
        // A regular file where the media directory should be makes mkdir() fail, whatever user runs the tests.
        $blocker = (string) tempnam(sys_get_temp_dir(), 'bbg');
        $this->tempFiles[] = $blocker;

        $this->expectException(MediaStorageException::class);
        $this->expectExceptionMessage('failed to store');

        (new SymfonyMediaStorage($blocker, '/u'))->store($this->media('image/png', 'a.png', Png::bytes()));
    }

    private function media(string $mime, string $clientName, string $bytes, ?int $width = null, ?int $height = null): ValidatedMedia
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'bbg');
        file_put_contents($path, $bytes);
        $this->tempFiles[] = $path;

        return new ValidatedMedia($path, $mime, strlen($bytes), $clientName, $width, $height);
    }
}
