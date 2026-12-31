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

namespace Blockberg\Laravel\Tests\View;

use Blockberg\Laravel\Tests\TestCase;
use Illuminate\Routing\RouteCollection;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\View\ViewException;
use PHPUnit\Framework\Attributes\DataProvider;

final class EditorTest extends TestCase
{
    public function testRendersTextareaWithNameIdAndValue(): void
    {
        $html = Blade::render('<x-blockberg::editor name="content" id="my-editor" :value="$value" />', [
            'value' => '<!-- wp:paragraph --><p>Hi & bye</p><!-- /wp:paragraph -->',
        ]);

        $this->assertStringContainsString('<textarea name="content" id="my-editor"', $html);
        $this->assertStringContainsString(
            '&lt;!-- wp:paragraph --&gt;&lt;p&gt;Hi &amp; bye&lt;/p&gt;&lt;!-- /wp:paragraph --&gt;</textarea>',
            $html,
        );
    }

    public function testValueCannotCloseTheTextarea(): void
    {
        $html = Blade::render('<x-blockberg::editor name="content" :value="$value" />', [
            'value' => '</textarea><script>alert(1)</script>',
        ]);

        $this->assertStringNotContainsString('alert(1)</script>', $html);
        $this->assertStringContainsString('&lt;/textarea&gt;&lt;script&gt;alert(1)&lt;/script&gt;</textarea>', $html);
        $this->assertSame(1, substr_count($html, '</textarea>'));
    }

    public function testStringableValueIsRenderedEscaped(): void
    {
        $value = new class () implements \Stringable {
            public function __toString(): string
            {
                return '<b>"x"</b>';
            }
        };

        $html = Blade::render('<x-blockberg::editor name="content" :value="$value" />', ['value' => $value]);

        $this->assertStringContainsString('&lt;b&gt;&quot;x&quot;&lt;/b&gt;</textarea>', $html);
    }

    public function testDefaultIdIsDerivedFromName(): void
    {
        $html = Blade::render('<x-blockberg::editor name="post[content]" />');

        $this->assertSame(1, preg_match('/<textarea name="post\[content\]" id="([^"]+)"/', $html, $m));
        $this->assertMatchesRegularExpression('/^blockberg-post-content-[0-9a-f]{8}$/', $m[1]);
        $this->assertMatchesRegularExpression('/^[A-Za-z][A-Za-z0-9_-]*$/', $m[1]);
    }

    public function testDefaultIdIsValidForNameWithoutUsableCharacters(): void
    {
        $html = Blade::render('<x-blockberg::editor name="[]" />');

        $this->assertSame(1, preg_match('/id="([^"]+)"/', $html, $m));
        $this->assertMatchesRegularExpression('/^blockberg-[0-9a-f]{8}$/', $m[1]);
    }

    public function testTwoEditorsWithTheSameNameGetDifferentIds(): void
    {
        $html = Blade::render('<x-blockberg::editor name="content" /><x-blockberg::editor name="content" />');

        $this->assertSame(2, preg_match_all('/<textarea name="content" id="([^"]+)"/', $html, $m));
        $this->assertNotSame($m[1][0], $m[1][1]);
    }

    public function testExtraAttributesLandOnTheTextarea(): void
    {
        $html = Blade::render('<x-blockberg::editor name="content" id="e" class="x" required data-foo="bar" />');

        $this->assertSame(1, preg_match('/<textarea[^>]*>/', $html, $m));
        $this->assertStringContainsString('class="x"', $m[0]);
        $this->assertStringContainsString('required', $m[0]);
        $this->assertStringContainsString('data-foo="bar"', $m[0]);
    }

    public function testDefaultOptionsComeFromTheAppAndConfig(): void
    {
        $this->app->setLocale('vi');
        config([
            'blockberg.max_upload_size' => 1234,
            'blockberg.allowed_mime_types' => ['image/png'],
        ]);

        $options = $this->initOptions('<x-blockberg::editor name="content" />');

        $this->assertSame('vi', $options['locale']);
        $this->assertSame(1234, $options['maxUploadSize']);
        $this->assertSame(['image/png'], $options['allowedMimeTypes']);
    }

    public function testConfigEditorOptionsOverrideDefaults(): void
    {
        $this->app->setLocale('vi');
        config(['blockberg.editor' => ['locale' => 'fr', 'blocks' => ['core/paragraph']]]);

        $options = $this->initOptions('<x-blockberg::editor name="content" />');

        $this->assertSame('fr', $options['locale']);
        $this->assertSame(['core/paragraph'], $options['blocks']);
    }

    #[DataProvider('nonArrayEditorConfigProvider')]
    public function testRejectsAnEditorConfigThatIsNotAnArray(mixed $value, string $type): void
    {
        config(['blockberg.editor' => $value]);

        // Blade wraps what a component throws while rendering in a ViewException; the message is kept.
        $this->expectException(ViewException::class);
        $this->expectExceptionMessage(
            'Config blockberg.editor must be an array of Blockberg.init() options, got ' . $type . '.',
        );

        Blade::render('<x-blockberg::editor name="content" />');
    }

    /**
     * @return iterable<string, array{mixed, string}>
     */
    public static function nonArrayEditorConfigProvider(): iterable
    {
        yield 'true' => [true, 'bool'];
        yield 'string' => ['dark', 'string'];
        yield 'int' => [1, 'int'];
    }

    public function testOptionsPropOverridesConfigShallowly(): void
    {
        config(['blockberg.editor' => ['locale' => 'fr', 'blocks' => ['core/paragraph'], 'csrf' => ['header' => 'X-A']]]);

        $options = $this->initOptions(
            '<x-blockberg::editor name="content" :options="$opts" />',
            ['opts' => ['locale' => 'de', 'csrf' => ['token' => 't']]],
        );

        $this->assertSame('de', $options['locale']);
        $this->assertSame(['core/paragraph'], $options['blocks']);
        $this->assertSame(['token' => 't'], $options['csrf']);
    }

    public function testMediaLibraryFromTheConfigReachesInitAndThePropOverridesIt(): void
    {
        config(['blockberg.editor' => ['mediaLibrary' => '/blockberg-media']]);

        $fromConfig = $this->initOptions('<x-blockberg::editor name="content" />');
        $fromProp = $this->initOptions(
            '<x-blockberg::editor name="content" :options="$opts" />',
            ['opts' => ['mediaLibrary' => '/files']],
        );

        $this->assertSame('/blockberg-media', $fromConfig['mediaLibrary']);
        $this->assertSame('/files', $fromProp['mediaLibrary']);
    }

    public function testUploadUrlIsAbsentWithoutTheMediaRoute(): void
    {
        // The provider always registers the route; drop it as a host app with cached or custom routes might.
        $this->app['router']->setRoutes(new RouteCollection());
        $this->assertFalse(Route::has('blockberg.media'));

        $options = $this->initOptions('<x-blockberg::editor name="content" />');

        $this->assertArrayNotHasKey('uploadUrl', $options);
    }

    public function testUploadUrlIsTheMediaRouteUrl(): void
    {
        $this->assertTrue(Route::has('blockberg.media'));

        $options = $this->initOptions('<x-blockberg::editor name="content" />');

        $this->assertSame(route('blockberg.media'), $options['uploadUrl']);
        $this->assertStringEndsWith('/blockberg/media', $options['uploadUrl']);
    }

    public function testCsrfOptionCarriesHeaderAndToken(): void
    {
        $this->startSession();

        $options = $this->initOptions('<x-blockberg::editor name="content" />');

        $this->assertNotEmpty(csrf_token());
        $this->assertSame(['header' => 'X-CSRF-TOKEN', 'token' => csrf_token()], $options['csrf']);
    }

    #[DataProvider('stylesheetProvider')]
    public function testLoadsTheStylesheetForTheDirection(string $locale, mixed $rtl, string $stylesheet): void
    {
        $this->app->setLocale($locale);
        config(['blockberg.rtl' => $rtl]);

        $html = Blade::render('<x-blockberg::editor name="content" />');

        $this->assertStringContainsString('<link rel="stylesheet" href="' . asset('vendor/blockberg/' . $stylesheet) . '">', $html);
        $this->assertSame(1, substr_count($html, '<link rel="stylesheet"'));
        $this->assertStringContainsString('<script src="' . asset('vendor/blockberg/blockberg.min.js') . '"></script>', $html);
    }

    /**
     * @return iterable<string, array{string, mixed, string}>
     */
    public static function stylesheetProvider(): iterable
    {
        yield 'right-to-left locale follows the locale' => ['he', null, 'blockberg-rtl.css'];
        yield 'left-to-right locale follows the locale' => ['en', null, 'blockberg.css'];
        yield 'true forces right to left' => ['en', true, 'blockberg-rtl.css'];
        yield 'false forces left to right' => ['ar', false, 'blockberg.css'];
    }

    public function testRejectsAnRtlConfigThatIsNotABooleanOrNull(): void
    {
        config(['blockberg.rtl' => 'yes']);

        $this->expectException(ViewException::class);
        $this->expectExceptionMessage('Config blockberg.rtl must be true, false or null, got string.');

        Blade::render('<x-blockberg::editor name="content" />');
    }

    public function testAssetTagsArePrintedOnceBeforeTheFirstInitScript(): void
    {
        $html = Blade::render('<x-blockberg::editor name="a" /><x-blockberg::editor name="b" />');

        $css = '<link rel="stylesheet" href="' . asset('vendor/blockberg/blockberg.css') . '">';
        $js = '<script src="' . asset('vendor/blockberg/blockberg.min.js') . '"></script>';

        $this->assertSame(1, substr_count($html, $css));
        $this->assertSame(1, substr_count($html, $js));
        $this->assertSame(2, substr_count($html, 'window.Blockberg.init('));
        $this->assertLessThan(strpos($html, 'window.Blockberg.init('), (int) strpos($html, $js));
        $this->assertLessThan(strpos($html, 'window.Blockberg.init('), (int) strpos($html, $css));
    }

    /**
     * Renders the template and returns the options passed to Blockberg.init() in the first init script.
     *
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    private function initOptions(string $template, array $data = []): array
    {
        $html = Blade::render($template, $data);

        $this->assertSame(
            1,
            preg_match("/window\\.Blockberg\\.init\\([^,]+, JSON\\.parse\\('(.*)'\\)\\);/", $html, $m),
            $html,
        );

        // Js::from() writes the JSON as a JS string literal (all quotes are hex-escaped, so it is also a valid
        // JSON string): decode the literal first, then the JSON it holds.
        $json = json_decode('"' . $m[1] . '"', false, 512, JSON_THROW_ON_ERROR);
        $this->assertIsString($json);
        $decoded = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        $this->assertIsArray($decoded);

        return $decoded;
    }
}
