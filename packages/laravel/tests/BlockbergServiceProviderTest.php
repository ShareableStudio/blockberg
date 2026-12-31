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

use Blockberg\Laravel\ContentRenderer;
use Blockberg\Laravel\Tests\Fixtures\NotASanitizer;
use Blockberg\Laravel\Tests\Fixtures\UppercaseSanitizer;

final class BlockbergServiceProviderTest extends TestCase
{
    private const PARAGRAPH = "<!-- wp:paragraph -->\n<p>Hello</p>\n<!-- /wp:paragraph -->";

    public function testResolvesTheContentRendererAsASingleton(): void
    {
        self::assertSame(
            $this->app->make(ContentRenderer::class),
            $this->app->make(ContentRenderer::class),
        );
    }

    public function testDefaultsToNoSanitizer(): void
    {
        self::assertNull($this->app['config']->get('blockberg.sanitizer'));

        $html = $this->app->make(ContentRenderer::class)->render(self::PARAGRAPH);

        self::assertStringContainsString('<p>Hello</p>', $html);
    }

    public function testInstantiatesASanitizerClassNameThroughTheContainer(): void
    {
        $this->app['config']->set('blockberg.sanitizer', UppercaseSanitizer::class);

        $html = $this->app->make(ContentRenderer::class)->render(self::PARAGRAPH);

        self::assertStringContainsString('<P>HELLO</P>', $html);
    }

    public function testUsesASanitizerInstanceFromConfig(): void
    {
        $sanitizer = new UppercaseSanitizer();
        $this->app['config']->set('blockberg.sanitizer', $sanitizer);

        $this->app->make(ContentRenderer::class)->render(self::PARAGRAPH);

        self::assertNotSame([], $sanitizer->seen);
    }

    public function testRejectsASanitizerClassWithoutTheInterface(): void
    {
        $this->app['config']->set('blockberg.sanitizer', NotASanitizer::class);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('blockberg.sanitizer');

        $this->app->make(ContentRenderer::class);
    }

    public function testRejectsASanitizerInstanceWithoutTheInterface(): void
    {
        $this->app['config']->set('blockberg.sanitizer', new NotASanitizer());

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('blockberg.sanitizer');

        $this->app->make(ContentRenderer::class);
    }
}
