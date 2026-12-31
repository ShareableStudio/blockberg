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

namespace Blockberg\Symfony\Tests\Twig;

use Blockberg\Symfony\Tests\Support\BootsTestKernel;
use Blockberg\Symfony\Twig\EditorAssetsRuntime;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

final class EditorAssetsRuntimeTest extends KernelTestCase
{
    use BootsTestKernel;

    /**
     * @param array<string, mixed> $config
     */
    #[DataProvider('stylesheetProvider')]
    public function testLoadsTheStylesheetForTheDirection(array $config, string $locale, string $stylesheet): void
    {
        static::bootKernel(['blockberg' => $config]);
        $this->pushRequest($locale);

        $html = static::getContainer()->get('test.twig')->createTemplate('{{ blockberg_editor_assets() }}')->render([]);

        self::assertStringContainsString('<link rel="stylesheet" href="/bundles/blockberg/' . $stylesheet . '">', $html);
        self::assertSame(1, substr_count($html, '<link rel="stylesheet"'));
        self::assertStringContainsString('<script src="/bundles/blockberg/blockberg.min.js"></script>', $html);
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string, string}>
     */
    public static function stylesheetProvider(): iterable
    {
        yield 'right-to-left request locale' => [[], 'ar', 'blockberg-rtl.css'];
        yield 'left-to-right request locale' => [[], 'en', 'blockberg.css'];
        yield 'true forces right to left' => [['rtl' => true], 'en', 'blockberg-rtl.css'];
        yield 'false forces left to right' => [['rtl' => false], 'ar', 'blockberg.css'];
    }

    public function testTheRtlSettingReachesTheContainerParameter(): void
    {
        static::bootKernel(['blockberg' => ['rtl' => true]]);

        self::assertTrue(static::getContainer()->getParameter('blockberg.rtl'));
    }

    public function testRtlIsNullByDefault(): void
    {
        static::bootKernel();

        self::assertNull(static::getContainer()->getParameter('blockberg.rtl'));
    }

    #[DataProvider('invalidRtlProvider')]
    public function testRejectsAnRtlSettingThatIsNotABooleanOrNull(mixed $rtl): void
    {
        $this->expectException(InvalidConfigurationException::class);

        static::bootKernel(['blockberg' => ['rtl' => $rtl]]);
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function invalidRtlProvider(): iterable
    {
        yield 'string' => ['yes'];
        yield 'int' => [1];
        yield 'array' => [['ar']];
    }

    public function testWithoutARequestOnlyTheSettingDecides(): void
    {
        $stack = new RequestStack();

        self::assertStringContainsString('blockberg.css', (new EditorAssetsRuntime(null, null, $stack))->assets());
        self::assertStringContainsString('blockberg-rtl.css', (new EditorAssetsRuntime(null, true, $stack))->assets());
        self::assertStringContainsString('blockberg.css', (new EditorAssetsRuntime(null, false, $stack))->assets());
    }

    public function testWithoutARequestStackItIsLeftToRightUnlessForced(): void
    {
        self::assertStringContainsString('"/bundles/blockberg/blockberg.css"', (new EditorAssetsRuntime())->assets());
        self::assertStringContainsString('"/bundles/blockberg/blockberg-rtl.css"', (new EditorAssetsRuntime(null, true))->assets());
    }

    private function pushRequest(string $locale): void
    {
        $request = Request::create('/');
        $request->setLocale($locale);
        static::getContainer()->get('test.request_stack')->push($request);
    }
}
