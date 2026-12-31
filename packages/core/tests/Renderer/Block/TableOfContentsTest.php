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
use Blockberg\Core\Parser\BlockParser;
use Blockberg\Core\Registry\BlockRegistry;
use Blockberg\Core\Renderer\Renderer;
use Blockberg\Core\Tests\Renderer\SanitizerFakes;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class TableOfContentsTest extends TestCase
{
    private const NAV = '<div class="wp-block-blockberg-table-of-contents" role="navigation"';

    /**
     * @param array<string, mixed> $attributes
     */
    private static function toc(array $attributes = []): string
    {
        return '<!-- wp:blockberg/table-of-contents ' . json_encode((object) $attributes, JSON_UNESCAPED_SLASHES) . ' /-->';
    }

    private static function heading(int $level, string $html, string $id = ''): string
    {
        $attribute = $id === '' ? '' : ' id="' . $id . '"';

        return '<!-- wp:heading ' . json_encode(['level' => $level]) . ' -->'
            . '<h' . $level . ' class="wp-block-heading"' . $attribute . '>' . $html . '</h' . $level . '>'
            . '<!-- /wp:heading -->';
    }

    /**
     * The table of contents only, without the content that follows it.
     */
    private static function navOf(string $html): string
    {
        self::assertSame(1, preg_match('~<div class="wp-block-blockberg-table-of-contents".*?</div>~s', $html, $match), $html);

        return $match[0];
    }

    /**
     * @return iterable<string, array{list<array{int, string}>, string}>
     */
    public static function nestingProvider(): iterable
    {
        yield 'flat' => [[[2, 'A'], [2, 'B']], '<ul><li><a href="#h-a">A</a></li><li><a href="#h-b">B</a></li></ul>'];
        yield 'one level down' => [
            [[2, 'A'], [3, 'B']],
            '<ul><li><a href="#h-a">A</a><ul><li><a href="#h-b">B</a></li></ul></li></ul>',
        ];
        yield 'back up' => [
            [[2, 'A'], [3, 'B'], [2, 'C']],
            '<ul><li><a href="#h-a">A</a><ul><li><a href="#h-b">B</a></li></ul></li><li><a href="#h-c">C</a></li></ul>',
        ];
        yield 'a skipped level is one list' => [
            [[2, 'A'], [4, 'B']],
            '<ul><li><a href="#h-a">A</a><ul><li><a href="#h-b">B</a></li></ul></li></ul>',
        ];
        yield 'skipped levels, then siblings of the deep one' => [
            [[2, 'A'], [4, 'B'], [4, 'C']],
            '<ul><li><a href="#h-a">A</a><ul><li><a href="#h-b">B</a></li><li><a href="#h-c">C</a></li></ul></li></ul>',
        ];
        yield 'skipped level, then the level in between' => [
            [[2, 'A'], [4, 'B'], [3, 'C']],
            '<ul><li><a href="#h-a">A</a><ul><li><a href="#h-b">B</a></li><li><a href="#h-c">C</a></li></ul></li></ul>',
        ];
        yield 'two levels back at once' => [
            [[2, 'A'], [3, 'B'], [4, 'C'], [2, 'D']],
            '<ul><li><a href="#h-a">A</a><ul><li><a href="#h-b">B</a><ul><li><a href="#h-c">C</a></li></ul></li></ul></li>'
            . '<li><a href="#h-d">D</a></li></ul>',
        ];
        yield 'first heading deeper than the next' => [
            [[3, 'A'], [2, 'B']],
            '<ul><li><a href="#h-a">A</a></li><li><a href="#h-b">B</a></li></ul>',
        ];
        yield 'first heading deeper than the next, then deeper again' => [
            [[3, 'A'], [2, 'B'], [3, 'C']],
            '<ul><li><a href="#h-a">A</a></li><li><a href="#h-b">B</a><ul><li><a href="#h-c">C</a></li></ul></li></ul>',
        ];
        yield 'a level that is above the open ones and between them' => [
            [[2, 'A'], [3, 'B'], [3, 'C'], [2, 'D'], [3, 'E']],
            '<ul><li><a href="#h-a">A</a><ul><li><a href="#h-b">B</a></li><li><a href="#h-c">C</a></li></ul></li>'
            . '<li><a href="#h-d">D</a><ul><li><a href="#h-e">E</a></li></ul></li></ul>',
        ];
    }

    /**
     * @param list<array{int, string}> $headings
     */
    #[DataProvider('nestingProvider')]
    public function testNestsHeadingsUnderTheNearestHeadingAbove(array $headings, string $list): void
    {
        $markup = self::toc(['maxLevel' => 6]);
        foreach ($headings as [$level, $text]) {
            $markup .= self::heading($level, $text);
        }

        self::assertSame(self::NAV . '>' . $list . '</div>', self::navOf(Blockberg::render($markup)));
    }

    public function testEveryListIsClosedForDeepNesting(): void
    {
        $markup = self::toc(['maxLevel' => 6]);
        foreach ([2, 3, 4, 5, 6] as $level) {
            $markup .= self::heading($level, 'H' . $level);
        }

        $nav = self::navOf(Blockberg::render($markup));

        self::assertSame(5, substr_count($nav, '<ul>'));
        self::assertSame(5, substr_count($nav, '</ul>'));
        self::assertSame(5, substr_count($nav, '<li>'));
        self::assertSame(5, substr_count($nav, '</li>'));
    }

    /**
     * @return iterable<string, array{array<string, mixed>, list<string>}>
     */
    public static function maxLevelProvider(): iterable
    {
        yield 'default is 3' => [[], ['A2', 'A3']];
        yield 'two' => [['maxLevel' => 2], ['A2']];
        yield 'four' => [['maxLevel' => 4], ['A2', 'A3', 'A4']];
        yield 'six' => [['maxLevel' => 6], ['A2', 'A3', 'A4', 'A5', 'A6']];
        yield 'one is invalid' => [['maxLevel' => 1], ['A2', 'A3']];
        yield 'zero is invalid' => [['maxLevel' => 0], ['A2', 'A3']];
        yield 'seven is invalid' => [['maxLevel' => 7], ['A2', 'A3']];
        yield 'negative is invalid' => [['maxLevel' => -3], ['A2', 'A3']];
        yield 'a string is invalid' => [['maxLevel' => '5'], ['A2', 'A3']];
        yield 'null is invalid' => [['maxLevel' => null], ['A2', 'A3']];
        yield 'an array is invalid' => [['maxLevel' => [5]], ['A2', 'A3']];
        yield 'a bool is invalid' => [['maxLevel' => true], ['A2', 'A3']];
    }

    /**
     * @param array<string, mixed> $attributes
     * @param list<string>         $listed
     */
    #[DataProvider('maxLevelProvider')]
    public function testListsHeadingsDownToMaxLevel(array $attributes, array $listed): void
    {
        $markup = self::toc($attributes);
        foreach ([2, 3, 4, 5, 6] as $level) {
            $markup .= self::heading($level, 'A' . $level);
        }

        $nav = self::navOf(Blockberg::render($markup));
        preg_match_all('~<a href="#[^"]+">([^<]*)</a>~', $nav, $links);

        self::assertSame($listed, $links[1]);
    }

    public function testAnH1IsListedAtTheTopAndTheH2sGoUnderIt(): void
    {
        $nav = self::navOf(Blockberg::render(self::toc() . self::heading(1, 'Top') . self::heading(2, 'Sub')));

        self::assertSame(
            self::NAV . '><ul><li><a href="#h-top">Top</a><ul><li><a href="#h-sub">Sub</a></li></ul></li></ul></div>',
            $nav,
        );
    }

    public function testOrderedUsesAnOrderedListAtEveryLevel(): void
    {
        $nav = self::navOf(Blockberg::render(
            self::toc(['ordered' => true]) . self::heading(2, 'A') . self::heading(3, 'B'),
        ));

        self::assertSame(
            self::NAV . '><ol><li><a href="#h-a">A</a><ol><li><a href="#h-b">B</a></li></ol></li></ol></div>',
            $nav,
        );
    }

    public function testOrderedThatIsNotTrueGivesABulletedList(): void
    {
        $nav = self::navOf(Blockberg::render(self::toc(['ordered' => 'true']) . self::heading(2, 'A')));

        self::assertStringContainsString('<ul>', $nav);
        self::assertStringNotContainsString('<ol>', $nav);
    }

    public function testTheTitleIsShownAndNamesTheNavigation(): void
    {
        $nav = self::navOf(Blockberg::render(self::toc(['title' => '  On this page ']) . self::heading(2, 'A')));

        self::assertSame(
            self::NAV . ' aria-label="On this page">'
            . '<p class="wp-block-blockberg-table-of-contents__title">On this page</p>'
            . '<ul><li><a href="#h-a">A</a></li></ul></div>',
            $nav,
        );
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function noTitleProvider(): iterable
    {
        yield 'missing' => [null];
        yield 'empty' => [''];
        yield 'spaces' => ['   '];
        yield 'number' => [5];
        yield 'array' => [['a']];
    }

    #[DataProvider('noTitleProvider')]
    public function testWithoutAUsableTitleThereIsNoTitleAndNoLabel(mixed $title): void
    {
        $attributes = $title === null ? [] : ['title' => $title];
        $nav = self::navOf(Blockberg::render(self::toc($attributes) . self::heading(2, 'A')));

        self::assertStringStartsWith(self::NAV . '><ul>', $nav);
        self::assertStringNotContainsString('aria-label', $nav);
        self::assertStringNotContainsString('__title', $nav);
    }

    public function testTheTitleIsEscaped(): void
    {
        $nav = self::navOf(Blockberg::render(
            self::toc(['title' => '"><script>alert(1)</script> & \'x\'']) . self::heading(2, 'A'),
        ));

        self::assertStringContainsString(' aria-label="&quot;&gt;&lt;script&gt;alert(1)&lt;/script&gt; &amp; &apos;x&apos;">', $nav);
        self::assertStringContainsString('__title">&quot;&gt;&lt;script&gt;alert(1)&lt;/script&gt; &amp; &apos;x&apos;</p>', $nav);
        self::assertStringNotContainsString('<script', $nav);
        self::assertSame(1, substr_count($nav, 'role="navigation"'));
    }

    public function testATitleWithAnEventAttributeCannotBreakOutOfTheLabel(): void
    {
        $nav = self::navOf(Blockberg::render(self::toc(['title' => '" onmouseover="alert(1)']) . self::heading(2, 'A')));

        self::assertStringNotContainsString('" onmouseover="', $nav);
        self::assertStringContainsString('aria-label="&quot; onmouseover=&quot;alert(1)"', $nav);
    }

    public function testNoHeadingsGivesNothing(): void
    {
        self::assertSame('', Blockberg::render(self::toc()));
        self::assertSame('<p>Hello</p>', Blockberg::render(
            '<!-- wp:paragraph --><p>Hello</p><!-- /wp:paragraph -->' . self::toc(),
        ));
    }

    public function testHeadingsBelowMaxLevelOnlyGivesNothing(): void
    {
        self::assertStringNotContainsString('wp-block-blockberg-table-of-contents', Blockberg::render(self::toc() . self::heading(5, 'Deep')));
    }

    public function testHeadingsWithoutTextAreNotListed(): void
    {
        $html = Blockberg::render(self::toc() . self::heading(2, '') . self::heading(2, ' <br> ') . self::heading(2, '&nbsp;'));

        self::assertStringNotContainsString('wp-block-blockberg-table-of-contents', $html);
    }

    public function testTextOfAHeadingWithMarkupAndALineBreakIsPlainWithSpaces(): void
    {
        $nav = self::navOf(Blockberg::render(
            self::toc() . self::heading(2, 'One<br>two <em>three</em> &amp; <a href="/x">four</a><sup data-fn="1">1</sup>'),
        ));

        self::assertStringContainsString('<a href="#h-one-two-three-four">One two three &amp; four</a>', $nav);
    }

    public function testEntitiesInAHeadingAreDecodedOnceAndEscapedOnce(): void
    {
        $nav = self::navOf(Blockberg::render(self::toc() . self::heading(2, 'Tom &amp; Jerry &lt;3')));

        self::assertStringContainsString('>Tom &amp; Jerry &lt;3</a>', $nav);
    }

    public function testHostileHeadingTextCannotBreakOutOfTheLink(): void
    {
        $nav = self::navOf(Blockberg::render(
            self::toc() . self::heading(2, '&lt;img src=x onerror=alert(1)&gt;&quot;&gt;&lt;script&gt;alert(2)&lt;/script&gt;'),
        ));

        self::assertStringNotContainsString('<img', $nav);
        self::assertStringNotContainsString('<script', $nav);
        self::assertSame(1, substr_count($nav, '<a '));
        self::assertStringContainsString('&lt;img src=x onerror=alert(1)&gt;&quot;&gt;&lt;script&gt;', $nav);
    }

    public function testHostileIdOfAHeadingCannotBreakOutOfTheHref(): void
    {
        $html = Blockberg::render(
            self::toc() . self::heading(2, 'A', 'x&quot; onclick=&quot;alert(1)&quot; data-x=&quot;'),
        );
        $nav = self::navOf($html);

        self::assertSame(1, substr_count($nav, '<a '));
        self::assertStringNotContainsString('" onclick=', $nav);
        self::assertStringContainsString('href="#x&quot; onclick=&quot;alert(1)&quot; data-x=&quot;"', $nav);
    }

    public function testLinksPointToTheIdsOfTheHeadings(): void
    {
        $html = Blockberg::render(self::toc() . self::heading(2, 'First') . self::heading(3, 'Second', 'mine'));

        self::assertStringContainsString('<a href="#h-first">First</a>', $html);
        self::assertStringContainsString('<h2 class="wp-block-heading" id="h-first">First</h2>', $html);
        self::assertStringContainsString('<a href="#mine">Second</a>', $html);
        self::assertStringContainsString('<h3 class="wp-block-heading" id="mine">Second</h3>', $html);
    }

    public function testListsHeadingsInsideGroupsAndColumnsInDocumentOrder(): void
    {
        $markup = self::toc()
            . self::heading(2, 'Top')
            . '<!-- wp:group --><div class="wp-block-group">' . self::heading(3, 'In group') . '</div><!-- /wp:group -->'
            . '<!-- wp:columns --><div class="wp-block-columns"><!-- wp:column --><div class="wp-block-column">'
            . self::heading(3, 'In column') . '</div><!-- /wp:column --></div><!-- /wp:columns -->';

        $html = Blockberg::render($markup);

        self::assertSame(
            '<ul><li><a href="#h-top">Top</a><ul><li><a href="#h-in-group">In group</a></li>'
            . '<li><a href="#h-in-column">In column</a></li></ul></li></ul>',
            substr(self::navOf($html), strlen(self::NAV . '>'), -strlen('</div>')),
        );
        self::assertStringContainsString('<h3 class="wp-block-heading" id="h-in-group">In group</h3>', $html);
        self::assertStringContainsString('<h3 class="wp-block-heading" id="h-in-column">In column</h3>', $html);
    }

    public function testTheBlockInsideAGroupSeesTheHeadingsOutsideIt(): void
    {
        $markup = self::heading(2, 'Outside')
            . '<!-- wp:group --><div class="wp-block-group">' . self::toc() . '</div><!-- /wp:group -->';

        self::assertStringContainsString('<a href="#h-outside">Outside</a>', Blockberg::render($markup));
    }

    public function testTheBlockBeforeBetweenAndAfterTheHeadingsListsAllOfThem(): void
    {
        $headings = [self::heading(2, 'One'), self::heading(2, 'Two')];

        foreach ([
            'before' => self::toc() . $headings[0] . $headings[1],
            'between' => $headings[0] . self::toc() . $headings[1],
            'after' => $headings[0] . $headings[1] . self::toc(),
        ] as $where => $markup) {
            $nav = self::navOf(Blockberg::render($markup));

            self::assertStringContainsString('<a href="#h-one">One</a>', $nav, $where);
            self::assertStringContainsString('<a href="#h-two">Two</a>', $nav, $where);
        }
    }

    public function testTwoTablesOfContentsBothList(): void
    {
        $html = Blockberg::render(self::toc() . self::heading(2, 'A') . self::toc(['ordered' => true]));

        self::assertSame(2, substr_count($html, 'role="navigation"'));
        self::assertSame(1, substr_count($html, '<ol>'));
    }

    public function testTheBlockOutputAndTheRestOfTheContentAreOtherwiseUnchanged(): void
    {
        $markup = '<!-- wp:paragraph --><p>Intro</p><!-- /wp:paragraph -->' . self::toc() . self::heading(2, 'A');

        self::assertSame(
            '<p>Intro</p>' . self::NAV . '><ul><li><a href="#h-a">A</a></li></ul></div>'
            . '<h2 class="wp-block-heading" id="h-a">A</h2>',
            Blockberg::render($markup),
        );
    }

    public function testAHeadingInTheOutputOfADynamicBlockIsNotListed(): void
    {
        $registry = new BlockRegistry([
            SanitizerFakes::dynamicType('acme/news', static fn (): string => '<h2>From PHP</h2>'),
        ]);
        $markup = self::toc() . '<!-- wp:acme/news /-->' . self::heading(2, 'Mine');

        $html = Blockberg::render($markup, $registry);

        self::assertStringNotContainsString('href="#h-from-php"', $html);
        self::assertStringContainsString('<h2>From PHP</h2>', $html);
        self::assertStringContainsString('<a href="#h-mine">Mine</a>', $html);
    }

    public function testATypeOfTheRegistryForTheBlockWins(): void
    {
        $registry = new BlockRegistry([
            SanitizerFakes::dynamicType('blockberg/table-of-contents', static fn (): string => '<p>mine</p>'),
        ]);

        $html = Blockberg::render(self::toc() . self::heading(2, 'A'), $registry);

        self::assertSame('<p>mine</p><h2 class="wp-block-heading">A</h2>', $html);
    }

    public function testTheSameRendererUsedTwiceGivesTheSameResultForEach(): void
    {
        $renderer = new Renderer();
        $parser = new BlockParser();
        $first = $parser->parse(self::toc() . self::heading(2, 'First'));
        $second = $parser->parse(self::toc() . self::heading(2, 'Second'));
        $plain = $parser->parse(self::heading(2, 'Plain'));

        $one = $renderer->render($first);
        $two = $renderer->render($second);
        $three = $renderer->render($plain);

        self::assertStringContainsString('#h-first', $one);
        self::assertStringNotContainsString('First', $two);
        self::assertStringContainsString('<a href="#h-second">Second</a>', $two);
        self::assertSame('<h2 class="wp-block-heading">Plain</h2>', $three);
        self::assertSame($one, $renderer->render($first));
    }

    public function testRenderingBlocksOneAtATimeListsOnlyWhatIsRenderedWithIt(): void
    {
        $blocks = (new BlockParser())->parse(self::toc() . self::heading(2, 'A'));
        $renderer = new Renderer();

        self::assertSame('', $renderer->renderBlock($blocks[0]));
    }

    public function testWithASanitizerEachHeadingIsSanitizedOnce(): void
    {
        $sanitizer = SanitizerFakes::recorder();
        $markup = self::toc() . self::heading(2, 'A') . self::heading(3, 'B')
            . '<!-- wp:group --><div class="wp-block-group">' . self::heading(2, 'C') . '</div><!-- /wp:group -->';

        $html = SanitizerFakes::render($markup, $sanitizer);

        $headingCalls = array_filter(
            SanitizerFakes::calls($sanitizer),
            static fn (array $call): bool => $call[1]->name === 'core/heading',
        );
        self::assertCount(3, $headingCalls);
        self::assertStringContainsString('<a href="#h-c">C</a>', $html);
        self::assertStringContainsString('<h2 class="wp-block-heading" id="h-c">C</h2>', $html);
    }

    public function testWithASanitizerTheTableOfContentsNeverSeesTheScriptsItRemoved(): void
    {
        $html = SanitizerFakes::render(
            self::toc() . self::heading(2, 'A<script>alert(1)</script>B'),
            SanitizerFakes::scriptStripper(),
        );

        self::assertStringNotContainsString('script', $html);
        self::assertStringContainsString('<a href="#h-ab">AB</a>', $html);
    }

    public function testAnIdTheSanitizerRemovesIsNotBroughtBack(): void
    {
        $sanitizer = SanitizerFakes::sanitizer(
            static fn (string $html): string => (string) preg_replace('~ id="[^"]*"~', '', $html),
        );

        $html = SanitizerFakes::render(self::toc() . self::heading(2, 'Title', 'author-id'), $sanitizer);

        self::assertStringNotContainsString('author-id', $html);
        self::assertStringContainsString('<a href="#h-title">Title</a>', $html);
        self::assertStringContainsString('<h2 class="wp-block-heading" id="h-title">Title</h2>', $html);
    }

    public function testAnIdTheSanitizerChangesIsTheOneLinkedTo(): void
    {
        $sanitizer = SanitizerFakes::sanitizer(
            static fn (string $html): string => str_replace('id="mine"', 'id="clean"', $html),
        );

        $html = SanitizerFakes::render(self::toc() . self::heading(2, 'Title', 'mine'), $sanitizer);

        self::assertStringContainsString('<a href="#clean">Title</a>', $html);
        self::assertStringContainsString('id="clean"', $html);
    }

    public function testWithASanitizerTheOutputOfTheBlockIsNotSanitized(): void
    {
        $sanitizer = SanitizerFakes::recorder();

        SanitizerFakes::render(self::toc() . self::heading(2, 'A'), $sanitizer);

        $names = array_map(static fn (array $call): ?string => $call[1]->name, SanitizerFakes::calls($sanitizer));
        self::assertNotContains('blockberg/table-of-contents', $names);
    }

    /**
     * The cases of Fixtures/toc-nesting.json are also the ones packages/editor tests (nest() in
     * own-blocks/table-of-contents.jsx), so the preview in the editor and the page nest the same way.
     *
     * @return iterable<string, array{list<array{int, string}>, list<array<string, mixed>>}>
     */
    public static function sharedNestingProvider(): iterable
    {
        /** @var list<array{name: string, headings: list<array{int, string}>, tree: list<array<string, mixed>>}> $cases */
        $cases = json_decode((string) file_get_contents(__DIR__ . '/../../Fixtures/toc-nesting.json'), true, 512, JSON_THROW_ON_ERROR);
        foreach ($cases as $case) {
            yield $case['name'] => [$case['headings'], $case['tree']];
        }
    }

    /**
     * @param list<array<string, mixed>> $tree
     */
    private static function listOf(array $tree): string
    {
        $html = '';
        foreach ($tree as $item) {
            $text = (string) $item['text'];
            $html .= '<li><a href="#h-' . strtolower($text) . '">' . $text . '</a>'
                . ($item['children'] === [] ? '' : self::listOf($item['children'])) . '</li>';
        }

        return '<ul>' . $html . '</ul>';
    }

    /**
     * @param list<array{int, string}>   $headings
     * @param list<array<string, mixed>> $tree
     */
    #[DataProvider('sharedNestingProvider')]
    public function testTheNestingTheEditorAlsoTestsGivesTheSameList(array $headings, array $tree): void
    {
        $markup = self::toc(['maxLevel' => 6]);
        foreach ($headings as [$level, $text]) {
            $markup .= self::heading($level, $text);
        }
        $html = Blockberg::render($markup);

        if ($tree === []) {
            self::assertStringNotContainsString('wp-block-blockberg-table-of-contents', $html);

            return;
        }
        self::assertSame(self::NAV . '>' . self::listOf($tree) . '</div>', self::navOf($html));
    }
}
