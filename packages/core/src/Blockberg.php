<?php

declare(strict_types=1);

namespace Blockberg\Core;

use Blockberg\Core\Parser\Block;
use Blockberg\Core\Parser\BlockParser;

/**
 * The public PHP API: parse saved block content, and (with the renderer, still to come) render it.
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
}
