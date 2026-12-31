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

final class LayoutSupportStylesTest extends TestCase
{
    private const DEFAULT_GRID = [
        'grid-template-columns' => 'repeat(auto-fill, minmax(min(12rem, 100%), 1fr))',
        'container-type' => 'inline-size',
    ];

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

    #[DataProvider('flexGapProvider')]
    public function testFlexAndGridBlockGapBecomeGapDeclarations(string $type, mixed $gap, array $expected): void
    {
        $styles = self::resolveGroup(['type' => $type, 'columnCount' => 2], self::gap($gap))['styles'];
        unset($styles['grid-template-columns']);

        self::assertSame($expected, $styles);
    }

    /**
     * @return iterable<string, array{string, mixed, array<string, string>}>
     */
    public static function flexGapProvider(): iterable
    {
        foreach (['flex', 'grid'] as $type) {
            yield $type . ' px string' => [$type, '24px', ['gap' => '24px']];
            yield $type . ' rem string' => [$type, '1.5rem', ['gap' => '1.5rem']];
            yield $type . ' zero' => [$type, '0', ['gap' => '0']];
            yield $type . ' preset' => [$type, 'var:preset|spacing|40', ['gap' => 'var(--wp--preset--spacing--40)']];
            yield $type . ' top and left' => [
                $type,
                ['top' => '10px', 'left' => '2rem'],
                ['row-gap' => '10px', 'column-gap' => '2rem'],
            ];
            yield $type . ' top only' => [$type, ['top' => '10px'], ['row-gap' => '10px']];
            yield $type . ' left only' => [$type, ['left' => '2rem'], ['column-gap' => '2rem']];
            yield $type . ' presets in object' => [
                $type,
                ['top' => 'var:preset|spacing|20', 'left' => 'var:preset|spacing|30'],
                [
                    'row-gap' => 'var(--wp--preset--spacing--20)',
                    'column-gap' => 'var(--wp--preset--spacing--30)',
                ],
            ];
            yield $type . ' invalid top keeps valid left' => [
                $type,
                ['top' => '1px;color:red', 'left' => '5px'],
                ['column-gap' => '5px'],
            ];
            yield $type . ' empty object' => [$type, [], []];
        }
    }

    #[DataProvider('flowGapProvider')]
    public function testFlowAndConstrainedBlockGapBecomeTheBlockGapVariable(string $type, mixed $gap, array $expected): void
    {
        self::assertSame($expected, self::resolveGroup(['type' => $type], self::gap($gap))['styles']);
    }

    /**
     * @return iterable<string, array{string, mixed, array<string, string>}>
     */
    public static function flowGapProvider(): iterable
    {
        foreach (['default', 'constrained'] as $type) {
            yield $type . ' string' => [$type, '2rem', ['--blockberg-block-gap' => '2rem']];
            yield $type . ' preset' => [
                $type,
                'var:preset|spacing|50',
                ['--blockberg-block-gap' => 'var(--wp--preset--spacing--50)'],
            ];
            yield $type . ' object uses top' => [
                $type,
                ['top' => '8px', 'left' => '99px'],
                ['--blockberg-block-gap' => '8px'],
            ];
            yield $type . ' object without top' => [$type, ['left' => '99px'], []];
            yield $type . ' invalid' => [$type, 'red', []];
        }
    }

    public function testNoBlockGapMeansNoGapStyle(): void
    {
        self::assertSame([], self::resolve('core/group')['styles']);
        self::assertSame([], self::resolve('core/buttons')['styles']);
    }

    public function testBlockGapOfAnyNonStringNonArrayTypeIsIgnored(): void
    {
        foreach ([12, 1.5, true, null] as $gap) {
            self::assertSame([], self::resolve('core/buttons', ['style' => self::gap($gap)])['styles']);
            self::assertSame([], self::resolve('core/group', ['style' => self::gap($gap)])['styles']);
        }
    }

    public function testNonArrayStyleAttributeIsIgnoredWithoutError(): void
    {
        // The attribute lookup goes through `$attributes['style']['spacing']['blockGap']`; scalars must not break it.
        foreach (['style' => 'color:red', 'x' => 1] as $key => $value) {
            self::assertSame(['classes' => ['is-layout-flow', 'wp-block-group-is-layout-flow'], 'styles' => []], self::resolve('core/group', [$key => $value]));
        }
        self::assertSame([], self::resolve('core/group', ['style' => ['spacing' => 'x']])['styles']);
        self::assertSame([], self::resolve('core/group', ['style' => ['spacing' => ['blockGap' => ['top' => ['x']]]]])['styles']);
    }

    public function testBlockGapIsReadFromTheBlockEvenWithTheDefaultLayout(): void
    {
        self::assertSame(
            ['gap' => '12px'],
            self::resolve('core/buttons', ['style' => self::gap('12px')])['styles'],
        );
    }

    public function testConstrainedSizesBecomeCustomProperties(): void
    {
        self::assertSame(
            ['--blockberg-content-size' => '650px', '--blockberg-wide-size' => '80rem'],
            self::resolveGroup(['type' => 'constrained', 'contentSize' => '650px', 'wideSize' => '80rem'])['styles'],
        );
    }

    public function testConstrainedSizesCanBeSetOneAtATime(): void
    {
        self::assertSame(
            ['--blockberg-content-size' => '40em'],
            self::resolveGroup(['type' => 'constrained', 'contentSize' => '40em'])['styles'],
        );
        self::assertSame(
            ['--blockberg-wide-size' => '90%'],
            self::resolveGroup(['type' => 'constrained', 'wideSize' => '90%'])['styles'],
        );
    }

    public function testLegacyInheritLayoutReadsContentSize(): void
    {
        self::assertSame(
            ['--blockberg-content-size' => '700px'],
            self::resolveGroup(['inherit' => true, 'contentSize' => '700px'])['styles'],
        );
    }

    public function testSizesAreIgnoredOutsideConstrainedLayouts(): void
    {
        self::assertSame([], self::resolveGroup(['type' => 'flex', 'contentSize' => '650px', 'wideSize' => '80rem'])['styles']);
        self::assertSame([], self::resolveGroup(['type' => 'default', 'contentSize' => '650px'])['styles']);
    }

    public function testSizesDoNotAcceptSpacingPresets(): void
    {
        self::assertSame(
            [],
            self::resolveGroup(['type' => 'constrained', 'contentSize' => 'var:preset|spacing|40'])['styles'],
        );
    }

    public function testGridWithColumnCountUsesFixedColumns(): void
    {
        self::assertSame(
            ['grid-template-columns' => 'repeat(3, minmax(0, 1fr))'],
            self::resolveGroup(['type' => 'grid', 'columnCount' => 3])['styles'],
        );
    }

    #[DataProvider('validColumnCountProvider')]
    public function testGridColumnCountBoundaries(int $count): void
    {
        self::assertSame(
            ['grid-template-columns' => "repeat($count, minmax(0, 1fr))"],
            self::resolveGroup(['type' => 'grid', 'columnCount' => $count])['styles'],
        );
    }

    /**
     * @return iterable<string, array{int}>
     */
    public static function validColumnCountProvider(): iterable
    {
        yield 'lowest' => [1];
        yield 'middle' => [8];
        yield 'highest' => [16];
    }

    #[DataProvider('invalidColumnCountProvider')]
    public function testInvalidColumnCountFallsBackToMinimumWidthGrid(mixed $count): void
    {
        self::assertSame(
            self::DEFAULT_GRID,
            self::resolveGroup(['type' => 'grid', 'columnCount' => $count])['styles'],
        );
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function invalidColumnCountProvider(): iterable
    {
        yield 'zero' => [0];
        yield 'negative' => [-3];
        yield 'one above the limit' => [17];
        yield 'huge' => [1000000];
        yield 'numeric string' => ['3'];
        yield 'float' => [3.0];
        yield 'injection string' => ['3, red); color:red'];
        yield 'null' => [null];
        yield 'array' => [[3]];
    }

    public function testGridWithoutColumnCountUsesTheMinimumColumnWidth(): void
    {
        self::assertSame(
            [
                'grid-template-columns' => 'repeat(auto-fill, minmax(min(20rem, 100%), 1fr))',
                'container-type' => 'inline-size',
            ],
            self::resolveGroup(['type' => 'grid', 'minimumColumnWidth' => '20rem'])['styles'],
        );
    }

    public function testInvalidMinimumColumnWidthFallsBackToTheDefault(): void
    {
        self::assertSame(
            self::DEFAULT_GRID,
            self::resolveGroup(['type' => 'grid', 'minimumColumnWidth' => '10rem);color:red'])['styles'],
        );
    }

    public function testColumnCountWithMinimumColumnWidthCapsTheNumberOfAutoFillColumns(): void
    {
        self::assertSame(
            [
                'grid-template-columns' => 'repeat(auto-fill, minmax(max(min(20rem, 100%),'
                    . ' (100% - (var(--wp--style--block-gap, 0.5em) * 3)) / 4), 1fr))',
                'container-type' => 'inline-size',
            ],
            self::resolveGroup(['type' => 'grid', 'columnCount' => 4, 'minimumColumnWidth' => '20rem'])['styles'],
        );
    }

    public function testGridCombinesColumnsAndGap(): void
    {
        self::assertSame(
            ['gap' => '1rem', 'grid-template-columns' => 'repeat(2, minmax(0, 1fr))'],
            self::resolveGroup(['type' => 'grid', 'columnCount' => 2], self::gap('1rem'))['styles'],
        );
    }

    #[DataProvider('validLengthProvider')]
    public function testAcceptsOnlyWellFormedLengths(string $length): void
    {
        self::assertSame(
            ['gap' => $length],
            self::resolveGroup(['type' => 'flex'], self::gap($length))['styles'],
        );
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function validLengthProvider(): iterable
    {
        yield 'zero' => ['0'];
        yield 'integer px' => ['10px'];
        yield 'decimal rem' => ['1.5rem'];
        yield 'four decimals' => ['0.1234em'];
        yield 'percent' => ['50%'];
        yield 'vh' => ['100vh'];
        yield 'vw' => ['100vw'];
        yield 'vmin' => ['10vmin'];
        yield 'vmax' => ['10vmax'];
        yield 'ch' => ['60ch'];
        yield 'ex' => ['2ex'];
        yield 'five digits' => ['99999px'];
        yield 'zero with unit' => ['0px'];
    }

    #[DataProvider('invalidLengthProvider')]
    public function testIgnoresMaliciousOrMalformedLengths(string $length): void
    {
        self::assertSame([], self::resolveGroup(['type' => 'flex'], self::gap($length))['styles']);
        self::assertSame([], self::resolveGroup(['type' => 'default'], self::gap($length))['styles']);
        self::assertSame(
            ['is-layout-flex', 'wp-block-group-is-layout-flex'],
            self::resolveGroup(['type' => 'flex'], self::gap($length))['classes'],
        );
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidLengthProvider(): iterable
    {
        yield 'attribute breakout' => ['x" onload=alert(1)'];
        yield 'extra declaration' => ['1px;color:red'];
        yield 'trailing semicolon' => ['1px;'];
        yield 'expression()' => ['expression(alert(1))'];
        yield 'url()' => ['url(https://evil.example/x.png)'];
        yield 'calc()' => ['calc(1px + 2px)'];
        yield 'var() directly' => ['var(--x)'];
        yield 'negative' => ['-10px'];
        yield 'plus sign' => ['+10px'];
        yield 'uppercase unit' => ['10PX'];
        yield 'mixed case unit' => ['10Rem'];
        yield 'unknown unit' => ['10pt'];
        yield 'no unit' => ['10'];
        yield 'unit only' => ['px'];
        yield 'leading dot' => ['.5em'];
        yield 'too many decimals' => ['1.12345px'];
        yield 'too many digits' => ['100000px'];
        yield 'two values' => ['1px 2px'];
        yield 'surrounding space' => [' 1px '];
        yield 'trailing newline' => ["1px\n"];
        yield 'zero with garbage' => ['0 !important'];
        yield 'double zero' => ['00'];
        yield 'empty' => [''];
        yield 'keyword' => ['inherit'];
        yield 'html' => ['<script>alert(1)</script>'];
        yield 'css comment' => ['1px/**/'];
    }

    #[DataProvider('invalidPresetProvider')]
    public function testIgnoresMalformedSpacingPresets(string $value): void
    {
        self::assertSame([], self::resolveGroup(['type' => 'flex'], self::gap($value))['styles']);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidPresetProvider(): iterable
    {
        yield 'other preset kind' => ['var:preset|color|40'];
        yield 'uppercase slug' => ['var:preset|spacing|Large'];
        yield 'slug with paren' => ['var:preset|spacing|40);color:red'];
        yield 'slug with semicolon' => ['var:preset|spacing|40;x'];
        yield 'empty slug' => ['var:preset|spacing|'];
        yield 'slug too long' => ['var:preset|spacing|' . str_repeat('a', 41)];
        yield 'trailing newline' => ["var:preset|spacing|40\n"];
        yield 'prefix garbage' => ['x var:preset|spacing|40'];
    }

    public function testAcceptsPresetSlugsWithLettersDigitsAndDashes(): void
    {
        self::assertSame(
            ['gap' => 'var(--wp--preset--spacing--x-large)'],
            self::resolveGroup(['type' => 'flex'], self::gap('var:preset|spacing|x-large'))['styles'],
        );
        self::assertSame(
            ['gap' => 'var(--wp--preset--spacing--' . str_repeat('a', 40) . ')'],
            self::resolveGroup(['type' => 'flex'], self::gap('var:preset|spacing|' . str_repeat('a', 40)))['styles'],
        );
    }
}
