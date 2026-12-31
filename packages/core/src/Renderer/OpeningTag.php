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
    private const TAG = '~^([ \t\n\r\f]*)<([a-zA-Z][a-zA-Z0-9-]*)((?:[ \t\n\r\f]+[^\s"\'>/=]+(?:[ \t\n\r\f]*=[ \t\n\r\f]*(?:"[^"]*"|\'[^\']*\'|[^\s"\'=<>`]+))?)*)([ \t\n\r\f]*/?>)~';

    // One attribute, starting where the one before it ended: 1 space, 2 name, 3-5 value. Never search the attributes
    // for a name: it could be text inside the value of another attribute.
    private const ATTRIBUTE = '~\G([ \t\n\r\f]+)([^\s"\'>/=]+)(?:[ \t\n\r\f]*=[ \t\n\r\f]*(?:"([^"]*)"|\'([^\']*)\'|([^\s"\'=<>`]+)))?~';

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
        preg_match_all(self::ATTRIBUTE, $attributes, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE | PREG_UNMATCHED_AS_NULL);

        foreach ($matches as $match) {
            if (strcasecmp((string) $match[2][0], $name) !== 0) {
                continue;
            }

            $raw = $match[3][0] ?? $match[4][0] ?? $match[5][0] ?? '';
            $current = html_entity_decode($raw, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $replacement = $match[1][0] . $match[2][0] . '="' . self::escape($update($current)) . '"';

            return substr_replace($attributes, $replacement, $match[0][1], strlen((string) $match[0][0]));
        }

        return $attributes . ' ' . $name . '="' . self::escape($update(null)) . '"';
    }

    private static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
}
