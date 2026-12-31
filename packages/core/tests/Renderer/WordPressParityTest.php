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
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Compares the layout classes Blockberg::render() adds with the output of real WordPress for the same snippets.
 *
 * Fixtures: tests/Fixtures/wordpress-parity (see the `_about` key of wordpress.json for how it was captured).
 */
final class WordPressParityTest extends TestCase
{
    /**
     * WordPress classes we deliberately do not produce, removed from WordPress's side before comparing.
     * Rationale for each: docs/frontend-css.md section 2.2.
     *
     * - wp-container-*: WordPress's hook for generated CSS; Blockberg writes inline styles instead
     * - has-global-padding: needs a theme setting Blockberg does not have
     * - wp-block-gallery-<n>: the gallery's per-instance class, unsupported
     */
    private const DOCUMENTED_EXCEPTIONS = [
        '/^wp-container-/',
        '/^has-global-padding$/',
        '/^wp-block-gallery-\d+$/',
    ];

    /**
     * @var array<string, string>|null
     */
    private static ?array $snippets = null;

    /**
     * @var array<string, array{html: string, css: string}>|null
     */
    private static ?array $wordpress = null;

    /**
     * @return array<string, string>
     */
    private static function snippets(): array
    {
        return self::$snippets ??= require __DIR__ . '/../Fixtures/wordpress-parity/snippets.php';
    }

    /**
     * @return array<string, array{html: string, css: string}>
     */
    private static function wordpress(): array
    {
        if (self::$wordpress === null) {
            $json = file_get_contents(__DIR__ . '/../Fixtures/wordpress-parity/wordpress.json');
            self::assertIsString($json);
            $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
            self::assertIsArray($data);
            self::$wordpress = $data['snippets'];
        }

        return self::$wordpress;
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function snippetProvider(): iterable
    {
        foreach (array_keys(self::snippets()) as $name) {
            yield $name => [$name];
        }
    }

    /**
     * Class lists, in document order, of every opening tag carrying an `is-layout-*` class.
     *
     * @return list<list<string>>
     */
    private static function layoutTags(string $html, bool $dropExceptions): array
    {
        preg_match_all('/<[a-z][a-z0-9]*\s[^>]*?\bclass="([^"]*)"[^>]*>/i', $html, $matches);

        $tags = [];
        foreach ($matches[1] as $classAttribute) {
            $classes = array_values(array_filter(explode(' ', $classAttribute), static fn (string $c): bool => $c !== ''));
            if (!self::hasLayoutClass($classes)) {
                continue;
            }

            if ($dropExceptions) {
                $classes = array_values(array_filter($classes, static fn (string $c): bool => !self::isException($c)));
            }
            sort($classes);
            $tags[] = array_values(array_unique($classes));
        }

        return $tags;
    }

    /**
     * @param list<string> $classes
     */
    private static function hasLayoutClass(array $classes): bool
    {
        foreach ($classes as $class) {
            if (str_starts_with($class, 'is-layout-')) {
                return true;
            }
        }

        return false;
    }

    private static function isException(string $class): bool
    {
        foreach (self::DOCUMENTED_EXCEPTIONS as $pattern) {
            if (preg_match($pattern, $class) === 1) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<string, string> the inline style of our first layout-carrying tag, as property => value
     */
    private static function ourStyles(string $name): array
    {
        $html = Blockberg::render(self::snippets()[$name]);
        preg_match('/<[a-z][a-z0-9]*\s[^>]*?class="[^"]*is-layout-[^"]*"[^>]*?\sstyle="([^"]*)"/i', $html, $match);

        $styles = [];
        foreach (explode(';', $match[1] ?? '') as $declaration) {
            if (str_contains($declaration, ':')) {
                [$property, $value] = explode(':', $declaration, 2);
                $styles[$property] = $value;
            }
        }

        return $styles;
    }

    private static function wordpressCssValue(string $name, string $property): string
    {
        $found = preg_match('/(?:^|[{;])' . preg_quote($property, '/') . ':([^;}]+);/', self::wordpress()[$name]['css'], $match);
        self::assertSame(1, $found, "WordPress css of $name has no $property");

        return $match[1];
    }

    #[DataProvider('snippetProvider')]
    public function testLayoutClassesMatchWordPress(string $name): void
    {
        $ours = self::layoutTags(Blockberg::render(self::snippets()[$name]), false);
        $theirs = self::layoutTags(self::wordpress()[$name]['html'], true);

        self::assertNotSame([], $theirs, "$name: the fixture has no layout tag");
        self::assertSame($theirs, $ours);
    }

    public function testEverySnippetHasAWordPressCapture(): void
    {
        self::assertSame(array_keys(self::snippets()), array_keys(self::wordpress()));
    }

    #[DataProvider('gridSnippetProvider')]
    public function testGridColumnsMatchWordPressCss(string $name): void
    {
        self::assertSame(
            self::wordpressCssValue($name, 'grid-template-columns'),
            self::ourStyles($name)['grid-template-columns'] ?? null,
        );
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function gridSnippetProvider(): iterable
    {
        yield 'column count' => ['group-grid-count'];
        yield 'minimum width' => ['group-grid-min'];
        yield 'default' => ['group-grid-default'];
    }

    public function testColumnsGapMatchesWordPress(): void
    {
        $styles = self::ourStyles('columns-gap');

        self::assertSame(
            self::wordpressCssValue('columns-gap', 'gap'),
            ($styles['row-gap'] ?? '') . ' ' . ($styles['column-gap'] ?? ''),
        );
    }

    public function testFlexGapPresetMatchesWordPress(): void
    {
        self::assertSame(
            self::wordpressCssValue('group-row-gap', 'gap'),
            self::ourStyles('group-row-gap')['gap'] ?? null,
        );
    }

    public function testGalleryGapVariableMatchesWordPress(): void
    {
        self::assertSame(
            self::wordpressCssValue('gallery-gap', '--wp--style--unstable-gallery-gap'),
            self::ourStyles('gallery-gap')['--wp--style--unstable-gallery-gap'] ?? null,
        );
    }
}
