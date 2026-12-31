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

namespace Blockberg\Laravel\Tests\Fixtures;

use Blockberg\Laravel\Casts\BlockContent;
use Illuminate\Database\Eloquent\Model;

final class Post extends Model
{
    protected $guarded = [];

    protected $casts = ['content' => BlockContent::class];
}
