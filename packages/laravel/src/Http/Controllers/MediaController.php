<?php

declare(strict_types=1);

namespace Blockberg\Laravel\Http\Controllers;

use Blockberg\Core\Exception\MediaStorageException;
use Blockberg\Core\Exception\MediaValidationException;
use Blockberg\Core\Media\MediaStorageInterface;
use Blockberg\Core\Media\MediaValidator;
use Blockberg\Core\Media\UploadedMedia;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;

/**
 * The editor's upload endpoint (route `blockberg.media`): takes the file from the `file` field, validates it with
 * core's MediaValidator and stores it. Answers core's MediaItem JSON, or `{"error": "…"}` with 422 / 500.
 *
 * @internal wired by BlockbergServiceProvider
 */
final class MediaController
{
    public function __invoke(
        Request $request,
        MediaValidator $validator,
        MediaStorageInterface $storage,
        ExceptionHandler $exceptions,
    ): JsonResponse {
        $file = $request->file('file');

        // Files over PHP's upload_max_filesize / post_max_size arrive here as invalid uploads.
        if (!$file instanceof UploadedFile || !$file->isValid()) {
            return new JsonResponse(['error' => 'No file was uploaded.'], 422);
        }

        $upload = new UploadedMedia(
            $file->getPathname(),
            $file->getClientOriginalName(),
            $file->getClientMimeType(),
            (int) $file->getSize(),
        );

        try {
            $item = $storage->store($validator->validate($upload));
        } catch (MediaValidationException $e) {
            return new JsonResponse(['error' => $e->getMessage()], 422);
        } catch (MediaStorageException $e) {
            $exceptions->report($e);

            return new JsonResponse(['error' => 'The file could not be stored.'], 500);
        }

        return new JsonResponse($item->toArray());
    }
}
