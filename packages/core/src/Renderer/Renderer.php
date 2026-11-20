<?php

declare(strict_types=1);

namespace Blockberg\Core\Renderer;

use Blockberg\Core\Parser\Block;

/**
 * Turns parsed blocks into front-end HTML.
 *
 * A static block's output is the HTML the editor saved for it, with each inner block rendered in its place and the
 * `<!-- wp:… -->` delimiters left out. Freeform HTML is output as-is; a void block (`<!-- wp:name /-->`) has no
 * saved HTML and outputs nothing.
 */
final class Renderer
{
    /**
     * @param list<Block> $blocks
     */
    public function render(array $blocks): string
    {
        $html = '';
        foreach ($blocks as $block) {
            $html .= $this->renderBlock($block);
        }

        return $html;
    }

    public function renderBlock(Block $block): string
    {
        $html = '';
        $index = 0;
        foreach ($block->innerContent as $part) {
            $html .= $part ?? $this->renderBlock($block->innerBlocks[$index++]);
        }

        return $html;
    }
}
