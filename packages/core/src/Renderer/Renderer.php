<?php

declare(strict_types=1);

namespace Blockberg\Core\Renderer;

use Blockberg\Core\Parser\Block;
use Blockberg\Core\Registry\BlockRegistry;

/**
 * Turns parsed blocks into front-end HTML.
 *
 * A static block's output is the HTML the editor saved for it, with each inner block rendered in its place and the
 * `<!-- wp:… -->` delimiters left out. Freeform HTML is output as-is; a void block (`<!-- wp:name /-->`) has no
 * saved HTML and outputs nothing.
 *
 * A block whose type is registered as a DynamicBlockInterface is rendered by that type instead, at any depth.
 *
 * Blocks with layout support (group, columns, buttons …) get their layout classes and styles on their first tag,
 * as WordPress adds them at render time (see LayoutSupport); pass `new LayoutSupport([])` to turn this off.
 */
final class Renderer
{
    private readonly BlockRegistry $registry;
    private readonly LayoutSupport $layout;

    public function __construct(?BlockRegistry $registry = null, ?LayoutSupport $layout = null)
    {
        $this->registry = $registry ?? new BlockRegistry();
        $this->layout = $layout ?? new LayoutSupport();
    }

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

        $type = $block->name === null ? null : $this->registry->get($block->name);
        if ($type instanceof DynamicBlockInterface) {
            $html = $type->render($block, $html);
        }

        if ($block->name === null || !$this->layout->supports($block->name)) {
            return $html;
        }

        $layout = $this->layout->resolve($block);

        return OpeningTag::addTo($html, $layout['classes'], $layout['styles']);
    }
}
