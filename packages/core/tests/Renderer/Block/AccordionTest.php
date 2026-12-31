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

namespace Blockberg\Core\Tests\Renderer\Block;

use Blockberg\Core\Blockberg;
use Blockberg\Core\Tests\Renderer\SanitizerFakes;
use Dom\HTMLDocument;
use PHPUnit\Framework\TestCase;

final class AccordionTest extends TestCase
{
    private static function item(string $title, string $body, string $attributes = '', bool $heading = true): string
    {
        return '<!-- wp:accordion-item ' . $attributes . ' --><div class="wp-block-accordion-item">'
            . ($heading
                ? '<!-- wp:accordion-heading --><h3 class="wp-block-accordion-heading">'
                    . '<button type="button" class="wp-block-accordion-heading__toggle">'
                    . '<span class="wp-block-accordion-heading__toggle-title">' . $title . '</span>'
                    . '<span class="wp-block-accordion-heading__toggle-icon" aria-hidden="true">+</span>'
                    . '</button></h3><!-- /wp:accordion-heading -->'
                : '')
            . '<!-- wp:accordion-panel --><div class="wp-block-accordion-panel" role="region">' . $body . '</div>'
            . '<!-- /wp:accordion-panel --></div><!-- /wp:accordion-item -->';
    }

    private static function accordion(string $items, string $attributes = ''): string
    {
        return '<!-- wp:accordion ' . $attributes . ' --><div class="wp-block-accordion">' . $items
            . '</div><!-- /wp:accordion -->';
    }

    /**
     * Parses the output as a browser would, to see that its elements are what they should be.
     */
    private static function document(string $html): HTMLDocument
    {
        return HTMLDocument::createFromString('<body>' . $html . '</body>', LIBXML_NOERROR);
    }

    public function testEveryItemBecomesADetailsElementWithASummary(): void
    {
        $html = Blockberg::render(self::accordion(self::item('One', '<p>a</p>') . self::item('Two', '<p>b</p>')));
        $document = self::document($html);

        $details = $document->querySelectorAll('details.wp-block-accordion-item');
        self::assertCount(2, $details);
        self::assertSame(2, substr_count($html, '<details'));
        self::assertSame(2, substr_count($html, '</details>'));
        self::assertSame(2, substr_count($html, '<summary>'));
        self::assertSame(0, substr_count($html, '<div class="wp-block-accordion-item'));
        foreach ($details as $item) {
            self::assertSame('summary', $item->firstElementChild?->localName);
            self::assertSame('div', $item->lastElementChild?->localName);
            self::assertSame(2, $item->childElementCount);
        }
        self::assertCount(1, $document->querySelectorAll('div.wp-block-accordion > details:first-child'));
    }

    public function testTheOutputIsExactlyTheSavedHtmlWithDetailsInPlaceOfTheItem(): void
    {
        $html = Blockberg::render(self::accordion(self::item('One', '<p>a</p>')));

        self::assertSame(
            '<div class="wp-block-accordion is-layout-flow wp-block-accordion-is-layout-flow">'
            . '<details class="wp-block-accordion-item is-layout-flow wp-block-accordion-item-is-layout-flow">'
            . '<summary><h3 class="wp-block-accordion-heading"><span class="wp-block-accordion-heading__toggle">'
            . '<span class="wp-block-accordion-heading__toggle-title">One</span>'
            . '<span class="wp-block-accordion-heading__toggle-icon" aria-hidden="true">+</span></span></h3></summary>'
            . '<div class="wp-block-accordion-panel is-layout-flow wp-block-accordion-panel-is-layout-flow" role="region">'
            . '<p>a</p></div></details></div>',
            $html,
        );
    }

    public function testTheButtonOfTheHeadingBecomesASpanSoTheSummaryTakesTheClick(): void
    {
        $html = Blockberg::render(self::accordion(self::item('One', '<p>a</p>')));

        self::assertStringNotContainsString('button', $html);
        self::assertCount(1, self::document($html)->querySelectorAll('summary > h3 > span.wp-block-accordion-heading__toggle'));
    }

    public function testAButtonWithoutATypeBecomesASpanToo(): void
    {
        $markup = '<!-- wp:accordion-heading --><h3 class="wp-block-accordion-heading"><button class="t">Q</button></h3>'
            . '<!-- /wp:accordion-heading -->';

        self::assertSame(
            '<summary><h3 class="wp-block-accordion-heading"><span class="t">Q</span></h3></summary>',
            Blockberg::render($markup),
        );
    }

    public function testOpenByDefaultOpensTheItem(): void
    {
        $html = Blockberg::render(self::accordion(
            self::item('One', '<p>a</p>', '{"openByDefault":true}') . self::item('Two', '<p>b</p>'),
        ));

        $details = self::document($html)->querySelectorAll('details');
        self::assertTrue($details[0]->hasAttribute('open'));
        self::assertFalse($details[1]->hasAttribute('open'));
        self::assertSame(1, substr_count($html, ' open="open"'));
    }

    public function testOpenByDefaultThatIsNotTrueLeavesTheItemClosed(): void
    {
        foreach (['false', '"true"', '1', 'null'] as $value) {
            $html = Blockberg::render(self::accordion(self::item('One', '<p>a</p>', '{"openByDefault":' . $value . '}')));

            self::assertStringNotContainsString(' open', $html, $value);
        }
    }

    public function testAnItemWithoutAHeadingStaysAsSaved(): void
    {
        $html = Blockberg::render(self::accordion(self::item('', '<p>a</p>', '', false)));

        self::assertStringNotContainsString('<details', $html);
        self::assertStringNotContainsString('<summary', $html);
        self::assertStringContainsString('<div class="wp-block-accordion-item is-layout-flow', $html);
        self::assertStringContainsString('<p>a</p>', $html);
    }

    public function testAnItemWithoutAHeadingKeepsItsOpenAttributeOutOfTheOutput(): void
    {
        $html = Blockberg::render(self::accordion(self::item('', '<p>a</p>', '{"openByDefault":true}', false)));

        self::assertStringNotContainsString(' open', $html);
    }

    public function testAHeadingOutsideAnItemIsStillASummaryAsItIsRendered(): void
    {
        $html = Blockberg::render(
            '<!-- wp:accordion-heading --><h3 class="wp-block-accordion-heading"><button type="button">Q</button></h3>'
            . '<!-- /wp:accordion-heading -->',
        );

        self::assertSame('<summary><h3 class="wp-block-accordion-heading"><span>Q</span></h3></summary>', $html);
    }

    public function testWithoutAutocloseTheItemsHaveNoName(): void
    {
        $html = Blockberg::render(self::accordion(self::item('One', 'a') . self::item('Two', 'b')));

        self::assertStringNotContainsString(' name=', $html);
    }

    public function testAutocloseGivesAllItemsOneName(): void
    {
        $html = Blockberg::render(self::accordion(
            self::item('One', 'a') . self::item('Two', 'b') . self::item('Three', 'c'),
            '{"autoclose":true}',
        ));

        preg_match_all('~<details [^>]*\bname="([^"]+)"~', $html, $names);
        self::assertCount(3, $names[1]);
        self::assertCount(1, array_unique($names[1]));
        self::assertMatchesRegularExpression('~^accordion-[0-9a-f]{12}-[0-9]+$~', $names[1][0]);
    }

    public function testTwoIdenticalAccordionsWithAutocloseHaveDifferentNames(): void
    {
        $accordion = self::accordion(self::item('One', 'a') . self::item('Two', 'b'), '{"autoclose":true}');

        $html = Blockberg::render($accordion . $accordion);

        preg_match_all('~<details [^>]*\bname="([^"]+)"~', $html, $names);
        self::assertCount(4, $names[1]);
        self::assertSame($names[1][0], $names[1][1]);
        self::assertSame($names[1][2], $names[1][3]);
        self::assertNotSame($names[1][0], $names[1][2]);
    }

    public function testIdenticalAccordionsInsideAnAccordionHaveNamesOfTheirOwn(): void
    {
        $inner = self::accordion(self::item('In one', 'x') . self::item('In two', 'y'), '{"autoclose":true}');
        $html = Blockberg::render(self::accordion(
            self::item('Outer one', $inner) . self::item('Outer two', $inner),
            '{"autoclose":true}',
        ));

        $document = self::document($html);
        $names = [];
        foreach ($document->querySelectorAll('details') as $item) {
            $names[] = (string) $item->getAttribute('name');
        }

        self::assertCount(6, $names);
        self::assertCount(3, array_unique($names));
        self::assertNotContains('', $names);
    }

    public function testTheSameRendererKeepsNamesDifferentAcrossCalls(): void
    {
        $blocks = (new \Blockberg\Core\Parser\BlockParser())->parse(
            self::accordion(self::item('One', 'a'), '{"autoclose":true}'),
        );
        $renderer = new \Blockberg\Core\Renderer\Renderer();

        self::assertNotSame($renderer->render($blocks), $renderer->render($blocks));
    }

    public function testAutocloseThatIsNotTrueGivesNoName(): void
    {
        foreach (['false', '"true"', '1'] as $value) {
            $html = Blockberg::render(self::accordion(self::item('One', 'a'), '{"autoclose":' . $value . '}'));

            self::assertStringNotContainsString(' name=', $html, $value);
        }
    }

    public function testAutocloseNamesOnlyTheItemsOfItsOwnLevel(): void
    {
        $inner = self::accordion(self::item('Inner one', 'x') . self::item('Inner two', 'y'));
        $html = Blockberg::render(self::accordion(
            self::item('Outer one', $inner) . self::item('Outer two', 'z'),
            '{"autoclose":true}',
        ));

        $document = self::document($html);
        $outer = $document->querySelectorAll('body > div.wp-block-accordion > details');
        $nested = $document->querySelectorAll('div.wp-block-accordion-panel details');

        self::assertCount(2, $outer);
        self::assertCount(2, $nested);
        self::assertSame($outer[0]->getAttribute('name'), $outer[1]->getAttribute('name'));
        self::assertNotSame('', (string) $outer[0]->getAttribute('name'));
        foreach ($nested as $item) {
            self::assertFalse($item->hasAttribute('name'));
        }
    }

    public function testANestedAccordionWithAutocloseHasItsOwnName(): void
    {
        $inner = self::accordion(self::item('Inner one', 'x') . self::item('Inner two', 'y'), '{"autoclose":true}');
        $html = Blockberg::render(self::accordion(
            self::item('Outer one', $inner) . self::item('Outer two', 'z'),
            '{"autoclose":true}',
        ));

        $document = self::document($html);
        $outer = $document->querySelectorAll('body > div.wp-block-accordion > details');
        $nested = $document->querySelectorAll('div.wp-block-accordion-panel details');

        self::assertSame($outer[0]->getAttribute('name'), $outer[1]->getAttribute('name'));
        self::assertSame($nested[0]->getAttribute('name'), $nested[1]->getAttribute('name'));
        self::assertNotSame($outer[0]->getAttribute('name'), $nested[0]->getAttribute('name'));
        self::assertNotSame('', (string) $nested[0]->getAttribute('name'));
    }

    public function testADetailsBlockOfTheAuthorInsideAnItemGetsNoName(): void
    {
        $details = '<!-- wp:details --><details class="wp-block-details"><summary>S</summary>'
            . '<!-- wp:paragraph --><p>p</p><!-- /wp:paragraph --></details><!-- /wp:details -->';

        $html = Blockberg::render(self::accordion(self::item('One', $details), '{"autoclose":true}'));

        self::assertSame(1, substr_count($html, ' name="'));
        self::assertStringContainsString('<details class="wp-block-details', $html);
        self::assertStringNotContainsString('<details class="wp-block-details" name', $html);
    }

    public function testADetailsBlockOutsideAnAccordionIsLeftAlone(): void
    {
        $html = Blockberg::render(
            '<!-- wp:details {"showContent":true} --><details class="wp-block-details" open><summary>S</summary>'
            . '<!-- wp:paragraph --><p>p</p><!-- /wp:paragraph --></details><!-- /wp:details -->',
        );

        self::assertStringContainsString('<details class="wp-block-details', $html);
        self::assertStringNotContainsString(' name=', $html);
    }

    public function testAutocloseKeepsTheOtherAttributesOfTheItem(): void
    {
        $html = Blockberg::render(self::accordion(self::item('One', 'a', '{"openByDefault":true}'), '{"autoclose":true}'));

        self::assertMatchesRegularExpression(
            '~<details class="wp-block-accordion-item[^"]*" open="open" name="accordion-[0-9a-f]{12}-[0-9]+">~',
            $html,
        );
    }

    public function testAnEmptyAccordionStaysAsSaved(): void
    {
        self::assertSame(
            '<div class="wp-block-accordion is-layout-flow wp-block-accordion-is-layout-flow"></div>',
            Blockberg::render(self::accordion('', '{"autoclose":true}')),
        );
    }

    public function testWithASanitizerThatRemovesTheButtonTheSummaryStillHoldsTheHeading(): void
    {
        $sanitizer = SanitizerFakes::sanitizer(
            static fn (string $html): string => (string) preg_replace('~</?button\b[^>]*>~', '', $html),
        );

        $html = SanitizerFakes::render(
            self::accordion(self::item('One', '<p>a</p>'), '{"autoclose":true}'),
            $sanitizer,
        );

        self::assertStringNotContainsString('button', $html);
        self::assertCount(1, self::document($html)->querySelectorAll('details > summary > h3'));
        self::assertStringContainsString('One', $html);
    }

    public function testWithASanitizerThatKeepsTheButtonItBecomesASpanToo(): void
    {
        $html = SanitizerFakes::render(self::accordion(self::item('One', '<p>a</p>')), SanitizerFakes::recorder());

        self::assertStringNotContainsString('button', $html);
        self::assertStringContainsString('<details', $html);
    }

    public function testWithASanitizerThatEmptiesTheHeadingTheItemStillOpensFromItsSummary(): void
    {
        $sanitizer = SanitizerFakes::sanitizer(static function (string $html): string {
            return (string) preg_replace('~<h3\b.*?</h3>~s', '', $html);
        });

        $html = SanitizerFakes::render(self::accordion(self::item('One', '<p>a</p>')), $sanitizer);

        self::assertCount(1, self::document($html)->querySelectorAll('details > summary:empty + div > p'));
        self::assertSame(1, substr_count($html, '</details>'));
    }

    public function testWithASanitizerTheScriptInAPanelIsStillRemoved(): void
    {
        $html = SanitizerFakes::render(
            self::accordion(self::item('One', '<p>a</p><script>alert(1)</script>')),
            SanitizerFakes::scriptStripper(),
        );

        self::assertStringNotContainsString('script', $html);
        self::assertStringContainsString('<details', $html);
    }

    public function testTheAccordionAsTheEditorSavesIt(): void
    {
        $item = static fn (string $attributes, string $class): string => '<!-- wp:accordion-item ' . $attributes . '-->'
            . "\n" . '<div class="wp-block-accordion-item' . $class . '"><!-- wp:accordion-heading -->' . "\n"
            . '<h3 class="wp-block-accordion-heading has-icon has-icon-right"><button type="button" '
            . 'class="wp-block-accordion-heading__toggle"><span class="wp-block-accordion-heading__toggle-title">Q?</span>'
            . '<span class="wp-block-accordion-heading__toggle-icon" aria-hidden="true">+</span></button></h3>' . "\n"
            . '<!-- /wp:accordion-heading -->' . "\n\n" . '<!-- wp:accordion-panel -->' . "\n"
            . '<div role="region" class="wp-block-accordion-panel"><!-- wp:paragraph -->' . "\n" . '<p>A.</p>' . "\n"
            . '<!-- /wp:paragraph --></div>' . "\n" . '<!-- /wp:accordion-panel --></div>' . "\n"
            . '<!-- /wp:accordion-item -->';
        $markup = '<!-- wp:accordion {"autoclose":true} -->' . "\n" . '<div role="group" class="wp-block-accordion">'
            . $item('{"openByDefault":true} ', ' is-open') . "\n\n" . $item('', '') . '</div>' . "\n"
            . '<!-- /wp:accordion -->';

        $html = Blockberg::render($markup);
        $details = self::document($html)->querySelectorAll('details');

        self::assertCount(2, $details);
        self::assertTrue($details[0]->hasAttribute('open'));
        self::assertFalse($details[1]->hasAttribute('open'));
        self::assertSame($details[0]->getAttribute('name'), $details[1]->getAttribute('name'));
        self::assertNotSame('', (string) $details[0]->getAttribute('name'));
        self::assertStringNotContainsString('button', $html);
        self::assertStringNotContainsString('wp:', $html);
    }
}
