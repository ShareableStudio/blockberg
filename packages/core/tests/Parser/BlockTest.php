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

namespace Blockberg\Core\Tests\Parser;

use Blockberg\Core\Exception\InvalidBlockException;
use Blockberg\Core\Parser\Block;
use PHPUnit\Framework\TestCase;

final class BlockTest extends TestCase
{
    public function testInnerHtmlConcatenatesStringsAndSkipsPlaceholders(): void
    {
        $child = new Block('core/paragraph', innerContent: ['<p>x</p>']);
        $block = new Block('core/group', innerBlocks: [$child, $child], innerContent: ['<div>', null, 'mid', null, '</div>']);

        self::assertSame('<div>mid</div>', $block->innerHtml);
    }

    public function testFreeformBlockHasNullNameAndKeepsHtml(): void
    {
        $block = Block::freeform("\n\n");

        self::assertNull($block->name);
        self::assertTrue($block->isFreeform());
        self::assertSame("\n\n", $block->innerHtml);
        self::assertSame(["\n\n"], $block->innerContent);
        self::assertSame([], $block->attributes);
        self::assertSame([], $block->innerBlocks);
    }

    public function testNamedBlockIsNotFreeform(): void
    {
        self::assertFalse((new Block('core/paragraph', innerContent: ['<p>x</p>']))->isFreeform());
    }

    public function testBlockWithEmptyInnerContentIsVoid(): void
    {
        self::assertTrue((new Block('core/spacer', ['height' => '40px']))->isVoid());
    }

    public function testBlockWithEmptyStringInnerContentIsNotVoid(): void
    {
        self::assertFalse((new Block('core/paragraph', innerContent: ['']))->isVoid());
    }

    public function testFreeformBlockIsNeverVoid(): void
    {
        self::assertFalse(Block::freeform('')->isVoid());
    }

    public function testWithAttributesReturnsNewBlockAndKeepsTheRest(): void
    {
        $child = new Block('core/paragraph', innerContent: ['<p>x</p>']);
        $original = new Block('core/group', ['a' => 1], [$child], ['<div>', null, '</div>'], '{"a":1}');

        $changed = $original->withAttributes(['b' => 2]);

        self::assertNotSame($original, $changed);
        self::assertSame('core/group', $changed->name);
        self::assertSame(['b' => 2], $changed->attributes);
        self::assertSame([$child], $changed->innerBlocks);
        self::assertSame(['<div>', null, '</div>'], $changed->innerContent);
        self::assertNull($changed->attributesJson);
    }

    public function testWithAttributesLeavesOriginalUntouched(): void
    {
        $original = new Block('core/group', ['a' => 1], [], ['<div></div>'], '{"a":1}');

        $original->withAttributes(['b' => 2]);

        self::assertSame(['a' => 1], $original->attributes);
        self::assertSame('{"a":1}', $original->attributesJson);
    }

    public function testThrowsWhenPlaceholdersExceedInnerBlocks(): void
    {
        $this->expectException(InvalidBlockException::class);

        new Block('core/group', innerContent: ['<div>', null, '</div>']);
    }

    public function testThrowsWhenInnerBlocksExceedPlaceholders(): void
    {
        $this->expectException(InvalidBlockException::class);

        new Block('core/group', innerBlocks: [new Block('core/spacer')], innerContent: ['<div></div>']);
    }

    public function testThrowsWhenInnerBlocksGivenWithoutInnerContent(): void
    {
        $this->expectException(InvalidBlockException::class);

        new Block('core/group', innerBlocks: [new Block('core/spacer')]);
    }

    public function testThrowsWhenFreeformBlockHasAttributes(): void
    {
        $this->expectException(InvalidBlockException::class);

        new Block(null, ['a' => 1], [], ['text']);
    }

    public function testThrowsWhenFreeformBlockHasInnerBlocks(): void
    {
        $this->expectException(InvalidBlockException::class);

        new Block(null, [], [new Block('core/spacer')], [null]);
    }

    public function testInvalidBlockExceptionIsAnInvalidArgumentException(): void
    {
        self::assertInstanceOf(\InvalidArgumentException::class, new InvalidBlockException('x'));
    }
}
