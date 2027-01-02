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

use Blockberg\Core\Parser\Block;
use Blockberg\Core\Parser\BlockParser;
use Blockberg\Core\Registry\BlockRegistry;
use Blockberg\Core\Renderer\DynamicBlockInterface;
use Blockberg\Core\Renderer\Renderer;
use Blockberg\Core\Renderer\SanitizerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class VisibilityTest extends TestCase
{
    private const HIDDEN = '{"metadata":{"blockVisibility":false}}';

    public function testAHiddenBlockIsNotInThePage(): void
    {
        self::assertSame('<p>Shown</p>', trim($this->render(self::paragraph(self::HIDDEN, 'Secret') . self::paragraph('', 'Shown'))));
    }

    public function testAHiddenBlockTakesTheBlocksInItAlong(): void
    {
        $group = '<!-- wp:group ' . self::HIDDEN . ' --><div class="wp-block-group">' . self::paragraph('', 'Secret')
            . '</div><!-- /wp:group -->';

        self::assertSame('', $this->render($group));
    }

    public function testOnlyTheHiddenBlockInsideAnotherIsLeftOut(): void
    {
        $html = $this->render('<!-- wp:group --><div class="wp-block-group">' . self::paragraph('', 'One')
            . self::paragraph(self::HIDDEN, 'Secret') . self::paragraph('', 'Two') . '</div><!-- /wp:group -->');

        self::assertStringContainsString('<p>One</p><p>Two</p></div>', $html);
        self::assertStringNotContainsString('Secret', $html);
    }

    public function testRenderingOneHiddenBlockGivesNothing(): void
    {
        $block = (new BlockParser())->parse(self::paragraph(self::HIDDEN, 'Secret'))[0];

        self::assertSame('', (new Renderer())->renderBlock($block));
    }

    public function testTheTableOfContentsDoesNotNameAHiddenHeading(): void
    {
        $html = $this->render('<!-- wp:blockberg/table-of-contents /-->'
            . '<!-- wp:heading ' . self::HIDDEN . ' --><h2 class="wp-block-heading">Secret</h2><!-- /wp:heading -->'
            . '<!-- wp:group ' . self::HIDDEN . ' --><div class="wp-block-group"><!-- wp:heading --><h2>Secret too</h2>'
            . '<!-- /wp:heading --></div><!-- /wp:group -->'
            . '<!-- wp:heading --><h2 class="wp-block-heading">Shown</h2><!-- /wp:heading -->');

        self::assertStringContainsString('>Shown</a>', $html);
        self::assertStringNotContainsString('Secret', $html);
    }

    public function testABlockRenderedByPhpDoesNotGetTheHiddenBlocksInIt(): void
    {
        $type = new class () implements DynamicBlockInterface {
            public function name(): string
            {
                return 'demo/list';
            }

            public function render(Block $block, string $innerHtml): string
            {
                return implode(',', array_map(static fn (Block $inner): string => $inner->innerHtml, $block->innerBlocks));
            }
        };
        $blocks = (new BlockParser())->parse('<!-- wp:demo/list --><div>' . self::paragraph(self::HIDDEN, 'Secret')
            . self::paragraph('', 'Shown') . '</div><!-- /wp:demo/list -->');

        self::assertSame('<p>Shown</p>', (new Renderer(new BlockRegistry([$type])))->render($blocks));
    }

    public function testASanitizerDoesNotBringAHiddenBlockBack(): void
    {
        $sanitizer = new class () implements SanitizerInterface {
            public function sanitize(string $html, Block $block): string
            {
                return $html;
            }
        };
        $blocks = (new BlockParser())->parse('<!-- wp:group --><div>' . self::paragraph(self::HIDDEN, 'Secret')
            . self::paragraph('', 'Shown') . '</div><!-- /wp:group -->');
        $html = (new Renderer(sanitizer: $sanitizer))->render($blocks);

        self::assertStringContainsString('<p>Shown</p></div>', $html);
        self::assertStringNotContainsString('Secret', $html);
    }

    public function testABlockHiddenAtSomeWidthsGetsTheirClasses(): void
    {
        self::assertSame(
            '<p class="wp-block-hidden-mobile wp-block-hidden-tablet">Text</p>',
            $this->render(self::paragraph('{"metadata":{"blockVisibility":{"viewport":{"tablet":false,"mobile":false,"desktop":true}}}}', 'Text')),
        );
    }

    #[DataProvider('otherValues')]
    public function testAnythingElseLeavesTheBlockAsItIs(string $attributes): void
    {
        self::assertSame('<p>Text</p>', $this->render(self::paragraph($attributes, 'Text')));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function otherValues(): iterable
    {
        yield 'shown' => ['{"metadata":{"blockVisibility":true}}'];
        yield 'null' => ['{"metadata":{"blockVisibility":null}}'];
        yield 'no viewport' => ['{"metadata":{"blockVisibility":{}}}'];
        yield 'viewport is text' => ['{"metadata":{"blockVisibility":{"viewport":"mobile"}}}'];
        yield 'unknown viewport' => ['{"metadata":{"blockVisibility":{"viewport":{"\" onclick=\"x":false}}}}'];
        yield 'metadata is text' => ['{"metadata":"x"}'];
        yield 'only a name' => ['{"metadata":{"name":"Intro"}}'];
    }

    private static function paragraph(string $attributes, string $text): string
    {
        return '<!-- wp:paragraph ' . ($attributes === '' ? '' : $attributes . ' ') . '--><p>' . $text . '</p><!-- /wp:paragraph -->';
    }

    private function render(string $content): string
    {
        return (new Renderer())->render((new BlockParser())->parse($content));
    }
}
