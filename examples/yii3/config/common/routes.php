<?php

declare(strict_types=1);

use App\Web\Login\LoginPages;
use App\Web\Post\PostPages;
use Yiisoft\Auth\Middleware\Authentication;
use Yiisoft\Router\Group;
use Yiisoft\Router\Route;

return [
    Route::get('/')
        ->action(static fn (Yiisoft\Router\UrlGeneratorInterface $urls, Psr\Http\Message\ResponseFactoryInterface $responses) => $responses
            ->createResponse(302)
            ->withHeader('Location', $urls->generate('post/index')))
        ->name('home'),
    Route::methods(['GET', 'POST'], '/login')->action([LoginPages::class, 'login'])->name('login'),
    Route::post('/logout')->action([LoginPages::class, 'logout'])->name('logout'),

    // The pages with the editor are for logged-in users only; the upload route gets the same middleware through
    // the blockberg/yii3 params (config/common/params.php).
    Group::create('/posts')
        ->middleware(Authentication::class)
        ->routes(
            Route::get('')->action([PostPages::class, 'index'])->name('post/index'),
            Route::methods(['GET', 'POST'], '/new')->action([PostPages::class, 'form'])->name('post/new'),
            Route::get('/{id:\d+}')->action([PostPages::class, 'show'])->name('post/show'),
            Route::methods(['GET', 'POST'], '/{id:\d+}/edit')->action([PostPages::class, 'form'])->name('post/edit'),
        ),
];
