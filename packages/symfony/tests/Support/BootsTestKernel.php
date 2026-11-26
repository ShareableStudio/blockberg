<?php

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
