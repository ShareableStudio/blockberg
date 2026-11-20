<?php

declare(strict_types=1);

namespace Blockberg\Core\Tests;

use Blockberg\Core\Blockberg;
use Blockberg\Core\Parser\BlockParser;
use PHPUnit\Framework\TestCase;

final class BlockbergTest extends TestCase
{
    public function testParseReturnsBlocksFromSavedContent(): void
    {
        $blocks = Blockberg::parse('<!-- wp:paragraph --><p>Hi</p><!-- /wp:paragraph -->');

        self::assertCount(1, $blocks);
        self::assertSame('core/paragraph', $blocks[0]->name);
        self::assertSame('<p>Hi</p>', $blocks[0]->innerHtml);
    }

    public function testParseGivesTheSameResultAsTheParser(): void
    {
        $content = "<p>a</p>\n<!-- wp:spacer {\"height\":\"4px\"} /-->";

        self::assertEquals((new BlockParser())->parse($content), Blockberg::parse($content));
    }

    public function testParseOfEmptyStringIsEmptyList(): void
    {
        self::assertSame([], Blockberg::parse(''));
    }
}
