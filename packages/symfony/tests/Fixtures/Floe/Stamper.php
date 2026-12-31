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

namespace Blockberg\Symfony\Tests\Fixtures\Floe;

/**
 * A dependency of a Floe: the test gives it a value of its own, to show the container made the Floe.
 */
final class Stamper
{
    public function __construct(public readonly string $stamp = 'default-stamp')
    {
    }
}
