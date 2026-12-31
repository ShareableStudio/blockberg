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

namespace Blockberg\Symfony\Tests\Fixtures\Floe;

use Blockberg\Core\Floe\EditorScriptInterface;
use Blockberg\Core\Floe\RenderedBlocksInterface;

/**
 * A Floe with a script and a block; the container makes it, its block and the block's dependency.
 */
final class StampFloe implements EditorScriptInterface, RenderedBlocksInterface
{
    public function __construct(private readonly StampBlock $block)
    {
    }

    public function editorScript(): string
    {
        return '/floes/stamp.js';
    }

    public function renderedBlocks(): iterable
    {
        return [$this->block];
    }
}
