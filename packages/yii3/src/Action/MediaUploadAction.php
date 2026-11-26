<?php

declare(strict_types=1);

namespace Blockberg\Yii3\Action;

use Blockberg\Core\Exception\MediaStorageException;
use Blockberg\Core\Exception\MediaValidationException;
use Blockberg\Core\Media\MediaStorageInterface;
use Blockberg\Core\Media\MediaValidator;
use Blockberg\Core\Media\UploadedMedia;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\UploadedFileInterface;
use Psr\Log\LoggerInterface;

/**
 * The editor's upload endpoint (route `blockberg/media`): takes the file from the `file` field, validates it
 * with core's MediaValidator and stores it. Answers core's MediaItem JSON, or `{"error": "…"}` with 422 / 500.
 * CSRF and access checks are the route's middlewares (params `blockberg/yii3.route.middlewares`).
 *
 * @internal wired by config/routes.php
 */
final class MediaUploadAction
{
    public function __construct(
        private readonly MediaValidator $validator,
        private readonly MediaStorageInterface $storage,
        private readonly ResponseFactoryInterface $responseFactory,
        private readonly ?LoggerInterface $logger = null,
    ) {
    }

    public function __invoke(ServerRequestInterface $request): ResponseInterface
    {
        $file = $request->getUploadedFiles()['file'] ?? null;

        // Files over PHP's upload_max_filesize / post_max_size arrive here as failed uploads.
        if (!$file instanceof UploadedFileInterface || $file->getError() !== UPLOAD_ERR_OK) {
            return $this->json(['error' => 'No file was uploaded.'], 422);
        }

        $path = $this->localPath($file);
        if ($path === null) {
            return $this->json(['error' => 'No file was uploaded.'], 422);
        }

        try {
            $item = $this->storage->store($this->validator->validate(new UploadedMedia(
                $path,
                (string) $file->getClientFilename(),
                (string) $file->getClientMediaType(),
                (int) $file->getSize(),
            )));
        } catch (MediaValidationException $e) {
            return $this->json(['error' => $e->getMessage()], 422);
        } catch (MediaStorageException $e) {
            $this->logger?->error('Blockberg could not store an upload: {message}', [
                'message' => $e->getMessage(),
                'exception' => $e,
            ]);

            return $this->json(['error' => 'The file could not be stored.'], 500);
        }

        return $this->json($item->toArray(), 200);
    }

    /**
     * The uploaded file as a path on disk: PHP's temporary file when there is one (the usual SAPI upload).
     */
    private function localPath(UploadedFileInterface $file): ?string
    {
        $uri = $file->getStream()->getMetadata('uri');

        return is_string($uri) && is_file($uri) ? $uri : null;
    }

    /**
     * @param array<string, mixed> $data
     */
    private function json(array $data, int $status): ResponseInterface
    {
        $response = $this->responseFactory->createResponse($status)
            ->withHeader('Content-Type', 'application/json; charset=UTF-8');
        $response->getBody()->write(json_encode($data, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));

        return $response;
    }
}
