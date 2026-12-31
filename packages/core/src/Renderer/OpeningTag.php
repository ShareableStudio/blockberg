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

namespace Blockberg\Core\Renderer;

/**
 * Adds classes and inline styles to the first opening tag of an HTML fragment, leaving every other byte alone.
 * Used for a block's wrapper element. A fragment that doesn't start with a well-formed opening tag (after
 * whitespace) is returned unchanged.
 *
 * @internal
 */
final class OpeningTag
{
    private const TAG = '~^(\s*)<([a-zA-Z][a-zA-Z0-9-]*)((?:\s+[^\s"\'>/=]+(?:\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s"\'=<>`]+))?)*)(\s*/?>)~';
    private const ATTRIBUTE = '~(\s)(%s)(\s*=\s*)(?:"([^"]*)"|\'([^\']*)\'|([^\s"\'=<>`]+))~i';

    /**
     * @param list<string> $classes class names, already safe (letters, digits, "-")
     * @param array<string, string> $styles CSS property => value, already validated
     */
    public static function addTo(string $html, array $classes, array $styles): string
    {
        if ($classes === [] && $styles === []) {
            return $html;
        }

        if (preg_match(self::TAG, $html, $tag) !== 1) {
            return $html;
        }

        [$whole, $space, $name, $attributes, $end] = $tag;

        if ($classes !== []) {
            $attributes = self::merge($attributes, 'class', static function (?string $current) use ($classes): string {
                $existing = $current === null ? [] : (preg_split('/\s+/', trim($current), -1, PREG_SPLIT_NO_EMPTY) ?: []);
                $added = array_values(array_diff($classes, $existing));

                return implode(' ', array_merge($existing, $added));
            });
        }

        if ($styles !== []) {
            $attributes = self::merge($attributes, 'style', static function (?string $current) use ($styles): string {
                $declarations = [];
                foreach ($styles as $property => $value) {
                    $declarations[] = $property . ':' . $value;
                }
                $current = $current === null ? '' : rtrim(trim($current), ';');

                return ($current === '' ? '' : $current . ';') . implode(';', $declarations);
            });
        }

        return $space . '<' . $name . $attributes . $end . substr($html, strlen($whole));
    }

    /**
     * @param callable(string|null): string $update gets the decoded current value, returns the new one
     */
    private static function merge(string $attributes, string $name, callable $update): string
    {
        $pattern = sprintf(self::ATTRIBUTE, preg_quote($name, '~'));

        if (preg_match($pattern, $attributes, $match, PREG_OFFSET_CAPTURE | PREG_UNMATCHED_AS_NULL) !== 1) {
            return $attributes . ' ' . $name . '="' . self::escape($update(null)) . '"';
        }

        $raw = $match[4][0] ?? $match[5][0] ?? $match[6][0] ?? '';
        $current = html_entity_decode($raw, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $replacement = $match[1][0] . $match[2][0] . '="' . self::escape($update($current)) . '"';

        return substr_replace($attributes, $replacement, $match[0][1], strlen($match[0][0]));
    }

    private static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
}
