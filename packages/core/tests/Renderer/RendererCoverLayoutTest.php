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
use PHPUnit\Framework\TestCase;

/**
 * A cover keeps its content in an inner container: the layout classes belong to that element.
 */
final class RendererCoverLayoutTest extends TestCase
{
    private const COVER = '<div class="wp-block-cover"><span aria-hidden="true" class="wp-block-cover__background"></span>'
        . '<div class="wp-block-cover__inner-container">%s</div></div>';

    private static function cover(string $attributes, string $inner = '<!-- wp:paragraph --><p>Text</p><!-- /wp:paragraph -->'): string
    {
        return '<!-- wp:cover ' . $attributes . ' -->' . sprintf(self::COVER, $inner) . '<!-- /wp:cover -->';
    }

    public function testTheLayoutClassesGoOnTheInnerContainerAndNotOnTheCover(): void
    {
        $html = Blockberg::render(self::cover('{"layout":{"type":"constrained"}}'));

        self::assertSame(
            '<div class="wp-block-cover"><span aria-hidden="true" class="wp-block-cover__background"></span>'
            . '<div class="wp-block-cover__inner-container is-layout-constrained wp-block-cover-is-layout-constrained">'
            . '<p>Text</p></div></div>',
            $html,
        );
    }

    public function testACoverWithoutALayoutGetsTheFlowLayoutOnTheInnerContainer(): void
    {
        $html = Blockberg::render(self::cover('{}'));

        self::assertStringContainsString(
            '<div class="wp-block-cover__inner-container is-layout-flow wp-block-cover-is-layout-flow">',
            $html,
        );
        self::assertStringStartsWith('<div class="wp-block-cover">', $html);
    }

    public function testABlockGapOfTheCoverGoesOnTheInnerContainer(): void
    {
        $html = Blockberg::render(self::cover('{"style":{"spacing":{"blockGap":"2rem"}}}'));

        self::assertStringStartsWith('<div class="wp-block-cover">', $html);
        self::assertMatchesRegularExpression('~wp-block-cover__inner-container [^>]*>~', $html);
    }

    public function testACoverWithoutAnInnerContainerStaysAsSaved(): void
    {
        $html = Blockberg::render('<!-- wp:cover {"layout":{"type":"flex"}} --><div class="wp-block-cover"><p>x</p></div><!-- /wp:cover -->');

        self::assertSame('<div class="wp-block-cover"><p>x</p></div>', $html);
    }

    public function testACoverWithoutHtmlOutputsNothing(): void
    {
        self::assertSame('', Blockberg::render('<!-- wp:cover /-->'));
    }

    public function testTheInnerBlocksOfTheCoverGetTheirOwnLayout(): void
    {
        $inner = '<!-- wp:group {"layout":{"type":"constrained"}} --><div class="wp-block-group"><p>g</p></div><!-- /wp:group -->';

        $html = Blockberg::render(self::cover('{}', $inner));

        self::assertStringContainsString('<div class="wp-block-group is-layout-constrained wp-block-group-is-layout-constrained">', $html);
        self::assertStringContainsString('wp-block-cover__inner-container is-layout-flow', $html);
    }

    public function testTheMarkerInTheTextOfAnInnerBlockIsNotTakenForTheContainer(): void
    {
        $inner = '<!-- wp:paragraph --><p>&lt;div class="wp-block-cover__inner-container</p><!-- /wp:paragraph -->';

        $html = Blockberg::render(self::cover('{}', $inner));

        self::assertSame(1, substr_count($html, 'is-layout-flow wp-block-cover-is-layout-flow'));
    }

    public function testWithASanitizerTheClassesAreStillOnTheInnerContainer(): void
    {
        $html = SanitizerFakes::render(self::cover('{"layout":{"type":"constrained"}}'), SanitizerFakes::scriptStripper());

        self::assertStringContainsString(
            '<div class="wp-block-cover__inner-container is-layout-constrained wp-block-cover-is-layout-constrained">',
            $html,
        );
        self::assertStringStartsWith('<div class="wp-block-cover">', $html);
    }

    public function testWithASanitizerThatRemovesTheInnerContainerTheCoverGetsNoLayout(): void
    {
        $sanitizer = SanitizerFakes::sanitizer(
            static fn (string $html): string => str_replace(['<div class="wp-block-cover__inner-container">', '</div></div>'], ['', '</div>'], $html),
        );

        $html = SanitizerFakes::render(self::cover('{"layout":{"type":"constrained"}}'), $sanitizer);

        self::assertStringNotContainsString('is-layout', $html);
        self::assertStringContainsString('<p>Text</p>', $html);
    }
}
