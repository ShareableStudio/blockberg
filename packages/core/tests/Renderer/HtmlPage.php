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

namespace Blockberg\Core\Tests\Renderer;

/**
 * Output of the renderer, parsed to see which elements it has.
 *
 * With PHP 8.4 and newer it is parsed as a browser does. PHP 8.2 and 8.3 have only the older DOMDocument, which knows
 * no HTML5 but reads the same elements from the markup of these tests.
 */
final class HtmlPage
{
    private readonly \DOMDocument|\Dom\HTMLDocument $document;

    public function __construct(string $html)
    {
        if (class_exists(\Dom\HTMLDocument::class)) {
            $this->document = \Dom\HTMLDocument::createFromString(
                '<!DOCTYPE html><body>' . $html,
                LIBXML_NOERROR | \Dom\HTML_NO_DEFAULT_NS,
            );

            return;
        }

        $this->document = new \DOMDocument();
        $this->document->loadHTML(
            '<!DOCTYPE html><html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body>'
            . $html,
            LIBXML_NOERROR,
        );
    }

    /**
     * @return list<\DOMElement|\Dom\Element> in document order
     */
    public function find(string $xpath): array
    {
        $query = $this->document instanceof \DOMDocument
            ? new \DOMXPath($this->document)
            : new \Dom\XPath($this->document);

        return iterator_to_array($query->query($xpath), false);
    }

    /**
     * An XPath condition for an element with the class.
     */
    public static function hasClass(string $class): string
    {
        return sprintf('contains(concat(" ", normalize-space(@class), " "), " %s ")', $class);
    }

    public function bodyHtml(): string
    {
        $html = '';
        foreach ($this->find('//body/node()') as $node) {
            $html .= $this->document->saveHtml($node);
        }

        return $html;
    }
}
