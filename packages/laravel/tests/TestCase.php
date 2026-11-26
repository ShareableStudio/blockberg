<?php

declare(strict_types=1);

namespace Blockberg\Laravel\Tests;

use Blockberg\Laravel\BlockbergServiceProvider;
use Orchestra\Testbench\TestCase as OrchestraTestCase;

abstract class TestCase extends OrchestraTestCase
{
    /**
     * @param \Illuminate\Foundation\Application $app
     *
     * @return list<class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [BlockbergServiceProvider::class];
    }
}
