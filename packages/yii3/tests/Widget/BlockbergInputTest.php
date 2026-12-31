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

namespace Blockberg\Yii3\Tests\Widget;

use Blockberg\Core\Media\MediaLimits;
use Blockberg\Yii3\Settings;
use Blockberg\Yii3\Tests\Support\TestApp;
use Blockberg\Yii3\Tests\Support\TestCase;
use Blockberg\Yii3\Widget\BlockbergInput;
use Yiisoft\Assets\AssetManager;
use Yiisoft\Router\RouteCollection;
use Yiisoft\Router\RouteCollectionInterface;
use Yiisoft\Router\RouteCollector;
use Yiisoft\Widget\WidgetFactory;

final class BlockbergInputTest extends TestCase
{
    private const MARKUP = "<!-- wp:paragraph -->\n<p>Hello</p>\n<!-- /wp:paragraph -->";

    public function testRequiresAFieldName(): void
    {
        $this->container();

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('name()');

        BlockbergInput::widget()->render();
    }

    public function testRendersATextareaWithNameAndValue(): void
    {
        $this->container();

        $html = BlockbergInput::widget()->name('Post[content]')->id('body')->value(self::MARKUP)->render();

        self::assertStringContainsString('<textarea id="body" name="Post[content]">', $html);
        self::assertStringContainsString('&lt;!-- wp:paragraph --&gt;', $html);
        self::assertStringContainsString('</textarea>', $html);
    }

    public function testGeneratesAnIdFromTheName(): void
    {
        $this->container();

        $html = BlockbergInput::widget()->name('Post[content]')->render();

        self::assertMatchesRegularExpression(
            '/<textarea id="blockberg-Post-content-[0-9a-f]{8}" name="Post\[content\]">/',
            $html,
        );
    }

    public function testTwoFieldsWithTheSameNameGetDifferentIds(): void
    {
        $this->container();

        $first = BlockbergInput::widget()->name('content')->render();
        $second = BlockbergInput::widget()->name('content')->render();

        preg_match('/id="(blockberg-content-[0-9a-f]{8})"/', $first, $a);
        preg_match('/id="(blockberg-content-[0-9a-f]{8})"/', $second, $b);
        self::assertNotSame($a[1], $b[1]);
    }

    public function testTheInitScriptTargetsTheTextareaId(): void
    {
        $this->container();

        $html = BlockbergInput::widget()->name('content')->id('my-field')->render();

        self::assertStringContainsString('window.Blockberg.init(document.getElementById("my-field"), ', $html);
    }

    public function testANameWithoutLettersStillGivesAValidId(): void
    {
        $this->container();

        $html = BlockbergInput::widget()->name('[]')->render();

        self::assertMatchesRegularExpression('/<textarea id="blockberg-[0-9a-f]{8}" /', $html);
    }

    public function testANewlineFollowsTheOpeningTagSoALeadingNewlineSurvives(): void
    {
        $this->container();

        $html = BlockbergInput::widget()->name('c')->id('c')->value("\nfirst")->render();

        // The browser drops one newline after <textarea>; the second one is the value's own.
        self::assertStringContainsString("<textarea id=\"c\" name=\"c\">\n\nfirst</textarea>", $html);
    }

    public function testTheValueIsEncodedTwiceSoAmpersandsStayLiteralAfterTheBrowserDecodes(): void
    {
        $this->container();

        $html = BlockbergInput::widget()->name('c')->id('c')->value('<p>a &amp; b</p>')->render();

        self::assertStringContainsString('&lt;p&gt;a &amp;amp; b&lt;/p&gt;</textarea>', $html);
    }

    public function testRendersExtraAttributes(): void
    {
        $this->container();

        $html = BlockbergInput::widget()->name('c')->id('c')
            ->attributes(['class' => 'form-control', 'data-x' => 'y'])
            ->render();

        self::assertStringContainsString('class="form-control"', $html);
        self::assertStringContainsString('data-x="y"', $html);
    }

    public function testNullValueRendersAnEmptyTextarea(): void
    {
        $this->container();

        $html = BlockbergInput::widget()->name('c')->id('c')->value(null)->render();

        self::assertStringContainsString("<textarea id=\"c\" name=\"c\">\n</textarea>", $html);
    }

    public function testInitOptionsHaveTheUploadUrlCsrfAndLimits(): void
    {
        $this->container();

        $options = self::options(BlockbergInput::widget()->name('c')->render());

        self::assertSame('/blockberg/media', $options['uploadUrl']);
        self::assertSame(['header' => 'X-CSRF-Token', 'token' => TestApp::CSRF_TOKEN], $options['csrf']);
        self::assertSame(MediaLimits::DEFAULT_MAX_SIZE, $options['maxUploadSize']);
        self::assertSame(MediaLimits::DEFAULT_MIME_TYPES, $options['allowedMimeTypes']);
    }

    public function testTheUploadUrlFollowsTheConfiguredPrefix(): void
    {
        $this->container(['route' => ['prefix' => '/admin/editor']]);

        $options = self::options(BlockbergInput::widget()->name('c')->render());

        self::assertSame('/admin/editor/media', $options['uploadUrl']);
    }

    public function testLimitsComeFromTheConfiguredMediaParams(): void
    {
        $this->container(['media' => ['maxUploadSize' => 1234, 'allowedMimeTypes' => ['image/avif' => true, 'image/gif' => false]]]);

        $options = self::options(BlockbergInput::widget()->name('c')->render());

        self::assertSame(1234, $options['maxUploadSize']);
        self::assertSame(['image/jpeg', 'image/png', 'image/webp', 'image/avif'], $options['allowedMimeTypes']);
    }

    public function testThereIsNoUploadUrlOrCsrfWithoutAUrlGeneratorAndToken(): void
    {
        $container = $this->container();
        $widget = new BlockbergInput($container->get(Settings::class), $container->get(AssetManager::class));

        $options = self::options($widget->name('c')->render());

        self::assertArrayNotHasKey('uploadUrl', $options);
        self::assertArrayNotHasKey('csrf', $options);
    }

    public function testThereIsNoUploadUrlWhenTheRouteIsNotRegistered(): void
    {
        $container = $this->container(definitions: [
            RouteCollectionInterface::class => static fn (): RouteCollection => new RouteCollection(new RouteCollector()),
        ]);
        WidgetFactory::initialize($container);

        $options = self::options(BlockbergInput::widget()->name('c')->render());

        self::assertArrayNotHasKey('uploadUrl', $options);
        self::assertSame(MediaLimits::DEFAULT_MAX_SIZE, $options['maxUploadSize']);
    }

    public function testOptionsMergeDefaultsThenSettingsThenEditorOptions(): void
    {
        $this->container(['editor' => ['locale' => 'de', 'maxUploadSize' => 999, 'theme' => 'dark']]);

        $options = self::options(
            BlockbergInput::widget()->name('c')
                ->editorOptions(['theme' => 'light', 'blocks' => ['core/paragraph']])
                ->render(),
        );

        self::assertSame('de', $options['locale']);
        self::assertSame(999, $options['maxUploadSize']);
        self::assertSame('light', $options['theme']);
        self::assertSame(['core/paragraph'], $options['blocks']);
        self::assertSame('/blockberg/media', $options['uploadUrl']);
    }

    public function testMediaLibraryFromTheParamsReachesInitAndTheWidgetOverridesIt(): void
    {
        $this->container(['editor' => ['mediaLibrary' => '/blockberg-media']]);

        $fromParams = self::options(BlockbergInput::widget()->name('c')->render());
        $fromWidget = self::options(
            BlockbergInput::widget()->name('c')->editorOptions(['mediaLibrary' => '/files'])->render(),
        );

        self::assertSame('/blockberg-media', $fromParams['mediaLibrary']);
        self::assertSame('/files', $fromWidget['mediaLibrary']);
    }

    public function testClosingScriptTagsInOptionsAreEscaped(): void
    {
        $this->container();

        $html = BlockbergInput::widget()->name('c')->editorOptions(['title' => '</script><b>'])->render();

        self::assertSame(1, substr_count($html, '</script>'));
        self::assertStringContainsString('\u003C/script\u003E\u003Cb\u003E', $html);
        self::assertSame('</script><b>', self::options($html)['title']);
    }

    public function testQuotesInTheIdCannotBreakOutOfTheScript(): void
    {
        $this->container();

        $html = BlockbergInput::widget()->name('c')->id('a"b')->render();

        self::assertStringContainsString('getElementById("a\u0022b")', $html);
    }

    public function testConfiguratorsReturnClonesAndLeaveTheOriginalUntouched(): void
    {
        $this->container();
        $base = BlockbergInput::widget();

        $named = $base->name('c');
        $other = $named->id('x')->value('v')->attributes(['class' => 'a'])->editorOptions(['k' => 1]);

        self::assertNotSame($base, $named);
        self::assertNotSame($named, $other);
        self::assertStringNotContainsString('class="a"', $named->render());
        self::assertArrayNotHasKey('k', self::options($named->render()));
        $this->expectException(\LogicException::class);
        $base->render();
    }

    public function testRegistersTheEditorAssets(): void
    {
        $container = $this->container();

        BlockbergInput::widget()->name('c')->render();

        self::assertContains('blockberg.min.js', self::jsFiles($container));
        self::assertContains('blockberg.css', self::cssFiles($container));
    }

    public function testRegistersTheLtrStylesheetForALeftToRightLocale(): void
    {
        $container = $this->container();

        BlockbergInput::widget()->name('c')->editorOptions(['locale' => 'de'])->render();

        self::assertSame(['blockberg.css'], self::cssFiles($container));
        self::assertSame(['blockberg.min.js'], self::jsFiles($container));
    }

    public function testRegistersTheRtlStylesheetAndTheSameScriptForARightToLeftLocale(): void
    {
        $container = $this->container();

        BlockbergInput::widget()->name('c')->editorOptions(['locale' => 'he'])->render();

        self::assertSame(['blockberg-rtl.css'], self::cssFiles($container));
        self::assertSame(['blockberg.min.js'], self::jsFiles($container));
    }

    public function testTheLocaleFromTheEditorParamsDecidesWhenTheWidgetSetsNone(): void
    {
        $container = $this->container(['editor' => ['locale' => 'ar']]);

        BlockbergInput::widget()->name('c')->render();

        self::assertSame(['blockberg-rtl.css'], self::cssFiles($container));
    }

    public function testRtlFalseForcesLeftToRightForARightToLeftLocale(): void
    {
        $container = $this->container(['rtl' => false]);

        BlockbergInput::widget()->name('c')->editorOptions(['locale' => 'he'])->render();

        self::assertSame(['blockberg.css'], self::cssFiles($container));
    }

    public function testRtlTrueForcesRightToLeftForALeftToRightLocale(): void
    {
        $container = $this->container(['rtl' => true]);

        BlockbergInput::widget()->name('c')->editorOptions(['locale' => 'en'])->render();

        self::assertSame(['blockberg-rtl.css'], self::cssFiles($container));
    }

    public function testRtlTrueAppliesWithoutAnyLocale(): void
    {
        $container = $this->container(['rtl' => true]);

        BlockbergInput::widget()->name('c')->render();

        self::assertSame(['blockberg-rtl.css'], self::cssFiles($container));
    }

    public function testRejectsAnRtlParamThatIsNotABooleanOrNull(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('blockberg/yii3.rtl must be true, false or null, got string.');

        $this->container(['rtl' => 'yes']);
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
}
