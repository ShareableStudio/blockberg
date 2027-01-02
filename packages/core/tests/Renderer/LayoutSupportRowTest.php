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
use Blockberg\Core\Renderer\LayoutSupport;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class LayoutSupportRowTest extends TestCase
{
    /**
     * @param array<string, mixed>  $layout
     * @param array<string, string> $styles
     */
    #[DataProvider('alignments')]
    public function testVerticalAlignment(array $layout, array $styles): void
    {
        self::assertSame($styles, (new LayoutSupport())->resolve(new Block('core/group', ['layout' => $layout]))['styles']);
    }

    /**
     * @return iterable<string, array{array<string, mixed>, array<string, string>}>
     */
    public static function alignments(): iterable
    {
        yield 'row, top' => [['type' => 'flex', 'verticalAlignment' => 'top'], ['align-items' => 'flex-start']];
        yield 'row, stretch' => [['type' => 'flex', 'verticalAlignment' => 'stretch'], ['align-items' => 'stretch']];
        yield 'row, not for a row' => [['type' => 'flex', 'verticalAlignment' => 'space-between'], []];
        yield 'stack, bottom' => [['type' => 'flex', 'orientation' => 'vertical', 'verticalAlignment' => 'bottom'], ['justify-content' => 'flex-end']];
        yield 'stack, space between' => [['type' => 'flex', 'orientation' => 'vertical', 'verticalAlignment' => 'space-between'], ['justify-content' => 'space-between']];
        yield 'not a row' => [['type' => 'default', 'verticalAlignment' => 'top'], []];
        yield 'not a known value' => [['type' => 'flex', 'verticalAlignment' => 'top;color:red'], []];
    }

    /**
     * @param array<string, string> $styles
     */
    #[DataProvider('widths')]
    public function testWidthInARow(mixed $layout, array $styles): void
    {
        $block = new Block('core/paragraph', ['style' => ['layout' => $layout]]);

        self::assertSame($styles, (new LayoutSupport())->childStyles($block));
        self::assertSame([], (new LayoutSupport([]))->childStyles($block));
    }

    /**
     * @return iterable<string, array{mixed, array<string, string>}>
     */
    public static function widths(): iterable
    {
        $size = ['flex-basis' => '200px'];
        $box = ['box-sizing' => 'border-box'];
        yield 'fill' => [['selfStretch' => 'fill', 'flexSize' => null], ['flex-grow' => '1']];
        yield 'at most' => [['selfStretch' => 'fixed', 'flexSize' => '200px'], $size + $box];
        yield 'exactly' => [['selfStretch' => 'fixedNoShrink', 'flexSize' => '200px'], $size + ['flex-shrink' => '0'] + $box];
        yield 'fit' => [['selfStretch' => 'fit', 'flexSize' => '200px'], []];
        yield 'not a size' => [['selfStretch' => 'fixed', 'flexSize' => '1px;color:red'], []];
        yield 'no size' => [['selfStretch' => 'fixed'], []];
        yield 'not an array' => ['fill', []];
    }
}
