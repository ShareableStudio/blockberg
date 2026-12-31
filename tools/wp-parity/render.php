<?php

/**
 * This file is part of Blockberg.
 *
 * @copyright 2026 Shareable.Studio
 * @author    Yang <yang@shareable.studio>
 * @link      https://blockberg.dev
 * @license   MIT (see LICENSE)
 */

// Runs inside WordPress (wp eval-file): renders every snippet with do_blocks() and stores the HTML and the
// generated layout CSS. See tools/wp-parity/README.md.

$out = [];
foreach (require '/work/snippets.php' as $name => $markup) {
    WP_Style_Engine_CSS_Rules_Store::remove_all_stores();
    $html = do_blocks($markup);
    $css = wp_style_engine_get_stylesheet_from_context('block-supports', ['prettify' => false]);
    $out[$name] = ['html' => trim($html), 'css' => $css];
}
$about = sprintf(
    'do_blocks() output of snippets.php from WordPress %s with the %s theme, captured %s with tools/wp-parity. '
    . 'Regenerate when the pinned @wordpress packages change.',
    get_bloginfo('version'),
    get_stylesheet(),
    gmdate('Y-m-d'),
);
file_put_contents(
    '/work/wordpress.json',
    json_encode(['_about' => $about, 'snippets' => $out], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n",
);
echo count($out), " rendered\n";
