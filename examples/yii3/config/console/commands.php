<?php

declare(strict_types=1);

use App\Console;

return [
    'hello' => Console\HelloCommand::class,
    'app:setup' => Console\SetupCommand::class,
];
