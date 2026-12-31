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

namespace Blockberg\Core\Tests;

use Blockberg\Core\Blockberg;
use Blockberg\Core\Parser\Block;
use Blockberg\Core\Parser\BlockParser;
use Blockberg\Core\Registry\BlockRegistry;
use Blockberg\Core\Renderer\DynamicBlockInterface;
use Blockberg\Core\Renderer\Renderer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class BlockbergTest extends TestCase
{
    public function testParseReturnsBlocksFromSavedContent(): void
    {
        $blocks = Blockberg::parse('<!-- wp:paragraph --><p>Hi</p><!-- /wp:paragraph -->');

        self::assertCount(1, $blocks);
        self::assertSame('core/paragraph', $blocks[0]->name);
        self::assertSame('<p>Hi</p>', $blocks[0]->innerHtml);
    }

    public function testParseGivesTheSameResultAsTheParser(): void
    {
        $content = "<p>a</p>\n<!-- wp:spacer {\"height\":\"4px\"} /-->";

        self::assertEquals((new BlockParser())->parse($content), Blockberg::parse($content));
    }

    public function testParseOfEmptyStringIsEmptyList(): void
    {
        self::assertSame([], Blockberg::parse(''));
    }

    private static function fixture(string $name): string
    {
        $content = file_get_contents(__DIR__ . '/Fixtures/' . $name);
        self::assertIsString($content);

        return $content;
    }

    /**
     * @param list<Block> $received the blocks the type was asked to render
     */
    private static function latestPostsType(array &$received = []): DynamicBlockInterface
    {
        return new class ($received) implements DynamicBlockInterface {
            /**
             * @param list<Block> $received
             */
            public function __construct(private array &$received)
            {
            }

            public function name(): string
            {
                return 'core/latest-posts';
            }

            public function render(Block $block, string $innerHtml): string
            {
                $this->received[] = $block;

                return '<ul data-count="' . $block->attributes['postsToShow'] . '"></ul>';
            }
        };
    }

    public function testRenderOfArticleFixtureMatchesTheExpectedHtmlExactly(): void
    {
        self::assertSame(self::fixture('article.rendered.html'), Blockberg::render(self::fixture('article.html')));
    }

    public function testRenderOfStringEqualsRenderOfParsedBlocksAndTheRenderer(): void
    {
        $content = self::fixture('article.html');
        $blocks = Blockberg::parse($content);

        $fromString = Blockberg::render($content);

        self::assertSame($fromString, Blockberg::render($blocks));
        self::assertSame($fromString, (new Renderer())->render($blocks));
    }

    public function testRenderOfEmptyStringIsEmptyString(): void
    {
        self::assertSame('', Blockberg::render(''));
    }

    public function testRenderOfEmptyBlockListIsEmptyString(): void
    {
        self::assertSame('', Blockberg::render([]));
    }

    public function testRenderWithoutRegistryOutputsNothingForDynamicVoidBlock(): void
    {
        self::assertSame('', Blockberg::render('<!-- wp:latest-posts /-->'));
    }

    public function testRenderWithRegistryUsesDynamicTypeForStringInput(): void
    {
        $registry = new BlockRegistry([self::latestPostsType()]);

        self::assertSame(
            '<p>a</p><ul data-count="3"></ul>',
            Blockberg::render('<p>a</p><!-- wp:latest-posts {"postsToShow":3} /-->', $registry),
        );
    }

    public function testRenderWithRegistryUsesDynamicTypeForBlockListInput(): void
    {
        $registry = new BlockRegistry([self::latestPostsType()]);
        $blocks = Blockberg::parse('<!-- wp:latest-posts {"postsToShow":5} /-->');

        self::assertSame('<ul data-count="5"></ul>', Blockberg::render($blocks, $registry));
    }

    public function testDynamicTypeReceivesTheParsedAttributes(): void
    {
        $received = [];
        $registry = new BlockRegistry([self::latestPostsType($received)]);

        Blockberg::render('<!-- wp:latest-posts {"postsToShow":7,"order":"desc"} /-->', $registry);

        self::assertCount(1, $received);
        self::assertSame('core/latest-posts', $received[0]->name);
        self::assertSame(['postsToShow' => 7, 'order' => 'desc'], $received[0]->attributes);
    }

    public function testRegistryOfOneCallDoesNotAffectALaterCallWithoutIt(): void
    {
        $content = '<!-- wp:latest-posts {"postsToShow":2} /-->';
        $registry = new BlockRegistry([self::latestPostsType()]);

        self::assertSame('<ul data-count="2"></ul>', Blockberg::render($content, $registry));
        self::assertSame('', Blockberg::render($content));
        self::assertSame('<ul data-count="2"></ul>', Blockberg::render($content, $registry));
    }

    #[DataProvider('malformedContent')]
    public function testRenderOutputsMalformedContentVerbatim(string $content): void
    {
        self::assertSame($content, Blockberg::render($content));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function malformedContent(): iterable
    {
        yield 'unclosed opener' => ['<p>before</p><!-- wp:paragraph --><p>never closed</p>'];
        yield 'stray closer' => ['<p>a</p><!-- /wp:paragraph --><p>b</p>'];
    }
}
