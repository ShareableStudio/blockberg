# Architecture Rules

Always loaded. These boundaries are the point of the design. Do not cross them; if a change seems to need
it, stop and ask.

1. **`core` knows no framework.** It defines interfaces (for example `MediaStorageInterface`); adapters
   implement them. No `Symfony\*`, `Yiisoft\*` or `Illuminate\*` imports anywhere in `packages/core`
2. **Adapters contain no block logic.** They only wire things up: assets, a form field, routes, storage.
   Parsing, rendering and block rules belong in `core`; if an adapter needs one, add it to `core` first
3. **`editor` knows no PHP framework.** Everything environment-specific (upload URL, CSRF token, locale,
   enabled blocks) arrives as options to `init()`. No framework-specific globals, selectors or endpoints
4. **PHP users never need Node.** Built `dist/` files are copied into each adapter's release
5. **Never copy or patch Gutenberg source into this repo.** If something is missing upstream, wrap or extend
   it from our side (see `licensing.md` for copying any upstream code at all)

## Public API

Keep it small, and treat any change to it as a breaking change for users:

- JS: `window.Blockberg.init(textarea, options)` — the only global, the only entry point
- PHP: `Blockberg\Blockberg::parse()` and `Blockberg::render()`
- One widget / component per adapter (`BlockbergType` form type in Symfony, `BlockbergInput` widget in Yii3, the `editor` Blade component in Laravel)

Anything else is internal. Mark PHP internals `@internal` when a class must be public for wiring only.

## Storage format

Content is stored as serialized block HTML — the same `<!-- wp:name {"attrs"} -->…<!-- /wp:name -->` format
WordPress uses — in a normal text column. `core`'s parser and the editor's serializer must round-trip it
unchanged: content saved by Blockberg opens in WordPress and vice versa.

"Unchanged" means byte-identical with LF line endings. Browsers submit textarea values with CRLF and the
frameworks normalize them back to LF (Symfony's `TextareaType` always does), as WordPress does when saving;
the editor serializes with LF. Adapters keep everything else as submitted: no trimming, no other rewriting.

## Dynamic blocks

Blocks WordPress renders in PHP (latest posts, query loop …) don't work unless `core` has a
`DynamicBlockInterface` renderer for them. Don't enable such a block in `blocks.js` without one.

## Cross-package changes

All packages share one version number and release together. When a change in `editor` affects an adapter,
update the adapter and its example app in the same PR.
