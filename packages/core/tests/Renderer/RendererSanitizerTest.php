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
use Blockberg\Core\Parser\Block;
use Blockberg\Core\Parser\BlockParser;
use Blockberg\Core\Renderer\Renderer;
use PHPUnit\Framework\TestCase;

final class RendererSanitizerTest extends TestCase
{
    private const PLACEHOLDER = '/blockberg-inner-[0-9a-f]{16}-\d+-/';

    private const GROUP_OF_THREE = '<!-- wp:group --><div class="wp-block-group">'
        . '<!-- wp:paragraph --><p>one</p><!-- /wp:paragraph -->'
        . '<!-- wp:paragraph --><p>two</p><!-- /wp:paragraph -->'
        . '<!-- wp:paragraph --><p>three</p><!-- /wp:paragraph -->'
        . '</div><!-- /wp:group -->';

    public function testWithoutSanitizerOutputMatchesArticleFixture(): void
    {
        $source = (string) file_get_contents(__DIR__ . '/../Fixtures/article.html');
        $expected = (string) file_get_contents(__DIR__ . '/../Fixtures/article.rendered.html');

        self::assertSame($expected, Blockberg::render($source));
    }

    public function testWithoutSanitizerScriptInSavedHtmlIsOutputUnchanged(): void
    {
        $html = (new Renderer())->render((new BlockParser())->parse(
            '<!-- wp:html --><script>alert(1)</script><img src="x" onerror="alert(2)"><!-- /wp:html -->',
        ));

        self::assertSame('<script>alert(1)</script><img src="x" onerror="alert(2)">', $html);
    }

    public function testIdentitySanitizerGivesTheSameOutputAsNone(): void
    {
        $source = (string) file_get_contents(__DIR__ . '/../Fixtures/article.html');

        self::assertSame(Blockberg::render($source), Blockberg::render($source, null, SanitizerFakes::recorder()));
    }

    public function testScriptsAndEventAttributesAreRemovedFromOutput(): void
    {
        $html = SanitizerFakes::render(
            '<!-- wp:html --><script>alert(1)</script><img src="x" onerror="alert(2)"><!-- /wp:html -->',
            SanitizerFakes::scriptStripper(),
        );

        self::assertSame('<img src="x">', $html);
    }

    public function testSanitizerIsCalledOncePerNonVoidBlock(): void
    {
        $sanitizer = SanitizerFakes::recorder();

        SanitizerFakes::render(
            '<!-- wp:paragraph --><p>a</p><!-- /wp:paragraph --><!-- wp:more /--><!-- wp:paragraph --><p>b</p><!-- /wp:paragraph -->',
            $sanitizer,
        );

        self::assertCount(2, SanitizerFakes::calls($sanitizer));
    }

    public function testSanitizerIsNeverCalledForVoidBlocks(): void
    {
        $sanitizer = SanitizerFakes::recorder();

        $html = SanitizerFakes::render('<!-- wp:more /--><!-- wp:latest-posts {"postsToShow":3} /-->', $sanitizer);

        self::assertSame('', $html);
        self::assertSame([], SanitizerFakes::calls($sanitizer));
    }

    public function testSanitizerReceivesTheBlockAndItsOwnHtml(): void
    {
        $sanitizer = SanitizerFakes::recorder();

        SanitizerFakes::render('<!-- wp:paragraph {"align":"center"} --><p class="has-text-align-center">Hi</p><!-- /wp:paragraph -->', $sanitizer);

        [[$html, $block]] = SanitizerFakes::calls($sanitizer);
        self::assertSame('<p class="has-text-align-center">Hi</p>', $html);
        self::assertSame('core/paragraph', $block->name);
        self::assertSame(['align' => 'center'], $block->attributes);
    }

    public function testFreeformRunIsSanitizedWithANullNamedBlock(): void
    {
        $sanitizer = SanitizerFakes::recorder();

        $html = SanitizerFakes::render('before<!-- wp:paragraph --><p>x</p><!-- /wp:paragraph -->after', $sanitizer);

        self::assertSame('before<p>x</p>after', $html);
        $calls = SanitizerFakes::calls($sanitizer);
        self::assertCount(3, $calls);
        self::assertSame(['before', null], [$calls[0][0], $calls[0][1]->name]);
        self::assertSame(['<p>x</p>', 'core/paragraph'], [$calls[1][0], $calls[1][1]->name]);
        self::assertSame(['after', null], [$calls[2][0], $calls[2][1]->name]);
    }

    public function testFreeformHtmlIsCleanedToo(): void
    {
        self::assertSame(
            '<p>ok</p>',
            SanitizerFakes::render('<p>ok</p><script>bad()</script>', SanitizerFakes::scriptStripper()),
        );
    }

    public function testBlockWithInnerBlocksIsSanitizedAsOneBalancedFragment(): void
    {
        $sanitizer = SanitizerFakes::recorder();

        SanitizerFakes::render(
            '<!-- wp:group --><div class="wp-block-group"><!-- wp:paragraph --><p>x</p><!-- /wp:paragraph --></div><!-- /wp:group -->',
            $sanitizer,
        );

        $calls = SanitizerFakes::calls($sanitizer);
        self::assertCount(2, $calls);
        $groupCall = array_values(array_filter($calls, static fn (array $call): bool => $call[1]->name === 'core/group'));
        self::assertCount(1, $groupCall);
        self::assertMatchesRegularExpression(
            '~\A<div class="wp-block-group">blockberg-inner-[0-9a-f]{16}-0-</div>\z~',
            $groupCall[0][0],
        );
    }

    public function testInnerBlockHtmlNeverReachesTheParentSanitizerCall(): void
    {
        $sanitizer = SanitizerFakes::recorder();

        SanitizerFakes::render(self::GROUP_OF_THREE, $sanitizer);

        $parentHtml = '';
        foreach (SanitizerFakes::calls($sanitizer) as [$html, $block]) {
            if ($block->name === 'core/group') {
                $parentHtml = $html;
            }
        }

        self::assertSame(3, preg_match_all(self::PLACEHOLDER, $parentHtml));
        self::assertStringNotContainsString('<p>', $parentHtml);
        self::assertStringNotContainsString('one', $parentHtml);
    }

    public function testInnerBlocksComeBackInPlaceAndInOrder(): void
    {
        $html = SanitizerFakes::render(self::GROUP_OF_THREE, SanitizerFakes::recorder());

        self::assertSame(
            '<div class="wp-block-group is-layout-flow wp-block-group-is-layout-flow"><p>one</p><p>two</p><p>three</p></div>',
            $html,
        );
    }

    public function testInnerBlocksAreCleanedSeparatelyBeforeTheyAreReinserted(): void
    {
        $html = SanitizerFakes::render(
            '<!-- wp:group --><div class="wp-block-group"><!-- wp:html --><script>x()</script><b>bold</b><!-- /wp:html --></div><!-- /wp:group -->',
            SanitizerFakes::scriptStripper(),
        );

        self::assertStringContainsString('<b>bold</b>', $html);
        self::assertStringNotContainsString('script', $html);
    }

    public function testDeeplyNestedBlocksAreRenderedInOrder(): void
    {
        $markup = '<!-- wp:group --><div class="wp-block-group">a'
            . '<!-- wp:quote --><blockquote class="wp-block-quote">b'
            . '<!-- wp:group --><div class="wp-block-group">c'
            . '<!-- wp:paragraph --><p>d</p><!-- /wp:paragraph -->e</div><!-- /wp:group -->'
            . 'f</blockquote><!-- /wp:quote -->g</div><!-- /wp:group -->';

        $html = SanitizerFakes::render($markup, SanitizerFakes::recorder());

        self::assertSame(1, preg_match('~a<blockquote[^>]*>b<div[^>]*>c<p>d</p>e</div>f</blockquote>g~', $html));
        self::assertStringNotContainsString('blockberg-inner-', $html);
    }

    public function testEachBlockInANestedTreeIsSanitizedExactlyOnce(): void
    {
        $sanitizer = SanitizerFakes::recorder();

        SanitizerFakes::render(
            '<!-- wp:group --><div class="wp-block-group">'
            . '<!-- wp:group --><div class="wp-block-group"><!-- wp:paragraph --><p>a</p><!-- /wp:paragraph --></div><!-- /wp:group -->'
            . '<!-- wp:paragraph --><p>b</p><!-- /wp:paragraph -->'
            . '</div><!-- /wp:group -->',
            $sanitizer,
        );

        $names = array_map(static fn (array $call): ?string => $call[1]->name, SanitizerFakes::calls($sanitizer));
        sort($names);
        self::assertSame(['core/group', 'core/group', 'core/paragraph', 'core/paragraph'], $names);
    }

    public function testPlaceholdersDifferBetweenCalls(): void
    {
        $seen = [];
        for ($i = 0; $i < 2; $i++) {
            $sanitizer = SanitizerFakes::recorder();
            SanitizerFakes::render(self::GROUP_OF_THREE, $sanitizer);
            foreach (SanitizerFakes::calls($sanitizer) as [$html, $block]) {
                if ($block->name === 'core/group') {
                    preg_match(self::PLACEHOLDER, $html, $match);
                    $seen[] = $match[0];
                }
            }
        }

        self::assertCount(2, $seen);
        self::assertNotSame($seen[0], $seen[1]);
    }

    public function testPlaceholderLookingTextInSavedContentIsNotSubstituted(): void
    {
        $forged = 'blockberg-inner-0000000000000000-0-';
        $markup = '<!-- wp:group --><div class="wp-block-group"><p>' . $forged . '</p>'
            . '<!-- wp:paragraph --><p>real</p><!-- /wp:paragraph --></div><!-- /wp:group -->';

        $html = SanitizerFakes::render($markup, SanitizerFakes::recorder());

        self::assertStringContainsString('<p>' . $forged . '</p>', $html);
        self::assertStringContainsString('<p>real</p>', $html);
    }

    public function testRemovingTheElementAroundAPlaceholderRemovesTheInnerBlock(): void
    {
        $sanitizer = SanitizerFakes::sanitizer(static fn (string $html): string => (string) preg_replace(
            '~<span class="drop">.*?</span>~s',
            '',
            $html,
        ));

        $html = SanitizerFakes::render(
            '<!-- wp:group --><div class="wp-block-group"><span class="drop"><!-- wp:paragraph --><p>gone</p><!-- /wp:paragraph --></span>'
            . '<!-- wp:paragraph --><p>kept</p><!-- /wp:paragraph --></div><!-- /wp:group -->',
            $sanitizer,
        );

        self::assertStringNotContainsString('gone', $html);
        self::assertStringContainsString('<p>kept</p>', $html);
        self::assertStringNotContainsString('blockberg-inner-', $html);
    }

    public function testSanitizerThatDropsEverythingGivesEmptyOutput(): void
    {
        self::assertSame('', SanitizerFakes::render(self::GROUP_OF_THREE . 'tail', SanitizerFakes::sanitizer(static fn (): string => '')));
    }

    public function testSanitizerCanChangeOwnTextWhileInnerBlocksComeBackUnchanged(): void
    {
        // Only the group's own call uppercases (the paragraph is cleaned in its own call, untouched), and never a placeholder.
        $upperOutsidePlaceholders = SanitizerFakes::sanitizer(static fn (string $html, Block $block): string => $block->name !== 'core/group'
            ? $html
            : implode('', array_map(
                static fn (string $part): string => preg_match(self::PLACEHOLDER, $part) === 1 ? $part : strtoupper($part),
                preg_split('/(blockberg-inner-[0-9a-f]{16}-\d+-)/', $html, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY) ?: [],
            )));

        $html = SanitizerFakes::render(
            '<!-- wp:group --><div class="wp-block-group">outer<!-- wp:paragraph --><p>Inner Text</p><!-- /wp:paragraph --></div><!-- /wp:group -->',
            $upperOutsidePlaceholders,
        );

        self::assertStringContainsString('<DIV CLASS="WP-BLOCK-GROUP is-layout-flow wp-block-group-is-layout-flow">OUTER', $html);
        self::assertStringContainsString('<p>Inner Text</p>', $html);
    }

    public function testFacadePassesSanitizerForStringContent(): void
    {
        self::assertSame(
            '<p>ok</p>',
            Blockberg::render('<!-- wp:html --><p>ok</p><script>x()</script><!-- /wp:html -->', null, SanitizerFakes::scriptStripper()),
        );
    }

    public function testFacadePassesSanitizerForParsedBlocks(): void
    {
        $blocks = Blockberg::parse('<!-- wp:html --><p onclick="x()">ok</p><!-- /wp:html -->');

        self::assertSame('<p>ok</p>', Blockberg::render($blocks, null, SanitizerFakes::scriptStripper()));
    }
}
