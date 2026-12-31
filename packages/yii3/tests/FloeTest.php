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

namespace Blockberg\Yii3\Tests;

use Blockberg\Yii3\ContentRenderer;
use Blockberg\Yii3\Tests\Fixtures\Floe\NotAFloe;
use Blockberg\Yii3\Tests\Fixtures\Floe\ScriptOnlyFloe;
use Blockberg\Yii3\Tests\Fixtures\Floe\StampFloe;
use Blockberg\Yii3\Tests\Fixtures\Floe\Stamper;
use Blockberg\Yii3\Tests\Fixtures\UppercaseSanitizer;
use Blockberg\Yii3\Tests\Support\TestApp;
use Blockberg\Yii3\Tests\Support\TestCase;
use Blockberg\Yii3\Widget\BlockbergInput;
use Psr\Container\ContainerInterface;
use Yiisoft\Di\BuildingException;

final class FloeTest extends TestCase
{
    private const CONTENT = "<!-- wp:paragraph -->\n<p>Saved</p>\n<!-- /wp:paragraph -->\n\n"
        . '<!-- wp:acme/stamp {"label":"<b>x</b>"} /-->';

    /**
     * A container whose `floes` param lists the given classes, and whose Stamper has a value of its own.
     *
     * @param list<class-string>   $floes
     * @param array<string, mixed> $blockberg more overrides of the params
     * @param array<string, mixed> $definitions
     */
    private function withFloes(array $floes, array $blockberg = [], array $definitions = []): ContainerInterface
    {
        return $this->container(
            ['floes' => $floes] + $blockberg,
            $definitions + [Stamper::class => ['__construct()' => ['from-container']]],
        );
    }

    /**
     * @return array<string, mixed>
     */
    private static function options(string $html): array
    {
        self::assertSame(
            1,
            preg_match('/window\.Blockberg\.init\(document\.getElementById\(.*?\), (\{.*\})\);\n/s', $html, $m),
        );

        return json_decode($m[1], true, flags: JSON_THROW_ON_ERROR);
    }

    public function testThereAreNoFloesByDefault(): void
    {
        $container = $this->container();

        self::assertArrayNotHasKey('floes', self::options(BlockbergInput::widget()->name('c')->render()));
        self::assertSame([], TestApp::params()['blockberg/yii3']['floes']);
        self::assertStringContainsString('<p>Saved</p>', $container->get(ContentRenderer::class)->render(self::CONTENT));
    }

    public function testAFloeFromTheParamsPutsItsScriptInTheFloesOption(): void
    {
        $this->withFloes([StampFloe::class, ScriptOnlyFloe::class]);

        $options = self::options(BlockbergInput::widget()->name('c')->render());

        self::assertSame(['/floes/stamp.js', '/floes/box.js'], $options['floes']);
    }

    public function testEveryFieldGetsTheScripts(): void
    {
        $this->withFloes([StampFloe::class]);

        $first = self::options(BlockbergInput::widget()->name('a')->render());
        $second = self::options(BlockbergInput::widget()->name('b')->render());

        self::assertSame(['/floes/stamp.js'], $first['floes']);
        self::assertSame(['/floes/stamp.js'], $second['floes']);
    }

    public function testTheFloeIsMadeByTheContainerWithItsDependencies(): void
    {
        $container = $this->withFloes([StampFloe::class]);

        $html = $container->get(ContentRenderer::class)->render(self::CONTENT);

        self::assertStringContainsString('<aside class="stamp">from-container: &lt;b&gt;x&lt;/b&gt;</aside>', $html);
    }

    public function testTheContentRendererRendersTheBlockOfTheFloe(): void
    {
        $container = $this->withFloes([StampFloe::class]);

        $html = $container->get(ContentRenderer::class)->render(self::CONTENT);

        self::assertStringStartsWith('<div class="blockberg-content">', $html);
        self::assertStringContainsString('<p>Saved</p>', $html);
        self::assertStringContainsString('<aside class="stamp">from-container: ', $html);
    }

    public function testWithoutFloesTheDynamicBlockRendersNothing(): void
    {
        $html = $this->container()->get(ContentRenderer::class)->render(self::CONTENT);

        self::assertStringNotContainsString('stamp', $html);
        self::assertStringContainsString('<p>Saved</p>', $html);
    }

    public function testAScriptOnlyFloeAddsNoBlockToTheRenderer(): void
    {
        $container = $this->withFloes([ScriptOnlyFloe::class]);

        self::assertStringNotContainsString('stamp', $container->get(ContentRenderer::class)->render(self::CONTENT));
    }

    public function testASanitizerCleansSavedHtmlButNotTheOutputOfTheBlockOfTheFloe(): void
    {
        $sanitizer = new UppercaseSanitizer();
        $container = $this->withFloes([StampFloe::class], ['sanitizer' => 'app.sanitizer'], ['app.sanitizer' => $sanitizer]);

        $html = $container->get(ContentRenderer::class)->render(self::CONTENT);

        // docs/output-safety.md: dynamic block output is the Floe's own code, and is not cleaned.
        self::assertStringContainsString('<P>SAVED</P>', $html);
        self::assertStringContainsString('<aside class="stamp">from-container: &lt;b&gt;x&lt;/b&gt;</aside>', $html);
        self::assertNotContains('<aside class="stamp">from-container: &lt;b&gt;x&lt;/b&gt;</aside>', $sanitizer->seen);
    }

    public function testFloesInTheEditorParamsReplaceTheList(): void
    {
        $this->withFloes([StampFloe::class], ['editor' => ['floes' => ['/other/one.js']]]);

        $options = self::options(BlockbergInput::widget()->name('c')->render());

        self::assertSame(['/other/one.js'], $options['floes']);
    }

    public function testFloesOnTheFieldReplaceTheList(): void
    {
        $this->withFloes([StampFloe::class], ['editor' => ['floes' => ['/other/one.js']]]);

        $options = self::options(
            BlockbergInput::widget()->name('c')->editorOptions(['floes' => ['/field/own.js']])->render(),
        );

        self::assertSame(['/field/own.js'], $options['floes']);
    }

    public function testAnEmptyFloesOptionOnTheFieldTurnsTheScriptsOff(): void
    {
        $this->withFloes([StampFloe::class]);

        $options = self::options(BlockbergInput::widget()->name('c')->editorOptions(['floes' => []])->render());

        self::assertSame([], $options['floes']);
    }

    public function testAClassThatIsNotAFloeIsRefusedWithAClearError(): void
    {
        $container = $this->withFloes([NotAFloe::class]);

        // The container wraps what a constructor throws, and keeps the message.
        $this->expectException(BuildingException::class);
        $this->expectExceptionMessage('A Floe must implement Blockberg\Core\Floe\FloeInterface');

        $container->get(ContentRenderer::class);
    }

    public function testTheFieldRefusesAClassThatIsNotAFloeToo(): void
    {
        $this->withFloes([NotAFloe::class]);

        $this->expectException(BuildingException::class);
        $this->expectExceptionMessage(NotAFloe::class);

        BlockbergInput::widget()->name('c')->render();
    }
}
