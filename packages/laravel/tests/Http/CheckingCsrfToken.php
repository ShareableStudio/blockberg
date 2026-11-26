<?php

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
