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

use PhpCsFixer\Config;
use PhpCsFixer\Finder;

// Example apps are framework skeletons (laravel/laravel …) with our code added: only our code follows this
// style; the generated skeleton files keep the framework's own style and are left out.
$finder = Finder::create()
    ->in([__DIR__ . '/packages', __DIR__ . '/examples'])
    ->exclude(['vendor', 'node_modules', 'dist', 'var'])
    ->notPath([
        '#^[^/]+/(bootstrap|config|public|routes|storage|tests|database/factories)/#',
        '#^[^/]+/app/(Providers/|Models/User\.php|Http/Controllers/Controller\.php)#',
        '#^[^/]+/database/migrations/0001_01_01_#',
        '#^[^/]+/src/Kernel\.php$#',
        '#^[^/]+/(c3\.php$|src/(Environment\.php$|Shared/|Web/(HomePage|NotFound)/))#',
    ])
    ->notName('*.blade.php')
    ->append([__FILE__]);

return (new Config())
    ->setRiskyAllowed(true)
    ->setCacheFile(__DIR__ . '/runtime/cache/.php-cs-fixer.cache')
    ->setRules([
        '@PSR12' => true,
        'declare_strict_types' => true,
        'array_syntax' => ['syntax' => 'short'],
        'single_quote' => true,
        'trailing_comma_in_multiline' => ['elements' => ['arrays', 'arguments', 'parameters']],
        'no_unused_imports' => true,
        'ordered_imports' => ['imports_order' => ['class', 'function', 'const'], 'sort_algorithm' => 'alpha'],
        'global_namespace_import' => ['import_classes' => false, 'import_functions' => false],
        'header_comment' => [
            'header' => <<<'HEADER'
                This file is part of Blockberg.

                @copyright 2026 Shareable.Studio
                @author    Yang <yang@shareable.studio>
                @link      https://blockberg.dev
                @license   MIT (see LICENSE)
                HEADER,
            'comment_type' => 'PHPDoc',
            'location' => 'after_open',
            'separate' => 'both',
        ],
    ])
    ->setFinder($finder);
