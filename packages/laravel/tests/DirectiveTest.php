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

namespace Blockberg\Laravel\Tests;

use Blockberg\Laravel\BlockContent;
use Blockberg\Laravel\ContentRenderer;
use Illuminate\Support\Facades\Blade;

final class DirectiveTest extends TestCase
{
    private const PARAGRAPH = "<!-- wp:paragraph -->\n<p>Hello</p>\n<!-- /wp:paragraph -->";

    public function testRendersAMarkupString(): void
    {
        $expected = $this->app->make(ContentRenderer::class)->render(self::PARAGRAPH);

        self::assertSame($expected, Blade::render('@blockberg($html)', ['html' => self::PARAGRAPH]));
    }

    public function testRendersBlockContentFromItsMarkup(): void
    {
        $renderer = $this->app->make(ContentRenderer::class);
        $content = new BlockContent(self::PARAGRAPH, $renderer);

        self::assertSame($renderer->render(self::PARAGRAPH), Blade::render('@blockberg($html)', ['html' => $content]));
    }

    public function testRendersNothingForAnEmptyString(): void
    {
        self::assertSame('', Blade::render('@blockberg($html)', ['html' => '']));
    }
}
