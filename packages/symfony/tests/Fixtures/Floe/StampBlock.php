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

use Blockberg\Core\Parser\Block;
use Blockberg\Core\Renderer\DynamicBlockInterface;

final class StampBlock implements DynamicBlockInterface
{
    public function __construct(private readonly Stamper $stamper)
    {
    }

    public function name(): string
    {
        return 'acme/stamp';
    }

    public function render(Block $block, string $innerHtml): string
    {
        $label = htmlspecialchars((string) ($block->attributes['label'] ?? ''), ENT_QUOTES);

        return '<aside class="stamp">' . $this->stamper->stamp . ': ' . $label . '</aside>';
    }
}
