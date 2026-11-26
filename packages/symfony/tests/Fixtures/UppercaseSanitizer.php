<?php

declare(strict_types=1);

namespace Blockberg\Symfony\Tests\Fixtures;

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
