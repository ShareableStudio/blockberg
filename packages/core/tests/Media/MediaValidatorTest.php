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

namespace Blockberg\Core\Tests\Media;

use Blockberg\Core\Exception\MediaValidationException;
use Blockberg\Core\Media\MediaLimits;
use Blockberg\Core\Media\MediaValidator;
use Blockberg\Core\Media\UploadedMedia;
use Blockberg\Core\Media\ValidatedMedia;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MediaValidatorTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/blockberg-validator-' . bin2hex(random_bytes(6));
        mkdir($this->dir);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dir . '/*') ?: [] as $file) {
            unlink($file);
        }
        rmdir($this->dir);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function realImages(): iterable
    {
        yield 'jpeg' => [ImageBytes::jpeg(30, 20), 'image/jpeg'];
        yield 'png' => [ImageBytes::png(30, 20), 'image/png'];
        yield 'gif' => [ImageBytes::gif(30, 20), 'image/gif'];
        yield 'webp' => [ImageBytes::webp(30, 20), 'image/webp'];
    }

    #[DataProvider('realImages')]
    public function testAcceptsAnImageAndReadsItsFacts(string $bytes, string $mime): void
    {
        $path = $this->file($bytes);

        $media = (new MediaValidator())->validate(new UploadedMedia($path, 'holiday.jpg', 'application/x-wrong', 1));

        self::assertInstanceOf(ValidatedMedia::class, $media);
        self::assertSame($path, $media->path);
        self::assertSame($mime, $media->mime);
        self::assertSame(strlen($bytes), $media->size);
        self::assertSame(30, $media->width);
        self::assertSame(20, $media->height);
        self::assertSame('holiday.jpg', $media->clientFilename);
        self::assertTrue($media->isImage());
    }

    public function testRejectsAPhpFileNamedAsAJpegWithAnImageClientMimeType(): void
    {
        $path = $this->file("<?php echo 'not an image';\n");

        $e = $this->rejection(new UploadedMedia($path, 'photo.jpg', 'image/jpeg', 26));

        self::assertSame(MediaValidationException::MIME_NOT_ALLOWED, $e->reason);
        self::assertStringContainsString('text/x-php', $e->getMessage());
    }

    public function testRejectsPlainTextNamedAsAPng(): void
    {
        $path = $this->file("just some text\n");

        $e = $this->rejection(new UploadedMedia($path, 'photo.png', 'image/png', 15));

        self::assertSame(MediaValidationException::MIME_NOT_ALLOWED, $e->reason);
    }

    public function testRejectsSvgByDefault(): void
    {
        $path = $this->file('<svg xmlns="http://www.w3.org/2000/svg" width="1" height="1"><script>1</script></svg>');

        $e = $this->rejection(new UploadedMedia($path, 'logo.svg', 'image/svg+xml', 10));

        self::assertSame(MediaValidationException::MIME_NOT_ALLOWED, $e->reason);
    }

    public function testIgnoresTheClientMimeTypeOfARealImage(): void
    {
        $path = $this->file(ImageBytes::png());

        $media = (new MediaValidator())->validate(new UploadedMedia($path, 'photo.png', 'text/plain', 1));

        self::assertSame('image/png', $media->mime);
    }

    public function testIgnoresTheClientSizeWhenTheFileIsTooLarge(): void
    {
        $path = $this->file(ImageBytes::png() . str_repeat("\x00", 200));
        $validator = new MediaValidator(new MediaLimits(['image/png'], 100));

        $e = $this->rejection(new UploadedMedia($path, 'photo.png', 'image/png', 1), $validator);

        self::assertSame(MediaValidationException::TOO_LARGE, $e->reason);
    }

    public function testUsesTheRealFileSizeNotTheClientSize(): void
    {
        $bytes = ImageBytes::png();
        $path = $this->file($bytes);

        $media = (new MediaValidator())->validate(new UploadedMedia($path, 'photo.png', 'image/png', 999999));

        self::assertSame(strlen($bytes), $media->size);
    }

    public function testAcceptsAFileOfExactlyTheMaximumSize(): void
    {
        $bytes = ImageBytes::png();
        $path = $this->file($bytes);
        $validator = new MediaValidator(new MediaLimits(['image/png'], strlen($bytes)));

        $media = $validator->validate(new UploadedMedia($path, 'photo.png', 'image/png', 1));

        self::assertSame(strlen($bytes), $media->size);
    }

    public function testRejectsAFileOneByteOverTheMaximumSize(): void
    {
        $bytes = ImageBytes::png();
        $path = $this->file($bytes . "\x00");
        $validator = new MediaValidator(new MediaLimits(['image/png'], strlen($bytes)));

        $e = $this->rejection(new UploadedMedia($path, 'photo.png', 'image/png', strlen($bytes)), $validator);

        self::assertSame(MediaValidationException::TOO_LARGE, $e->reason);
    }

    public function testRejectsAMissingFileAsUnreadable(): void
    {
        $e = $this->rejection(new UploadedMedia($this->dir . '/missing.png', 'photo.png', 'image/png', 10));

        self::assertSame(MediaValidationException::UNREADABLE, $e->reason);
    }

    public function testRejectsADirectoryAsUnreadable(): void
    {
        $e = $this->rejection(new UploadedMedia($this->dir, 'photo.png', 'image/png', 10));

        self::assertSame(MediaValidationException::UNREADABLE, $e->reason);
    }

    public function testRejectsAnEmptyFileAsAnUnallowedType(): void
    {
        $path = $this->file('');

        $e = $this->rejection(new UploadedMedia($path, 'photo.png', 'image/png', 0));

        self::assertSame(MediaValidationException::MIME_NOT_ALLOWED, $e->reason);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function corruptImages(): iterable
    {
        yield 'png signature and IHDR tag only' => ["\x89PNG\r\n\x1a\n\x00\x00\x00\rIHDR"];
        yield 'png with zero size' => ["\x89PNG\r\n\x1a\n\x00\x00\x00\rIHDR" . pack('NN', 0, 0) . "\x08\x02\x00\x00\x00"];
        yield 'gif signature only' => ['GIF89a'];
        yield 'jpeg signature then garbage' => ["\xff\xd8\xff\xe0garbage"];
    }

    #[DataProvider('corruptImages')]
    public function testRejectsAFileThatLooksLikeAnImageButCannotBeDecoded(string $bytes): void
    {
        $path = $this->file($bytes);
        self::assertContains((new \finfo(FILEINFO_MIME_TYPE))->file($path), MediaLimits::DEFAULT_MIME_TYPES);

        $e = $this->rejection(new UploadedMedia($path, 'photo.png', 'image/png', strlen($bytes)));

        self::assertSame(MediaValidationException::NOT_AN_IMAGE, $e->reason);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function imageTypes(): iterable
    {
        yield 'jpeg' => ['jpeg'];
        yield 'png' => ['png'];
        yield 'gif' => ['gif'];
        yield 'webp' => ['webp'];
    }

    #[DataProvider('imageTypes')]
    public function testRejectsAnImageWiderThanTheMaximum(string $type): void
    {
        $path = $this->file(ImageBytes::$type(101, 10));
        $validator = new MediaValidator(new MediaLimits(MediaLimits::DEFAULT_MIME_TYPES, 1024, 100, 100));

        $e = $this->rejection(new UploadedMedia($path, 'a', 'image/png', 1), $validator);

        self::assertSame(MediaValidationException::DIMENSIONS_TOO_LARGE, $e->reason);
    }

    #[DataProvider('imageTypes')]
    public function testRejectsAnImageTallerThanTheMaximum(string $type): void
    {
        $path = $this->file(ImageBytes::$type(10, 101));
        $validator = new MediaValidator(new MediaLimits(MediaLimits::DEFAULT_MIME_TYPES, 1024, 100, 100));

        $e = $this->rejection(new UploadedMedia($path, 'a', 'image/png', 1), $validator);

        self::assertSame(MediaValidationException::DIMENSIONS_TOO_LARGE, $e->reason);
    }

    public function testAcceptsAnImageExactlyAtTheDimensionLimits(): void
    {
        $path = $this->file(ImageBytes::png(100, 50));
        $validator = new MediaValidator(new MediaLimits(['image/png'], 1024, 100, 50));

        $media = $validator->validate(new UploadedMedia($path, 'a.png', 'image/png', 1));

        self::assertSame(100, $media->width);
        self::assertSame(50, $media->height);
    }

    public function testRejectsAnImageOverOnlyTheWidthLimitWhenHeightIsUnlimited(): void
    {
        $path = $this->file(ImageBytes::png(101, 60000));
        $validator = new MediaValidator(new MediaLimits(['image/png'], 1024, 100, null));

        $e = $this->rejection(new UploadedMedia($path, 'a.png', 'image/png', 1), $validator);

        self::assertSame(MediaValidationException::DIMENSIONS_TOO_LARGE, $e->reason);
    }

    public function testDoesNotCheckDimensionsWithoutLimits(): void
    {
        $path = $this->file(ImageBytes::png(60000, 60000));
        $validator = new MediaValidator(new MediaLimits(['image/png'], 1024, null, null));

        $media = $validator->validate(new UploadedMedia($path, 'a.png', 'image/png', 1));

        self::assertSame(60000, $media->width);
        self::assertSame(60000, $media->height);
    }

    public function testNonImageTypesHaveNoDimensions(): void
    {
        $path = $this->file("%PDF-1.4\n%%EOF\n");
        $validator = new MediaValidator(new MediaLimits(['application/pdf']));

        $media = $validator->validate(new UploadedMedia($path, 'doc.pdf', 'application/pdf', 1));

        self::assertSame('application/pdf', $media->mime);
        self::assertNull($media->width);
        self::assertNull($media->height);
        self::assertFalse($media->isImage());
    }

    public function testPlainTextCanBeAllowedAndHasNoDimensions(): void
    {
        $path = $this->file("hello\n");
        $validator = new MediaValidator(new MediaLimits(['text/plain']));

        $media = $validator->validate(new UploadedMedia($path, 'notes.txt', 'text/plain', 1));

        self::assertSame('text/plain', $media->mime);
        self::assertFalse($media->isImage());
    }

    public function testRejectsAnImageTypeThatIsNotInTheAllowedList(): void
    {
        $path = $this->file(ImageBytes::gif());
        $validator = new MediaValidator(new MediaLimits(['image/png']));

        $e = $this->rejection(new UploadedMedia($path, 'a.png', 'image/png', 1), $validator);

        self::assertSame(MediaValidationException::MIME_NOT_ALLOWED, $e->reason);
        self::assertStringContainsString('image/gif', $e->getMessage());
        self::assertStringContainsString('image/png', $e->getMessage());
    }

    public function testRejectionMessagesNeverContainTheFilePath(): void
    {
        $validator = new MediaValidator(new MediaLimits(['image/png'], 100, 10, 10));
        $cases = [
            'unreadable' => $this->dir . '/missing.png',
            'too large' => $this->file(str_repeat('a', 101)),
            'mime' => $this->file("<?php echo 1;\n"),
            'not an image' => $this->file("\x89PNG\r\n\x1a\n\x00\x00\x00\rIHDR"),
            'dimensions' => $this->file(ImageBytes::png(11, 11)),
        ];

        foreach ($cases as $label => $path) {
            $e = $this->rejection(new UploadedMedia($path, 'photo.png', 'image/png', 1), $validator);

            self::assertStringNotContainsString($path, $e->getMessage(), $label);
            self::assertStringNotContainsString($this->dir, $e->getMessage(), $label);
            self::assertStringNotContainsString(basename($path), $e->getMessage(), $label);
        }
    }

    public function testEachRejectionHasItsOwnReason(): void
    {
        $validator = new MediaValidator(new MediaLimits(['image/png'], 100, 10, 10));
        $cases = [
            MediaValidationException::UNREADABLE => $this->dir . '/missing.png',
            MediaValidationException::TOO_LARGE => $this->file(str_repeat('a', 101)),
            MediaValidationException::MIME_NOT_ALLOWED => $this->file("<?php echo 1;\n"),
            MediaValidationException::NOT_AN_IMAGE => $this->file("\x89PNG\r\n\x1a\n\x00\x00\x00\rIHDR"),
            MediaValidationException::DIMENSIONS_TOO_LARGE => $this->file(ImageBytes::png(11, 11)),
        ];

        foreach ($cases as $reason => $path) {
            $e = $this->rejection(new UploadedMedia($path, 'photo.png', 'image/png', 1), $validator);

            self::assertSame($reason, $e->reason);
        }
    }

    public function testLimitsReturnsTheLimitsPassedIn(): void
    {
        $limits = new MediaLimits(['image/png'], 5);

        self::assertSame($limits, (new MediaValidator($limits))->limits());
    }

    public function testDefaultConstructorUsesDefaultLimits(): void
    {
        $limits = (new MediaValidator())->limits();

        self::assertEquals(new MediaLimits(), $limits);
    }

    private function file(string $bytes): string
    {
        $path = $this->dir . '/' . bin2hex(random_bytes(6)) . '.tmp';
        file_put_contents($path, $bytes);

        return $path;
    }

    private function rejection(UploadedMedia $upload, ?MediaValidator $validator = null): MediaValidationException
    {
        try {
            ($validator ?? new MediaValidator())->validate($upload);
        } catch (MediaValidationException $e) {
            return $e;
        }

        self::fail('Expected a MediaValidationException.');
    }
}
