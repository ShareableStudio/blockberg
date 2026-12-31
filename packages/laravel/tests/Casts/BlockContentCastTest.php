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

namespace Blockberg\Laravel\Tests\Casts;

use Blockberg\Laravel\BlockContent;
use Blockberg\Laravel\Casts\BlockContent as BlockContentCast;
use Blockberg\Laravel\ContentRenderer;
use Blockberg\Laravel\Tests\Fixtures\Post;
use Blockberg\Laravel\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class BlockContentCastTest extends TestCase
{
    private const MARKUP = "\n<!-- wp:acme/unknown {\"a\":\"\\u00e9\"} -->\n<div>x</div>\n<!-- /wp:acme/unknown -->  \n";

    public function testGetsNullAsNull(): void
    {
        self::assertNull((new BlockContentCast())->get(new Post(), 'content', null, []));
    }

    public function testGetsAStringAsBlockContent(): void
    {
        $content = (new BlockContentCast())->get(new Post(), 'content', self::MARKUP, []);

        self::assertInstanceOf(BlockContent::class, $content);
        self::assertSame(self::MARKUP, $content->markup());
    }

    public function testSetsNullAsNull(): void
    {
        self::assertNull((new BlockContentCast())->set(new Post(), 'content', null, []));
    }

    public function testSetsAStringUnchanged(): void
    {
        self::assertSame(self::MARKUP, (new BlockContentCast())->set(new Post(), 'content', self::MARKUP, []));
    }

    public function testSetsBlockContentAsItsMarkup(): void
    {
        $content = new BlockContent(self::MARKUP, new ContentRenderer());

        self::assertSame(self::MARKUP, (new BlockContentCast())->set(new Post(), 'content', $content, []));
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function invalidValueProvider(): iterable
    {
        yield 'int' => [42];
        yield 'array' => [['a']];
    }

    #[DataProvider('invalidValueProvider')]
    public function testRejectsOtherTypesNamingTheAttribute(mixed $value): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('"content"');

        (new BlockContentCast())->set(new Post(), 'content', $value, []);
    }

    public function testModelAttributeRoundTripsByteIdentical(): void
    {
        $post = new Post();
        $post->content = self::MARKUP;

        self::assertSame(self::MARKUP, $post->getAttributes()['content']);

        $read = $post->content;
        self::assertInstanceOf(BlockContent::class, $read);
        self::assertSame(self::MARKUP, $read->markup());

        $post->content = $read;
        self::assertSame(self::MARKUP, $post->getAttributes()['content']);
    }

    public function testModelReadsRawAttributeAsBlockContent(): void
    {
        $post = new Post();
        $post->setRawAttributes(['content' => self::MARKUP]);

        self::assertSame(self::MARKUP, (string) $post->content);
    }
}
