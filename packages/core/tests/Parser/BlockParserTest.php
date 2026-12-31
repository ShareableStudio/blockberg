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
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class BlockParserTest extends TestCase
{
    public function testEmptyStringGivesNoBlocks(): void
    {
        self::assertSame([], (new BlockParser())->parse(''));
    }

    public function testWhitespaceOnlyIsOneFreeformBlock(): void
    {
        $blocks = (new BlockParser())->parse("  \n\t");

        self::assertCount(1, $blocks);
        self::assertTrue($blocks[0]->isFreeform());
        self::assertSame("  \n\t", $blocks[0]->innerHtml);
    }

    public function testPlainHtmlIsOneFreeformBlock(): void
    {
        $blocks = (new BlockParser())->parse('<p>No blocks here</p>');

        self::assertCount(1, $blocks);
        self::assertNull($blocks[0]->name);
        self::assertSame('<p>No blocks here</p>', $blocks[0]->innerHtml);
    }

    public function testParsesSimpleBlock(): void
    {
        $blocks = (new BlockParser())->parse('<!-- wp:paragraph --><p>Hello</p><!-- /wp:paragraph -->');

        self::assertCount(1, $blocks);
        self::assertSame('core/paragraph', $blocks[0]->name);
        self::assertSame([], $blocks[0]->attributes);
        self::assertSame(['<p>Hello</p>'], $blocks[0]->innerContent);
        self::assertSame('<p>Hello</p>', $blocks[0]->innerHtml);
        self::assertSame([], $blocks[0]->innerBlocks);
        self::assertFalse($blocks[0]->isVoid());
        self::assertFalse($blocks[0]->isFreeform());
    }

    public function testNameWithoutNamespaceGetsCorePrefix(): void
    {
        $blocks = (new BlockParser())->parse('<!-- wp:list-item --><li>x</li><!-- /wp:list-item -->');

        self::assertSame('core/list-item', $blocks[0]->name);
    }

    public function testNamespacedNameIsKept(): void
    {
        $blocks = (new BlockParser())->parse('<!-- wp:acme/hero --><div>x</div><!-- /wp:acme/hero -->');

        self::assertSame('acme/hero', $blocks[0]->name);
    }

    public function testExplicitCoreNamespaceIsKept(): void
    {
        $blocks = (new BlockParser())->parse('<!-- wp:core/paragraph --><p>x</p><!-- /wp:core/paragraph -->');

        self::assertSame('core/paragraph', $blocks[0]->name);
    }

    public function testDecodesAttributesAndKeepsOriginalJson(): void
    {
        $json = '{"level":3,"className":"big","nested":{"a":[1,2]}}';
        $blocks = (new BlockParser())->parse('<!-- wp:heading ' . $json . ' --><h3>T</h3><!-- /wp:heading -->');

        self::assertSame(['level' => 3, 'className' => 'big', 'nested' => ['a' => [1, 2]]], $blocks[0]->attributes);
        self::assertSame($json, $blocks[0]->attributesJson);
    }

    public function testBlockWithoutAttributesHasNoOriginalJson(): void
    {
        $blocks = (new BlockParser())->parse('<!-- wp:paragraph --><p>x</p><!-- /wp:paragraph -->');

        self::assertNull($blocks[0]->attributesJson);
    }

    public function testVoidBlockHasEmptyInnerContent(): void
    {
        $blocks = (new BlockParser())->parse('<!-- wp:spacer {"height":"40px"} /-->');

        self::assertCount(1, $blocks);
        self::assertSame('core/spacer', $blocks[0]->name);
        self::assertSame(['height' => '40px'], $blocks[0]->attributes);
        self::assertSame([], $blocks[0]->innerContent);
        self::assertSame('', $blocks[0]->innerHtml);
        self::assertTrue($blocks[0]->isVoid());
    }

    public function testVoidBlockWithoutAttributes(): void
    {
        $blocks = (new BlockParser())->parse('<!-- wp:more /-->');

        self::assertSame('core/more', $blocks[0]->name);
        self::assertTrue($blocks[0]->isVoid());
    }

    public function testOpenAndCloseWithNothingBetweenIsNotVoid(): void
    {
        $blocks = (new BlockParser())->parse('<!-- wp:separator --><!-- /wp:separator -->');

        self::assertSame([''], $blocks[0]->innerContent);
        self::assertFalse($blocks[0]->isVoid());
    }

    public function testInnerContentHasNullPerInnerBlockInOrder(): void
    {
        $document = '<!-- wp:group --><div><!-- wp:paragraph --><p>a</p><!-- /wp:paragraph -->'
            . 'mid<!-- wp:paragraph --><p>b</p><!-- /wp:paragraph --></div><!-- /wp:group -->';

        $group = (new BlockParser())->parse($document)[0];

        self::assertSame(['<div>', null, 'mid', null, '</div>'], $group->innerContent);
        self::assertSame('<div>mid</div>', $group->innerHtml);
        self::assertCount(2, $group->innerBlocks);
        self::assertSame('<p>a</p>', $group->innerBlocks[0]->innerHtml);
        self::assertSame('<p>b</p>', $group->innerBlocks[1]->innerHtml);
    }

    public function testAdjacentInnerBlocksHaveNoTextBetweenPlaceholders(): void
    {
        $document = '<!-- wp:group --><!-- wp:more /--><!-- wp:more /--><!-- /wp:group -->';

        $group = (new BlockParser())->parse($document)[0];

        self::assertSame([null, null], $group->innerContent);
        self::assertCount(2, $group->innerBlocks);
    }

    public function testParsesDeeplyNestedBlocks(): void
    {
        $document = '<!-- wp:columns --><div><!-- wp:column {"width":"50%"} --><div>'
            . '<!-- wp:image {"id":7} --><figure><img src="/a.jpg" alt=""/></figure><!-- /wp:image -->'
            . '</div><!-- /wp:column --></div><!-- /wp:columns -->';

        $columns = (new BlockParser())->parse($document)[0];

        self::assertSame('core/columns', $columns->name);
        $column = $columns->innerBlocks[0];
        self::assertSame('core/column', $column->name);
        self::assertSame(['width' => '50%'], $column->attributes);
        $image = $column->innerBlocks[0];
        self::assertSame('core/image', $image->name);
        self::assertSame(['id' => 7], $image->attributes);
        self::assertSame([], $image->innerBlocks);
    }

    public function testFreeformHtmlBetweenBlocksBecomesBlocksWithNullName(): void
    {
        $document = "<!-- wp:paragraph --><p>a</p><!-- /wp:paragraph -->\n\n<!-- wp:more /-->\n<p>tail</p>";

        $blocks = (new BlockParser())->parse($document);

        self::assertSame(['core/paragraph', null, 'core/more', null], self::names($blocks));
        self::assertSame("\n\n", $blocks[1]->innerHtml);
        self::assertSame("\n<p>tail</p>", $blocks[3]->innerHtml);
    }

    public function testFreeformHtmlBeforeFirstBlockIsKept(): void
    {
        $blocks = (new BlockParser())->parse('<p>intro</p><!-- wp:more /-->');

        self::assertSame([null, 'core/more'], self::names($blocks));
        self::assertSame('<p>intro</p>', $blocks[0]->innerHtml);
    }

    public function testOrdinaryCommentsAreContentNotDelimiters(): void
    {
        $blocks = (new BlockParser())->parse('<!-- note --><!-- wp:paragraph --><p>x<!-- aside --></p><!-- /wp:paragraph -->');

        self::assertSame([null, 'core/paragraph'], self::names($blocks));
        self::assertSame('<!-- note -->', $blocks[0]->innerHtml);
        self::assertSame('<p>x<!-- aside --></p>', $blocks[1]->innerHtml);
    }

    public function testMultibyteTextIsPreserved(): void
    {
        $text = '<p>Grüße — 日本語 ✓ 🎉</p>';
        $blocks = (new BlockParser())->parse('<!-- wp:paragraph -->' . $text . '<!-- /wp:paragraph -->');

        self::assertSame($text, $blocks[0]->innerHtml);
    }

    public function testParserInstanceCanBeReused(): void
    {
        $parser = new BlockParser();

        $first = $parser->parse('<!-- wp:more /-->');
        $second = $parser->parse('<!-- wp:paragraph --><p>x</p><!-- /wp:paragraph -->');

        self::assertSame(['core/more'], self::names($first));
        self::assertSame(['core/paragraph'], self::names($second));
    }

    public function testParserInstanceIsReusableAfterUnclosedBlock(): void
    {
        $parser = new BlockParser();

        $parser->parse('<!-- wp:group -->');
        $blocks = $parser->parse('<!-- wp:more /-->');

        self::assertSame(['core/more'], self::names($blocks));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function malformedDocuments(): iterable
    {
        yield 'invalid JSON attributes' => ['<!-- wp:paragraph {nope} --><p>x</p><!-- /wp:paragraph -->'];
        yield 'truncated JSON attributes' => ['<!-- wp:paragraph {"a":1 --><p>x</p><!-- /wp:paragraph -->'];
        yield 'JSON array instead of object' => ['<!-- wp:paragraph [1,2] --><p>x</p><!-- /wp:paragraph -->'];
        yield 'invalid JSON on a void block' => ['<!-- wp:spacer {oops} /-->'];
        yield 'closer without opener' => ['<p>a</p><!-- /wp:paragraph --><p>b</p>'];
        yield 'closer with attributes' => ['<!-- wp:paragraph --><p>x</p><!-- /wp:paragraph {"a":1} -->'];
    }

    #[DataProvider('malformedDocuments')]
    public function testMalformedDelimitersStayHtmlAndNothingIsDropped(string $document): void
    {
        $blocks = (new BlockParser())->parse($document);

        self::assertNotSame([], $blocks);
        self::assertSame($document, implode('', array_map(static fn (Block $b): string => $b->innerHtml, $blocks)));
    }

    public function testInvalidJsonDelimiterIsOneFreeformBlock(): void
    {
        $document = '<!-- wp:paragraph {nope} --><p>x</p><!-- /wp:paragraph -->';

        $blocks = (new BlockParser())->parse($document);

        self::assertCount(1, $blocks);
        self::assertNull($blocks[0]->name);
        self::assertSame($document, $blocks[0]->innerHtml);
    }

    public function testCloserWithoutOpenerIsFreeformHtml(): void
    {
        $document = '<p>a</p><!-- /wp:paragraph -->';

        $blocks = (new BlockParser())->parse($document);

        self::assertCount(1, $blocks);
        self::assertNull($blocks[0]->name);
        self::assertSame($document, $blocks[0]->innerHtml);
    }

    public function testObjectWithNumericKeysIsStillAnObjectOfAttributes(): void
    {
        $blocks = (new BlockParser())->parse('<!-- wp:x {"0":"a"} /-->');

        self::assertCount(1, $blocks);
        self::assertSame('core/x', $blocks[0]->name);
        self::assertFalse($blocks[0]->isFreeform());
        self::assertSame([0 => 'a'], $blocks[0]->attributes);
    }

    public function testCloserAfterAVoidBlockIsFreeformHtml(): void
    {
        $blocks = (new BlockParser())->parse('<!-- wp:more /--><!-- /wp:more -->');

        self::assertSame(['core/more', null], self::names($blocks));
        self::assertSame('<!-- /wp:more -->', $blocks[1]->innerHtml);
    }

    public function testCloserWithOtherNameStaysInsideTheOpenBlock(): void
    {
        $blocks = (new BlockParser())->parse('<!-- wp:paragraph --><p>a</p><!-- /wp:image --><!-- /wp:paragraph -->');

        self::assertSame(['core/paragraph'], self::names($blocks));
        self::assertSame('<p>a</p><!-- /wp:image -->', $blocks[0]->innerHtml);
    }

    public function testInvalidInnerDelimiterStaysInsideTheOuterBlock(): void
    {
        $document = '<!-- wp:group --><!-- wp:paragraph {bad} --><p>x</p><!-- /wp:paragraph --><!-- /wp:group -->';

        $blocks = (new BlockParser())->parse($document);

        self::assertSame(['core/group'], self::names($blocks));
        self::assertSame([], $blocks[0]->innerBlocks);
        self::assertSame(
            '<!-- wp:paragraph {bad} --><p>x</p><!-- /wp:paragraph -->',
            $blocks[0]->innerHtml,
        );
    }

    public function testInvalidJsonDoesNotSwallowFollowingDelimiters(): void
    {
        $blocks = (new BlockParser())->parse('<!-- wp:paragraph {bad} --><!-- wp:more /-->');

        self::assertSame([null, 'core/more'], self::names($blocks));
        self::assertSame('<!-- wp:paragraph {bad} -->', $blocks[0]->innerHtml);
    }

    public function testUnclosedOpenerBecomesOneFreeformBlockToTheEnd(): void
    {
        $unclosed = '<!-- wp:paragraph {"a":1} --><p>never closed</p> tail';

        $blocks = (new BlockParser())->parse('<p>before</p>' . $unclosed);

        self::assertSame([null, null], self::names($blocks));
        self::assertSame('<p>before</p>', $blocks[0]->innerHtml);
        self::assertSame($unclosed, $blocks[1]->innerHtml);
    }

    public function testUnclosedOpenerKeepsEarlierCompleteBlocks(): void
    {
        $document = '<!-- wp:heading --><h2>T</h2><!-- /wp:heading --><!-- wp:group --><p>open</p>';

        $blocks = (new BlockParser())->parse($document);

        self::assertSame(['core/heading', null], self::names($blocks));
        self::assertSame('<!-- wp:group --><p>open</p>', $blocks[1]->innerHtml);
    }

    public function testUnclosedOuterOpenerSwallowsNestedBlocksVerbatim(): void
    {
        $rest = '<!-- wp:group --><div><!-- wp:paragraph --><p>a</p><!-- /wp:paragraph --></div>';

        $blocks = (new BlockParser())->parse('<!-- wp:more /-->' . $rest);

        self::assertSame(['core/more', null], self::names($blocks));
        self::assertSame($rest, $blocks[1]->innerHtml);
    }

    public function testUnclosedInnerOpenerSwallowsFromTheOutermostOpener(): void
    {
        $rest = '<!-- wp:group --><div><!-- wp:paragraph --><p>a</p></div><!-- /wp:group -->';

        $blocks = (new BlockParser())->parse($rest);

        self::assertSame([null], self::names($blocks));
        self::assertSame($rest, $blocks[0]->innerHtml);
    }

    /**
     * @param list<Block> $blocks
     *
     * @return list<string|null>
     */
    private static function names(array $blocks): array
    {
        return array_map(static fn (Block $block): ?string => $block->name, $blocks);
    }
}
