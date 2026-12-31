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

use Blockberg\Core\Renderer\OpeningTag;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class OpeningTagTest extends TestCase
{
    public function testAddsAClassAttributeWhenThereIsNone(): void
    {
        self::assertSame(
            '<div class="a b">x</div>',
            OpeningTag::addTo('<div>x</div>', ['a', 'b'], []),
        );
    }

    public function testAppendsClassesToAnExistingClassAttributeInOrder(): void
    {
        self::assertSame(
            '<div class="wp-block-group is-layout-flow wp-block-group-is-layout-flow">x</div>',
            OpeningTag::addTo(
                '<div class="wp-block-group">x</div>',
                ['is-layout-flow', 'wp-block-group-is-layout-flow'],
                [],
            ),
        );
    }

    public function testDoesNotRepeatAClassThatIsAlreadyThere(): void
    {
        self::assertSame(
            '<div class="a x b">x</div>',
            OpeningTag::addTo('<div class="a x">x</div>', ['a', 'b'], []),
        );
    }

    public function testDoesNotRepeatAClassWhenEveryClassIsAlreadyThere(): void
    {
        self::assertSame(
            '<div class="b a">x</div>',
            OpeningTag::addTo('<div class="b a">x</div>', ['a', 'b'], []),
        );
    }

    public function testNormalizesWhitespaceInTheTouchedClassAttribute(): void
    {
        self::assertSame(
            '<div class="a b c">x</div>',
            OpeningTag::addTo("<div class=\"  a \n b  \">x</div>", ['c'], []),
        );
    }

    public function testAddsAStyleAttributeWhenThereIsNone(): void
    {
        self::assertSame(
            '<div style="gap:1px;row-gap:2px">x</div>',
            OpeningTag::addTo('<div>x</div>', [], ['gap' => '1px', 'row-gap' => '2px']),
        );
    }

    public function testAppendsToAnExistingStyleWithoutTrailingSemicolon(): void
    {
        self::assertSame(
            '<div style="color:red;gap:1px">x</div>',
            OpeningTag::addTo('<div style="color:red">x</div>', [], ['gap' => '1px']),
        );
    }

    public function testAppendsToAnExistingStyleWithTrailingSemicolon(): void
    {
        self::assertSame(
            '<div style="color:red;gap:1px">x</div>',
            OpeningTag::addTo('<div style="color:red;">x</div>', [], ['gap' => '1px']),
        );
    }

    public function testAppendsToAStyleWithTrailingSemicolonAndWhitespace(): void
    {
        self::assertSame(
            '<div style="color:red;gap:1px">x</div>',
            OpeningTag::addTo('<div style=" color:red; ">x</div>', [], ['gap' => '1px']),
        );
    }

    public function testFillsAnEmptyStyleAttribute(): void
    {
        self::assertSame(
            '<div style="gap:1px">x</div>',
            OpeningTag::addTo('<div style="">x</div>', [], ['gap' => '1px']),
        );
    }

    public function testAddsClassesAndStylesTogether(): void
    {
        self::assertSame(
            '<div class="k a" id="i" style="gap:1px">x</div>',
            OpeningTag::addTo('<div class="k" id="i">x</div>', ['a'], ['gap' => '1px']),
        );
    }

    public function testSingleQuotedAttributesAreRewrittenWithDoubleQuotes(): void
    {
        self::assertSame(
            '<div class="a b" style="color:red;gap:1px">x</div>',
            OpeningTag::addTo("<div class='a' style='color:red'>x</div>", ['b'], ['gap' => '1px']),
        );
    }

    public function testUnquotedAttributesAreRewrittenWithDoubleQuotes(): void
    {
        self::assertSame(
            '<div class="a b" style="color:red;gap:1px">x</div>',
            OpeningTag::addTo('<div class=a style=color:red>x</div>', ['b'], ['gap' => '1px']),
        );
    }

    public function testAttributeNameMatchIsCaseInsensitiveAndKeepsTheWrittenCase(): void
    {
        self::assertSame(
            '<div CLASS="a b">x</div>',
            OpeningTag::addTo('<div CLASS="a">x</div>', ['b'], []),
        );
    }

    public function testAttributeWhoseNameEndsInClassIsNotTheClassAttribute(): void
    {
        self::assertSame(
            '<div data-class="z" class="a">x</div>',
            OpeningTag::addTo('<div data-class="z">x</div>', ['a'], []),
        );
    }

    public function testOtherAttributesAreLeftByteForByte(): void
    {
        self::assertSame(
            '<div data-x=\'raw "q"\'  title="a>b" hidden class="a b">x</div>',
            OpeningTag::addTo('<div data-x=\'raw "q"\'  title="a>b" hidden class="a">x</div>', ['b'], []),
        );
    }

    public function testGreaterThanInsideAQuotedValueDoesNotEndTheTag(): void
    {
        self::assertSame(
            '<div title="a>b" class="x y">t</div>',
            OpeningTag::addTo('<div title="a>b" class="x">t</div>', ['y'], []),
        );
    }

    public function testGreaterThanInsideASingleQuotedValueDoesNotEndTheTag(): void
    {
        self::assertSame(
            '<div title="x>y" class="a">t</div>',
            OpeningTag::addTo('<div title="x>y">t</div>', ['a'], []),
        );
        self::assertSame(
            "<div title='x>y' class=\"a\">t</div>",
            OpeningTag::addTo("<div title='x>y'>t</div>", ['a'], []),
        );
    }

    public function testSelfClosingTagKeepsItsClosing(): void
    {
        self::assertSame('<img src="a.png" class="c"/>', OpeningTag::addTo('<img src="a.png"/>', ['c'], []));
        self::assertSame('<br class="c" />', OpeningTag::addTo('<br />', ['c'], []));
    }

    public function testTagNamesWithDigitsAndDashesAreAccepted(): void
    {
        self::assertSame('<h3 class="a">x</h3>', OpeningTag::addTo('<h3>x</h3>', ['a'], []));
        self::assertSame('<my-el class="a">x</my-el>', OpeningTag::addTo('<my-el>x</my-el>', ['a'], []));
    }

    public function testLeadingWhitespaceIsPreserved(): void
    {
        self::assertSame(
            "\n\t  <div class=\"a\">x</div>",
            OpeningTag::addTo("\n\t  <div>x</div>", ['a'], []),
        );
    }

    public function testWhitespaceAndNewlinesBetweenAttributesAreAccepted(): void
    {
        self::assertSame(
            "<div\n  id=\"i\"\n  class=\"a b\"\n>x</div>",
            OpeningTag::addTo("<div\n  id=\"i\"\n  class=\"a\"\n>x</div>", ['b'], []),
        );
    }

    public function testOnlyTheFirstOpeningTagIsTouched(): void
    {
        self::assertSame(
            '<div class="a"><p class="k" style="x:y">x</p><div class="k"></div></div>',
            OpeningTag::addTo('<div><p class="k" style="x:y">x</p><div class="k"></div></div>', ['a'], []),
        );
    }

    public function testEveryByteAfterTheOpeningTagIsIdentical(): void
    {
        $rest = "Grüße 日本語 😀 &amp; <b class=\"x\">y</b>\r\n<!-- c -->  \n";

        self::assertSame(
            '<div class="a">' . $rest,
            OpeningTag::addTo('<div>' . $rest, ['a'], []),
        );
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function fragmentWithoutOpeningTagProvider(): iterable
    {
        yield 'empty' => [''];
        yield 'whitespace only' => ["  \n"];
        yield 'text' => ['plain text <div>x</div>'];
        yield 'text then tag' => ['x<div></div>'];
        yield 'html comment first' => ['<!-- c --><div>x</div>'];
        yield 'closing tag' => ['</div><div>x</div>'];
        yield 'doctype' => ['<!DOCTYPE html><div></div>'];
        yield 'processing instruction' => ['<?php echo 1; ?><div></div>'];
        yield 'tag name starting with digit' => ['<1div>x</div>'];
        yield 'lone angle bracket' => ['<'];
        yield 'unterminated tag' => ['<div class="a"'];
        yield 'unterminated quoted value' => ['<div class="a>x</div>'];
        yield 'garbage attribute' => ['<div "oops">x</div>'];
        yield 'attribute with equals and no value' => ['<div class=>x</div>'];
        yield 'slash in the middle of attributes' => ['<div / class="a">x</div>'];
    }

    #[DataProvider('fragmentWithoutOpeningTagProvider')]
    public function testFragmentWithoutAWellFormedOpeningTagIsReturnedUnchanged(string $html): void
    {
        self::assertSame($html, OpeningTag::addTo($html, ['a'], ['gap' => '1px']));
    }

    public function testNothingToAddReturnsTheInputUnchanged(): void
    {
        self::assertSame('<div  class = "a" >x</div>', OpeningTag::addTo('<div  class = "a" >x</div>', [], []));
        self::assertSame('plain', OpeningTag::addTo('plain', [], []));
    }

    public function testEscapesTheValueOfTheAttributeItTouches(): void
    {
        self::assertSame(
            '<div class="a&quot;b x">t</div>',
            OpeningTag::addTo("<div class='a\"b'>t</div>", ['x'], []),
        );
    }

    public function testAnEntityInAnExistingClassIsNotDoubleEscaped(): void
    {
        self::assertSame(
            '<div class="a&amp;b x">t</div>',
            OpeningTag::addTo('<div class="a&amp;b">t</div>', ['x'], []),
        );
    }

    public function testQuotesInAnExistingStyleStayEscaped(): void
    {
        self::assertSame(
            '<div style="background:url(&quot;a.png&quot;);gap:1px">t</div>',
            OpeningTag::addTo('<div style="background:url(&quot;a.png&quot;)">t</div>', [], ['gap' => '1px']),
        );
    }

    public function testAttributeThatIsNotTouchedKeepsItsOriginalEscaping(): void
    {
        self::assertSame(
            '<div title="a &amp; b &lt;" class="x">t</div>',
            OpeningTag::addTo('<div title="a &amp; b &lt;">t</div>', ['x'], []),
        );
    }

    public function testValueOfAnAddedAttributeIsEscaped(): void
    {
        self::assertSame(
            '<div style="content:&quot;&gt;">t</div>',
            OpeningTag::addTo('<div>t</div>', [], ['content' => '">']),
        );
    }

    /**
     * @return iterable<string, array{string, list<string>, array<string, string>, string}>
     */
    public static function attributeTextInsideAValue(): iterable
    {
        yield 'style text in a class value, styles added' => [
            '<div class="a style=b onmouseover=alert(1) x">t</div>',
            [],
            ['gap' => '1px'],
            '<div class="a style=b onmouseover=alert(1) x" style="gap:1px">t</div>',
        ];
        yield 'class text in a title value, classes added' => [
            '<div title="a class=b onmouseover=alert(1) x">t</div>',
            ['c'],
            [],
            '<div title="a class=b onmouseover=alert(1) x" class="c">t</div>',
        ];
        yield 'class text in a single-quoted value' => [
            "<div title='x class=\"b\" y'>t</div>",
            ['c'],
            [],
            "<div title='x class=\"b\" y' class=\"c\">t</div>",
        ];
        yield 'class text in an unquoted value, tag left as it is' => [
            '<div title=class=x>t</div>',
            ['c'],
            [],
            '<div title=class=x>t</div>',
        ];
        yield 'style text in an unquoted value, tag left as it is' => [
            '<div data-x=style=y>t</div>',
            [],
            ['gap' => '1px'],
            '<div data-x=style=y>t</div>',
        ];
        yield 'real class attribute after a value with class text' => [
            '<div title="class=b" class="a">t</div>',
            ['c'],
            [],
            '<div title="class=b" class="a c">t</div>',
        ];
        yield 'an attribute whose name ends in class' => [
            '<div data-class="x" class="a">t</div>',
            ['c'],
            [],
            '<div data-class="x" class="a c">t</div>',
        ];
        yield 'an attribute whose name ends in class, alone' => [
            '<div data-class="x">t</div>',
            ['c'],
            [],
            '<div data-class="x" class="c">t</div>',
        ];
        yield 'upper case attribute name keeps its case' => [
            '<div CLASS="a">t</div>',
            ['c'],
            [],
            '<div CLASS="a c">t</div>',
        ];
    }

    /**
     * @param list<string> $classes
     * @param array<string, string> $styles
     */
    #[DataProvider('attributeTextInsideAValue')]
    public function testNeverEditsAttributeTextInsideAnotherValue(
        string $html,
        array $classes,
        array $styles,
        string $expected,
    ): void {
        self::assertSame($expected, OpeningTag::addTo($html, $classes, $styles));
    }

    public function testKeepsAnAttributeWithoutAValue(): void
    {
        self::assertSame(
            '<div hidden class="c">t</div>',
            OpeningTag::addTo('<div hidden>t</div>', ['c'], []),
        );
    }

    public function testMergesAfterAnAttributeWithoutAValue(): void
    {
        self::assertSame(
            '<div hidden class="a c" data-x="1">t</div>',
            OpeningTag::addTo('<div hidden class="a" data-x="1">t</div>', ['c'], []),
        );
    }

    public function testMergesClassAndStyleTogether(): void
    {
        self::assertSame(
            '<div class="a b" style="color:red;gap:1px">t</div>',
            OpeningTag::addTo('<div class="a" style="color:red">t</div>', ['b'], ['gap' => '1px']),
        );
    }

    public function testAttributeReadsTheDecodedValue(): void
    {
        self::assertSame('a&b "c"', OpeningTag::attribute('<div id="a&amp;b &quot;c&quot;">x</div>', 'id'));
    }

    public function testAttributeReadsSingleQuotedAndUnquotedValues(): void
    {
        self::assertSame('one', OpeningTag::attribute("<div id='one'>", 'id'));
        self::assertSame('two', OpeningTag::attribute('<div id=two>', 'id'));
    }

    public function testAttributeIsNullWhenTheTagHasNone(): void
    {
        self::assertNull(OpeningTag::attribute('<div class="x">x</div>', 'id'));
    }

    public function testAttributeWithoutAValueIsAnEmptyString(): void
    {
        self::assertSame('', OpeningTag::attribute('<details open>', 'open'));
        self::assertSame('', OpeningTag::attribute('<div id="">', 'id'));
    }

    public function testAttributeNameIsMatchedWithoutRegardToCase(): void
    {
        self::assertSame('x', OpeningTag::attribute('<div ID="x">', 'id'));
    }

    public function testAttributeIsOfTheFirstTagOnly(): void
    {
        self::assertNull(OpeningTag::attribute('<div><span id="inner"></span></div>', 'id'));
    }

    public function testAttributeIsNotFoundInsideTheValueOfAnotherAttribute(): void
    {
        self::assertNull(OpeningTag::attribute('<div title=" id=&quot;fake&quot;">', 'id'));
        self::assertSame('real', OpeningTag::attribute('<div title=" id=fake" id="real">', 'id'));
    }

    public function testAttributeIsNullWhenTheFragmentDoesNotStartWithATag(): void
    {
        self::assertNull(OpeningTag::attribute('text <div id="x">', 'id'));
        self::assertNull(OpeningTag::attribute('', 'id'));
        self::assertNull(OpeningTag::attribute('<!-- id="x" -->', 'id'));
    }

    public function testAttributeSkipsLeadingWhitespace(): void
    {
        self::assertSame('x', OpeningTag::attribute("\n  <p id=\"x\">", 'id'));
    }

    public function testSetAttributeAddsAnAttributeAtTheEnd(): void
    {
        self::assertSame('<div class="a" id="x">y</div>', OpeningTag::setAttribute('<div class="a">y</div>', 'id', 'x'));
    }

    public function testSetAttributeReplacesTheValueInPlace(): void
    {
        self::assertSame(
            '<div id="new" class="a">y</div>',
            OpeningTag::setAttribute('<div id="old" class="a">y</div>', 'id', 'new'),
        );
    }

    public function testSetAttributeReplacesASingleQuotedOrUnquotedValue(): void
    {
        self::assertSame('<div id="n">', OpeningTag::setAttribute("<div id='o'>", 'id', 'n'));
        self::assertSame('<div id="n">', OpeningTag::setAttribute('<div id=o>', 'id', 'n'));
    }

    public function testSetAttributeEscapesTheValue(): void
    {
        $html = OpeningTag::setAttribute('<div>x</div>', 'title', '"><script>alert(1)</script>\'&');

        self::assertSame('<div title="&quot;&gt;&lt;script&gt;alert(1)&lt;/script&gt;&apos;&amp;">x</div>', $html);
        self::assertSame('"><script>alert(1)</script>\'&', OpeningTag::attribute($html, 'title'));
    }

    public function testSetAttributeKeepsASelfClosingEndAndTheRest(): void
    {
        self::assertSame('<img src="a" alt="b" /><p>x</p>', OpeningTag::setAttribute('<img src="a" /><p>x</p>', 'alt', 'b'));
    }

    public function testSetAttributeLeavesAFragmentWithoutATagAsItIs(): void
    {
        self::assertSame('text', OpeningTag::setAttribute('text', 'id', 'x'));
        self::assertSame('', OpeningTag::setAttribute('', 'id', 'x'));
    }

    public function testSetAttributeDoesNotTouchATextThatLooksLikeTheAttribute(): void
    {
        self::assertSame(
            '<div title="id=&quot;a&quot;" id="x">',
            OpeningTag::setAttribute('<div title="id=&quot;a&quot;">', 'id', 'x'),
        );
    }

    public function testSetAttributeKeepsLeadingWhitespace(): void
    {
        self::assertSame("\n<p id=\"x\">", OpeningTag::setAttribute("\n<p>", 'id', 'x'));
    }

    public function testRenameChangesTheNameOfTheFirstTagOnly(): void
    {
        self::assertSame(
            '<details class="a"><div>in</div></div>',
            OpeningTag::rename('<div class="a"><div>in</div></div>', 'div', 'details'),
        );
    }

    public function testRenameMatchesWithoutRegardToCaseAndKeepsLeadingWhitespace(): void
    {
        self::assertSame("\n<details open>x", OpeningTag::rename("\n<DIV open>x", 'div', 'details'));
    }

    public function testRenameKeepsAttributesAndASelfClosingEnd(): void
    {
        self::assertSame('<b data-x="1" />', OpeningTag::rename('<i data-x="1" />', 'i', 'b'));
    }

    public function testRenameIsNullWhenTheFirstTagIsAnotherElement(): void
    {
        self::assertNull(OpeningTag::rename('<section>x</section>', 'div', 'details'));
        self::assertNull(OpeningTag::rename('<divider>x</divider>', 'div', 'details'));
    }

    public function testRenameIsNullWhenThereIsNoTag(): void
    {
        self::assertNull(OpeningTag::rename('text', 'div', 'details'));
        self::assertNull(OpeningTag::rename('', 'div', 'details'));
        self::assertNull(OpeningTag::rename('</div>', 'div', 'details'));
    }
}
