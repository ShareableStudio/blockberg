<?php

declare(strict_types=1);

namespace Blockberg\Core;

use Blockberg\Core\Parser\Block;
use Blockberg\Core\Parser\BlockParser;
use Blockberg\Core\Registry\BlockRegistry;
use Blockberg\Core\Renderer\Renderer;

/**
 * The public PHP API: parse saved block content, and render it to front-end HTML.
 *
 * Stateless on purpose (safe in long-running workers): pass the registry with your dynamic block types on each
 * call, or build a Renderer once and reuse it.
 */
final class Blockberg
{
    /**
     * @return list<Block>
     */
    public static function parse(string $content): array
    {
        return (new BlockParser())->parse($content);
    }

    /**
     * @param string|list<Block> $content saved block HTML, or blocks from parse()
     * @param BlockRegistry|null $registry the dynamic block types to render; none means every block renders its
     *                                     saved HTML
     */
    public static function render(string|array $content, ?BlockRegistry $registry = null): string
    {
        $blocks = is_string($content) ? self::parse($content) : $content;

        return (new Renderer($registry))->render($blocks);
    }
}
