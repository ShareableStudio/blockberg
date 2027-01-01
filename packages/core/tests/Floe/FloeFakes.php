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

namespace Blockberg\Core\Tests\Floe;

use Blockberg\Core\Parser\Block;
use Blockberg\Core\Floe\EditorScriptInterface;
use Blockberg\Core\Floe\FloeInterface;
use Blockberg\Core\Floe\PageAsset;
use Blockberg\Core\Floe\PageAssetsInterface;
use Blockberg\Core\Floe\RenderedBlocksInterface;
use Blockberg\Core\Renderer\DynamicBlockInterface;

/**
 * Small floes and blocks for the Floe tests.
 */
final class FloeFakes
{
    /**
     * A block that prints its `text` attribute, escaped.
     */
    public static function block(string $name, string $tag = 'p'): DynamicBlockInterface
    {
        return new class ($name, $tag) implements DynamicBlockInterface {
            public function __construct(private readonly string $name, private readonly string $tag)
            {
            }

            public function name(): string
            {
                return $this->name;
            }

            public function render(Block $block, string $innerHtml): string
            {
                $text = htmlspecialchars((string) ($block->attributes['text'] ?? ''), ENT_QUOTES);

                return sprintf('<%1$s>%2$s</%1$s>', $this->tag, $text);
            }
        };
    }

    public static function script(string $address): EditorScriptInterface
    {
        return new class ($address) implements EditorScriptInterface {
            public function __construct(private readonly string $address)
            {
            }

            public function editorScript(): string
            {
                return $this->address;
            }
        };
    }

    public static function blocks(DynamicBlockInterface ...$blocks): RenderedBlocksInterface
    {
        return new class ($blocks) implements RenderedBlocksInterface {
            /**
             * @param list<DynamicBlockInterface> $blocks
             */
            public function __construct(private readonly array $blocks)
            {
            }

            public function renderedBlocks(): iterable
            {
                return $this->blocks;
            }
        };
    }

    /**
     * A Floe with both a script and rendered blocks.
     */
    public static function both(string $address, DynamicBlockInterface ...$blocks): EditorScriptInterface&RenderedBlocksInterface
    {
        return new class ($address, $blocks) implements EditorScriptInterface, RenderedBlocksInterface {
            /**
             * @param list<DynamicBlockInterface> $blocks
             */
            public function __construct(private readonly string $address, private readonly array $blocks)
            {
            }

            public function editorScript(): string
            {
                return $this->address;
            }

            public function renderedBlocks(): iterable
            {
                return $this->blocks;
            }
        };
    }

    public static function assets(PageAsset ...$assets): PageAssetsInterface
    {
        return new class (array_values($assets)) implements PageAssetsInterface {
            /**
             * @param list<PageAsset> $assets
             */
            public function __construct(private readonly array $assets)
            {
            }

            public function pageAssets(): array
            {
                return $this->assets;
            }
        };
    }

    /**
     * A Floe that does nothing: it has neither interface.
     */
    public static function bare(): FloeInterface
    {
        return new class () implements FloeInterface {
        };
    }
}
