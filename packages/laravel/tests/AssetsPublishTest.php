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

namespace Blockberg\Laravel\Tests;

use Illuminate\Filesystem\Filesystem;

final class AssetsPublishTest extends TestCase
{
    private Filesystem $files;

    private string $dist;

    private bool $createdDist = false;

    private string $fixture;

    protected function setUp(): void
    {
        parent::setUp();

        $this->files = new Filesystem();
        $this->dist = dirname(__DIR__) . '/dist';
        $this->fixture = $this->dist . '/blockberg-test-fixture.js';

        if (!$this->files->isDirectory($this->dist)) {
            $this->files->makeDirectory($this->dist);
            $this->createdDist = true;
        }
    }

    protected function tearDown(): void
    {
        $this->files->delete($this->fixture);
        if ($this->createdDist) {
            $this->files->deleteDirectory($this->dist);
        }
        $this->files->deleteDirectory(public_path('vendor/blockberg'));

        parent::tearDown();
    }

    public function testPublishCopiesDistIntoThePublicDirectory(): void
    {
        $this->files->put($this->fixture, 'console.log("fixture");');
        $target = public_path('vendor/blockberg/blockberg-test-fixture.js');
        $this->assertFileDoesNotExist($target);

        $this->artisan('vendor:publish', ['--tag' => 'blockberg-assets'])->assertExitCode(0);

        $this->assertFileExists($target);
        $this->assertSame('console.log("fixture");', file_get_contents($target));
    }
}
