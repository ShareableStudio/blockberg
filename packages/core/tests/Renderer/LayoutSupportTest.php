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
use Blockberg\Core\Renderer\LayoutSupport;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class LayoutSupportTest extends TestCase
{
    /**
     * @param array<string, mixed> $attributes
     *
     * @return array{classes: list<string>, styles: array<string, string>}
     */
    private static function resolve(string $name, array $attributes = [], ?LayoutSupport $support = null): array
    {
        return ($support ?? new LayoutSupport())->resolve(new Block($name, $attributes));
    }

    /**
     * @param array<string, mixed> $layout
     * @param array<string, mixed> $style
     *
     * @return array{classes: list<string>, styles: array<string, string>}
     */
    private static function resolveGroup(array $layout, array $style = []): array
    {
        $attributes = ['layout' => $layout];
        if ($style !== []) {
            $attributes['style'] = $style;
        }

        return self::resolve('core/group', $attributes);
    }

    /**
     * @return array<string, mixed>
     */
    private static function gap(mixed $gap): array
    {
        return ['spacing' => ['blockGap' => $gap]];
    }

    public function testSupportsTheCoreBlockSet(): void
    {
        $support = new LayoutSupport();

        $names = [
            'core/accordion', 'core/accordion-item', 'core/accordion-panel', 'core/buttons', 'core/column',
            'core/columns', 'core/cover', 'core/details', 'core/gallery', 'core/group', 'core/quote',
        ];
        foreach ($names as $name) {
            self::assertTrue($support->supports($name), $name);
        }
        self::assertSame($names, array_keys(LayoutSupport::CORE_BLOCKS));
    }

    #[DataProvider('unsupportedBlockProvider')]
    public function testBlocksWithoutLayoutSupportGetNothing(string $name): void
    {
        self::assertFalse((new LayoutSupport())->supports($name));
        self::assertSame(['classes' => [], 'styles' => []], self::resolve($name, ['layout' => ['type' => 'flex']]));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function unsupportedBlockProvider(): iterable
    {
        yield 'paragraph' => ['core/paragraph'];
        yield 'unknown core block' => ['core/nope'];
        yield 'non-core namespace' => ['acme/group'];
        yield 'no namespace' => ['group'];
        yield 'empty name' => [''];
    }

    public function testFreeformBlockGetsNothing(): void
    {
        self::assertSame(
            ['classes' => [], 'styles' => []],
            (new LayoutSupport())->resolve(Block::freeform('<div>x</div>')),
        );
    }

    /**
     * @param list<string> $classes
     */
    #[DataProvider('defaultLayoutProvider')]
    public function testCoreBlocksUseTheirDefaultLayout(string $name, array $classes): void
    {
        self::assertSame(['classes' => $classes, 'styles' => []], self::resolve($name));
    }

    /**
     * @return iterable<string, array{string, list<string>}>
     */
    public static function defaultLayoutProvider(): iterable
    {
        yield 'buttons' => ['core/buttons', ['is-layout-flex', 'wp-block-buttons-is-layout-flex']];
        yield 'column' => ['core/column', ['is-layout-flow', 'wp-block-column-is-layout-flow']];
        yield 'columns' => ['core/columns', ['is-layout-flex', 'wp-block-columns-is-layout-flex']];
        yield 'gallery' => ['core/gallery', ['is-layout-flex', 'wp-block-gallery-is-layout-flex']];
        yield 'group' => ['core/group', ['is-layout-flow', 'wp-block-group-is-layout-flow']];
        yield 'quote' => ['core/quote', ['is-layout-flow', 'wp-block-quote-is-layout-flow']];
    }

    /**
     * @param array<string, mixed> $layout
     * @param list<string>         $classes
     */
    #[DataProvider('layoutClassProvider')]
    public function testLayoutAttributeBecomesClasses(array $layout, array $classes): void
    {
        self::assertSame($classes, self::resolveGroup($layout)['classes']);
    }

    /**
     * @return iterable<string, array{array<string, mixed>, list<string>}>
     */
    public static function layoutClassProvider(): iterable
    {
        yield 'default type' => [['type' => 'default'], ['is-layout-flow', 'wp-block-group-is-layout-flow']];
        yield 'constrained' => [['type' => 'constrained'], ['is-layout-constrained', 'wp-block-group-is-layout-constrained']];
        yield 'flex' => [['type' => 'flex'], ['is-layout-flex', 'wp-block-group-is-layout-flex']];
        yield 'grid' => [['type' => 'grid'], ['is-layout-grid', 'wp-block-group-is-layout-grid']];
        yield 'flex horizontal' => [
            ['type' => 'flex', 'orientation' => 'horizontal'],
            ['is-layout-flex', 'wp-block-group-is-layout-flex', 'is-horizontal'],
        ];
        yield 'flex vertical' => [
            ['type' => 'flex', 'orientation' => 'vertical'],
            ['is-layout-flex', 'wp-block-group-is-layout-flex', 'is-vertical'],
        ];
        yield 'justify left' => [
            ['type' => 'flex', 'justifyContent' => 'left'],
            ['is-layout-flex', 'wp-block-group-is-layout-flex', 'is-content-justification-left'],
        ];
        yield 'justify center' => [
            ['type' => 'flex', 'justifyContent' => 'center'],
            ['is-layout-flex', 'wp-block-group-is-layout-flex', 'is-content-justification-center'],
        ];
        yield 'justify right' => [
            ['type' => 'flex', 'justifyContent' => 'right'],
            ['is-layout-flex', 'wp-block-group-is-layout-flex', 'is-content-justification-right'],
        ];
        yield 'justify space-between' => [
            ['type' => 'flex', 'justifyContent' => 'space-between'],
            ['is-layout-flex', 'wp-block-group-is-layout-flex', 'is-content-justification-space-between'],
        ];
        yield 'justify stretch' => [
            ['type' => 'flex', 'justifyContent' => 'stretch'],
            ['is-layout-flex', 'wp-block-group-is-layout-flex', 'is-content-justification-stretch'],
        ];
        yield 'nowrap' => [
            ['type' => 'flex', 'flexWrap' => 'nowrap'],
            ['is-layout-flex', 'wp-block-group-is-layout-flex', 'is-nowrap'],
        ];
        yield 'wrap adds no class' => [
            ['type' => 'flex', 'flexWrap' => 'wrap'],
            ['is-layout-flex', 'wp-block-group-is-layout-flex'],
        ];
        yield 'all together in order' => [
            ['type' => 'flex', 'orientation' => 'vertical', 'justifyContent' => 'center', 'flexWrap' => 'nowrap'],
            [
                'is-layout-flex',
                'wp-block-group-is-layout-flex',
                'is-vertical',
                'is-content-justification-center',
                'is-nowrap',
            ],
        ];
        yield 'empty layout is flow' => [[], ['is-layout-flow', 'wp-block-group-is-layout-flow']];
    }

    /**
     * @param array<string, mixed> $layout
     */
    #[DataProvider('ignoredLayoutValueProvider')]
    public function testValuesOutsideTheAllowListsAreIgnored(array $layout): void
    {
        self::assertSame(
            ['is-layout-flex', 'wp-block-group-is-layout-flex'],
            self::resolveGroup(['type' => 'flex'] + $layout)['classes'],
        );
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function ignoredLayoutValueProvider(): iterable
    {
        yield 'unknown orientation' => [['orientation' => 'diagonal']];
        yield 'orientation injection' => [['orientation' => 'vertical" onload="alert(1)']];
        yield 'uppercase orientation' => [['orientation' => 'Vertical']];
        yield 'orientation array' => [['orientation' => ['vertical']]];
        yield 'unknown justification' => [['justifyContent' => 'middle']];
        yield 'justification injection' => [['justifyContent' => 'x" onload=alert(1)']];
        yield 'justification with space' => [['justifyContent' => 'left right']];
        yield 'justification int' => [['justifyContent' => 1]];
        yield 'flexWrap other value' => [['flexWrap' => 'wrap-reverse']];
        yield 'flexWrap truthy' => [['flexWrap' => true]];
    }

    /**
     * @param array<string, mixed> $layout
     */
    #[DataProvider('unknownTypeProvider')]
    public function testUnknownLayoutTypeGetsNoClassesAndNoStyles(array $layout): void
    {
        self::assertSame(['classes' => [], 'styles' => []], self::resolveGroup($layout));
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function unknownTypeProvider(): iterable
    {
        yield 'unknown name' => [['type' => 'masonry']];
        yield 'injection' => [['type' => 'flex" onload=alert(1)']];
        yield 'uppercase' => [['type' => 'FLEX']];
        yield 'flow is not a type name' => [['type' => 'flow']];
        yield 'int' => [['type' => 1]];
        yield 'array' => [['type' => ['flex']]];
        yield 'empty string' => [['type' => '']];
    }

    #[DataProvider('nonArrayLayoutProvider')]
    public function testNonArrayLayoutAttributeGetsNothing(mixed $layout): void
    {
        self::assertSame(
            ['classes' => [], 'styles' => []],
            self::resolve('core/group', ['layout' => $layout]),
        );
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function nonArrayLayoutProvider(): iterable
    {
        yield 'string' => ['flex'];
        yield 'int' => [1];
        yield 'true' => [true];
        yield 'false' => [false];
    }

    public function testNullLayoutAttributeFallsBackToTheDefaultLayout(): void
    {
        // `??` treats null like a missing attribute.
        self::assertSame(
            ['is-layout-flow', 'wp-block-group-is-layout-flow'],
            self::resolve('core/group', ['layout' => null])['classes'],
        );
    }

    /**
     * @param array<string, mixed> $layout
     */
    #[DataProvider('legacyConstrainedProvider')]
    public function testLegacyLayoutWithoutTypeIsConstrained(array $layout): void
    {
        self::assertSame(
            ['is-layout-constrained', 'wp-block-group-is-layout-constrained'],
            self::resolveGroup($layout)['classes'],
        );
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function legacyConstrainedProvider(): iterable
    {
        yield 'inherit true' => [['inherit' => true]];
        yield 'content size only' => [['contentSize' => '650px']];
        yield 'inherit and content size' => [['inherit' => true, 'contentSize' => '650px']];
    }

    #[DataProvider('notLegacyConstrainedProvider')]
    public function testLayoutWithoutTypeAndWithoutLegacyKeysIsFlow(mixed $inherit): void
    {
        self::assertSame(
            ['is-layout-flow', 'wp-block-group-is-layout-flow'],
            self::resolveGroup(['inherit' => $inherit])['classes'],
        );
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function notLegacyConstrainedProvider(): iterable
    {
        yield 'false' => [false];
        yield 'string true' => ['true'];
        yield 'one' => [1];
    }

    public function testExplicitTypeWinsOverLegacyKeys(): void
    {
        self::assertSame(
            ['is-layout-flex', 'wp-block-group-is-layout-flex'],
            self::resolveGroup(['type' => 'flex', 'inherit' => true, 'contentSize' => '650px'])['classes'],
        );
    }

    public function testBlockLayoutReplacesTheDefaultLayoutWithoutMerging(): void
    {
        // columns default: flex + nowrap. An own layout of just `{"type":"flex"}` must not keep nowrap.
        $own = self::resolve('core/columns', ['layout' => ['type' => 'flex']]);
        self::assertSame(['is-layout-flex', 'wp-block-columns-is-layout-flex'], $own['classes']);

        // An empty own layout turns buttons (default flex) into flow.
        $empty = self::resolve('core/buttons', ['layout' => []]);
        self::assertSame(['is-layout-flow', 'wp-block-buttons-is-layout-flow'], $empty['classes']);
    }

    public function testCustomTableSupportsOnlyItsBlocksWithTheirDefaults(): void
    {
        $support = new LayoutSupport(['acme/row' => ['type' => 'flex']]);

        self::assertTrue($support->supports('acme/row'));
        self::assertFalse($support->supports('core/group'));
        self::assertSame(
            ['is-layout-flex', 'wp-block-acme-row-is-layout-flex'],
            self::resolve('acme/row', [], $support)['classes'],
        );
        self::assertSame(['classes' => [], 'styles' => []], self::resolve('core/group', [], $support));
    }

    public function testEmptyTableDisablesLayoutSupport(): void
    {
        $support = new LayoutSupport([]);

        foreach (array_keys(LayoutSupport::CORE_BLOCKS) as $name) {
            self::assertFalse($support->supports($name), $name);
            self::assertSame(['classes' => [], 'styles' => []], self::resolve($name, [], $support));
        }
    }

    public function testNonCoreNamespaceKeepsItsNamespaceInTheClassName(): void
    {
        $support = new LayoutSupport(['acme/hero-card' => []]);

        self::assertSame(
            ['is-layout-flow', 'wp-block-acme-hero-card-is-layout-flow'],
            self::resolve('acme/hero-card', [], $support)['classes'],
        );
    }

    public function testBlockNameWithoutNamespaceUsesItAsIs(): void
    {
        $support = new LayoutSupport(['hero' => []]);

        self::assertSame(
            ['is-layout-flow', 'wp-block-hero-is-layout-flow'],
            self::resolve('hero', [], $support)['classes'],
        );
    }
}
