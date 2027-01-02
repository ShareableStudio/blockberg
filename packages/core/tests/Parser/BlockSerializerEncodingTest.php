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

use Blockberg\Core\Parser\Block;
use Blockberg\Core\Parser\BlockParser;
use Blockberg\Core\Parser\BlockSerializer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class BlockSerializerEncodingTest extends TestCase
{
    /**
     * @param array<string, mixed> $attributes
     */
    #[DataProvider('attributes')]
    public function testWhatIsWrittenReadsBackTheSame(array $attributes): void
    {
        $saved = (new BlockSerializer())->serialize([new Block('core/x', $attributes)]);

        self::assertSame($attributes, (new BlockParser())->parse($saved)[0]->attributes);
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function attributes(): iterable
    {
        yield 'ends in a backslash' => [['a' => 'x<y', 'b' => 'C:\\', 'c' => 'd']];
        yield 'two backslashes' => [['a' => '\\\\', 'b' => 'c']];
        yield 'backslash and quote' => [['a' => '\\"', 'b' => '"\\']];
        yield 'looks like an escape' => [['a' => '\\u0022', 'b' => '\\n']];
        yield 'end of a comment' => [['a' => '--> \\--> <!-- &']];
    }

    public function testAnEmptyObjectStaysAnObjectWhenOtherAttributesChange(): void
    {
        $block = (new BlockParser())->parse('<!-- wp:x {"style":{},"list":[],"deep":{"in":{},"items":[{}]},"a":1} /-->')[0];

        $changed = $block->withAttributes(['a' => 2] + $block->attributes)->withAttributes(['a' => 3] + $block->attributes);

        self::assertSame(
            '<!-- wp:x {"a":3,"style":{},"list":[],"deep":{"in":{},"items":[{}]}} /-->',
            (new BlockSerializer())->serialize([$changed]),
        );
    }
}
