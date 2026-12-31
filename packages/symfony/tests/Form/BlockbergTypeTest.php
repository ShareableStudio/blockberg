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

namespace Blockberg\Symfony\Tests\Form;

use Blockberg\Symfony\Form\BlockbergType;
use Blockberg\Symfony\Tests\Support\BootsTestKernel;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\Security\Csrf\CsrfToken;

final class BlockbergTypeTest extends KernelTestCase
{
    use BootsTestKernel;

    private const MARKUP = "<!-- wp:paragraph {\"className\":\"a\\\"b\"} -->\n<p>Caf\u{e9} &amp; <em>bar</em></p>\n<!-- /wp:paragraph -->";

    public function testRendersATextareaWithIdAndName(): void
    {
        $this->boot();

        $html = $this->render($this->form());

        self::assertStringContainsString('<textarea id="post_content" name="post[content]">', $html);
        self::assertStringContainsString('</textarea>', $html);
    }

    public function testInitScriptFollowsACustomIdPassedToTheWidget(): void
    {
        $this->boot();
        $form = $this->form();

        $html = $this->twig("{{ form_widget(form.content, {id: 'custom_id'}) }}", ['form' => $form->createView()]);
        [$id] = $this->initArguments($html);

        self::assertStringContainsString('<textarea id="custom_id" name="post[content]">', $html);
        self::assertSame('custom_id', $id);
    }

    public function testKeepsALeadingNewlineOfTheValue(): void
    {
        $this->boot();

        $html = $this->render($this->form("\nfirst line"));

        // HTML parsers drop the first newline after <textarea>, so the template prints one extra.
        self::assertStringContainsString("name=\"post[content]\">\n\nfirst line</textarea>", $html);
    }

    public function testEscapesTheValue(): void
    {
        $this->boot();

        $html = $this->render($this->form('<b>"x" & y</b></textarea><script>alert(1)</script>'));

        self::assertStringContainsString('&lt;b&gt;&quot;x&quot; &amp; y&lt;/b&gt;&lt;/textarea&gt;&lt;script&gt;', $html);
        self::assertStringNotContainsString('<b>"x"', $html);
    }

    public function testPrintsTrueAttributesAndSkipsFalseOnes(): void
    {
        $this->boot();

        $html = $this->render($this->form(null, ['attr' => ['data-on' => true, 'data-off' => false, 'rows' => 12, 'class' => 'wide']]));

        self::assertStringContainsString(' data-on="data-on"', $html);
        self::assertStringNotContainsString('data-off', $html);
        self::assertStringContainsString(' rows="12"', $html);
        self::assertStringContainsString(' class="wide"', $html);
    }

    public function testNeverPrintsTheRequiredAttribute(): void
    {
        $this->boot();

        $html = $this->render($this->form(null, ['required' => true]));

        self::assertStringNotContainsString('required', $html);
    }

    public function testPrintsDisabledWhenTheFieldIsDisabled(): void
    {
        $this->boot();

        $html = $this->render($this->form(null, ['disabled' => true]));

        self::assertStringContainsString(' disabled="disabled"', $html);
    }

    public function testInitScriptCarriesTheIdAndTheDefaultOptions(): void
    {
        $this->boot(['blockberg' => ['media' => [
            'max_upload_size' => 5000,
            'allowed_mime_types' => ['image/png', 'image/gif'],
        ]]]);
        $this->pushRequest('fr');

        $html = $this->render($this->form());
        [$id, $options] = $this->initArguments($html);

        self::assertSame('post_content', $id);
        self::assertSame('/blockberg/media', $options['uploadUrl']);
        self::assertSame('fr', $options['locale']);
        self::assertSame(5000, $options['maxUploadSize']);
        self::assertSame(['image/png', 'image/gif'], $options['allowedMimeTypes']);
        self::assertSame('X-CSRF-Token', $options['csrf']['header']);
    }

    public function testCsrfTokenIsValidForTheUploadTokenId(): void
    {
        $this->boot();
        $this->pushRequest();

        [, $options] = $this->initArguments($this->render($this->form()));

        $tokens = static::getContainer()->get('test.csrf');
        self::assertNotSame('', $options['csrf']['token']);
        self::assertTrue($tokens->isTokenValid(new CsrfToken('blockberg_media', $options['csrf']['token'])));
        self::assertFalse($tokens->isTokenValid(new CsrfToken('other', $options['csrf']['token'])));
    }

    public function testOmitsTheUploadUrlWhenTheRoutesAreNotImported(): void
    {
        $this->boot(['routes' => false]);
        $this->pushRequest();

        [, $options] = $this->initArguments($this->render($this->form()));

        self::assertArrayNotHasKey('uploadUrl', $options);
        self::assertArrayHasKey('maxUploadSize', $options);
    }

    public function testOmitsCsrfAndLocaleWhenThereIsNothingToProvideThem(): void
    {
        static::bootKernel(['csrf' => false]);

        [, $options] = $this->initArguments($this->render($this->form()));

        self::assertArrayNotHasKey('csrf', $options);
        self::assertArrayNotHasKey('locale', $options);
    }

    public function testBundleEditorConfigOverridesTheDefaults(): void
    {
        $this->boot(['blockberg' => ['editor' => ['maxUploadSize' => 1, 'theme' => 'dark']]]);
        $this->pushRequest();

        [, $options] = $this->initArguments($this->render($this->form()));

        self::assertSame(1, $options['maxUploadSize']);
        self::assertSame('dark', $options['theme']);
        self::assertSame('/blockberg/media', $options['uploadUrl']);
    }

    public function testFieldEditorOptionsOverrideTheBundleConfig(): void
    {
        $this->boot(['blockberg' => ['editor' => ['theme' => 'dark', 'height' => 300]]]);
        $this->pushRequest();

        [, $options] = $this->initArguments($this->render($this->form(null, ['editor_options' => [
            'theme' => 'light',
            'uploadUrl' => '/custom/upload',
        ]])));

        self::assertSame('light', $options['theme']);
        self::assertSame(300, $options['height']);
        self::assertSame('/custom/upload', $options['uploadUrl']);
    }

    public function testMediaLibraryFromTheBundleConfigReachesInitAndTheFieldOverridesIt(): void
    {
        $this->boot(['blockberg' => ['editor' => ['mediaLibrary' => '/blockberg-media']]]);
        $this->pushRequest();

        [, $fromConfig] = $this->initArguments($this->render($this->form()));
        [, $fromField] = $this->initArguments($this->render($this->form(null, ['editor_options' => [
            'mediaLibrary' => '/files',
        ]])));

        self::assertSame('/blockberg-media', $fromConfig['mediaLibrary']);
        self::assertSame('/files', $fromField['mediaLibrary']);
    }

    public function testEscapesScriptBreakoutsInTheOptions(): void
    {
        $this->boot();

        $html = $this->render($this->form(null, ['editor_options' => ['title' => '</script><script>alert(1)</script>']]));

        // The only closing script tags are the assets' own and the init script's.
        self::assertSame(2, substr_count($html, '</script>'));
        self::assertStringNotContainsString('</script><script>', $html);
        self::assertStringContainsString('"title":"' . '\\' . 'u003C/script', $html);
        [, $options] = $this->initArguments($html);
        self::assertSame('</script><script>alert(1)</script>', $options['title']);
    }

    public function testPrintsTheEditorAssetsOnlyOnceForTwoFields(): void
    {
        $this->boot();
        $form = static::getContainer()->get('test.form_factory')->createNamedBuilder('post')
            ->add('intro', BlockbergType::class)
            ->add('body', BlockbergType::class)
            ->getForm();

        $html = $this->twig('{{ form_widget(form.intro) }}{{ form_widget(form.body) }}', ['form' => $form->createView()]);

        self::assertSame(1, substr_count($html, '<link rel="stylesheet" href="/bundles/blockberg/blockberg.css">'));
        self::assertSame(1, substr_count($html, '<script src="/bundles/blockberg/blockberg.min.js"></script>'));
        self::assertSame(2, substr_count($html, 'Blockberg.init('));
    }

    public function testPrintsTheAssetsAgainAfterTheRuntimeIsReset(): void
    {
        $this->boot();

        $first = $this->render($this->form());
        $second = $this->render($this->form());
        static::getContainer()->get('test.assets_runtime')->reset();
        $third = $this->render($this->form());

        self::assertStringContainsString('blockberg.min.js', $first);
        self::assertStringNotContainsString('blockberg.min.js', $second);
        self::assertStringContainsString('blockberg.min.js', $third);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function submittedValueProvider(): iterable
    {
        yield 'real block markup' => [self::MARKUP];
        yield 'nested blocks and void block' => ["<!-- wp:group -->\n<div class=\"wp-block-group\"><!-- wp:separator /--></div>\n<!-- /wp:group -->"];
        yield 'freeform html' => ['<p>plain</p> <!-- wp:more /--> tail'];
        yield 'leading and trailing newlines' => ["\n\n<!-- wp:paragraph -->\n<p>a</p>\n<!-- /wp:paragraph -->\n\n"];
        yield 'leading and trailing spaces and tabs' => ["  \t<!-- wp:more /-->\t  "];
        yield 'whitespace only' => [" \n\t "];
    }

    public function testTrimIsOffByDefaultAndCanBeSwitchedOnPerField(): void
    {
        $this->boot();
        $form = $this->form(null, ['trim' => true]);

        $form->submit(['content' => "\n<!-- wp:more /-->\n"]);

        self::assertSame('<!-- wp:more /-->', $form->get('content')->getData());
    }

    #[DataProvider('submittedValueProvider')]
    public function testSubmittedValueIsPassedThroughUnchanged(string $submitted): void
    {
        $this->boot();
        $form = $this->form();

        $form->submit(['content' => $submitted]);

        self::assertTrue($form->isSynchronized());
        self::assertSame($submitted, $form->get('content')->getData());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function appFormThemeProvider(): iterable
    {
        yield 'bootstrap 5' => ['bootstrap_5_layout.html.twig'];
        yield 'bootstrap 5 horizontal' => ['bootstrap_5_horizontal_layout.html.twig'];
        yield 'tailwind 2' => ['tailwind_2_layout.html.twig'];
    }

    #[DataProvider('appFormThemeProvider')]
    public function testOurWidgetIsUsedWithAnAppFormTheme(string $theme): void
    {
        $this->bootWithAppTheme($theme);

        $html = $this->renderRow($this->form());

        self::assertStringContainsString("<textarea id=\"post_content\" name=\"post[content]\">\n</textarea>", $html);
        self::assertStringContainsString('Blockberg.init(document.getElementById("post_content")', $html);
        self::assertStringContainsString('<script src="/bundles/blockberg/blockberg.min.js"></script>', $html);
        self::assertStringContainsString('<link rel="stylesheet" href="/bundles/blockberg/blockberg.css">', $html);
    }

    public function testBootstrapProvidesTheRowAndLabelButNotTheTextareaClass(): void
    {
        $this->bootWithAppTheme('bootstrap_5_layout.html.twig');

        $html = $this->renderRow($this->form());

        self::assertStringContainsString('class="mb-3"', $html);
        self::assertStringContainsString('<label for="post_content" class="form-label required">', $html);
        self::assertStringNotContainsString('form-control', $html);
    }

    public function testTailwindProvidesTheRowAndLabelButNotTheTextareaClass(): void
    {
        $this->bootWithAppTheme('tailwind_2_layout.html.twig');

        $html = $this->renderRow($this->form());

        self::assertStringContainsString('<div class="mb-6">', $html);
        self::assertStringContainsString('<label class="block text-gray-800 required" for="post_content">', $html);
        self::assertStringNotContainsString('<textarea id="post_content" name="post[content]" class=', $html);
    }

    public function testAnAppThemeCanOverrideTheBlockbergWidget(): void
    {
        static::bootKernel(['twig' => [
            'paths' => [__DIR__ . '/../Fixtures/templates'],
            'form_themes' => ['bootstrap_5_layout.html.twig', 'app_blockberg_theme.html.twig'],
        ]]);
        $this->pushRequest();

        $html = $this->renderRow($this->form());

        self::assertStringContainsString('<div class="app-blockberg-widget" data-id="post_content"></div>', $html);
        self::assertStringNotContainsString('<textarea', $html);
        self::assertStringNotContainsString('Blockberg.init(', $html);
    }

    private function bootWithAppTheme(string $theme): void
    {
        static::bootKernel(['twig' => ['form_themes' => [$theme]]]);
        $this->pushRequest();
    }

    private function renderRow(FormInterface $form): string
    {
        return $this->twig('{{ form_row(form.content) }}', ['form' => $form->createView()]);
    }

    /**
     * Boots the kernel with a current request that has a session, as a page being rendered always has.
     *
     * @param array<string, mixed> $options
     */
    private function boot(array $options = []): void
    {
        static::bootKernel($options);
        $this->pushRequest();
    }

    /**
     * @param array<string, mixed> $options
     */
    private function form(?string $value = null, array $options = []): FormInterface
    {
        return static::getContainer()->get('test.form_factory')
            ->createNamedBuilder('post', FormType::class, ['content' => $value])
            ->add('content', BlockbergType::class, $options)
            ->getForm();
    }

    private function render(FormInterface $form): string
    {
        return $this->twig('{{ form_widget(form.content) }}', ['form' => $form->createView()]);
    }

    /**
     * @param array<string, mixed> $context
     */
    private function twig(string $template, array $context): string
    {
        return static::getContainer()->get('test.twig')->createTemplate($template)->render($context);
    }

    private function pushRequest(string $locale = 'en'): void
    {
        $request = Request::create('/');
        $request->setLocale($locale);
        $request->setSession(new Session(new MockArraySessionStorage()));
        static::getContainer()->get('test.request_stack')->push($request);
    }

    /**
     * @return array{string, array<string, mixed>}
     */
    private function initArguments(string $html): array
    {
        self::assertSame(1, preg_match('/Blockberg\.init\(document\.getElementById\((".*?")\), (\{.*\})\);/s', $html, $m), $html);

        return [json_decode($m[1], true, flags: JSON_THROW_ON_ERROR), json_decode($m[2], true, flags: JSON_THROW_ON_ERROR)];
    }
}
