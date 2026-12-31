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

// Mock upload endpoint for the demo page, run by PHP's built-in server (make demo). It stores nothing: the
// response points at a data: URL of the uploaded file. Follows the upload contract the adapters implement:
// 200 { id, url, alt, width, height, mime }, or 4xx { "error": "<message>" }.

const DEMO_CSRF_HEADER = 'HTTP_X_CSRF_TOKEN';
const DEMO_CSRF_TOKEN = 'demo-token';
const DEMO_MAX_SIZE = 2 * 1024 * 1024;

/**
 * @param array<string, mixed> $body
 */
function demoRespond(int $status, array $body): void
{
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($body, JSON_UNESCAPED_SLASHES);
}

function demoUpload(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        demoRespond(405, ['error' => 'Use POST.']);
        return;
    }
    if (($_SERVER[DEMO_CSRF_HEADER] ?? '') !== DEMO_CSRF_TOKEN) {
        demoRespond(403, ['error' => 'Missing or wrong CSRF token.']);
        return;
    }

    $file = $_FILES['file'] ?? null;
    $error = is_array($file) ? ($file['error'] ?? UPLOAD_ERR_NO_FILE) : UPLOAD_ERR_NO_FILE;
    // PHP's own limit (upload_max_filesize, 2 MB by default) rejects big files before the check below.
    if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
        demoRespond(413, ['error' => 'The demo endpoint accepts files up to 2 MB.']);
        return;
    }
    if (!is_array($file) || $error !== UPLOAD_ERR_OK) {
        demoRespond(422, ['error' => 'No file received.']);
        return;
    }
    if ($file['size'] > DEMO_MAX_SIZE) {
        demoRespond(413, ['error' => 'The demo endpoint accepts files up to 2 MB.']);
        return;
    }

    $mime = (string) (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!str_starts_with($mime, 'image/')) {
        demoRespond(415, ['error' => 'The demo endpoint accepts images only.']);
        return;
    }

    $size = @getimagesize($file['tmp_name']);
    $bytes = (string) file_get_contents($file['tmp_name']);

    demoRespond(200, [
        'id' => substr(sha1($bytes), 0, 12),
        'url' => 'data:' . $mime . ';base64,' . base64_encode($bytes),
        'alt' => '',
        'width' => $size !== false ? $size[0] : null,
        'height' => $size !== false ? $size[1] : null,
        'mime' => $mime,
    ]);
}

demoUpload();
