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

use Blockberg\Core\Floe\EditorScriptInterface;

final class ScriptOnlyFloe implements EditorScriptInterface
{
    public function editorScript(): string
    {
        return '/floes/box.js';
    }
}
