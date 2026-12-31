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

namespace Blockberg\Symfony\Tests\Sanitizer;

use Blockberg\Core\Parser\Block;
use Blockberg\Symfony\Sanitizer\HtmlSanitizerSanitizer;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

final class HtmlSanitizerSanitizerTest extends TestCase
{
    public function testDelegatesToTheSymfonySanitizer(): void
    {
        $sanitizer = $this->sanitizer();

        $html = $sanitizer->sanitize('<p onclick="x()">Hi<script>alert(1)</script></p>', new Block('core/paragraph'));

        self::assertSame('<p>Hi</p>', $html);
    }

    public function testKeepsPlainTextAsText(): void
    {
        self::assertSame('placeholder 1', $this->sanitizer()->sanitize('placeholder 1', new Block(null)));
    }

    private function sanitizer(): HtmlSanitizerSanitizer
    {
        return new HtmlSanitizerSanitizer(new HtmlSanitizer((new HtmlSanitizerConfig())->allowSafeElements()));
    }
}
