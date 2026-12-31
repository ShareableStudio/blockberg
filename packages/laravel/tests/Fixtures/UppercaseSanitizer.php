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

namespace Blockberg\Laravel\Tests\Fixtures;

use Blockberg\Core\Parser\Block;
use Blockberg\Core\Renderer\SanitizerInterface;

final class UppercaseSanitizer implements SanitizerInterface
{
    /** @var list<string> */
    public array $seen = [];

    public function sanitize(string $html, Block $block): string
    {
        $this->seen[] = $html;

        return strtoupper($html);
    }
}
