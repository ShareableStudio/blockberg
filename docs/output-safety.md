# Output safety

`Blockberg::render()` outputs block HTML that was saved through an ordinary form field. The editor only
produces safe markup, but nothing forces a request to come from the editor: anyone who can submit the form can
save `<script>`, `onerror="…"` attributes or `javascript:` links, and the renderer would serve them to every
visitor (stored XSS).

## Decide which case your app is

| Who writes content | What to do |
|--------------------|------------|
| Only trusted people (admins of your own site) | Nothing. The default outputs saved HTML exactly as stored, like WordPress does for its administrators |
| Anyone less than fully trusted (members, customers, a public form) | Turn on a sanitizer (below), or clean content yourself when it is saved |

Blockberg can't make this choice for you: it doesn't know your users or roles.

Only rendering cleans. The stored markup is never changed, so whatever gives you that markup back is not safe to print:
in Laravel `(string)`, `json_encode()`, `markup()` and `blocks()` of the cast.

## Turning on a sanitizer

Implement `Blockberg\Core\Renderer\SanitizerInterface` with a library such as Symfony
HtmlSanitizer or HTMLPurifier, and pass it to the renderer. The [Symfony package](../packages/symfony/README.md#output-safety)
has one ready, for Symfony HtmlSanitizer:

```php
use Blockberg\Core\Blockberg;

$html = Blockberg::render($post->content, $registry, $sanitizer);
```

```php
use Blockberg\Core\Parser\Block;
use Blockberg\Core\Renderer\SanitizerInterface;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

final class SymfonySanitizer implements SanitizerInterface
{
    private HtmlSanitizer $sanitizer;

    public function __construct()
    {
        $this->sanitizer = new HtmlSanitizer(
            (new HtmlSanitizerConfig())
                ->allowSafeElements()
                ->allowElement('button', ['type'])
                ->allowAttribute('class', '*')
                ->allowRelativeLinks()
                ->allowRelativeMedias()
                ->withMaxInputLength(-1),
        );
    }

    public function sanitize(string $html, Block $block): string
    {
        return $this->sanitizer->sanitizeFor('body', $html);
    }
}
```

What the renderer guarantees:

- **Each block's HTML is cleaned exactly once, as a whole fragment**, so its tags stay balanced. Inner blocks
  appear in it as opaque placeholder text (`blockberg-inner-<random>-0-`) and are cleaned in their own call;
  keep text as text and they come back in place. An inner block whose placeholder sat inside an element the
  sanitizer removed is removed with it
- **Inner blocks come back in text only.** One that was saved inside a tag, an attribute, a comment or an element such
  as `<textarea>` is left out: its quotes would turn cleaned text into markup
- **Not cleaned:** block delimiters (never output), dynamic block output (your own PHP code), what Blockberg writes for a
  video embed, an accordion and a table of contents (from cleaned HTML and checked values), and the layout
  classes and styles the renderer adds (they are added after cleaning and are allow-listed)
- Freeform HTML between blocks is cleaned too, with a `Block` whose name is null

## Configuring the sanitizer

Block markup relies on `class` attributes (`wp-block-*`, `has-*`, `align*`) and, for custom colours, sizes and
spacing, on inline `style` attributes. A sanitizer that strips them keeps the content safe but loses that
styling:

- Allow `class` on all elements
- Allow `style` only if your sanitizer filters CSS properties (HTMLPurifier does; Symfony HtmlSanitizer drops
  `style` unless you allow it, and then does not filter it). Losing custom styles is the safe default
- Allow `src`/`href` with `http`, `https` and relative URLs only. Symfony HtmlSanitizer drops relative ones unless you
  allow them, and with them the pictures uploaded to your own site
- Allow `button`: the heading of an accordion is saved as one. Without it the accordion loses its titles
- Symfony HtmlSanitizer cuts off what is longer than 20,000 characters. `withMaxInputLength(-1)` turns that off
- On PHP 8.2 and 8.3, Symfony HtmlSanitizer reads HTML with `masterminds/html5`. Use version 2.13.1 or newer: older ones
  have [known ways around a sanitizer](https://github.com/Masterminds/html5-php/security/advisories/GHSA-qx53-78cf-2vg2)
- `core/html` blocks hold arbitrary HTML by design: the `Block` argument lets you treat them more strictly

Blocks nested more than 200 deep are treated as text.

Cleaning on every render costs time. For busy pages, clean once when content is saved, or cache the rendered
HTML.
