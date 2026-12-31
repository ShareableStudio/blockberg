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

use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;

/**
 * The application's CSRF middleware, without its "skip while running unit tests" shortcut.
 */
final class CheckingCsrfToken extends ValidateCsrfToken
{
    protected function runningUnitTests()
    {
        return false;
    }
}
