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

use Blockberg\Core\Blockberg;
use Blockberg\Core\Parser\Block;
use Blockberg\Core\Parser\BlockParser;
use Blockberg\Core\Parser\BlockSerializer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Very long attributes, very deep nesting and many broken delimiters: no exception, no lost byte, and time that
 * grows with the size of the document.
 */
final class BlockParserLimitsTest extends TestCase
{
    private const MAX_DEPTH = 200;

    /**
     * @return iterable<string, array{int}>
     */
    public static function attributeSizes(): iterable
    {
        yield '100 KB' => [100 * 1024];
        yield '1 MB' => [1024 * 1024];
    }

    #[DataProvider('attributeSizes')]
    public function testParsesVeryLongAttributesAsABlockAndKeepsTheLaterBlocks(int $size): void
    {
        $json = '{"note":"' . str_repeat('x-', intdiv($size, 2)) . '"}';
        $document = '<!-- wp:paragraph ' . $json . ' --><p>a</p><!-- /wp:paragraph -->'
            . '<!-- wp:spacer {"height":"40px"} /-->'
            . '<!-- wp:more /-->';

        $blocks = (new BlockParser())->parse($document);

        self::assertCount(3, $blocks);
        self::assertSame('core/paragraph', $blocks[0]->name);
        self::assertSame($size, strlen((string) $blocks[0]->attributes['note']));
        self::assertSame('core/spacer', $blocks[1]->name);
        self::assertSame('core/more', $blocks[2]->name);
        self::assertSame($document, (new BlockSerializer())->serialize($blocks));
    }

    #[DataProvider('attributeSizes')]
    public function testParsesVeryLongVoidBlockAttributes(int $size): void
    {
        $document = '<!-- wp:acme/data {"d":"' . str_repeat('y', $size) . '"} /--><!-- wp:more /-->';

        $blocks = (new BlockParser())->parse($document);

        self::assertSame(['acme/data', 'core/more'], array_map(static fn (Block $b): ?string => $b->name, $blocks));
        self::assertSame($document, (new BlockSerializer())->serialize($blocks));
    }

    /**
     * @return iterable<string, array{int}>
     */
    public static function depths(): iterable
    {
        yield 'at the limit' => [self::MAX_DEPTH];
        yield 'one over the limit' => [self::MAX_DEPTH + 1];
        yield 'one below the limit' => [self::MAX_DEPTH - 1];
        yield 'far over the limit' => [100000];
    }

    #[DataProvider('depths')]
    public function testDeepNestingParsesRendersAndRoundTrips(int $depth): void
    {
        $document = str_repeat('<!-- wp:group -->', $depth) . 'x' . str_repeat('<!-- /wp:group -->', $depth);

        $blocks = (new BlockParser())->parse($document);

        self::assertCount(1, $blocks);
        self::assertSame('core/group', $blocks[0]->name);
        self::assertSame($document, (new BlockSerializer())->serialize($blocks));
        self::assertStringContainsString('x', Blockberg::render($document));
    }

    #[DataProvider('depths')]
    public function testNestingIsCutAtTheLimitAndTheRestStaysText(int $depth): void
    {
        $document = str_repeat('<!-- wp:group -->', $depth) . 'x' . str_repeat('<!-- /wp:group -->', $depth);

        $levels = 0;
        $block = (new BlockParser())->parse($document)[0] ?? null;
        while ($block !== null) {
            ++$levels;
            $block = $block->innerBlocks[0] ?? null;
        }

        self::assertSame(min($depth, self::MAX_DEPTH), $levels);
    }

    public function testBlocksAfterAnOverDeepBlockAreStillParsed(): void
    {
        $deep = str_repeat('<!-- wp:group -->', 300) . str_repeat('<!-- /wp:group -->', 300);
        $document = $deep . '<!-- wp:paragraph --><p>after</p><!-- /wp:paragraph -->';

        $blocks = (new BlockParser())->parse($document);

        self::assertCount(2, $blocks);
        self::assertSame('core/paragraph', $blocks[1]->name);
        self::assertSame($document, (new BlockSerializer())->serialize($blocks));
    }

    public function testVoidAndMismatchedBlocksBelowTheLimitKeepTheirMeaning(): void
    {
        $document = str_repeat('<!-- wp:group -->', self::MAX_DEPTH)
            . '<!-- wp:spacer /--><!-- /wp:other --><!-- wp:column --><!-- /wp:column -->'
            . str_repeat('<!-- /wp:group -->', self::MAX_DEPTH);

        $blocks = (new BlockParser())->parse($document);

        self::assertCount(1, $blocks);
        self::assertSame($document, (new BlockSerializer())->serialize($blocks));
    }

    public function testMismatchedCloserBelowTheLimitStaysText(): void
    {
        $document = '<!-- wp:group --><!-- wp:column --><p>a</p><!-- /wp:group -->';

        $blocks = (new BlockParser())->parse($document);

        self::assertSame($document, (new BlockSerializer())->serialize($blocks));
        self::assertSame($document, implode('', array_map(static fn (Block $b): string => $b->innerHtml, $blocks)));
        self::assertNull($blocks[0]->name);
    }

    public function testUnclosedBlocksBelowTheLimitStayTextToTheEnd(): void
    {
        $document = '<!-- wp:paragraph --><p>ok</p><!-- /wp:paragraph -->'
            . str_repeat('<!-- wp:group -->', 50) . '<p>tail</p>';

        $blocks = (new BlockParser())->parse($document);

        self::assertCount(2, $blocks);
        self::assertSame('core/paragraph', $blocks[0]->name);
        self::assertNull($blocks[1]->name);
        self::assertSame($document, (new BlockSerializer())->serialize($blocks));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function repeatedBrokenOpeners(): iterable
    {
        yield 'opener with an open brace' => ['<!-- wp:a {'];
        yield 'opener without attributes and without end' => ['<!-- wp:a '];
        yield 'bare comment start' => ['<!--'];
        yield 'opener with empty attributes' => ['<!-- wp:a {} '];
        yield 'brace' => ['{'];
        yield 'closing brace and space' => ['} '];
    }

    #[DataProvider('repeatedBrokenOpeners')]
    public function testManyRepeatedBrokenOpenersFinishQuickly(string $piece): void
    {
        $document = str_repeat($piece, 200000) . '} -->';

        $start = microtime(true);
        $blocks = (new BlockParser())->parse($document);
        $seconds = microtime(true) - $start;

        self::assertSame($document, (new BlockSerializer())->serialize($blocks));
        self::assertLessThan(10.0, $seconds, 'Parsing took ' . round($seconds, 2) . ' s.');
    }
}
