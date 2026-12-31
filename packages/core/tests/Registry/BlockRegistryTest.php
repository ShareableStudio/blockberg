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

namespace Blockberg\Core\Tests\Registry;

use Blockberg\Core\Blockberg;
use Blockberg\Core\Exception\BlockTypeException;
use Blockberg\Core\Registry\BlockRegistry;
use Blockberg\Core\Registry\BlockTypeInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class BlockRegistryTest extends TestCase
{
    public function testEmptyRegistryHasNothing(): void
    {
        $registry = new BlockRegistry();

        self::assertSame([], $registry->all());
        self::assertFalse($registry->has('core/paragraph'));
        self::assertNull($registry->get('core/paragraph'));
    }

    public function testRegisteredTypeCanBeFound(): void
    {
        $registry = new BlockRegistry();
        $type = self::type('core/paragraph');

        $registry->register($type);

        self::assertTrue($registry->has('core/paragraph'));
        self::assertSame($type, $registry->get('core/paragraph'));
        self::assertSame(['core/paragraph' => $type], $registry->all());
    }

    public function testUnknownNameIsNotFound(): void
    {
        $registry = new BlockRegistry([self::type('core/paragraph')]);

        self::assertFalse($registry->has('core/heading'));
        self::assertNull($registry->get('core/heading'));
    }

    public function testLookupsAreExactAndAddNoNamespace(): void
    {
        $registry = new BlockRegistry([self::type('core/paragraph')]);

        self::assertFalse($registry->has('paragraph'));
        self::assertNull($registry->get('paragraph'));
        self::assertFalse($registry->has('Core/paragraph'));
        self::assertFalse($registry->has('core/paragraph '));
    }

    public function testConstructorRegistersAnArrayInOrder(): void
    {
        $first = self::type('core/paragraph');
        $second = self::type('acme/call-out');
        $third = self::type('core/heading');

        $registry = new BlockRegistry([$first, $second, $third]);

        self::assertSame(
            ['core/paragraph' => $first, 'acme/call-out' => $second, 'core/heading' => $third],
            $registry->all(),
        );
        self::assertSame(['core/paragraph', 'acme/call-out', 'core/heading'], array_keys($registry->all()));
    }

    public function testConstructorAcceptsAGenerator(): void
    {
        $first = self::type('core/paragraph');
        $second = self::type('acme/call-out');
        $generator = (static function () use ($first, $second): \Generator {
            yield $first;
            yield $second;
        })();

        $registry = new BlockRegistry($generator);

        self::assertSame(['core/paragraph' => $first, 'acme/call-out' => $second], $registry->all());
    }

    public function testRegisterAppendsAfterConstructorTypes(): void
    {
        $registry = new BlockRegistry([self::type('core/paragraph')]);

        $registry->register(self::type('acme/call-out'));

        self::assertSame(['core/paragraph', 'acme/call-out'], array_keys($registry->all()));
    }

    #[DataProvider('validNames')]
    public function testAcceptsValidName(string $name): void
    {
        $registry = new BlockRegistry();
        $type = self::type($name);

        $registry->register($type);

        self::assertTrue($registry->has($name));
        self::assertSame($type, $registry->get($name));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function validNames(): iterable
    {
        yield 'core block' => ['core/paragraph'];
        yield 'dash in name' => ['acme/call-out'];
        yield 'underscore and digit' => ['my_plugin/block2'];
        yield 'single letters' => ['a/b'];
        yield 'dash and digit in namespace' => ['acme-2/x-1'];
    }

    #[DataProvider('invalidNames')]
    public function testRejectsInvalidNameAndRegistersNothing(string $name): void
    {
        $registry = new BlockRegistry();

        try {
            $registry->register(self::type($name));
            self::fail('Expected a BlockTypeException.');
        } catch (BlockTypeException $e) {
            self::assertStringContainsString($name, $e->getMessage());
        }

        self::assertSame([], $registry->all());
        self::assertFalse($registry->has($name));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidNames(): iterable
    {
        yield 'no namespace' => ['paragraph'];
        yield 'uppercase namespace' => ['Core/paragraph'];
        yield 'uppercase name' => ['core/Paragraph'];
        yield 'namespace starts with digit' => ['1acme/x'];
        yield 'name starts with digit' => ['acme/1x'];
        yield 'three parts' => ['a/b/c'];
        yield 'empty namespace' => ['/x'];
        yield 'empty name' => ['x/'];
        yield 'empty string' => [''];
        yield 'space in name' => ['core/para graph'];
        yield 'trailing newline' => ["core/x\n"];
        yield 'leading newline' => ["\ncore/x"];
        yield 'namespace starts with dash' => ['-acme/x'];
        yield 'name starts with underscore' => ['acme/_x'];
    }

    public function testRegisteringTheSameNameTwiceThrowsAndKeepsTheFirst(): void
    {
        $first = self::type('core/paragraph');
        $registry = new BlockRegistry([$first]);

        try {
            $registry->register(self::type('core/paragraph'));
            self::fail('Expected a BlockTypeException.');
        } catch (BlockTypeException $e) {
            self::assertStringContainsString('core/paragraph', $e->getMessage());
        }

        self::assertSame($first, $registry->get('core/paragraph'));
        self::assertSame(['core/paragraph' => $first], $registry->all());
    }

    public function testDuplicateInsideConstructorIterableThrows(): void
    {
        $this->expectException(BlockTypeException::class);
        $this->expectExceptionMessage('core/paragraph');

        new BlockRegistry([self::type('core/paragraph'), self::type('core/paragraph')]);
    }

    public function testInvalidNameInsideConstructorIterableThrows(): void
    {
        $this->expectException(BlockTypeException::class);
        $this->expectExceptionMessage('paragraph');

        new BlockRegistry([self::type('core/heading'), self::type('paragraph')]);
    }

    public function testExceptionIsAnInvalidArgumentException(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        (new BlockRegistry())->register(self::type('paragraph'));
    }

    public function testParsedBlockNameCanBeLookedUpDirectly(): void
    {
        $type = self::type('core/paragraph');
        $registry = new BlockRegistry([$type, self::type('acme/call-out')]);

        $blocks = Blockberg::parse('<!-- wp:paragraph --><p>Hello</p><!-- /wp:paragraph -->');

        self::assertCount(1, $blocks);
        self::assertSame('core/paragraph', $blocks[0]->name);
        self::assertTrue($registry->has($blocks[0]->name));
        self::assertSame($type, $registry->get($blocks[0]->name));
    }

    public function testParsedNamespacedBlockNameCanBeLookedUpDirectly(): void
    {
        $type = self::type('acme/call-out');
        $registry = new BlockRegistry([$type]);

        $blocks = Blockberg::parse('<!-- wp:acme/call-out {"tone":"info"} --><div>Hi</div><!-- /wp:acme/call-out -->');

        self::assertCount(1, $blocks);
        self::assertSame($type, $registry->get((string) $blocks[0]->name));
    }

    private static function type(string $name): BlockTypeInterface
    {
        return new class ($name) implements BlockTypeInterface {
            public function __construct(private readonly string $name)
            {
            }

            public function name(): string
            {
                return $this->name;
            }
        };
    }
}
