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
use Blockberg\Core\Exception\BlockTypeException;
use Blockberg\Core\Floe\FloeList;
use Blockberg\Core\Registry\BlockRegistry;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class FloeListTest extends TestCase
{
    public function testAnEmptyListHasNoScriptsAndNoBlocks(): void
    {
        $list = new FloeList();

        self::assertSame([], $list->editorScripts());
        self::assertSame([], $list->registry()->all());
    }

    public function testAFloeWithBothInterfacesGivesItsScriptAndItsBlocks(): void
    {
        $list = new FloeList([FloeFakes::both('/floes/note.js', FloeFakes::block('acme/note'))]);

        self::assertSame(['/floes/note.js'], $list->editorScripts());
        self::assertSame(['acme/note'], array_keys($list->registry()->all()));
    }

    public function testAScriptOnlyFloeAddsNoBlocksToTheRegistry(): void
    {
        $list = new FloeList([FloeFakes::script('/floes/box.js')]);

        self::assertSame(['/floes/box.js'], $list->editorScripts());
        self::assertSame([], $list->registry()->all());
    }

    public function testABlocksOnlyFloeAddsNoScript(): void
    {
        $list = new FloeList([FloeFakes::blocks(FloeFakes::block('acme/list'))]);

        self::assertSame([], $list->editorScripts());
        self::assertTrue($list->registry()->has('acme/list'));
    }

    public function testAFloeWithNeitherInterfaceIsAcceptedAndAddsNothing(): void
    {
        $list = new FloeList([FloeFakes::bare()]);

        self::assertSame([], $list->editorScripts());
        self::assertSame([], $list->registry()->all());
    }

    public function testScriptsAreInTheOrderOfTheFloes(): void
    {
        $list = new FloeList([
            FloeFakes::script('/floes/b.js'),
            FloeFakes::bare(),
            FloeFakes::both('/floes/a.js'),
            FloeFakes::script('/floes/c.js'),
        ]);

        self::assertSame(['/floes/b.js', '/floes/a.js', '/floes/c.js'], $list->editorScripts());
    }

    public function testBlocksAreRegisteredInTheOrderOfTheFloes(): void
    {
        $list = new FloeList([
            FloeFakes::blocks(FloeFakes::block('acme/second'), FloeFakes::block('acme/third')),
            FloeFakes::blocks(FloeFakes::block('acme/first')),
        ]);

        self::assertSame(['acme/second', 'acme/third', 'acme/first'], array_keys($list->registry()->all()));
    }

    public function testAGeneratorIsAcceptedAsInput(): void
    {
        $generate = static function (): \Generator {
            yield FloeFakes::script('/floes/one.js');
            yield FloeFakes::both('/floes/two.js', FloeFakes::block('acme/two'));
        };

        $list = new FloeList($generate());

        self::assertSame(['/floes/one.js', '/floes/two.js'], $list->editorScripts());
        self::assertTrue($list->registry()->has('acme/two'));
    }

    public function testAGeneratorIsReadOnceAndTheListCanBeUsedAgain(): void
    {
        $list = new FloeList((static function (): \Generator {
            yield FloeFakes::script('/floes/one.js');
        })());

        self::assertSame(['/floes/one.js'], $list->editorScripts());
        self::assertSame(['/floes/one.js'], $list->editorScripts());
    }

    /**
     * @return iterable<string, array{mixed, string}>
     */
    public static function notFloesProvider(): iterable
    {
        yield 'a class name' => [FloeFakes::class, 'string'];
        yield 'null' => [null, 'null'];
        yield 'an array' => [[], 'array'];
        yield 'an int' => [3, 'int'];
        yield 'an object that is not a Floe' => [new \stdClass(), 'stdClass'];
    }

    #[DataProvider('notFloesProvider')]
    public function testSomethingThatIsNotAFloeIsRefusedWithAClearMessage(mixed $value, string $type): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage(
            'A Floe must implement Blockberg\Core\Floe\FloeInterface, got ' . $type . '.',
        );

        new FloeList([FloeFakes::script('/floes/ok.js'), $value]);
    }

    public function testTwoFloesWithTheSameBlockFailWhenTheRegistryIsMade(): void
    {
        $list = new FloeList([
            FloeFakes::blocks(FloeFakes::block('acme/same')),
            FloeFakes::blocks(FloeFakes::block('acme/same')),
        ]);

        // The scripts still work: only the page that renders blocks cannot be made.
        self::assertSame([], $list->editorScripts());
        $this->expectException(BlockTypeException::class);
        $this->expectExceptionMessage('"acme/same" is already registered');

        $list->registry();
    }

    public function testABlockWithAnInvalidNameFailsWhenTheRegistryIsMade(): void
    {
        $list = new FloeList([FloeFakes::blocks(FloeFakes::block('no-namespace'))]);

        $this->expectException(BlockTypeException::class);

        $list->registry();
    }

    public function testEachCallMakesANewRegistry(): void
    {
        $list = new FloeList([FloeFakes::blocks(FloeFakes::block('acme/note'))]);

        self::assertNotSame($list->registry(), $list->registry());
        self::assertEquals($list->registry()->all(), $list->registry()->all());
    }

    public function testBlockbergRenderUsesTheBlocksOfTheFloes(): void
    {
        $list = new FloeList([FloeFakes::both('/floes/note.js', FloeFakes::block('acme/note', 'aside'))]);
        $content = "<p>Before</p>\n<!-- wp:acme/note {\"text\":\"Hello\"} /-->\n<p>After</p>";

        $html = Blockberg::render($content, $list->registry());

        self::assertSame("<p>Before</p>\n<aside>Hello</aside>\n<p>After</p>", $html);
    }

    public function testAttributesReachTheBlockUnescapedSoTheBlockHasToEscapeThem(): void
    {
        $list = new FloeList([FloeFakes::blocks(FloeFakes::block('acme/note'))]);

        $html = Blockberg::render('<!-- wp:acme/note {"text":"<img src=x onerror=alert(1)>"} /-->', $list->registry());

        self::assertSame('<p>&lt;img src=x onerror=alert(1)&gt;</p>', $html);
    }

    public function testWithoutTheFloesTheSameContentRendersNothingForAVoidBlock(): void
    {
        $content = '<!-- wp:acme/note {"text":"Hello"} /-->';

        self::assertSame('', Blockberg::render($content));
        self::assertSame('', Blockberg::render($content, (new FloeList([]))->registry()));
    }

    public function testAFloeListWithoutBlocksGivesAnEmptyRegistryThatRendersSavedHtml(): void
    {
        $registry = (new FloeList([FloeFakes::script('/floes/box.js')]))->registry();
        $content = "<!-- wp:acme/box -->\n<aside>Saved</aside>\n<!-- /wp:acme/box -->";

        self::assertInstanceOf(BlockRegistry::class, $registry);
        self::assertSame("\n<aside>Saved</aside>\n", Blockberg::render($content, $registry));
    }
}
