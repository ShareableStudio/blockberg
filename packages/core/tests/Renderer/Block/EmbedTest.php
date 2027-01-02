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

final class EmbedTest extends TestCase
{
    private const YOUTUBE = 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ';

    private static function markup(mixed $url, string $wrapper = "\nhttps://example.org/saved\n"): string
    {
        return '<!-- wp:embed ' . json_encode(['url' => $url], JSON_UNESCAPED_SLASHES) . ' -->'
            . '<figure class="wp-block-embed"><div class="wp-block-embed__wrapper">' . $wrapper . '</div>'
            . '<figcaption class="wp-element-caption">Caption</figcaption></figure><!-- /wp:embed -->';
    }

    private static function wrapperOf(string $html): string
    {
        self::assertSame(1, preg_match('~<div class="wp-block-embed__wrapper">(.*?)</div><figcaption~s', $html, $match), $html);

        return $match[1];
    }

    private static function player(string $source, string $title): string
    {
        return '<iframe src="' . $source . '" title="' . $title . '" loading="lazy" allowfullscreen'
            . ' allow="encrypted-media; fullscreen; picture-in-picture"'
            . ' referrerpolicy="strict-origin-when-cross-origin"></iframe>';
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function youtubeProvider(): iterable
    {
        $id = 'dQw4w9WgXcQ';

        yield 'watch' => ['https://www.youtube.com/watch?v=' . $id, $id];
        yield 'watch without www' => ['https://youtube.com/watch?v=' . $id, $id];
        yield 'watch with extra parameters' => ['https://www.youtube.com/watch?feature=share&v=' . $id . '&t=42s&list=PLx', $id . '?start=42'];
        yield 'http' => ['http://www.youtube.com/watch?v=' . $id, $id];
        yield 'upper case host' => ['https://WWW.YouTube.COM/watch?v=' . $id, $id];
        yield 'surrounding whitespace' => ["  https://www.youtube.com/watch?v=$id \n", $id];
        yield 'youtu.be' => ['https://youtu.be/' . $id, $id];
        yield 'youtu.be with time' => ['https://youtu.be/' . $id . '?t=5', $id . '?start=5'];
        yield 'youtu.be with trailing slash' => ['https://youtu.be/' . $id . '/', $id];
        yield 'shorts' => ['https://www.youtube.com/shorts/' . $id, $id];
        yield 'live' => ['https://www.youtube.com/live/' . $id . '?feature=share', $id];
        yield 'embed' => ['https://www.youtube.com/embed/' . $id, $id];
        yield 'nocookie embed' => ['https://www.youtube-nocookie.com/embed/' . $id, $id];
        yield 'mobile' => ['https://m.youtube.com/watch?v=' . $id, $id];
        yield 'music' => ['https://music.youtube.com/watch?v=' . $id . '&list=RDAMVM', $id];
        yield 'id with dash and underscore' => ['https://youtu.be/a-b_c-d_e-f', 'a-b_c-d_e-f'];
    }

    #[DataProvider('youtubeProvider')]
    public function testYouTubeAddressesBecomeThePrivacyPlayer(string $url, string $id): void
    {
        $html = Blockberg::render(self::markup($url));

        self::assertSame(
            self::player('https://www.youtube-nocookie.com/embed/' . $id, 'YouTube'),
            self::wrapperOf($html),
        );
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function vimeoProvider(): iterable
    {
        $base = 'https://player.vimeo.com/video/76979871?dnt=1';

        yield 'plain' => ['https://vimeo.com/76979871', $base];
        yield 'www' => ['https://www.vimeo.com/76979871', $base];
        yield 'trailing slash' => ['https://vimeo.com/76979871/', $base];
        yield 'unlisted with hash' => ['https://vimeo.com/76979871/abcdef0123', $base . '&amp;h=abcdef0123'];
        yield 'player address' => ['https://player.vimeo.com/video/76979871', $base];
        yield 'player address with hash parameter' => ['https://player.vimeo.com/video/76979871?h=0123abcdef', $base . '&amp;h=0123abcdef'];
        yield 'player address with other parameters' => ['https://player.vimeo.com/video/76979871?autoplay=1&muted=1', $base];
        yield 'bad hash parameter is dropped' => ['https://player.vimeo.com/video/76979871?h=xyz"onload="1', $base];
        yield 'array hash parameter is dropped' => ['https://player.vimeo.com/video/76979871?h[]=abc', $base];
    }

    #[DataProvider('vimeoProvider')]
    public function testVimeoAddressesBecomeThePlayer(string $url, string $source): void
    {
        self::assertSame(
            self::player($source, 'Vimeo'),
            self::wrapperOf(Blockberg::render(self::markup($url))),
        );
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function notAPlayerProvider(): iterable
    {
        yield 'other site' => ['https://example.com/video/1'];
        yield 'look-alike suffix' => ['https://youtube.com.evil.example/watch?v=dQw4w9WgXcQ'];
        yield 'look-alike prefix' => ['https://notyoutube.com/watch?v=dQw4w9WgXcQ'];
        yield 'look-alike short host' => ['https://youtu.be.evil.example/dQw4w9WgXcQ'];
        yield 'look-alike in path' => ['https://evil.example/youtube.com/watch?v=dQw4w9WgXcQ'];
        yield 'look-alike in query' => ['https://evil.example/watch?v=dQw4w9WgXcQ&u=youtube.com'];
        yield 'youtube name as user' => ['https://youtube.com@evil.example/watch?v=dQw4w9WgXcQ'];
        yield 'vimeo look-alike' => ['https://vimeo.com.evil.example/76979871'];
        yield 'vimeo look-alike prefix' => ['https://evilvimeo.com/76979871'];
        yield 'other subdomain of youtube' => ['https://evil.youtube.com/watch?v=dQw4w9WgXcQ'];
        yield 'youtube without a video' => ['https://www.youtube.com/'];
        yield 'youtube watch without v' => ['https://www.youtube.com/watch'];
        yield 'youtube channel' => ['https://www.youtube.com/channel/UC1234567890'];
        yield 'video id too short' => ['https://youtu.be/abc'];
        yield 'video id with a slash inside' => ['https://www.youtube.com/embed/abcdefghijk/extra'];
        yield 'array in the v parameter' => ['https://www.youtube.com/watch?v[]=dQw4w9WgXcQ'];
        yield 'vimeo without a number' => ['https://vimeo.com/channels/staffpicks'];
        yield 'vimeo with a non-hex second part' => ['https://vimeo.com/76979871/zzzz'];
    }

    #[DataProvider('notAPlayerProvider')]
    public function testOtherAddressesBecomeALinkNotAPlayer(string $url): void
    {
        $text = htmlspecialchars($url, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $html = Blockberg::render(self::markup($url));

        self::assertSame('<a href="' . $text . '">' . $text . '</a>', self::wrapperOf($html));
        self::assertStringNotContainsString('<iframe', $html);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function noLinkProvider(): iterable
    {
        yield 'javascript' => ['javascript:alert(1)'];
        yield 'javascript upper case' => ['JavaScript:alert(document.cookie)'];
        yield 'data' => ['data:text/html;base64,PHNjcmlwdD5hbGVydCgxKTwvc2NyaXB0Pg=='];
        yield 'vbscript' => ['vbscript:msgbox(1)'];
        yield 'protocol relative' => ['//evil.example/x'];
        yield 'plain text' => ['not an address'];
        yield 'youtube address with a javascript scheme' => ['javascript://www.youtube.com/watch?v=dQw4w9WgXcQ'];
        yield 'youtube address with ftp' => ['ftp://www.youtube.com/watch?v=dQw4w9WgXcQ'];
    }

    #[DataProvider('noLinkProvider')]
    public function testAnAddressThatIsNotHttpIsTextNeverALinkOrPlayer(string $url): void
    {
        $html = Blockberg::render(self::markup($url));

        self::assertSame(htmlspecialchars($url, ENT_QUOTES | ENT_HTML5, 'UTF-8'), self::wrapperOf($html));
        self::assertStringNotContainsString('<a ', $html);
        self::assertStringNotContainsString('<iframe', $html);
    }

    public function testQuotesAndTagsInTheAddressStayInsideTheLink(): void
    {
        $url = 'https://example.com/"><script>alert(1)</script>\'';
        $html = Blockberg::render(self::markup($url));

        self::assertSame(
            '<a href="https://example.com/&quot;&gt;&lt;script&gt;alert(1)&lt;/script&gt;&apos;">'
            . 'https://example.com/&quot;&gt;&lt;script&gt;alert(1)&lt;/script&gt;&apos;</a>',
            self::wrapperOf($html),
        );
        self::assertStringNotContainsString('<script', $html);
    }

    public function testQuotesInAYouTubeAddressNeverReachThePlayer(): void
    {
        $html = Blockberg::render(self::markup('https://youtu.be/dQw4w9WgXcQ"onload="alert(1)'));

        self::assertStringNotContainsString('<iframe', $html);
        self::assertStringNotContainsString('onload="alert', $html);
    }

    public function testTheAddressIsReadFromTheBlockNotFromTheSavedText(): void
    {
        $html = Blockberg::render(self::markup('https://youtu.be/dQw4w9WgXcQ', "\nhttps://evil.example/\n"));

        self::assertSame(self::player(self::YOUTUBE, 'YouTube'), self::wrapperOf($html));
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function notAStringProvider(): iterable
    {
        yield 'array' => [['https://youtu.be/dQw4w9WgXcQ']];
        yield 'object' => [['a' => 'b']];
        yield 'number' => [42];
        yield 'bool' => [true];
        yield 'null' => [null];
    }

    #[DataProvider('notAStringProvider')]
    public function testAnAddressThatIsNotAStringLeavesTheSavedHtmlAsItIs(mixed $url): void
    {
        $markup = self::markup($url);

        self::assertSame(
            '<figure class="wp-block-embed"><div class="wp-block-embed__wrapper">' . "\nhttps://example.org/saved\n"
            . '</div><figcaption class="wp-element-caption">Caption</figcaption></figure>',
            Blockberg::render($markup),
        );
    }

    public function testABlockWithoutAnAddressLeavesTheSavedHtmlAsItIs(): void
    {
        $markup = '<!-- wp:embed --><figure class="wp-block-embed"><div class="wp-block-embed__wrapper">'
            . 'text</div></figure><!-- /wp:embed -->';

        self::assertSame(
            '<figure class="wp-block-embed"><div class="wp-block-embed__wrapper">text</div></figure>',
            Blockberg::render($markup),
        );
    }

    public function testWithoutTheWrapperTheSavedHtmlIsKept(): void
    {
        $markup = '<!-- wp:embed {"url":"https://youtu.be/dQw4w9WgXcQ"} --><figure class="wp-block-embed">'
            . '<p>other</p></figure><!-- /wp:embed -->';

        self::assertSame('<figure class="wp-block-embed"><p>other</p></figure>', Blockberg::render($markup));
    }

    public function testAWrapperWithMarkupOfTheAuthorIsKept(): void
    {
        $html = Blockberg::render(self::markup('https://youtu.be/dQw4w9WgXcQ', '<p>mine</p>'));

        self::assertSame('<p>mine</p>', self::wrapperOf($html));
    }

    public function testTheCaptionAndTheFigureAreKept(): void
    {
        self::assertSame(
            '<figure class="wp-block-embed">'
            . '<div class="wp-block-embed__wrapper">' . self::player(self::YOUTUBE, 'YouTube') . '</div>'
            . '<figcaption class="wp-element-caption">Caption</figcaption></figure>',
            Blockberg::render(self::markup('https://youtu.be/dQw4w9WgXcQ')),
        );
    }

    public function testOnlyTheFirstWrapperIsReplaced(): void
    {
        $markup = '<!-- wp:embed {"url":"https://youtu.be/dQw4w9WgXcQ"} --><figure>'
            . '<div class="wp-block-embed__wrapper">a</div><div class="wp-block-embed__wrapper">b</div>'
            . '</figure><!-- /wp:embed -->';

        $html = Blockberg::render($markup);

        self::assertSame(1, substr_count($html, '<iframe'));
        self::assertStringEndsWith('<div class="wp-block-embed__wrapper">b</div></figure>', $html);
    }

    public function testTheAddressIsHandledInsideAColumn(): void
    {
        $markup = '<!-- wp:group --><div class="wp-block-group">' . self::markup('https://vimeo.com/76979871')
            . '</div><!-- /wp:group -->';

        self::assertStringContainsString('<iframe src="https://player.vimeo.com/video/76979871?dnt=1"', Blockberg::render($markup));
    }

    public function testWithASanitizerThePlayerIsStillThere(): void
    {
        $html = SanitizerFakes::render(
            self::markup('https://youtu.be/dQw4w9WgXcQ'),
            SanitizerFakes::scriptStripper(),
        );

        self::assertSame(self::player(self::YOUTUBE, 'YouTube'), self::wrapperOf($html));
    }

    public function testWithASanitizerThatRemovesTheWrapperTheSavedHtmlIsKept(): void
    {
        $sanitizer = SanitizerFakes::sanitizer(
            static fn (string $html): string => str_replace(['<div class="wp-block-embed__wrapper">', '</div>'], '', $html),
        );

        $html = SanitizerFakes::render(self::markup('https://youtu.be/dQw4w9WgXcQ'), $sanitizer);

        self::assertStringNotContainsString('<iframe', $html);
    }

    public function testTheHostileAddressWithASanitizerStaysInsideTheLink(): void
    {
        $html = SanitizerFakes::render(
            self::markup('https://example.com/"><img src=x onerror=alert(1)>'),
            SanitizerFakes::scriptStripper(),
        );

        self::assertStringNotContainsString('<img', $html);
    }

    /**
     * The addresses of Fixtures/video-addresses.json are also the ones packages/editor tests (videoFrom() in
     * own-blocks/embed.jsx), so the editor and the page agree on what is a video.
     *
     * @return iterable<string, array{string, string|null}>
     */
    public static function sharedAddressProvider(): iterable
    {
        /** @var list<array{name: string, url: string, player: string|null}> $cases */
        $cases = json_decode((string) file_get_contents(__DIR__ . '/../../Fixtures/video-addresses.json'), true, 512, JSON_THROW_ON_ERROR);
        foreach ($cases as $case) {
            yield $case['name'] => [$case['url'], $case['player']];
        }
    }

    #[DataProvider('sharedAddressProvider')]
    public function testTheAddressesTheEditorAlsoTestsGiveTheSamePlayerOrNone(string $url, ?string $player): void
    {
        $wrapper = self::wrapperOf(Blockberg::render(self::markup($url)));

        if ($player === null) {
            self::assertStringNotContainsString('<iframe', $wrapper);

            return;
        }
        self::assertSame(1, preg_match('~^<iframe src="([^"]+)" title="(YouTube|Vimeo)" ~', $wrapper, $match), $wrapper);
        self::assertSame($player, html_entity_decode($match[1], ENT_QUOTES | ENT_HTML5));
    }
}
