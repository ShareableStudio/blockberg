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

namespace Blockberg\Core\Parser;

/**
 * Parses serialized block HTML (the format the block editor saves) into a list of blocks.
 *
 * Delimiters are HTML comments: `<!-- wp:name {"json":"attrs"} -->` … `<!-- /wp:name -->`, or the void form
 * `<!-- wp:name /-->`. A name without a namespace is in `core/` (`wp:paragraph` is `core/paragraph`).
 *
 * The parser never throws and never drops content. Anything it can't read as a block stays freeform HTML:
 * a delimiter with invalid JSON, a closer with no matching opener, and an opener that is never closed (from
 * that opener to the end of the document).
 */
final class BlockParser
{
    // A block delimiter. Groups: 1 closer slash, 2 name, 3 JSON attributes, 4 void slash.
    // The attributes can't contain `-->`, so a broken delimiter can't swallow the comments after it.
    private const DELIMITER = '~<!--\s+(/)?wp:([a-z][a-z0-9_-]*(?:/[a-z][a-z0-9_-]*)?)\s+'
        . '(?:(\{(?:(?!-->).)*?\})\s+)?(/)?-->~s';

    /** @var list<Block> */
    private array $output = [];

    /** @var list<array{name: string, attributes: array<string, mixed>, json: ?string, start: int, blocks: list<Block>, content: list<?string>}> */
    private array $stack = [];

    /**
     * @return list<Block>
     */
    public function parse(string $document): array
    {
        $this->output = [];
        $this->stack = [];

        preg_match_all(self::DELIMITER, $document, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE | PREG_UNMATCHED_AS_NULL);

        $cursor = 0;
        foreach ($matches as $match) {
            [$raw, $start] = $match[0];
            $isCloser = $match[1][0] !== null;
            $name = self::normalizeName((string) $match[2][0]);
            $json = $match[3][0] ?? null;
            $isVoid = ($match[4][0] ?? null) !== null;

            $attributes = $json === null ? [] : self::decodeAttributes($json);
            if ($attributes === null) {
                continue; // invalid JSON: the delimiter stays part of the surrounding text
            }

            $textBefore = substr($document, $cursor, $start - $cursor);
            $end = $start + strlen($raw);

            if ($isCloser) {
                if ($json !== null || $isVoid || !$this->closes($name)) {
                    continue; // not a closer we can match: plain text
                }
                $this->closeBlock($textBefore);
            } elseif ($isVoid) {
                $this->addText($textBefore);
                $this->addBlock(new Block($name, $attributes, [], [], $json));
            } else {
                $this->addText($textBefore);
                $this->stack[] = [
                    'name' => $name,
                    'attributes' => $attributes,
                    'json' => $json,
                    'start' => $start,
                    'blocks' => [],
                    'content' => [],
                ];
            }

            $cursor = $end;
        }

        if ($this->stack !== []) {
            // Unclosed opener: keep everything from the outermost one onwards as freeform HTML, untouched.
            $this->output[] = Block::freeform(substr($document, $this->stack[0]['start']));
            $this->stack = [];
        } else {
            $this->addText(substr($document, $cursor));
        }

        $output = $this->output;
        $this->output = [];

        return $output;
    }

    private function closes(string $name): bool
    {
        return $this->stack !== [] && $this->stack[array_key_last($this->stack)]['name'] === $name;
    }

    private function closeBlock(string $textBefore): void
    {
        $frame = array_pop($this->stack);
        assert($frame !== null);

        // Keep an empty string for `<!-- wp:x --><!-- /wp:x -->`, so it isn't mistaken for the void form.
        if ($textBefore !== '' || $frame['content'] === []) {
            $frame['content'][] = $textBefore;
        }

        $this->addBlock(new Block(
            $frame['name'],
            $frame['attributes'],
            $frame['blocks'],
            $frame['content'],
            $frame['json'],
        ));
    }

    private function addText(string $text): void
    {
        if ($text === '') {
            return;
        }

        if ($this->stack === []) {
            $this->output[] = Block::freeform($text);

            return;
        }

        $this->stack[array_key_last($this->stack)]['content'][] = $text;
    }

    private function addBlock(Block $block): void
    {
        if ($this->stack === []) {
            $this->output[] = $block;

            return;
        }

        $top = array_key_last($this->stack);
        $this->stack[$top]['blocks'][] = $block;
        $this->stack[$top]['content'][] = null;
    }

    private static function normalizeName(string $name): string
    {
        return str_contains($name, '/') ? $name : 'core/' . $name;
    }

    /**
     * The delimiter pattern only matches `{…}`, so valid JSON here is always an object (`{"0":"a"}` included).
     *
     * @return array<string, mixed>|null null when the JSON is invalid
     */
    private static function decodeAttributes(string $json): ?array
    {
        $decoded = json_decode($json, true);

        return is_array($decoded) ? $decoded : null;
    }
}
