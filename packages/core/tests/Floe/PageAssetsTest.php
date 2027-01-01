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

namespace Blockberg\Core\Tests\Floe;

use Blockberg\Core\Blockberg;
use Blockberg\Core\Floe\FloeInterface;
use Blockberg\Core\Floe\PageAsset;
use Blockberg\Core\Floe\PageAssets;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PageAssetsTest extends TestCase
{
    private static function icon(): FloeInterface
    {
        return FloeFakes::assets(new PageAsset('acme/icon', '/icon.css', '/icon.js'));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function contentWithAnIcon(): iterable
    {
        yield 'void block' => ['<!-- wp:acme/icon {"name":"star"} /-->'];
        yield 'block with HTML' => ['<!-- wp:acme/icon --><i class="wp-block-acme-icon"></i><!-- /wp:acme/icon -->'];
        yield 'used twice' => ["<!-- wp:acme/icon /-->\n\n<!-- wp:acme/icon /-->"];
        yield 'between other content' => ['<p>Before</p><!-- wp:acme/icon /--><p>After</p>'];
        yield 'nested' => [
            '<!-- wp:columns --><div class="wp-block-columns"><!-- wp:column --><div class="wp-block-column">'
            . '<!-- wp:paragraph --><p>Text</p><!-- /wp:paragraph --><!-- wp:acme/icon /-->'
            . '</div><!-- /wp:column --></div><!-- /wp:columns -->',
        ];
    }

    #[DataProvider('contentWithAnIcon')]
    public function testContentWithTheBlockNeedsItsFilesOnce(string $content): void
    {
        $assets = new PageAssets([self::icon()]);

        self::assertSame(['/icon.css'], $assets->stylesheets($content));
        self::assertSame(['/icon.js'], $assets->scripts($content));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function contentWithoutAnIcon(): iterable
    {
        yield 'empty' => [''];
        yield 'whitespace' => [" \n"];
        yield 'another block' => ['<!-- wp:paragraph --><p>acme/icon</p><!-- /wp:paragraph -->'];
        yield 'HTML that looks like it' => ['<i class="wp-block-acme-icon">acme/icon</i>'];
        yield 'a longer name' => ['<!-- wp:acme/icon-list /-->'];
    }

    #[DataProvider('contentWithoutAnIcon')]
    public function testContentWithoutTheBlockNeedsNothing(string $content): void
    {
        $assets = new PageAssets([self::icon()]);

        self::assertSame([], $assets->stylesheets($content));
        self::assertSame([], $assets->scripts($content));
    }

    public function testParsedBlocksGiveTheSameAsTheirContent(): void
    {
        $blocks = Blockberg::parse('<!-- wp:group --><div><!-- wp:acme/icon /--></div><!-- /wp:group -->');

        self::assertSame(['/icon.css'], (new PageAssets([self::icon()]))->stylesheets($blocks));
        self::assertSame([], (new PageAssets([self::icon()]))->stylesheets([]));
    }

    public function testACoreBlockIsFoundByItsFullName(): void
    {
        $assets = new PageAssets([FloeFakes::assets(new PageAsset('core/list', '/list.css'))]);

        self::assertSame(
            ['/list.css'],
            $assets->stylesheets('<!-- wp:list --><ul class="wp-block-list"></ul><!-- /wp:list -->'),
        );
    }

    public function testAFileOfTwoBlocksIsReturnedOnce(): void
    {
        $assets = new PageAssets([
            FloeFakes::assets(new PageAsset('acme/one', '/shared.css'), new PageAsset('acme/two', '/shared.css')),
        ]);

        self::assertSame(['/shared.css'], $assets->stylesheets('<!-- wp:acme/one /--><!-- wp:acme/two /-->'));
    }

    public function testTheOrderIsThatOfTheFloes(): void
    {
        $assets = new PageAssets([
            FloeFakes::assets(new PageAsset('acme/one', '/one.css')),
            FloeFakes::assets(new PageAsset('acme/two', '/two.css')),
        ]);

        self::assertSame(['/one.css', '/two.css'], $assets->stylesheets('<!-- wp:acme/two /--><!-- wp:acme/one /-->'));
    }

    public function testABlockCanHaveOnlyAStylesheetOrOnlyAScript(): void
    {
        $assets = new PageAssets([
            FloeFakes::assets(new PageAsset('acme/css', stylesheet: '/a.css'), new PageAsset('acme/js', script: '/b.js')),
        ]);
        $content = '<!-- wp:acme/css /--><!-- wp:acme/js /-->';

        self::assertSame(['/a.css'], $assets->stylesheets($content));
        self::assertSame(['/b.js'], $assets->scripts($content));
    }

    public function testFloesWithoutPageAssetsAreSkipped(): void
    {
        $assets = new PageAssets([FloeFakes::bare(), FloeFakes::script('/floes/note.js'), FloeFakes::assets(), self::icon()]);

        self::assertSame(['/icon.js'], $assets->scripts('<!-- wp:acme/icon /-->'));
    }

    public function testWithoutFloesNothingIsNeeded(): void
    {
        self::assertSame([], (new PageAssets([]))->stylesheets('<!-- wp:acme/icon /-->'));
    }

    public function testTheFloesCanComeFromAGenerator(): void
    {
        $assets = new PageAssets((static function (): iterable {
            yield self::icon();
        })());

        self::assertSame(['/icon.css'], $assets->stylesheets('<!-- wp:acme/icon /-->'));
        self::assertSame(['/icon.js'], $assets->scripts('<!-- wp:acme/icon /-->'));
    }
}
