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

namespace Blockberg\Yii3\Tests\Action;

use Blockberg\Core\Exception\MediaStorageException;
use Blockberg\Core\Media\MediaItem;
use Blockberg\Core\Media\MediaStorageInterface;
use Blockberg\Core\Media\ValidatedMedia;
use Blockberg\Yii3\Action\MediaUploadAction;
use Blockberg\Yii3\Tests\Fixtures\Png;
use Blockberg\Yii3\Tests\Support\TestCase;
use HttpSoft\Message\ServerRequest;
use HttpSoft\Message\Stream;
use HttpSoft\Message\UploadedFile;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamInterface;
use Psr\Log\LoggerInterface;
use Yiisoft\Test\Support\Log\SimpleLogger;

final class MediaUploadActionTest extends TestCase
{
    public function testAnswers422WithoutAFile(): void
    {
        $response = $this->upload($this->container(), new ServerRequest());

        self::assertSame(422, $response->getStatusCode());
        self::assertSame(['error' => 'No file was uploaded.'], $this->json($response));
    }

    public function testAnswers422WhenTheFileFieldHasAnotherName(): void
    {
        $path = $this->tempFile(Png::bytes());
        $request = (new ServerRequest())->withUploadedFiles([
            'image' => new UploadedFile($path, (int) filesize($path), UPLOAD_ERR_OK, 'a.png', 'image/png'),
        ]);

        self::assertSame(422, $this->upload($this->container(), $request)->getStatusCode());
    }

    #[DataProvider('tooLargeErrorProvider')]
    public function testAnswers422WhenPhpRejectedTheUploadForItsSize(int $error): void
    {
        $request = (new ServerRequest())->withUploadedFiles([
            'file' => new UploadedFile('', 0, $error, 'big.png', 'image/png'),
        ]);

        $response = $this->upload($this->container(), $request);

        self::assertSame(422, $response->getStatusCode());
        self::assertSame(
            ['error' => 'The file big.png is larger than the server accepts. Upload a smaller file.'],
            $this->json($response),
        );
    }

    /**
     * @return iterable<string, array{int}>
     */
    public static function tooLargeErrorProvider(): iterable
    {
        yield 'upload_max_filesize' => [UPLOAD_ERR_INI_SIZE];
        yield 'MAX_FILE_SIZE' => [UPLOAD_ERR_FORM_SIZE];
    }

    public function testAnswersNoFileUploadedForAnotherUploadError(): void
    {
        $request = (new ServerRequest())->withUploadedFiles([
            'file' => new UploadedFile('', 0, UPLOAD_ERR_PARTIAL, 'photo.png', 'image/png'),
        ]);

        $response = $this->upload($this->container(), $request);

        self::assertSame(422, $response->getStatusCode());
        self::assertSame(['error' => 'No file was uploaded.'], $this->json($response));
    }

    public function testAnswers422WithTheValidatorMessageForADisallowedType(): void
    {
        $path = $this->tempFile("just some text\n");

        $response = $this->upload($this->container(), $this->request($path, 'notes.png', 'image/png'));

        self::assertSame(422, $response->getStatusCode());
        self::assertStringContainsString('text/plain', $this->json($response)['error']);
    }

    public function testTheTypeIsDetectedFromTheFileNotTheClaimedType(): void
    {
        $container = $this->container(['media' => ['allowedMimeTypes' => [
            'image/png' => false,
            'image/gif' => false,
            'image/webp' => false,
        ]]]);
        $path = $this->tempFile(Png::bytes());

        $response = $this->upload($container, $this->request($path, 'photo.jpg', 'image/jpeg'));

        self::assertSame(422, $response->getStatusCode());
        self::assertStringContainsString('image/png', $this->json($response)['error']);
    }

    public function testAnswers422ForAnImageLargerThanTheLimits(): void
    {
        $container = $this->container(['media' => ['maxWidth' => 1, 'maxHeight' => 1]]);
        $path = $this->tempFile(Png::bytes(2, 3));

        $response = $this->upload($container, $this->request($path, 'a.png', 'image/png'));

        self::assertSame(422, $response->getStatusCode());
        self::assertStringContainsString('2', $this->json($response)['error']);
        self::assertStringContainsString('3', $this->json($response)['error']);
    }

    public function testAnswers422ForAFileOverTheSizeLimit(): void
    {
        $container = $this->container(['media' => ['maxUploadSize' => 10]]);
        $path = $this->tempFile(Png::bytes());

        $response = $this->upload($container, $this->request($path, 'a.png', 'image/png'));

        self::assertSame(422, $response->getStatusCode());
    }

    public function testStoresAValidImageAndAnswersTheMediaItem(): void
    {
        $path = $this->tempFile(Png::bytes(2, 3));

        $response = $this->upload($this->container(), $this->request($path, 'photo.png', 'image/png'));

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('application/json; charset=UTF-8', $response->getHeaderLine('Content-Type'));

        $item = $this->json($response);
        self::assertMatchesRegularExpression('#^' . date('Y') . '/' . date('m') . '/[0-9a-f]{32}\.png$#', $item['id']);
        self::assertSame('https://example.test/uploads/blockberg/' . $item['id'], $item['url']);
        self::assertSame('image/png', $item['mime']);
        self::assertSame(2, $item['width']);
        self::assertSame(3, $item['height']);
        self::assertSame('', $item['alt']);
        self::assertSame(
            Png::bytes(2, 3),
            file_get_contents($this->directory . '/public/uploads/blockberg/' . $item['id']),
        );
    }

    public function testAnswers500AndLogsWhenTheStorageFails(): void
    {
        $logger = new SimpleLogger();
        $container = $this->container(definitions: [
            MediaStorageInterface::class => new class () implements MediaStorageInterface {
                public function store(ValidatedMedia $media): MediaItem
                {
                    throw new MediaStorageException('disk is full');
                }
            },
            LoggerInterface::class => $logger,
        ]);
        $path = $this->tempFile(Png::bytes());

        $response = $this->upload($container, $this->request($path, 'a.png', 'image/png'));

        self::assertSame(500, $response->getStatusCode());
        self::assertSame(['error' => 'The file could not be stored. Try again later, or ask the site administrator.'], $this->json($response));
        self::assertStringNotContainsString('disk is full', (string) $response->getBody());
        $messages = $logger->getMessages();
        self::assertCount(1, $messages);
        self::assertSame('error', $messages[0]['level']);
        self::assertStringContainsString('disk is full', $messages[0]['message']);
    }

    public function testStorageFailureWithoutALoggerStillAnswers500(): void
    {
        $container = $this->container(definitions: [
            MediaStorageInterface::class => new class () implements MediaStorageInterface {
                public function store(ValidatedMedia $media): MediaItem
                {
                    throw new MediaStorageException('disk is full');
                }
            },
        ]);
        $path = $this->tempFile(Png::bytes());

        self::assertSame(500, $this->upload($container, $this->request($path, 'a.png', 'image/png'))->getStatusCode());
    }

    public function testStoresAnUploadThatHasOnlyAStream(): void
    {
        $before = $this->blockbergTempFiles();

        $response = $this->upload($this->container(), $this->streamRequest(Png::bytes(2, 3), 'photo.png', 'image/png'));

        self::assertSame(200, $response->getStatusCode());
        $item = $this->json($response);
        self::assertSame('image/png', $item['mime']);
        self::assertSame(2, $item['width']);
        self::assertSame(3, $item['height']);
        self::assertSame(
            Png::bytes(2, 3),
            file_get_contents($this->directory . '/public/uploads/blockberg/' . $item['id']),
        );
        self::assertSame($before, $this->blockbergTempFiles());
    }

    public function testAnswers422ForAStreamOnlyUploadOfADisallowedType(): void
    {
        $before = $this->blockbergTempFiles();

        $response = $this->upload($this->container(), $this->streamRequest("just some text\n", 'notes.png', 'image/png'));

        self::assertSame(422, $response->getStatusCode());
        self::assertStringContainsString('text/plain', $this->json($response)['error']);
        self::assertSame($before, $this->blockbergTempFiles());
    }

    public function testRemovesTheTemporaryFileWhenTheStorageFails(): void
    {
        $container = $this->container(definitions: [
            MediaStorageInterface::class => new class () implements MediaStorageInterface {
                public function store(ValidatedMedia $media): MediaItem
                {
                    throw new MediaStorageException('disk is full');
                }
            },
        ]);
        $before = $this->blockbergTempFiles();

        $response = $this->upload($container, $this->streamRequest(Png::bytes(), 'a.png', 'image/png'));

        self::assertSame(500, $response->getStatusCode());
        self::assertSame($before, $this->blockbergTempFiles());
    }

    public function testAnswers422WhenTheUploadStreamCannotBeRead(): void
    {
        $stream = new class () implements StreamInterface {
            public function __toString(): string
            {
                return '';
            }

            public function close(): void
            {
            }

            public function detach()
            {
                return null;
            }

            public function getSize(): ?int
            {
                return null;
            }

            public function tell(): int
            {
                return 0;
            }

            public function eof(): bool
            {
                return false;
            }

            public function isSeekable(): bool
            {
                return false;
            }

            public function seek(int $offset, int $whence = SEEK_SET): void
            {
            }

            public function rewind(): void
            {
            }

            public function isWritable(): bool
            {
                return false;
            }

            public function write(string $string): int
            {
                return 0;
            }

            public function isReadable(): bool
            {
                return true;
            }

            public function read(int $length): string
            {
                throw new \RuntimeException('stream is broken');
            }

            public function getContents(): string
            {
                return '';
            }

            public function getMetadata(?string $key = null)
            {
                return null;
            }
        };
        $request = (new ServerRequest())->withUploadedFiles([
            'file' => new UploadedFile($stream, 10, UPLOAD_ERR_OK, 'a.png', 'image/png'),
        ]);
        $before = $this->blockbergTempFiles();

        $response = $this->upload($this->container(), $request);

        self::assertSame(422, $response->getStatusCode());
        self::assertSame(['error' => 'The uploaded file could not be read.'], $this->json($response));
        self::assertSame($before, $this->blockbergTempFiles());
    }

    private function streamRequest(string $bytes, string $name, string $type): ServerRequest
    {
        $resource = fopen('php://temp', 'r+b');
        fwrite($resource, $bytes);

        return (new ServerRequest())->withUploadedFiles([
            'file' => new UploadedFile(new Stream($resource), strlen($bytes), UPLOAD_ERR_OK, $name, $type),
        ]);
    }

    /**
     * @return list<string> the temporary files the action creates (the test's own directory is not among them
     *                      when listed after setUp, as it is created before the first listing)
     */
    private function blockbergTempFiles(): array
    {
        $files = glob(sys_get_temp_dir() . '/blockberg*') ?: [];
        sort($files);

        return $files;
    }

    private function upload(ContainerInterface $container, ServerRequest $request): ResponseInterface
    {
        return $container->get(MediaUploadAction::class)($request);
    }

    private function request(string $path, string $name, string $type): ServerRequest
    {
        return (new ServerRequest())->withUploadedFiles([
            'file' => new UploadedFile($path, (int) filesize($path), UPLOAD_ERR_OK, $name, $type),
        ]);
    }

    private function tempFile(string $bytes): string
    {
        $path = $this->directory . '/upload-' . bin2hex(random_bytes(4));
        file_put_contents($path, $bytes);

        return $path;
    }

    /**
     * @return array<string, mixed>
     */
    private function json(ResponseInterface $response): array
    {
        return json_decode((string) $response->getBody(), true, flags: JSON_THROW_ON_ERROR);
    }
}
