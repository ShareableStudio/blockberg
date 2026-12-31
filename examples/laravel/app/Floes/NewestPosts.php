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

namespace App\Floes;

use App\Models\Post;
use Blockberg\Core\Floe\EditorScriptInterface;
use Blockberg\Core\Floe\RenderedBlocksInterface;
use Blockberg\Core\Parser\Block;
use Blockberg\Core\Renderer\DynamicBlockInterface;

/**
 * A Floe: links to the newest posts, current every time a page is shown. A small Floe can be its own block.
 */
final class NewestPosts implements EditorScriptInterface, RenderedBlocksInterface, DynamicBlockInterface
{
    public function editorScript(): string
    {
        return asset('floes/newest-posts.js');
    }

    public function renderedBlocks(): iterable
    {
        return [$this];
    }

    public function name(): string
    {
        return 'example/newest-posts';
    }

    public function render(Block $block, string $innerHtml): string
    {
        // Attributes come from the saved content: never use them unchecked.
        $count = $block->attributes['count'] ?? null;
        $count = is_int($count) ? min(10, max(1, $count)) : 3;

        $items = '';
        foreach (Post::query()->latest('id')->limit($count)->get(['id', 'title']) as $post) {
            $items .= '<li><a href="' . e(route('posts.show', $post)) . '">' . e($post->title) . '</a></li>';
        }

        return '<ul class="wp-block-example-newest-posts">' . $items . '</ul>';
    }
}
