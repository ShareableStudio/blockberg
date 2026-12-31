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

namespace Blockberg\Symfony\Tests\Support;

use Blockberg\Symfony\Tests\TestKernel;
use Symfony\Component\HttpKernel\KernelInterface;

/**
 * For KernelTestCase / WebTestCase subclasses: `static::bootKernel([...TestKernel options...])`.
 */
trait BootsTestKernel
{
    /**
     * @param array<string, mixed> $options
     */
    protected static function createKernel(array $options = []): KernelInterface
    {
        return new TestKernel($options);
    }
}
