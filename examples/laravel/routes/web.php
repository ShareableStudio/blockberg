<?php

use App\Http\Controllers\PostController;
use Illuminate\Support\Facades\Route;

// The demo opens straight in the page builder.
Route::get('/', [PostController::class, 'create']);

Route::resource('posts', PostController::class)->except(['destroy']);
