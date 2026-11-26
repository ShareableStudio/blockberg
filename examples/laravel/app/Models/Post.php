<?php

declare(strict_types=1);

namespace App\Models;

use Blockberg\Laravel\Casts\BlockContent;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['title', 'content'])]
class Post extends Model
{
    protected $casts = [
        'content' => BlockContent::class,
    ];
}
