<?php

declare(strict_types=1);

namespace Blockberg\Core\Exception;

/**
 * A Block was constructed with inconsistent data. The parser never throws this; only hand-built blocks can.
 */
final class InvalidBlockException extends \InvalidArgumentException
{
}
