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

namespace Blockberg\Laravel\Tests\Http;

use Blockberg\Core\Exception\MediaStorageException;
use Blockberg\Core\Media\MediaItem;
use Blockberg\Core\Media\MediaStorageInterface;
use Blockberg\Core\Media\ValidatedMedia;
use Blockberg\Laravel\Tests\Fixtures\Png;
use Blockberg\Laravel\Tests\TestCase;
use Illuminate\Foundation\Auth\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;

final class MediaControllerTest extends TestCase
{
    /** @var list<string> */
    private array $tempFiles = [];

    protected function defineEnvironment($app): void
    {
        // The "web" middleware group encrypts cookies, which needs an application key.
        $app['config']->set('app.key', 'base64:' . base64_encode(str_repeat('k', 32)));
    }

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    protected function tearDown(): void
    {
        foreach ($this->tempFiles as $file) {
            @unlink($file);
        }

        parent::tearDown();
    }

    public function testStoresAnUploadedPngForALoggedInUser(): void
    {
        $response = $this->actingAs(new User())->postJson('/blockberg/media', ['file' => $this->upload()]);

        $response->assertOk();
        $id = $response->json('id');
        $this->assertMatchesRegularExpression(
            '~^blockberg/' . date('Y') . '/' . date('m') . '/[0-9a-f]{12}\.png$~',
            $id,
        );
        $response->assertExactJson([
            'id' => $id,
            'url' => Storage::disk('public')->url($id),
            'alt' => '',
            'width' => 2,
            'height' => 3,
            'mime' => 'image/png',
        ]);
        Storage::disk('public')->assertExists($id);
    }

    public function testRejectsGuestsWithoutStoringAnything(): void
    {
        $response = $this->postJson('/blockberg/media', ['file' => $this->upload()]);

        $response->assertUnauthorized();
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function testRejectsAPostWithoutCsrfTokenWhenTheRealMiddlewareChecks(): void
    {
        $this->enableCsrfCheck();

        $response = $this->actingAs(new User())->postJson('/blockberg/media', ['file' => $this->upload()]);

        $response->assertStatus(419);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function testAcceptsAPostWithAValidCsrfHeaderWhenTheRealMiddlewareChecks(): void
    {
        $this->enableCsrfCheck();

        $response = $this->actingAs(new User())
            ->withSession(['_token' => 'csrf-token'])
            ->postJson('/blockberg/media', ['file' => $this->upload()], ['X-CSRF-TOKEN' => 'csrf-token']);

        $response->assertOk();
    }

    public function testRejectsAFileOverTheConfiguredSize(): void
    {
        config(['blockberg.max_upload_size' => 10]);

        $response = $this->actingAs(new User())->postJson('/blockberg/media', ['file' => $this->upload()]);

        $response->assertStatus(422);
        $this->assertStringStartsWith('The file is too large', $response->json('error'));
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function testRejectsAMimeTypeThatIsNotAllowed(): void
    {
        config(['blockberg.allowed_mime_types' => ['image/jpeg']]);

        $response = $this->actingAs(new User())->postJson('/blockberg/media', ['file' => $this->upload()]);

        $response->assertStatus(422);
        $response->assertExactJson([
            'error' => 'This file type (image/png) is not allowed. Allowed types: image/jpeg.',
        ]);
    }

    public function testRejectsATextFileNamedAsAnImage(): void
    {
        $path = $this->tempFile('this is not an image');

        $response = $this->actingAs(new User())->postJson('/blockberg/media', [
            'file' => new UploadedFile($path, 'fake.png', 'image/png', null, true),
        ]);

        $response->assertStatus(422);
        $this->assertStringStartsWith('This file type (text/plain) is not allowed.', $response->json('error'));
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function testRejectsAnImageOverTheConfiguredDimensions(): void
    {
        config(['blockberg.max_width' => 1]);

        $response = $this->actingAs(new User())->postJson('/blockberg/media', ['file' => $this->upload()]);

        $response->assertStatus(422);
        $this->assertStringStartsWith('The image is too large', $response->json('error'));
    }

    public function testRejectsARequestWithoutAFile(): void
    {
        $response = $this->actingAs(new User())->postJson('/blockberg/media', []);

        $response->assertStatus(422);
        $response->assertExactJson(['error' => 'No file was uploaded.']);
    }

    #[DataProvider('invalidFileFieldProvider')]
    public function testRejectsAFileFieldThatIsNotAnUpload(mixed $value): void
    {
        $response = $this->actingAs(new User())->postJson('/blockberg/media', ['file' => $value]);

        $response->assertStatus(422);
        $response->assertExactJson(['error' => 'No file was uploaded.']);
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function invalidFileFieldProvider(): iterable
    {
        yield 'a string' => ['photo.png'];
        yield 'an array' => [['a', 'b']];
    }

    #[DataProvider('tooLargeErrorProvider')]
    public function testRejectsAnUploadPhpRefusedForItsSize(int $error): void
    {
        $path = $this->tempFile(Png::bytes());

        $response = $this->actingAs(new User())->postJson('/blockberg/media', [
            'file' => new UploadedFile($path, 'big.png', 'image/png', $error, true),
        ]);

        $response->assertStatus(422);
        $response->assertExactJson(['error' => 'The file big.png is larger than the server accepts. Upload a smaller file.']);
    }

    /**
     * @return iterable<string, array{int}>
     */
    public static function tooLargeErrorProvider(): iterable
    {
        yield 'upload_max_filesize' => [\UPLOAD_ERR_INI_SIZE];
        yield 'MAX_FILE_SIZE' => [\UPLOAD_ERR_FORM_SIZE];
    }

    public function testRejectsAnotherFailedUploadAsNoFile(): void
    {
        $path = $this->tempFile(Png::bytes());

        $response = $this->actingAs(new User())->postJson('/blockberg/media', [
            'file' => new UploadedFile($path, 'photo.png', 'image/png', \UPLOAD_ERR_PARTIAL, true),
        ]);

        $response->assertStatus(422);
        $response->assertExactJson(['error' => 'No file was uploaded.']);
    }

    public function testReportsAStorageFailureAndAnswersAGenericError(): void
    {
        Exceptions::fake();
        $this->app->bind(MediaStorageInterface::class, static fn (): MediaStorageInterface => new class () implements MediaStorageInterface {
            public function store(ValidatedMedia $media): MediaItem
            {
                throw new MediaStorageException('Disk is full at /var/secret/path.');
            }
        });

        $response = $this->actingAs(new User())->postJson('/blockberg/media', ['file' => $this->upload()]);

        $response->assertStatus(500);
        $response->assertExactJson(['error' => 'The file could not be stored. Try again later, or ask the site administrator.']);
        Exceptions::assertReported(MediaStorageException::class);
    }

    private function enableCsrfCheck(): void
    {
        // Laravel skips the CSRF check while running unit tests; this subclass checks like production.
        $this->app->bind(ValidateCsrfToken::class, CheckingCsrfToken::class);

        // Laravel 13 moved the check into PreventRequestForgery, which the "web" group uses directly.
        if (class_exists(PreventRequestForgery::class)) {
            $this->app->bind(PreventRequestForgery::class, CheckingCsrfToken::class);
        }
    }

    private function upload(): UploadedFile
    {
        return new UploadedFile($this->tempFile(Png::bytes()), 'photo.png', 'image/png', null, true);
    }

    private function tempFile(string $bytes): string
    {
        return $this->tempFiles[] = Png::tempFile($bytes);
    }
}
