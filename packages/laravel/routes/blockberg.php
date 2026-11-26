<?php

declare(strict_types=1);

use Blockberg\Laravel\Http\Controllers\MediaController;
use Illuminate\Support\Facades\Route;

// Loaded by BlockbergServiceProvider inside a group with the configured prefix and middleware (blockberg.route).

Route::post('media', MediaController::class)->name('blockberg.media');
