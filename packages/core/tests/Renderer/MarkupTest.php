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
use Blockberg\Core\Renderer\Markup;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MarkupTest extends TestCase
{
    private const HEADING = '<!-- wp:accordion-heading --><h3 class="wp-block-accordion-heading"><button>Q</button></h3><!-- /wp:accordion-heading -->';

    #[DataProvider('html')]
    public function testKnowsOneElement(bool $expected, string $html): void
    {
        self::assertSame($expected, Markup::isOneElement($html, 'div'));
    }

    /**
     * @return iterable<string, array{bool, string}>
     */
    public static function html(): iterable
    {
        yield 'one' => [true, " <div class=\"a\"><p>x</p></div>\n"];
        yield 'one in another' => [true, '<div><div>x</div><div>y</div></div>'];
        yield 'closing tag in an attribute' => [true, '<div title="</div>">x</div>'];
        yield 'closing tag in a comment' => [true, '<div><!-- </div> -->x</div>'];
        yield 'closing tag in a script' => [true, '<div><script>"</div>"</script></div>'];
        yield 'two' => [false, '<div>x</div><div>y</div>'];
        yield 'text before' => [false, 'x<div>y</div>'];
        yield 'text after' => [false, '<div>y</div>x'];
        yield 'not closed' => [false, '<div><div>x</div>'];
        yield 'closed too often' => [false, '<div>x</div></div>'];
        yield 'another element' => [false, '<divider>x</divider>'];
        yield 'nothing' => [false, ''];
    }

    public function testAnAccordionItemOfTwoElementsStaysAsSaved(): void
    {
        $html = Blockberg::render('<!-- wp:accordion-item --><div>' . self::HEADING . '</div><div>B</div><!-- /wp:accordion-item -->');

        self::assertStringNotContainsString('<details', $html);
        self::assertSame(substr_count($html, '<div'), substr_count($html, '</div>'));
    }

    public function testItemsCloseEachOtherWhateverIsInTheirAttributes(): void
    {
        $html = Blockberg::render('<!-- wp:accordion {"autoclose":true} --><div class="wp-block-accordion">'
            . self::item('title="a > b"') . self::item('title="<details class=wp-block-accordion-item>"')
            . '</div><!-- /wp:accordion -->');

        self::assertSame(2, substr_count($html, ' name="accordion-'));
        self::assertStringContainsString('title="<details class=wp-block-accordion-item>"', $html);
    }

    public function testAHeadingInsideAHeadingIsNotListed(): void
    {
        $html = Blockberg::render('<!-- wp:blockberg/table-of-contents /--><!-- wp:heading --><h2>Outer'
            . '<!-- wp:heading --><h2>Inner</h2><!-- /wp:heading --></h2><!-- /wp:heading -->');

        self::assertSame(1, substr_count($html, '<li>'));
        self::assertSame(1, substr_count($html, '<h2>Inner</h2>'));
    }

    private static function item(string $attributes): string
    {
        return '<!-- wp:accordion-item --><div ' . $attributes . ' class="wp-block-accordion-item">' . self::HEADING
            . '</div><!-- /wp:accordion-item -->';
    }
}
