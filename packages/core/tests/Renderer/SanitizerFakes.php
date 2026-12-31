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

namespace Blockberg\Core\Tests\Renderer;

use Blockberg\Core\Parser\Block;
use Blockberg\Core\Parser\BlockParser;
use Blockberg\Core\Registry\BlockRegistry;
use Blockberg\Core\Renderer\DynamicBlockInterface;
use Blockberg\Core\Renderer\Renderer;
use Blockberg\Core\Renderer\SanitizerInterface;

/**
 * Fake sanitizers and render helpers shared by the sanitizer tests.
 */
final class SanitizerFakes
{
    /**
     * @param \Closure(string, Block): string $callback
     */
    public static function sanitizer(\Closure $callback): SanitizerInterface
    {
        return new class ($callback) implements SanitizerInterface {
            /** @var list<array{string, Block}> */
            public array $calls = [];

            public function __construct(private readonly \Closure $callback)
            {
            }

            public function sanitize(string $html, Block $block): string
            {
                $this->calls[] = [$html, $block];

                return ($this->callback)($html, $block);
            }
        };
    }

    public static function recorder(): SanitizerInterface
    {
        return self::sanitizer(static fn (string $html): string => $html);
    }

    public static function scriptStripper(): SanitizerInterface
    {
        return self::sanitizer(static function (string $html): string {
            $html = (string) preg_replace('~<script\b[^>]*>.*?</script>~is', '', $html);

            return (string) preg_replace('~\son[a-z]+="[^"]*"~i', '', $html);
        });
    }

    public static function render(string $markup, SanitizerInterface $sanitizer, ?BlockRegistry $registry = null): string
    {
        return (new Renderer($registry, null, $sanitizer))->render((new BlockParser())->parse($markup));
    }

    /**
     * @return list<array{string, Block}>
     */
    public static function calls(SanitizerInterface $sanitizer): array
    {
        /** @var object{calls: list<array{string, Block}>} $sanitizer */
        return $sanitizer->calls;
    }

    /**
     * @param \Closure(Block, string): string $callback
     */
    public static function dynamicType(string $name, \Closure $callback): DynamicBlockInterface
    {
        return new class ($name, $callback) implements DynamicBlockInterface {
            public function __construct(private readonly string $name, private readonly \Closure $callback)
            {
            }

            public function name(): string
            {
                return $this->name;
            }

            public function render(Block $block, string $innerHtml): string
            {
                return ($this->callback)($block, $innerHtml);
            }
        };
    }
}
