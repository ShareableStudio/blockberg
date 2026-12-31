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

use Blockberg\Core\Blockberg;
use Blockberg\Core\Parser\Block;
use Blockberg\Core\Parser\BlockParser;
use Blockberg\Core\Registry\BlockRegistry;
use Blockberg\Core\Renderer\DynamicBlockInterface;
use Blockberg\Core\Renderer\LayoutSupport;
use Blockberg\Core\Renderer\Renderer;
use PHPUnit\Framework\TestCase;

final class RendererLayoutTest extends TestCase
{
    private function render(string $markup, ?BlockRegistry $registry = null, ?LayoutSupport $layout = null): string
    {
        return (new Renderer($registry, $layout))->render((new BlockParser())->parse($markup));
    }

    /**
     * @param \Closure(Block, string): string $callback
     */
    private static function dynamicType(string $name, \Closure $callback): DynamicBlockInterface
    {
        return new class ($name, $callback) implements DynamicBlockInterface {
            public function __construct(private readonly string $name, private readonly \Closure $callback)
            {
            }

            public function name(): string
            {
                return $this->name;
            }

            public function render(Block $block, string $innerHtml): string
            {
                return ($this->callback)($block, $innerHtml);
            }
        };
    }

    public function testGroupGetsLayoutClassesOnItsWrapper(): void
    {
        self::assertSame(
            '<div class="wp-block-group is-layout-flow wp-block-group-is-layout-flow"><p>x</p></div>',
            $this->render('<!-- wp:group --><div class="wp-block-group"><!-- wp:paragraph --><p>x</p><!-- /wp:paragraph --></div><!-- /wp:group -->'),
        );
    }

    public function testBlockLayoutAndGapAreAppliedAndExistingStyleIsKept(): void
    {
        $markup = '<!-- wp:group {"layout":{"type":"flex","orientation":"vertical","justifyContent":"center"},'
            . '"style":{"spacing":{"blockGap":"var:preset|spacing|40"}}} -->'
            . '<div class="wp-block-group" style="padding-top:10px"><!-- wp:paragraph --><p>x</p><!-- /wp:paragraph --></div>'
            . '<!-- /wp:group -->';

        self::assertSame(
            '<div class="wp-block-group is-layout-flex wp-block-group-is-layout-flex is-vertical is-content-justification-center"'
            . ' style="padding-top:10px;gap:var(--wp--preset--spacing--40)"><p>x</p></div>',
            $this->render($markup),
        );
    }

    public function testLayoutIsAppliedToBlocksNestedAtAnyDepth(): void
    {
        $markup = '<!-- wp:group {"layout":{"type":"constrained"}} --><div class="wp-block-group">'
            . '<!-- wp:group --><div class="wp-block-group">'
            . '<!-- wp:columns --><div class="wp-block-columns">'
            . '<!-- wp:column --><div class="wp-block-column">'
            . '<!-- wp:quote --><blockquote class="wp-block-quote"><!-- wp:paragraph --><p>deep</p><!-- /wp:paragraph --></blockquote><!-- /wp:quote -->'
            . '</div><!-- /wp:column -->'
            . '</div><!-- /wp:columns -->'
            . '</div><!-- /wp:group -->'
            . '</div><!-- /wp:group -->';

        self::assertSame(
            '<div class="wp-block-group is-layout-constrained wp-block-group-is-layout-constrained">'
            . '<div class="wp-block-group is-layout-flow wp-block-group-is-layout-flow">'
            . '<div class="wp-block-columns is-layout-flex wp-block-columns-is-layout-flex">'
            . '<div class="wp-block-column is-layout-flow wp-block-column-is-layout-flow">'
            . '<blockquote class="wp-block-quote is-layout-flow wp-block-quote-is-layout-flow"><p>deep</p></blockquote>'
            . '</div></div></div></div>',
            $this->render($markup),
        );
    }

    public function testLayoutBlockWithoutLayoutSupportInsideOneIsLeftAlone(): void
    {
        $markup = '<!-- wp:group --><div><!-- wp:paragraph {"layout":{"type":"flex"}} --><p>x</p><!-- /wp:paragraph --></div><!-- /wp:group -->';

        self::assertSame(
            '<div class="is-layout-flow wp-block-group-is-layout-flow"><p>x</p></div>',
            $this->render($markup),
        );
    }

    public function testButtonsGetFlexLayout(): void
    {
        $markup = '<!-- wp:buttons --><div class="wp-block-buttons"><!-- wp:button --><div class="wp-block-button"><a class="wp-block-button__link">Go</a></div><!-- /wp:button --></div><!-- /wp:buttons -->';

        self::assertSame(
            '<div class="wp-block-buttons is-layout-flex wp-block-buttons-is-layout-flex"><div class="wp-block-button"><a class="wp-block-button__link">Go</a></div></div>',
            $this->render($markup),
        );
    }

    public function testLayoutIsAppliedToTheOutputOfADynamicBlock(): void
    {
        $registry = new BlockRegistry([
            self::dynamicType('core/quote', static fn (): string => '<blockquote class="dyn">quoted</blockquote>'),
        ]);

        self::assertSame(
            '<blockquote class="dyn is-layout-flow wp-block-quote-is-layout-flow">quoted</blockquote>',
            $this->render('<!-- wp:quote --><blockquote>saved</blockquote><!-- /wp:quote -->', $registry),
        );
    }

    public function testLayoutIsAppliedToAGroupInsideADynamicBlockInnerHtml(): void
    {
        $registry = new BlockRegistry([
            self::dynamicType('acme/box', static fn (Block $b, string $inner): string => '<section>' . $inner . '</section>'),
        ]);
        $markup = '<!-- wp:acme/box --><!-- wp:group --><div>g</div><!-- /wp:group --><!-- /wp:acme/box -->';

        self::assertSame(
            '<section><div class="is-layout-flow wp-block-group-is-layout-flow">g</div></section>',
            $this->render($markup, $registry),
        );
    }

    public function testDynamicOutputThatDoesNotStartWithATagIsLeftAlone(): void
    {
        $registry = new BlockRegistry([
            self::dynamicType('core/group', static fn (): string => 'text only'),
        ]);

        self::assertSame('text only', $this->render('<!-- wp:group /-->', $registry));
    }

    public function testDynamicBlockWithoutLayoutSupportIsNotTouched(): void
    {
        $registry = new BlockRegistry([
            self::dynamicType('acme/clock', static fn (): string => '<time>12:00</time>'),
        ]);

        self::assertSame('<time>12:00</time>', $this->render('<!-- wp:acme/clock /-->', $registry));
    }

    public function testEmptyLayoutSupportTurnsLayoutOff(): void
    {
        $markup = '<!-- wp:group {"layout":{"type":"flex"}} --><div class="wp-block-group">x</div><!-- /wp:group -->';

        self::assertSame(
            '<div class="wp-block-group">x</div>',
            $this->render($markup, null, new LayoutSupport([])),
        );
    }

    public function testEmptyLayoutSupportAlsoTurnsLayoutOffForDynamicOutput(): void
    {
        $registry = new BlockRegistry([
            self::dynamicType('core/group', static fn (): string => '<div>dyn</div>'),
        ]);

        self::assertSame('<div>dyn</div>', $this->render('<!-- wp:group /-->', $registry, new LayoutSupport([])));
    }

    public function testCustomLayoutSupportTableAppliesToItsBlocksOnly(): void
    {
        $layout = new LayoutSupport(['acme/row' => ['type' => 'flex']]);
        $markup = '<!-- wp:acme/row --><div class="row"><!-- wp:group --><div>g</div><!-- /wp:group --></div><!-- /wp:acme/row -->';

        self::assertSame(
            '<div class="row is-layout-flex wp-block-acme-row-is-layout-flex"><div>g</div></div>',
            $this->render($markup, null, $layout),
        );
    }

    public function testFreeformHtmlIsNeverGivenLayout(): void
    {
        $markup = "<div class=\"wp-block-group\">freeform</div>\n";

        self::assertSame($markup, $this->render($markup));
    }

    public function testFreeformBetweenBlocksIsUntouchedWhileNeighboursGetLayout(): void
    {
        $markup = "<div>lead</div>\n<!-- wp:group --><div>g</div><!-- /wp:group -->\n<div>tail</div>";

        self::assertSame(
            "<div>lead</div>\n<div class=\"is-layout-flow wp-block-group-is-layout-flow\">g</div>\n<div>tail</div>",
            $this->render($markup),
        );
    }

    public function testFreeformBlockWithANullNameIsUntouched(): void
    {
        self::assertSame('<div>raw</div>', (new Renderer())->renderBlock(Block::freeform('<div>raw</div>')));
    }

    public function testVoidLayoutBlockOutputsNothing(): void
    {
        self::assertSame('', $this->render('<!-- wp:group /-->'));
        self::assertSame('', $this->render('<!-- wp:columns {"layout":{"type":"flex"}} /-->'));
    }

    public function testEmptyLayoutBlockPairOutputsNothing(): void
    {
        self::assertSame('', $this->render('<!-- wp:group --><!-- /wp:group -->'));
    }

    public function testLayoutBlockWhoseSavedHtmlStartsWithTextIsLeftAlone(): void
    {
        self::assertSame(
            'before <p>mid</p> after',
            $this->render('<!-- wp:group -->before <!-- wp:paragraph --><p>mid</p><!-- /wp:paragraph --> after<!-- /wp:group -->'),
        );
    }

    public function testMaliciousLayoutValuesNeverReachTheOutput(): void
    {
        $markup = '<!-- wp:group {"layout":{"type":"flex","orientation":"x\" onload=\"alert(1)","justifyContent":"left\" onmouseover=\"y"},'
            . '"style":{"spacing":{"blockGap":"1px;background:url(//evil.example)"}}} --><div class="wp-block-group">x</div><!-- /wp:group -->';

        self::assertSame(
            '<div class="wp-block-group is-layout-flex wp-block-group-is-layout-flex">x</div>',
            $this->render($markup),
        );
    }

    public function testHandBuiltBlockGetsLayoutLikeAParsedOne(): void
    {
        $block = new Block('core/group', [], [], ['<div class="wp-block-group">x</div>']);

        self::assertSame(
            '<div class="wp-block-group is-layout-flow wp-block-group-is-layout-flow">x</div>',
            (new Renderer())->renderBlock($block),
        );
    }

    public function testRenderingTwiceDoesNotDuplicateLayoutClasses(): void
    {
        $renderer = new Renderer();
        $blocks = (new BlockParser())->parse('<!-- wp:group --><div class="wp-block-group">x</div><!-- /wp:group -->');

        self::assertSame($renderer->render($blocks), $renderer->render($blocks));
    }

    public function testSavedMarkupThatAlreadyHasLayoutClassesIsNotDuplicated(): void
    {
        $markup = '<!-- wp:group --><div class="wp-block-group is-layout-flow">x</div><!-- /wp:group -->';

        self::assertSame(
            '<div class="wp-block-group is-layout-flow wp-block-group-is-layout-flow">x</div>',
            $this->render($markup),
        );
    }

    public function testBlockbergRenderAppliesLayoutByDefault(): void
    {
        self::assertSame(
            '<div class="wp-block-group is-layout-flow wp-block-group-is-layout-flow"><p>x</p></div>',
            Blockberg::render('<!-- wp:group --><div class="wp-block-group"><!-- wp:paragraph --><p>x</p><!-- /wp:paragraph --></div><!-- /wp:group -->'),
        );
    }

    public function testBlockbergRenderOfParsedBlocksAppliesLayoutToo(): void
    {
        $blocks = Blockberg::parse('<!-- wp:columns --><div class="wp-block-columns">c</div><!-- /wp:columns -->');

        self::assertSame(
            '<div class="wp-block-columns is-layout-flex wp-block-columns-is-layout-flex">c</div>',
            Blockberg::render($blocks),
        );
    }
}
