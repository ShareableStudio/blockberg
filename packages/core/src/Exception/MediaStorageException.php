<?php

declare(strict_types=1);

namespace Blockberg\Core\Exception;

/**
 * A MediaStorageInterface implementation could not store an upload (disk full, permissions, remote storage down).
 * Adapters turn it into an error response; the message may reach the editor user, so keep paths and secrets out.
 */
final class MediaStorageException extends \RuntimeException
{
}
