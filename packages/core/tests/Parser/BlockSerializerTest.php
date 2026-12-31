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

final class BlockSerializerTest extends TestCase
{
    public function testEmptyListSerializesToEmptyString(): void
    {
        self::assertSame('', (new BlockSerializer())->serialize([]));
    }

    public function testFreeformBlockIsWrittenAsIs(): void
    {
        self::assertSame("\n\n<p>x</p>", (new BlockSerializer())->serializeBlock(Block::freeform("\n\n<p>x</p>")));
    }

    public function testCoreNamespaceIsOmitted(): void
    {
        $block = new Block('core/paragraph', innerContent: ['<p>x</p>']);

        self::assertSame(
            '<!-- wp:paragraph --><p>x</p><!-- /wp:paragraph -->',
            (new BlockSerializer())->serializeBlock($block),
        );
    }

    public function testOtherNamespaceIsKept(): void
    {
        $block = new Block('acme/hero', innerContent: ['<div></div>']);

        self::assertSame(
            '<!-- wp:acme/hero --><div></div><!-- /wp:acme/hero -->',
            (new BlockSerializer())->serializeBlock($block),
        );
    }

    public function testVoidBlockWithAndWithoutAttributes(): void
    {
        $serializer = new BlockSerializer();

        self::assertSame('<!-- wp:more /-->', $serializer->serializeBlock(new Block('core/more')));
        self::assertSame(
            '<!-- wp:spacer {"height":"40px"} /-->',
            $serializer->serializeBlock(new Block('core/spacer', ['height' => '40px'])),
        );
    }

    public function testEmptyPairIsNotWrittenAsVoid(): void
    {
        $block = new Block('core/separator', innerContent: ['']);

        self::assertSame('<!-- wp:separator --><!-- /wp:separator -->', (new BlockSerializer())->serializeBlock($block));
    }

    public function testInnerBlocksAreWrittenInPlaceOfPlaceholders(): void
    {
        $a = new Block('core/paragraph', innerContent: ['<p>a</p>']);
        $b = new Block('core/more');
        $group = new Block('core/group', innerBlocks: [$a, $b], innerContent: ['<div>', null, 'mid', null, '</div>']);

        self::assertSame(
            '<!-- wp:group --><div><!-- wp:paragraph --><p>a</p><!-- /wp:paragraph -->mid<!-- wp:more /--></div><!-- /wp:group -->',
            (new BlockSerializer())->serializeBlock($group),
        );
    }

    public function testSerializeConcatenatesBlocks(): void
    {
        $blocks = [Block::freeform("\n"), new Block('core/more'), Block::freeform("\n")];

        self::assertSame("\n<!-- wp:more /-->\n", (new BlockSerializer())->serialize($blocks));
    }

    public function testOriginalAttributeJsonIsReused(): void
    {
        $document = '<!-- wp:heading {"level":3,"className":"a  b"} --><h3>T</h3><!-- /wp:heading -->';

        self::assertSame($document, (new BlockSerializer())->serialize((new BlockParser())->parse($document)));
    }

    public function testNewAttributesAreEncodedWithoutEscapingSlashesOrUnicode(): void
    {
        $block = new Block('core/image', ['url' => '/uploads/a/b.jpg', 'alt' => 'Grüße 日本語 🎉']);

        self::assertSame(
            '<!-- wp:image {"url":"/uploads/a/b.jpg","alt":"Grüße 日本語 🎉"} /-->',
            (new BlockSerializer())->serializeBlock($block),
        );
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function escapedCharacters(): iterable
    {
        yield 'double dash' => ['a--b', '{"a":"a\u002d\u002db"}'];
        yield 'less-than' => ['a<b', '{"a":"a\u003cb"}'];
        yield 'greater-than' => ['a>b', '{"a":"a\u003eb"}'];
        yield 'ampersand' => ['a&b', '{"a":"a\u0026b"}'];
        yield 'double quote' => ['say "hi"', '{"a":"say \u0022hi\u0022"}'];
        yield 'comment closer' => ['x-->y', '{"a":"x\u002d\u002d\u003ey"}'];
        yield 'markup' => ['<b>&</b>', '{"a":"\u003cb\u003e\u0026\u003c/b\u003e"}'];
        yield 'single dash untouched' => ['a-b', '{"a":"a-b"}'];
    }

    #[DataProvider('escapedCharacters')]
    public function testNewAttributesEscapeCommentUnsafeCharacters(string $value, string $expectedJson): void
    {
        $block = new Block('core/paragraph', ['a' => $value], [], ['<p></p>']);

        self::assertSame(
            '<!-- wp:paragraph ' . $expectedJson . ' --><p></p><!-- /wp:paragraph -->',
            (new BlockSerializer())->serializeBlock($block),
        );
    }

    #[DataProvider('escapedCharacters')]
    public function testEncodedAttributesParseBackToTheSameValues(string $value): void
    {
        $attributes = ['a' => $value, 'n' => ['k' => 1, 'list' => [true, null]]];
        $html = (new BlockSerializer())->serializeBlock(new Block('acme/x', $attributes, [], ['<i></i>']));

        $blocks = (new BlockParser())->parse($html);

        self::assertCount(1, $blocks);
        self::assertSame('acme/x', $blocks[0]->name);
        self::assertSame($attributes, $blocks[0]->attributes);
    }

    public function testWithAttributesIsEncodedAfreshInsteadOfReusingOriginalJson(): void
    {
        $parsed = (new BlockParser())->parse('<!-- wp:heading {"level":  2} --><h2>T</h2><!-- /wp:heading -->')[0];

        $html = (new BlockSerializer())->serializeBlock($parsed->withAttributes(['level' => 4, 'note' => 'a--b']));

        self::assertSame(
            '<!-- wp:heading {"level":4,"note":"a\u002d\u002db"} --><h2>T</h2><!-- /wp:heading -->',
            $html,
        );
    }

    public function testWithEmptyAttributesWritesNoJson(): void
    {
        $parsed = (new BlockParser())->parse('<!-- wp:heading {"level":2} --><h2>T</h2><!-- /wp:heading -->')[0];

        self::assertSame(
            '<!-- wp:heading --><h2>T</h2><!-- /wp:heading -->',
            (new BlockSerializer())->serializeBlock($parsed->withAttributes([])),
        );
    }

    public function testNestedBlocksKeepTheirOwnOriginalJsonWhenOuterAttributesChange(): void
    {
        $document = '<!-- wp:group {"a":1} --><!-- wp:spacer {"height":"1px"} /--><!-- /wp:group -->';
        $group = (new BlockParser())->parse($document)[0];

        self::assertSame(
            '<!-- wp:group {"a":2} --><!-- wp:spacer {"height":"1px"} /--><!-- /wp:group -->',
            (new BlockSerializer())->serializeBlock($group->withAttributes(['a' => 2])),
        );
    }

    public function testHandWrittenSpacingAndExplicitCoreNamespaceComeBackCanonical(): void
    {
        $blocks = (new BlockParser())->parse("<!--   wp:core/paragraph  -->\n<p>x</p>\n<!--  /wp:core/paragraph  -->");

        self::assertSame(
            "<!-- wp:paragraph -->\n<p>x</p>\n<!-- /wp:paragraph -->",
            (new BlockSerializer())->serialize($blocks),
        );
    }
}
