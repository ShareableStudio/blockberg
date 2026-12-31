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

namespace Blockberg\Symfony\Tests;

use Blockberg\Symfony\Form\BlockbergType;
use Blockberg\Symfony\Sanitizer\HtmlSanitizerSanitizer;
use Blockberg\Symfony\Tests\Fixtures\Floe\NotAFloe;
use Blockberg\Symfony\Tests\Fixtures\Floe\ScriptOnlyFloe;
use Blockberg\Symfony\Tests\Fixtures\Floe\StampBlock;
use Blockberg\Symfony\Tests\Fixtures\Floe\StampFloe;
use Blockberg\Symfony\Tests\Fixtures\Floe\Stamper;
use Blockberg\Symfony\Tests\Fixtures\UppercaseSanitizer;
use Blockberg\Symfony\Tests\Support\BootsTestKernel;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Twig\Error\RuntimeError;

final class FloeTest extends KernelTestCase
{
    use BootsTestKernel;

    private const CONTENT = "<!-- wp:paragraph -->\n<p>Saved</p>\n<!-- /wp:paragraph -->\n\n"
        . '<!-- wp:acme/stamp {"label":"<b>x</b>"} /-->';

    /**
     * The services of a Floe, as an app has them: a block with its dependency, and the Floe that uses the block.
     * `$flags` is what makes the Floe known: 'autoconfigure' => true (the interface does it) or 'tags'.
     *
     * @param array<string, mixed> $flags
     *
     * @return array<string, mixed>
     */
    private static function stampServices(array $flags, string $stamp = 'from-container'): array
    {
        return [
            Stamper::class => [Stamper::class, [$stamp]],
            StampBlock::class => [StampBlock::class, ['@' . Stamper::class]],
            StampFloe::class => [StampFloe::class, ['@' . StampBlock::class], $flags],
        ];
    }

    /**
     * @param array<string, mixed> $options
     */
    private function boot(array $options = []): void
    {
        static::bootKernel($options);
        $request = Request::create('/');
        $request->setSession(new Session(new MockArraySessionStorage()));
        static::getContainer()->get('test.request_stack')->push($request);
    }

    /**
     * @param array<string, mixed> $fieldOptions
     */
    private function widget(array $fieldOptions = []): string
    {
        $form = static::getContainer()->get('test.form_factory')
            ->createNamedBuilder('post', FormType::class, ['content' => null])
            ->add('content', BlockbergType::class, $fieldOptions)
            ->getForm();

        return $this->twig('{{ form_widget(form.content) }}', ['form' => $form->createView()]);
    }

    /**
     * @return array<string, mixed>
     */
    private function initOptions(string $html): array
    {
        self::assertSame(1, preg_match('/Blockberg\.init\(document\.getElementById\((".*?")\), (\{.*\})\);/s', $html, $m), $html);

        return json_decode($m[2], true, flags: JSON_THROW_ON_ERROR);
    }

    /**
     * @param array<string, mixed> $context
     */
    private function twig(string $template, array $context): string
    {
        return static::getContainer()->get('test.twig')->createTemplate($template)->render($context);
    }

    private function renderContent(string $markup = self::CONTENT): string
    {
        return $this->twig('{{ content|blockberg_render }}', ['content' => $markup]);
    }

    public function testThereAreNoFloesWithoutAServiceThatImplementsTheInterface(): void
    {
        $this->boot();

        self::assertArrayNotHasKey('floes', $this->initOptions($this->widget()));
    }

    public function testAServiceThatImplementsTheInterfaceIsFoundByAutoconfiguration(): void
    {
        $this->boot(['services' => self::stampServices(['autoconfigure' => true])]);

        self::assertSame(['/floes/stamp.js'], $this->initOptions($this->widget())['floes']);
    }

    public function testAServiceTaggedByHandIsFound(): void
    {
        $this->boot(['services' => self::stampServices(['tags' => ['blockberg.floe']])]);

        self::assertSame(['/floes/stamp.js'], $this->initOptions($this->widget())['floes']);
    }

    public function testAServiceWithoutTheTagOrAutoconfigurationIsNotAFloe(): void
    {
        $this->boot(['services' => self::stampServices([])]);

        self::assertArrayNotHasKey('floes', $this->initOptions($this->widget()));
        self::assertStringNotContainsString('stamp', $this->renderContent());
    }

    public function testTheScriptsOfAllFloesAreListed(): void
    {
        $this->boot(['services' => self::stampServices(['autoconfigure' => true]) + [
            ScriptOnlyFloe::class => [ScriptOnlyFloe::class, [], ['autoconfigure' => true]],
        ]]);

        $scripts = $this->initOptions($this->widget())['floes'];

        sort($scripts);
        self::assertSame(['/floes/box.js', '/floes/stamp.js'], $scripts);
    }

    public function testTheContentRendererRendersTheBlockOfTheFloe(): void
    {
        $this->boot(['services' => self::stampServices(['autoconfigure' => true])]);

        $html = $this->renderContent();

        self::assertStringStartsWith('<div class="blockberg-content">', $html);
        self::assertStringContainsString('<p>Saved</p>', $html);
        self::assertStringContainsString('<aside class="stamp">from-container: &lt;b&gt;x&lt;/b&gt;</aside>', $html);
    }

    public function testWithoutFloesTheDynamicBlockRendersNothing(): void
    {
        $this->boot();

        $html = $this->renderContent();

        self::assertStringNotContainsString('stamp', $html);
        self::assertStringContainsString('<p>Saved</p>', $html);
    }

    public function testAScriptOnlyFloeAddsNoBlockToTheRenderer(): void
    {
        $this->boot(['services' => [ScriptOnlyFloe::class => [ScriptOnlyFloe::class, [], ['autoconfigure' => true]]]]);

        self::assertStringNotContainsString('stamp', $this->renderContent());
        self::assertSame(['/floes/box.js'], $this->initOptions($this->widget())['floes']);
    }

    public function testASanitizerCleansSavedHtmlButNotTheOutputOfTheBlockOfTheFloe(): void
    {
        $this->boot([
            'blockberg' => ['sanitizer' => 'app.uppercase'],
            'services' => self::stampServices(['autoconfigure' => true]) + [
                'app.uppercase' => UppercaseSanitizer::class,
            ],
        ]);

        $html = $this->renderContent();

        // docs/output-safety.md: dynamic block output is the Floe's own code, and is not cleaned.
        self::assertStringContainsString('<P>SAVED</P>', $html);
        self::assertStringContainsString('<aside class="stamp">from-container: &lt;b&gt;x&lt;/b&gt;</aside>', $html);
    }

    public function testARealHtmlSanitizerKeepsTheBlockOfTheFloeAndCleansTheRest(): void
    {
        $this->boot([
            'blockberg' => ['sanitizer' => 'app.blockberg_sanitizer'],
            'framework' => ['html_sanitizer' => ['sanitizers' => ['app.sanitizer' => ['allow_safe_elements' => true]]]],
            'services' => self::stampServices(['autoconfigure' => true]) + [
                'app.blockberg_sanitizer' => [HtmlSanitizerSanitizer::class, ['@html_sanitizer.sanitizer.app.sanitizer']],
            ],
        ]);

        $html = $this->renderContent(
            "<!-- wp:paragraph -->\n<p>Hi<script>alert(1)</script></p>\n<!-- /wp:paragraph -->\n"
            . '<!-- wp:acme/stamp {"label":"ok"} /-->',
        );

        self::assertStringNotContainsString('<script', $html);
        self::assertStringContainsString('<aside class="stamp">from-container: ok</aside>', $html);
    }

    public function testFloesInTheBundleEditorConfigurationReplaceTheList(): void
    {
        $this->boot([
            'blockberg' => ['editor' => ['floes' => ['/other/one.js']]],
            'services' => self::stampServices(['autoconfigure' => true]),
        ]);

        self::assertSame(['/other/one.js'], $this->initOptions($this->widget())['floes']);
    }

    public function testFloesOnTheFieldReplaceTheList(): void
    {
        $this->boot([
            'blockberg' => ['editor' => ['floes' => ['/other/one.js']]],
            'services' => self::stampServices(['autoconfigure' => true]),
        ]);

        $options = $this->initOptions($this->widget(['editor_options' => ['floes' => ['/field/own.js']]]));

        self::assertSame(['/field/own.js'], $options['floes']);
    }

    public function testAnEmptyFloesOptionOnTheFieldTurnsTheScriptsOff(): void
    {
        $this->boot(['services' => self::stampServices(['autoconfigure' => true])]);

        $options = $this->initOptions($this->widget(['editor_options' => ['floes' => []]]));

        self::assertSame([], $options['floes']);
    }

    public function testAServiceTaggedAsAFloeThatIsNotOneIsRefusedWithAClearError(): void
    {
        $this->boot(['services' => [NotAFloe::class => [NotAFloe::class, [], ['tags' => ['blockberg.floe']]]]]);

        // Twig wraps what a filter throws.
        $this->expectException(RuntimeError::class);
        $this->expectExceptionMessage('A Floe must implement Blockberg\Core\Floe\FloeInterface');

        $this->renderContent();
    }

    public function testTheFormFieldRefusesAFloeThatIsNotOneToo(): void
    {
        $this->boot(['services' => [NotAFloe::class => [NotAFloe::class, [], ['tags' => ['blockberg.floe']]]]]);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage(NotAFloe::class);

        $this->widget();
    }
}
