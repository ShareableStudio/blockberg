<?php

declare(strict_types=1);

namespace Blockberg\Laravel\Tests\Fixtures;

use Blockberg\Laravel\Casts\BlockContent;
use Illuminate\Database\Eloquent\Model;

final class Post extends Model
{
    protected $guarded = [];

    protected $casts = ['content' => BlockContent::class];
}
