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
use Blockberg\Laravel\Tests\Fixtures\Floe\NotAFloe;
use Blockberg\Laravel\Tests\Fixtures\Floe\ScriptOnlyFloe;
use Blockberg\Laravel\Tests\Fixtures\Floe\StampFloe;
use Blockberg\Laravel\Tests\Fixtures\Floe\Stamper;
use Blockberg\Laravel\Tests\Fixtures\UppercaseSanitizer;
use Illuminate\Support\Facades\Blade;
use Illuminate\View\ViewException;

final class FloeTest extends TestCase
{
    private const CONTENT = "<!-- wp:paragraph -->\n<p>Saved</p>\n<!-- /wp:paragraph -->\n\n"
        . '<!-- wp:acme/stamp {"label":"<b>x</b>"} /-->';

    /**
     * @param list<class-string> $floes
     */
    private function useFloes(array $floes): void
    {
        $this->app['config']->set('blockberg.floes', $floes);
    }

    /**
     * The options Blockberg.init() gets from the first editor of a template.
     *
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    private function initOptions(string $template = '<x-blockberg::editor name="content" />', array $data = []): array
    {
        $html = Blade::render($template, $data);

        self::assertSame(
            1,
            preg_match("/window\\.Blockberg\\.init\\([^,]+, JSON\\.parse\\('(.*)'\\)\\);/", $html, $m),
            $html,
        );
        $json = json_decode('"' . $m[1] . '"', false, 512, JSON_THROW_ON_ERROR);
        self::assertIsString($json);
        $options = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($options);

        return $options;
    }

    public function testThereAreNoFloesByDefault(): void
    {
        self::assertSame([], $this->app['config']->get('blockberg.floes'));
        self::assertArrayNotHasKey('floes', $this->initOptions());
    }

    public function testAFloeFromTheConfigurationPutsItsScriptInTheFloesOption(): void
    {
        $this->useFloes([StampFloe::class, ScriptOnlyFloe::class]);

        self::assertSame(['/floes/stamp.js', '/floes/box.js'], $this->initOptions()['floes']);
    }

    public function testEveryFieldGetsTheScripts(): void
    {
        $this->useFloes([StampFloe::class]);

        $html = Blade::render('<x-blockberg::editor name="a" /><x-blockberg::editor name="b" />');

        self::assertSame(2, substr_count($html, 'window.Blockberg.init('));
        self::assertSame(2, substr_count($html, 'stamp.js'));
    }

    public function testAFloeIsMadeByTheContainerWithItsDependencies(): void
    {
        $this->app->instance(Stamper::class, new Stamper('from-container'));
        $this->useFloes([StampFloe::class]);

        $html = $this->app->make(ContentRenderer::class)->render(self::CONTENT);

        self::assertStringContainsString('<aside class="stamp">from-container: &lt;b&gt;x&lt;/b&gt;</aside>', $html);
    }

    public function testTheContentRendererRendersTheBlockOfTheFloe(): void
    {
        $this->useFloes([StampFloe::class]);

        $html = $this->app->make(ContentRenderer::class)->render(self::CONTENT);

        self::assertStringStartsWith('<div class="blockberg-content">', $html);
        self::assertStringContainsString('<p>Saved</p>', $html);
        self::assertStringContainsString('<aside class="stamp">default-stamp: ', $html);
    }

    public function testWithoutFloesTheDynamicBlockRendersNothing(): void
    {
        $html = $this->app->make(ContentRenderer::class)->render(self::CONTENT);

        self::assertStringNotContainsString('stamp', $html);
        self::assertStringContainsString('<p>Saved</p>', $html);
    }

    public function testAScriptOnlyFloeAddsNoBlockToTheRenderer(): void
    {
        $this->useFloes([ScriptOnlyFloe::class]);

        $html = $this->app->make(ContentRenderer::class)->render(self::CONTENT);

        self::assertStringNotContainsString('stamp', $html);
    }

    public function testTheBlockOfTheFloeIsRenderedAlsoInTheBladeDirective(): void
    {
        $this->useFloes([StampFloe::class]);

        $html = Blade::render('@blockberg($html)', ['html' => self::CONTENT]);

        self::assertStringContainsString('<aside class="stamp">default-stamp: ', $html);
    }

    public function testASanitizerCleansSavedHtmlButNotTheOutputOfTheBlockOfTheFloe(): void
    {
        $sanitizer = new UppercaseSanitizer();
        $this->app['config']->set('blockberg.sanitizer', $sanitizer);
        $this->useFloes([StampFloe::class]);

        $html = $this->app->make(ContentRenderer::class)->render(self::CONTENT);

        // docs/output-safety.md: dynamic block output is the Floe's own code, and is not cleaned.
        self::assertStringContainsString('<P>SAVED</P>', $html);
        self::assertStringContainsString('<aside class="stamp">default-stamp: &lt;b&gt;x&lt;/b&gt;</aside>', $html);
        self::assertNotContains('<aside class="stamp">default-stamp: &lt;b&gt;x&lt;/b&gt;</aside>', $sanitizer->seen);
    }

    public function testFloesInTheEditorSettingsReplaceTheList(): void
    {
        $this->useFloes([StampFloe::class]);
        $this->app['config']->set('blockberg.editor', ['floes' => ['/other/one.js']]);

        self::assertSame(['/other/one.js'], $this->initOptions()['floes']);
    }

    public function testFloesOnTheFieldReplaceTheList(): void
    {
        $this->useFloes([StampFloe::class]);
        $this->app['config']->set('blockberg.editor', ['floes' => ['/other/one.js']]);

        $options = $this->initOptions(
            '<x-blockberg::editor name="content" :options="$opts" />',
            ['opts' => ['floes' => ['/field/own.js']]],
        );

        self::assertSame(['/field/own.js'], $options['floes']);
    }

    public function testAnEmptyFloesOptionOnTheFieldTurnsTheScriptsOff(): void
    {
        $this->useFloes([StampFloe::class]);

        $options = $this->initOptions(
            '<x-blockberg::editor name="content" :options="$opts" />',
            ['opts' => ['floes' => []]],
        );

        self::assertSame([], $options['floes']);
    }

    public function testAClassThatIsNotAFloeIsRefusedWithAClearError(): void
    {
        $this->useFloes([NotAFloe::class]);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('A Floe must implement Blockberg\Core\Floe\FloeInterface');

        $this->app->make(ContentRenderer::class);
    }

    public function testTheErrorForAClassThatIsNotAFloeNamesTheClass(): void
    {
        $this->useFloes([NotAFloe::class]);

        // Blade wraps what a component throws.
        $this->expectException(ViewException::class);
        $this->expectExceptionMessage(NotAFloe::class);

        Blade::render('<x-blockberg::editor name="content" />');
    }

    public function testAFloeInstanceInTheConfigurationIsUsedAsItIs(): void
    {
        $this->app['config']->set('blockberg.floes', [new ScriptOnlyFloe()]);

        self::assertSame(['/floes/box.js'], $this->initOptions()['floes']);
    }
}
