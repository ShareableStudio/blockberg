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

use Blockberg\Core\Parser\BlockParser;
use Blockberg\Core\Parser\BlockSerializer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class BlockRoundTripTest extends TestCase
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function documents(): iterable
    {
        yield 'empty' => [''];
        yield 'whitespace only' => ["\n\n \t"];
        yield 'plain html' => ['<p>Just text</p>'];
        yield 'simple block' => ['<!-- wp:paragraph --><p>Hello</p><!-- /wp:paragraph -->'];
        yield 'block with attributes' => ['<!-- wp:heading {"level":3,"className":"big"} --><h3>T</h3><!-- /wp:heading -->'];
        yield 'namespaced block' => ['<!-- wp:acme/hero {"mood":"calm"} --><div>x</div><!-- /wp:acme/hero -->'];
        yield 'void block' => ['<!-- wp:spacer {"height":"40px"} /-->'];
        yield 'void block without attributes' => ['<!-- wp:more /-->'];
        yield 'open and close with nothing between' => ['<!-- wp:separator --><!-- /wp:separator -->'];
        yield 'freeform between blocks' => ["<!-- wp:more /-->\n\n<p>free</p>\n\n<!-- wp:more /-->\n"];
        yield 'nested columns column image' => [
            "<!-- wp:columns -->\n<div class=\"wp-block-columns\"><!-- wp:column {\"width\":\"50%\"} -->\n"
            . "<div class=\"wp-block-column\"><!-- wp:image {\"id\":3,\"sizeSlug\":\"large\"} -->\n"
            . "<figure class=\"wp-block-image size-large\"><img src=\"/u/a.jpg\" alt=\"\" class=\"wp-image-3\"/></figure>\n"
            . "<!-- /wp:image --></div>\n<!-- /wp:column --></div>\n<!-- /wp:columns -->",
        ];
        yield 'adjacent inner blocks' => ['<!-- wp:group --><!-- wp:more /--><!-- wp:more /--><!-- /wp:group -->'];
        yield 'empty object and empty array' => ['<!-- wp:acme/x {"a":{},"b":[]} /-->'];
        yield 'object with numeric keys' => ['<!-- wp:x {"0":"a"} /-->'];
        yield 'attributes with empty object' => ['<!-- wp:acme/x {} /-->'];
        yield 'escaped double dash' => ['<!-- wp:paragraph {"a":"a\u002d\u002db"} --><p>x</p><!-- /wp:paragraph -->'];
        yield 'escaped markup characters' => ['<!-- wp:html {"a":"\u003cb\u003e \u0026 \u0022q\u0022 \u003e"} /-->'];
        yield 'escaped quote inside JSON string' => ['<!-- wp:acme/x {"a":"say \"hi\""} /-->'];
        yield 'multibyte text and attributes' => ['<!-- wp:paragraph {"a":"日本語 ✓"} --><p>Grüße 🎉</p><!-- /wp:paragraph -->'];
        yield 'ordinary comments' => ['<!-- note --><!-- wp:paragraph --><p>x<!-- aside --></p><!-- /wp:paragraph -->'];
        yield 'invalid JSON' => ['<!-- wp:paragraph {nope} --><p>x</p><!-- /wp:paragraph -->'];
        yield 'JSON array' => ['<!-- wp:paragraph [1,2] --><p>x</p><!-- /wp:paragraph -->'];
        yield 'closer without opener' => ['<p>a</p><!-- /wp:paragraph --><p>b</p>'];
        yield 'closer with other name' => ['<!-- wp:paragraph --><p>a</p><!-- /wp:image --><!-- /wp:paragraph -->'];
        yield 'invalid inner delimiter' => ['<!-- wp:group --><!-- wp:more {bad} /--><!-- /wp:group -->'];
        yield 'unclosed opener' => ['<p>before</p><!-- wp:paragraph {"a":1} --><p>never closed</p>'];
        yield 'unclosed outer opener with nested blocks' => [
            '<!-- wp:more /--><!-- wp:group --><!-- wp:paragraph --><p>a</p><!-- /wp:paragraph -->tail',
        ];
        yield 'unclosed inner opener' => ['<!-- wp:group --><!-- wp:paragraph --><p>a</p><!-- /wp:group -->'];
    }

    #[DataProvider('documents')]
    public function testParseThenSerializeReturnsTheInputByteForByte(string $document): void
    {
        $blocks = (new BlockParser())->parse($document);

        self::assertSame($document, (new BlockSerializer())->serialize($blocks));
    }

    public function testArticleFixtureRoundTrips(): void
    {
        $document = (string) file_get_contents(__DIR__ . '/../Fixtures/article.html');

        self::assertNotSame('', $document);
        self::assertSame($document, (new BlockSerializer())->serialize((new BlockParser())->parse($document)));
    }

    public function testArticleFixtureParsesIntoTheExpectedStructure(): void
    {
        $document = (string) file_get_contents(__DIR__ . '/../Fixtures/article.html');

        $blocks = (new BlockParser())->parse($document);
        $named = array_values(array_filter($blocks, static fn ($block): bool => !$block->isFreeform()));

        self::assertSame(
            ['core/heading', 'core/paragraph', 'core/columns', 'core/spacer', 'acme/callout', 'core/list'],
            array_map(static fn ($block): ?string => $block->name, $named),
        );
        self::assertCount(2, $named[2]->innerBlocks);
        self::assertSame('core/image', $named[2]->innerBlocks[0]->innerBlocks[0]->name);
        self::assertSame(['id' => 12, 'sizeSlug' => 'large', 'linkDestination' => 'none'], $named[2]->innerBlocks[0]->innerBlocks[0]->attributes);
        self::assertSame(['height' => '40px'], $named[3]->attributes);
        self::assertTrue($named[3]->isVoid());
        self::assertCount(2, $named[5]->innerBlocks);
    }

    public function testEmptyObjectAndEmptyArrayAttributesAreBothPreservedAsParsedValues(): void
    {
        $block = (new BlockParser())->parse('<!-- wp:acme/x {"a":{},"b":[]} /-->')[0];

        self::assertSame(['a' => [], 'b' => []], $block->attributes);
    }
}
