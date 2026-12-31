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
use Blockberg\Core\Registry\BlockRegistry;
use PHPUnit\Framework\TestCase;

final class RendererSanitizerInteractionTest extends TestCase
{
    public function testDynamicBlockReceivesCleanedInnerHtml(): void
    {
        $received = null;
        $registry = new BlockRegistry([
            SanitizerFakes::dynamicType('core/group', static function (Block $block, string $inner) use (&$received): string {
                $received = $inner;

                return '<section>' . $inner . '</section>';
            }),
        ]);

        $html = SanitizerFakes::render(
            '<!-- wp:group --><div class="wp-block-group"><script>x()</script><!-- wp:paragraph --><p>a</p><!-- /wp:paragraph --></div><!-- /wp:group -->',
            SanitizerFakes::scriptStripper(),
            $registry,
        );

        self::assertSame('<div class="wp-block-group"><p>a</p></div>', $received);
        self::assertStringStartsWith('<section', $html);
        self::assertStringEndsWith('</section>', $html);
    }

    public function testDynamicBlockOutputIsNotSanitized(): void
    {
        $registry = new BlockRegistry([
            SanitizerFakes::dynamicType('core/latest-posts', static fn (): string => '<script>trusted()</script>'),
        ]);
        $sanitizer = SanitizerFakes::scriptStripper();

        $html = SanitizerFakes::render('<!-- wp:latest-posts /-->', $sanitizer, $registry);

        self::assertSame('<script>trusted()</script>', $html);
        self::assertSame([], SanitizerFakes::calls($sanitizer));
    }

    public function testDynamicBlockWithSavedHtmlIsSanitizedBeforeButNotAfterRendering(): void
    {
        $registry = new BlockRegistry([
            SanitizerFakes::dynamicType('core/shortcode', static fn (Block $b, string $inner): string => $inner . '<script>own()</script>'),
        ]);

        $html = SanitizerFakes::render(
            '<!-- wp:shortcode --><script>bad()</script>text<!-- /wp:shortcode -->',
            SanitizerFakes::scriptStripper(),
            $registry,
        );

        self::assertSame('text<script>own()</script>', $html);
    }

    public function testLayoutClassesAreAddedAfterCleaning(): void
    {
        $stripAttributes = SanitizerFakes::sanitizer(static fn (string $html): string => (string) preg_replace(
            '~\s(?:class|style)="[^"]*"~',
            '',
            $html,
        ));

        $html = SanitizerFakes::render(
            '<!-- wp:group {"layout":{"type":"constrained"}} --><div class="wp-block-group"><!-- wp:paragraph --><p>x</p><!-- /wp:paragraph --></div><!-- /wp:group -->',
            $stripAttributes,
        );

        self::assertSame(
            '<div class="is-layout-constrained wp-block-group-is-layout-constrained"><p>x</p></div>',
            $html,
        );
    }

    public function testSanitizerNeverSeesLayoutClasses(): void
    {
        $sanitizer = SanitizerFakes::recorder();

        SanitizerFakes::render(
            '<!-- wp:columns --><div class="wp-block-columns"><!-- wp:column --><div class="wp-block-column"><!-- wp:paragraph --><p>x</p><!-- /wp:paragraph --></div><!-- /wp:column --></div><!-- /wp:columns -->',
            $sanitizer,
        );

        foreach (SanitizerFakes::calls($sanitizer) as [$html]) {
            self::assertStringNotContainsString('is-layout-', $html);
        }
    }
}
