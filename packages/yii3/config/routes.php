<?php

declare(strict_types=1);

use Blockberg\Yii3\Action\MediaUploadAction;
use Yiisoft\Router\Group;
use Yiisoft\Router\Route;

/** @var array $params */

$route = $params['blockberg/yii3']['route'];

return [
    Group::create($route['prefix'])
        ->middleware(...$route['middlewares'])
        ->routes(
            Route::post('/media')
                ->action(MediaUploadAction::class)
                ->name('blockberg/media'),
        ),
];
