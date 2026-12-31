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
use Blockberg\Core\Registry\BlockTypeInterface;
use Blockberg\Core\Renderer\DynamicBlockInterface;
use Blockberg\Core\Renderer\LayoutSupport;
use Blockberg\Core\Renderer\Renderer;
use PHPUnit\Framework\TestCase;

final class DynamicBlockRenderingTest extends TestCase
{
    /**
     * @param \Closure(Block, string): string $callback
     * @param list<array{string, string}>     $calls    receives [block name, innerHtml] for each render() call
     */
    private function dynamicType(string $name, \Closure $callback, array &$calls = []): DynamicBlockInterface
    {
        return new class ($name, $callback, $calls) implements DynamicBlockInterface {
            /**
             * @param list<array{string, string}> $calls
             */
            public function __construct(
                private readonly string $name,
                private readonly \Closure $callback,
                private array &$calls,
            ) {
            }

            public function name(): string
            {
                return $this->name;
            }

            public function render(Block $block, string $innerHtml): string
            {
                $this->calls[] = [$this->name, $innerHtml];

                return ($this->callback)($block, $innerHtml);
            }
        };
    }

    private function staticType(string $name): BlockTypeInterface
    {
        return new class ($name) implements BlockTypeInterface {
            public function __construct(private readonly string $name)
            {
            }

            public function name(): string
            {
                return $this->name;
            }
        };
    }

    private function render(string $markup, BlockTypeInterface ...$types): string
    {
        // Layout classes are not what these tests are about: render with layout support off.
        return (new Renderer(new BlockRegistry($types), new LayoutSupport([])))->render((new BlockParser())->parse($markup));
    }

    public function testDynamicOutputReplacesSavedHtmlAndReceivesParsedBlock(): void
    {
        $received = [];
        $type = $this->dynamicType('core/latest-posts', static function (Block $block) use (&$received): string {
            $received[] = $block;

            return '<ul>' . str_repeat('<li>post</li>', $block->attributes['postsToShow']) . '</ul>';
        });

        $html = $this->render('<!-- wp:latest-posts {"postsToShow":3} /-->', $type);

        self::assertSame('<ul><li>post</li><li>post</li><li>post</li></ul>', $html);
        self::assertCount(1, $received);
        self::assertSame('core/latest-posts', $received[0]->name);
        self::assertSame(['postsToShow' => 3], $received[0]->attributes);
    }

    public function testDynamicOutputReplacesSavedHtmlOfNonVoidBlock(): void
    {
        $type = $this->dynamicType('acme/clock', static fn (): string => '<time>12:00</time>');

        self::assertSame(
            '<time>12:00</time>',
            $this->render('<!-- wp:acme/clock --><p>stale saved html</p><!-- /wp:acme/clock -->', $type),
        );
    }

    public function testVoidDynamicBlockReceivesEmptyInnerHtml(): void
    {
        $calls = [];
        $type = $this->dynamicType('acme/clock', static fn (): string => 'now', $calls);

        $this->render('<!-- wp:acme/clock /-->', $type);

        self::assertSame([['acme/clock', '']], $calls);
    }

    public function testInnerHtmlIsSavedHtmlWithInnerBlocksRenderedAndNoDelimiters(): void
    {
        $calls = [];
        $type = $this->dynamicType('acme/card', static fn (Block $b, string $inner): string => $inner, $calls);
        $markup = '<!-- wp:acme/card {"tone":"info"} --><div class="card">'
            . '<!-- wp:paragraph --><p>Hi</p><!-- /wp:paragraph --> and '
            . '<!-- wp:acme/note /-->'
            . '</div><!-- /wp:acme/card -->';

        $html = $this->render($markup, $type);

        self::assertSame([['acme/card', '<div class="card"><p>Hi</p> and </div>']], $calls);
        self::assertStringNotContainsString('<!--', $calls[0][1]);
        self::assertSame('<div class="card"><p>Hi</p> and </div>', $html);
    }

    public function testWrapperDynamicBlockCanWrapInnerHtml(): void
    {
        $type = $this->dynamicType(
            'acme/box',
            static fn (Block $b, string $inner): string => '<section class="box">' . $inner . '</section>',
        );
        $markup = '<!-- wp:acme/box --><p>one</p><!-- wp:paragraph --><p>two</p><!-- /wp:paragraph --><!-- /wp:acme/box -->';

        self::assertSame('<section class="box"><p>one</p><p>two</p></section>', $this->render($markup, $type));
    }

    public function testDynamicBlockInsideStaticBlocksIsRenderedByItsType(): void
    {
        $type = $this->dynamicType('acme/clock', static fn (): string => '<time>12:00</time>');
        $markup = '<!-- wp:group --><div><!-- wp:columns --><div>'
            . '<!-- wp:acme/clock /-->'
            . '</div><!-- /wp:columns --></div><!-- /wp:group -->';

        self::assertSame('<div><div><time>12:00</time></div></div>', $this->render($markup, $type));
    }

    public function testInnerDynamicOutputAppearsInOuterDynamicInnerHtml(): void
    {
        $calls = [];
        $outer = $this->dynamicType(
            'acme/outer',
            static fn (Block $b, string $inner): string => '[outer ' . $inner . ']',
            $calls,
        );
        $inner = $this->dynamicType('acme/inner', static fn (): string => '<i>dyn</i>', $calls);
        $markup = '<!-- wp:acme/outer --><div>x<!-- wp:acme/inner /--></div><!-- /wp:acme/outer -->';

        $html = $this->render($markup, $outer, $inner);

        self::assertSame('[outer <div>x<i>dyn</i></div>]', $html);
        self::assertSame(
            [['acme/inner', ''], ['acme/outer', '<div>x<i>dyn</i></div>']],
            $calls,
        );
    }

    public function testDynamicBlocksNestedThreeLevelsDeep(): void
    {
        $wrap = static fn (string $tag): \Closure => static fn (Block $b, string $inner): string => "<$tag>$inner</$tag>";
        $a = $this->dynamicType('acme/a', $wrap('a'));
        $b = $this->dynamicType('acme/b', $wrap('b'));
        $c = $this->dynamicType('acme/c', $wrap('c'));
        $markup = '<!-- wp:acme/a --><!-- wp:acme/b --><!-- wp:acme/c -->core<!-- /wp:acme/c --><!-- /wp:acme/b --><!-- /wp:acme/a -->';

        self::assertSame('<a><b><c>core</c></b></a>', $this->render($markup, $a, $b, $c));
    }

    public function testRegisteredNonDynamicTypeIsRenderedStatically(): void
    {
        $markup = '<!-- wp:acme/hero --><div class="hero">saved</div><!-- /wp:acme/hero -->';

        self::assertSame('<div class="hero">saved</div>', $this->render($markup, $this->staticType('acme/hero')));
    }

    public function testUnregisteredDynamicBlockFallsBackToSavedHtml(): void
    {
        $other = $this->dynamicType('acme/other', static fn (): string => 'never');
        $markup = '<!-- wp:group --><div>a<!-- wp:latest-posts {"postsToShow":3} /-->'
            . '<!-- wp:acme/legacy --><p>saved</p><!-- /wp:acme/legacy --></div><!-- /wp:group -->';

        self::assertSame('<div>a<p>saved</p></div>', $this->render($markup, $other));
    }

    public function testUnregisteredVoidBlockOutputsEmptyString(): void
    {
        self::assertSame('', $this->render('<!-- wp:latest-posts /-->'));
    }

    public function testFreeformHtmlIsNeverPassedToADynamicType(): void
    {
        $calls = [];
        $type = $this->dynamicType('core/paragraph', static fn (): string => 'DYNAMIC', $calls);
        $markup = "<p>lead</p>\n\n<!-- wp:acme/x /-->\n\ntail";

        $html = $this->render($markup, $type);

        self::assertSame("<p>lead</p>\n\n\n\ntail", $html);
        self::assertSame([], $calls);
    }

    public function testFreeformBlockWithNullNameIsOutputAsIsEvenWithRegisteredTypes(): void
    {
        $calls = [];
        $type = $this->dynamicType('acme/x', static fn (): string => 'DYNAMIC', $calls);
        $renderer = new Renderer(new BlockRegistry([$type]));

        self::assertSame('<b>raw</b>', $renderer->renderBlock(Block::freeform('<b>raw</b>')));
        self::assertSame([], $calls);
    }

    public function testRendererWithoutRegistryMatchesStaticRenderer(): void
    {
        $source = (string) file_get_contents(__DIR__ . '/../Fixtures/article.html');
        $expected = (string) file_get_contents(__DIR__ . '/../Fixtures/article.rendered.html');
        $blocks = (new BlockParser())->parse($source);

        self::assertNotSame('', $expected);
        self::assertSame($expected, (new Renderer())->render($blocks));
    }

    public function testRendererWithEmptyRegistryMatchesStaticRenderer(): void
    {
        $source = (string) file_get_contents(__DIR__ . '/../Fixtures/article.html');
        $expected = (string) file_get_contents(__DIR__ . '/../Fixtures/article.rendered.html');
        $blocks = (new BlockParser())->parse($source);

        self::assertNotSame('', $expected);
        self::assertSame($expected, (new Renderer(new BlockRegistry()))->render($blocks));
    }

    public function testRenderIsCalledOncePerOccurrenceInDocumentOrder(): void
    {
        $calls = [];
        $type = $this->dynamicType(
            'acme/item',
            static fn (Block $b): string => '<' . $b->attributes['n'] . '>',
            $calls,
        );
        $markup = '<!-- wp:acme/item {"n":1} /-->'
            . '<!-- wp:group --><div><!-- wp:acme/item {"n":2} /--><!-- wp:acme/item {"n":3} /--></div><!-- /wp:group -->'
            . '<!-- wp:acme/item {"n":4} /-->';

        $html = $this->render($markup, $type);

        self::assertSame('<1><div><2><3></div><4>', $html);
        self::assertCount(4, $calls);
    }

    public function testNestedRenderCallsAreInnermostFirstOncePerBlock(): void
    {
        $calls = [];
        $outer = $this->dynamicType('acme/outer', static fn (Block $b, string $i): string => $i, $calls);
        $inner = $this->dynamicType('acme/inner', static fn (Block $b): string => 'n' . $b->attributes['n'], $calls);
        $markup = '<!-- wp:acme/inner {"n":1} /-->'
            . '<!-- wp:acme/outer -->(<!-- wp:acme/inner {"n":2} /-->)<!-- /wp:acme/outer -->'
            . '<!-- wp:acme/inner {"n":3} /-->';

        $html = $this->render($markup, $outer, $inner);

        self::assertSame('n1(n2)n3', $html);
        self::assertSame(
            [['acme/inner', ''], ['acme/inner', ''], ['acme/outer', '(n2)'], ['acme/inner', '']],
            $calls,
        );
    }

    public function testExceptionFromDynamicRenderPropagates(): void
    {
        $type = $this->dynamicType('acme/boom', static function (): string {
            throw new \RuntimeException('db down');
        });

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('db down');

        $this->render('<p>a</p><!-- wp:acme/boom /-->', $type);
    }

    public function testExceptionFromNestedDynamicRenderPropagates(): void
    {
        $outer = $this->dynamicType('acme/outer', static fn (Block $b, string $i): string => $i);
        $inner = $this->dynamicType('acme/inner', static function (): string {
            throw new \LogicException('inner failed');
        });

        $this->expectException(\LogicException::class);

        $this->render('<!-- wp:acme/outer --><!-- wp:acme/inner /--><!-- /wp:acme/outer -->', $outer, $inner);
    }

    public function testUnclosedOpenerOfRegisteredDynamicNameStaysVerbatimFreeform(): void
    {
        $calls = [];
        $type = $this->dynamicType('acme/clock', static fn (): string => 'DYNAMIC', $calls);
        $markup = '<p>before</p><!-- wp:acme/clock --><p>never closed</p>';

        self::assertSame($markup, $this->render($markup, $type));
        self::assertSame([], $calls);
    }
}
