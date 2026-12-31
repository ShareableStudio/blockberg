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

/**
 * Behaviour matched to WordPress: modifier classes from the block's own layout only, the gallery gap variable and
 * the three grid forms.
 */
final class LayoutSupportOwnLayoutTest extends TestCase
{
    private const GAP_VARIABLE = '--wp--style--unstable-gallery-gap';

    /**
     * @param array<string, mixed> $attributes
     *
     * @return array{classes: list<string>, styles: array<string, string>}
     */
    private static function resolve(string $name, array $attributes = [], ?LayoutSupport $support = null): array
    {
        return ($support ?? new LayoutSupport())->resolve(new Block($name, $attributes));
    }

    public function testDefaultColumnsGetNoNowrapClass(): void
    {
        self::assertNotContains('is-nowrap', self::resolve('core/columns')['classes']);
    }

    public function testColumnsOwnNowrapGetsTheClass(): void
    {
        self::assertSame(
            ['is-layout-flex', 'wp-block-columns-is-layout-flex', 'is-nowrap'],
            self::resolve('core/columns', ['layout' => ['type' => 'flex', 'flexWrap' => 'nowrap']])['classes'],
        );
    }

    public function testModifiersOfTheTypeDefaultAreNotAppliedToTheBlock(): void
    {
        $support = new LayoutSupport([
            'acme/row' => ['type' => 'flex', 'orientation' => 'vertical', 'justifyContent' => 'center', 'flexWrap' => 'nowrap'],
        ]);

        self::assertSame(
            ['is-layout-flex', 'wp-block-acme-row-is-layout-flex'],
            self::resolve('acme/row', [], $support)['classes'],
        );
    }

    public function testModifiersOfTheOwnLayoutAreApplied(): void
    {
        $support = new LayoutSupport(['acme/row' => ['type' => 'flex']]);

        self::assertSame(
            ['is-layout-flex', 'wp-block-acme-row-is-layout-flex', 'is-vertical', 'is-content-justification-center'],
            self::resolve(
                'acme/row',
                ['layout' => ['type' => 'flex', 'orientation' => 'vertical', 'justifyContent' => 'center']],
                $support,
            )['classes'],
        );
    }

    public function testGalleryWithoutGapHasNoGapVariable(): void
    {
        self::assertArrayNotHasKey(self::GAP_VARIABLE, self::resolve('core/gallery')['styles']);
    }

    public function testGalleryStringGapSetsTheGapVariableAfterTheGap(): void
    {
        $styles = self::resolve('core/gallery', ['style' => ['spacing' => ['blockGap' => '1.5rem']]])['styles'];

        self::assertSame(['gap' => '1.5rem', self::GAP_VARIABLE => '1.5rem'], $styles);
    }

    public function testGalleryObjectGapSetsTheGapVariableFromTheColumnGap(): void
    {
        $styles = self::resolve(
            'core/gallery',
            ['style' => ['spacing' => ['blockGap' => ['top' => '1rem', 'left' => 'var:preset|spacing|40']]]],
        )['styles'];

        self::assertSame(
            [
                'row-gap' => '1rem',
                'column-gap' => 'var(--wp--preset--spacing--40)',
                self::GAP_VARIABLE => 'var(--wp--preset--spacing--40)',
            ],
            $styles,
        );
    }

    public function testGalleryRowGapAloneSetsNoGapVariable(): void
    {
        $styles = self::resolve('core/gallery', ['style' => ['spacing' => ['blockGap' => ['top' => '1rem']]]])['styles'];

        self::assertSame(['row-gap' => '1rem'], $styles);
    }

    public function testGalleryInvalidGapSetsNoGapVariable(): void
    {
        $styles = self::resolve('core/gallery', ['style' => ['spacing' => ['blockGap' => '1px;color:red']]])['styles'];

        self::assertSame([], $styles);
    }

    public function testOtherBlocksGetNoGapVariable(): void
    {
        $styles = self::resolve('core/buttons', ['style' => ['spacing' => ['blockGap' => '1rem']]])['styles'];

        self::assertSame(['gap' => '1rem'], $styles);
    }

    /**
     * @param array<string, mixed> $layout
     * @param array<string, mixed> $style
     * @param array<string, string> $expected
     */
    #[DataProvider('gridProvider')]
    public function testGridForms(array $layout, array $style, array $expected): void
    {
        $attributes = ['layout' => ['type' => 'grid'] + $layout];
        if ($style !== []) {
            $attributes['style'] = $style;
        }

        $styles = self::resolve('core/group', $attributes)['styles'];
        unset($styles['gap'], $styles['row-gap'], $styles['column-gap']);

        self::assertSame($expected, $styles);
    }

    /**
     * @return iterable<string, array{array<string, mixed>, array<string, mixed>, array<string, string>}>
     */
    public static function gridProvider(): iterable
    {
        $auto = static fn (string $track): array => [
            'grid-template-columns' => "repeat(auto-fill, minmax($track, 1fr))",
            'container-type' => 'inline-size',
        ];

        yield 'column count only has no container type' => [
            ['columnCount' => 3],
            [],
            ['grid-template-columns' => 'repeat(3, minmax(0, 1fr))'],
        ];
        yield 'minimum width only' => [
            ['minimumColumnWidth' => '10rem'],
            [],
            $auto('min(10rem, 100%)'),
        ];
        yield 'neither uses the 12rem default' => [[], [], $auto('min(12rem, 100%)')];
        yield 'both with the block gap variable' => [
            ['columnCount' => 4, 'minimumColumnWidth' => '8rem'],
            [],
            $auto('max(min(8rem, 100%), (100% - (var(--wp--style--block-gap, 0.5em) * 3)) / 4)'),
        ];
        yield 'both with an own string gap' => [
            ['columnCount' => 4, 'minimumColumnWidth' => '8rem'],
            ['spacing' => ['blockGap' => '2rem']],
            $auto('max(min(8rem, 100%), (100% - (2rem * 3)) / 4)'),
        ];
        yield 'both with an own column gap' => [
            ['columnCount' => 2, 'minimumColumnWidth' => '8rem'],
            ['spacing' => ['blockGap' => ['top' => '1rem', 'left' => 'var:preset|spacing|40']]],
            $auto('max(min(8rem, 100%), (100% - (var(--wp--preset--spacing--40) * 1)) / 2)'),
        ];
        yield 'both with only a row gap falls back to the variable' => [
            ['columnCount' => 2, 'minimumColumnWidth' => '8rem'],
            ['spacing' => ['blockGap' => ['top' => '1rem']]],
            $auto('max(min(8rem, 100%), (100% - (var(--wp--style--block-gap, 0.5em) * 1)) / 2)'),
        ];
        yield 'invalid count with a minimum width is minimum width only' => [
            ['columnCount' => 0, 'minimumColumnWidth' => '8rem'],
            [],
            $auto('min(8rem, 100%)'),
        ];
    }

    public function testGridGapStaysBeforeTheTemplateColumns(): void
    {
        $styles = self::resolve('core/group', [
            'layout' => ['type' => 'grid', 'columnCount' => 2],
            'style' => ['spacing' => ['blockGap' => '1rem']],
        ])['styles'];

        self::assertSame(['gap' => '1rem', 'grid-template-columns' => 'repeat(2, minmax(0, 1fr))'], $styles);
    }
}
