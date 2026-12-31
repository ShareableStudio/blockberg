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
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The ids that headings get when the content has a table of contents.
 */
final class HeadingIdsTest extends TestCase
{
    private const TOC = '<!-- wp:blockberg/table-of-contents /-->';

    private static function heading(string $html, string $id = '', int $level = 2): string
    {
        $attribute = $id === '' ? '' : ' id="' . $id . '"';

        return '<!-- wp:heading {"level":' . $level . '} -->'
            . '<h' . $level . ' class="wp-block-heading"' . $attribute . '>' . $html . '</h' . $level . '>'
            . '<!-- /wp:heading -->';
    }

    /**
     * @param list<string> $headings the markup of each heading
     *
     * @return list<string> the id of each heading in the output, in order, "" where there is none
     */
    private static function idsOf(array $headings, bool $withToc = true): array
    {
        $html = Blockberg::render(($withToc ? self::TOC : '') . implode('', $headings));
        preg_match_all('~<h[1-6]\b([^>]*)>~', $html, $tags);

        return array_map(
            static fn (string $attributes): string => preg_match('~ id="([^"]*)"~', $attributes, $id) === 1 ? $id[1] : '',
            $tags[1],
        );
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function slugProvider(): iterable
    {
        yield 'plain' => ['Getting started', 'h-getting-started'];
        yield 'upper case' => ['GETTING Started', 'h-getting-started'];
        yield 'punctuation between words' => ['Hello,   world!', 'h-hello-world'];
        yield 'punctuation around' => ['(Why?)', 'h-why'];
        yield 'digits' => ['Step 1: begin', 'h-step-1-begin'];
        yield 'vietnamese' => ['Bắt đầu nhanh', 'h-bắt-đầu-nhanh'];
        yield 'vietnamese with a title' => ['Giới thiệu về Blockberg', 'h-giới-thiệu-về-blockberg'];
        yield 'decomposed accents' => ["Ba\u{0306}t \u{0111}a\u{0302}\u{0300}u", "h-ba\u{0306}t-\u{0111}a\u{0302}\u{0300}u"];
        yield 'japanese' => ['はじめに', 'h-はじめに'];
        yield 'markup is not part of it' => ['A <strong>bold</strong> <em>claim</em>', 'h-a-bold-claim'];
        yield 'a line break is a space' => ['one<br>two<br />three', 'h-one-two-three'];
        yield 'an entity is decoded' => ['Q&amp;A', 'h-q-a'];
        yield 'a footnote mark is left out' => ['Facts<sup data-fn="x" class="fn"><a href="#x">1</a></sup>', 'h-facts'];
        yield 'only punctuation' => ['!!!', 'h-section'];
        yield 'only symbols and an emoji' => ['--- ✨ ---', 'h-section'];
        yield 'quotes cannot stay' => ['Say "hi" \'now\'', 'h-say-hi-now'];
        yield 'angle brackets as text' => ['a &lt;b&gt; c', 'h-a-b-c'];
    }

    #[DataProvider('slugProvider')]
    public function testMakesTheIdFromTheTextOfTheHeading(string $html, string $id): void
    {
        self::assertSame([$id], self::idsOf([self::heading($html)]));
    }

    public function testAHeadingWithoutTextGetsNoId(): void
    {
        self::assertSame([''], self::idsOf([self::heading('')]));
        self::assertSame([''], self::idsOf([self::heading('  <br>  ')]));
    }

    public function testTheAuthorsIdStays(): void
    {
        self::assertSame(['intro'], self::idsOf([self::heading('Introduction', 'intro')]));
    }

    public function testAnEmptyIdOfTheAuthorIsTreatedAsNone(): void
    {
        $html = Blockberg::render(
            self::TOC . '<!-- wp:heading --><h2 class="wp-block-heading" id="">Title</h2><!-- /wp:heading -->',
        );

        self::assertStringContainsString('<h2 class="wp-block-heading" id="h-title">Title</h2>', $html);
    }

    public function testAuthorsIdWithEntitiesGoesBackAsItWas(): void
    {
        $html = Blockberg::render(self::TOC . self::heading('A', 'a&amp;b'));

        self::assertStringContainsString('<h2 class="wp-block-heading" id="a&amp;b">A</h2>', $html);
        self::assertStringContainsString('<a href="#a&amp;b">A</a>', $html);
    }

    public function testEqualHeadingsAreNumberedFromTwo(): void
    {
        self::assertSame(
            ['h-same', 'h-same-2', 'h-same-3'],
            self::idsOf([self::heading('Same'), self::heading('Same'), self::heading('same')]),
        );
    }

    public function testEqualHeadingsOfAnyLevelAreNumbered(): void
    {
        self::assertSame(
            ['h-same', 'h-same-2'],
            self::idsOf([self::heading('Same', '', 2), self::heading('Same', '', 4)]),
        );
    }

    public function testTextThatMakesTheSameIdAsAnEarlierHeadingIsNumbered(): void
    {
        self::assertSame(
            ['h-a-b', 'h-a-b-2'],
            self::idsOf([self::heading('A b'), self::heading('A-b')]),
        );
    }

    public function testAMadeIdThatLooksLikeANumberedOneStaysUnique(): void
    {
        self::assertSame(
            ['h-a', 'h-a-2', 'h-a-2-2'],
            self::idsOf([self::heading('A'), self::heading('A'), self::heading('A 2')]),
        );
    }

    public function testAnAuthorsIdThatIsLaterTheSameAsAMadeOneMovesTheMadeOne(): void
    {
        self::assertSame(
            ['h-title-2', 'h-title'],
            self::idsOf([self::heading('Title'), self::heading('Other', 'h-title')]),
        );
    }

    public function testAnAuthorsIdThatIsEarlierTheSameAsAMadeOneMovesTheMadeOne(): void
    {
        self::assertSame(
            ['h-title', 'h-title-2'],
            self::idsOf([self::heading('Other', 'h-title'), self::heading('Title')]),
        );
    }

    public function testAnAuthorsIdThatIsTheNextNumberIsAlsoSkipped(): void
    {
        self::assertSame(
            ['h-t', 'h-t-3', 'h-t-2'],
            self::idsOf([self::heading('T'), self::heading('T'), self::heading('Other', 'h-t-2')]),
        );
    }

    public function testOnlyPunctuationHeadingsAreNumberedToo(): void
    {
        self::assertSame(['h-section', 'h-section-2'], self::idsOf([self::heading('!!'), self::heading('??')]));
    }

    public function testEveryIdOfARealisticPageIsUnique(): void
    {
        $ids = self::idsOf([
            self::heading('FAQ'), self::heading('FAQ'), self::heading('Faq', 'h-faq-2'), self::heading('!'),
            self::heading('Đầu'), self::heading('đầu'), self::heading('Đầu'), self::heading('x', 'dup'),
            self::heading('y', 'dup2'),
        ]);

        self::assertSame($ids, array_values(array_unique($ids)));
    }

    public function testTwoHeadingsOfTheAuthorWithTheSameIdAreBothKept(): void
    {
        self::assertSame(['dup', 'dup'], self::idsOf([self::heading('A', 'dup'), self::heading('B', 'dup')]));
    }

    public function testIdsAreMadeForHeadingsInGroupsAndColumns(): void
    {
        $markup = self::TOC
            . '<!-- wp:group --><div class="wp-block-group">' . self::heading('In group')
            . '<!-- wp:columns --><div class="wp-block-columns"><!-- wp:column --><div class="wp-block-column">'
            . self::heading('In column') . '</div><!-- /wp:column --></div><!-- /wp:columns -->'
            . '</div><!-- /wp:group -->';

        $html = Blockberg::render($markup);

        self::assertStringContainsString('id="h-in-group"', $html);
        self::assertStringContainsString('id="h-in-column"', $html);
    }

    public function testThereAreNoIdsAtAllWithoutATableOfContents(): void
    {
        $markup = self::heading('One') . self::heading('Two') . self::heading('Three', 'mine');

        self::assertSame(['', '', 'mine'], self::idsOf([$markup], false));
        self::assertSame(
            '<h2 class="wp-block-heading">One</h2>',
            Blockberg::render(self::heading('One')),
        );
    }

    public function testThereAreNoIdsWhenTheRegistryHasItsOwnTypeForTheBlock(): void
    {
        $registry = new \Blockberg\Core\Registry\BlockRegistry([
            SanitizerFakes::dynamicType('blockberg/table-of-contents', static fn (): string => ''),
        ]);

        self::assertSame(
            '<h2 class="wp-block-heading">One</h2>',
            Blockberg::render(self::TOC . self::heading('One'), $registry),
        );
    }

    public function testAHeadingInsideACustomHtmlBlockIsNotChanged(): void
    {
        $html = Blockberg::render(self::TOC . self::heading('One') . '<!-- wp:html --><h2>Raw</h2><!-- /wp:html -->');

        self::assertStringContainsString('<h2>Raw</h2>', $html);
        self::assertStringNotContainsString('h-raw', $html);
    }

    public function testWithASanitizerAHeadingWithoutAnElementIsLeftOutOfTheList(): void
    {
        $sanitizer = SanitizerFakes::sanitizer(static fn (string $html): string => strip_tags($html));

        $html = SanitizerFakes::render(self::TOC . self::heading('Plain'), $sanitizer);

        self::assertSame('Plain', $html);
    }

    public function testWithASanitizerAHeadingGetsItsIdAfterTheCleaning(): void
    {
        $html = SanitizerFakes::render(
            self::TOC . self::heading('Hi<script>x</script>'),
            SanitizerFakes::scriptStripper(),
        );

        self::assertStringContainsString('<h2 class="wp-block-heading" id="h-hi">Hi</h2>', $html);
    }
}
