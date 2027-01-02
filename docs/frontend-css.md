# frontend.css contract

What `Blockberg::render()` outputs, and what `frontend.css` must style so rendered content looks the way it did
in the editor. `frontend.css` is built from this specification by `packages/editor` (`src/frontend.js`, `src/frontend.scss`, scoped by
`postcss/scope.js`) into `dist/frontend.css` and `frontend-rtl.css`.

Facts below were checked against `@wordpress/block-library` 12.2.0 and `@wordpress/block-editor` 20.1.0. The
versions pinned in `packages/editor` are the reference: re-check this document when they change.

## 1. Where the CSS applies

Every `frontend.css` rule is scoped under **`.blockberg-content`**, so it can't affect the rest of the host site.

- `Blockberg::render()` returns the blocks' HTML **without** a wrapper, so callers stay in control of markup
- Each adapter's render helper wraps it: `<div class="blockberg-content">…</div>` (Laravel `@blockberg`
  directive, Twig `blockberg_render` filter, Yii3 `BlockbergContent` widget)
- Calling `Blockberg::render()` directly: add the wrapper yourself to use `frontend.css`

## 2. Classes in the rendered HTML

### 2.1 Saved by the editor (passed through as-is)

The renderer outputs each block's saved HTML unchanged, so these come from the block's `save()` in
block-library: `wp-block-<name>` (for example `wp-block-image`, `wp-block-pullquote`), block-specific modifiers
(`has-nested-images`, `has-fixed-layout`, `is-style-<style>`, `has-drop-cap` …), and the block supports the
editor saves:

| Saved class | From |
|-------------|------|
| `has-text-align-{left,center,right}` | text alignment |
| `align{left,right,center,wide,full}` | block alignment |
| `has-text-color`, `has-background`, `has-link-color`, `has-border-color` | colour supports (custom value in an inline `style`) |
| `has-<slug>-color`, `has-<slug>-background-color`, `has-<slug>-gradient-background` | colour presets |
| `has-<slug>-font-size`, `has-custom-font-size` | font-size presets / custom size |
| `has-custom-border`, `has-custom-width` | border, button width |

Custom values (a picked colour, a typed font size, padding) are saved as inline `style` attributes and need no
CSS. Preset references inside styles look like `var(--wp--preset--color--<slug>)` and
`var(--wp--preset--spacing--<slug>)`.

### 2.2 Added by the renderer (layout support)

WordPress adds layout classes when it renders a page, not when the editor saves, and block-library's CSS
selects them. `Blockberg\Core\Renderer\LayoutSupport` adds them to the block's first tag, for the blocks with
layout support:

| Block | Default layout |
|-------|----------------|
| `core/group` | flow (the saved `layout` attribute usually says `constrained`, `flex` or `grid`) |
| `core/column`, `core/quote`, `core/details`, `core/accordion`, `core/accordion-item`, `core/accordion-panel` | flow |
| `core/cover` | flow, on its inner container (`wp-block-cover__inner-container`) instead of its first tag |
| `core/columns` | flex, no wrap |
| `core/buttons`, `core/gallery` | flex |

| Added | When |
|-------|------|
| `is-layout-{flow,constrained,flex,grid}` and `wp-block-<name>-is-layout-<type>` | always, from `layout.type` (none or `default` → `flow`; legacy `inherit` / `contentSize` → `constrained`) |
| `is-horizontal`, `is-vertical` | `layout.orientation` in the block's own `layout` |
| `is-content-justification-{left,center,right,space-between,stretch}` | `layout.justifyContent` in the block's own `layout` |
| `is-nowrap` | `layout.flexWrap: "nowrap"` in the block's own `layout` (not the type default: default columns get none) |

Per-block values become inline styles on the same tag:

| Inline style | From |
|--------------|------|
| `gap`, or `row-gap` / `column-gap` | `style.spacing.blockGap` on flex and grid |
| `--blockberg-block-gap` | `style.spacing.blockGap` on flow and constrained (vertical spacing between children) |
| `--blockberg-content-size`, `--blockberg-wide-size` | `layout.contentSize` / `layout.wideSize` on constrained |
| `grid-template-columns` | `layout.columnCount` (1–16) alone: fixed columns. `layout.minimumColumnWidth` (default `12rem`) alone: auto-fill columns. Both: auto-fill, at most that many columns, none narrower than the minimum |
| `align-items` in a row, `justify-content` in a stack | `layout.verticalAlignment` |
| `flex-grow`, or `flex-basis` with `box-sizing` (and `flex-shrink: 0`) | the width of any block in a row: `style.layout.selfStretch` and `flexSize`. Only plain lengths |
| `container-type: inline-size` | grids with auto-fill columns (as WordPress) |
| `--wp--style--unstable-gallery-gap` | gallery's column gap, which its CSS uses to size images |

Only allow-listed values become classes, and only plain lengths (`1.5rem`, `640px`, `0`) or spacing presets
become styles; anything else in saved content is ignored. `new LayoutSupport([])` turns this off.

**Not supported in 1.0** (falls back to the layout's default look): the
`has-global-padding` class (needs root padding settings), per-viewport layout overrides, and gallery's
per-instance `wp-block-gallery-<n>` class.

**Parity with WordPress is tested.** `packages/core/tests/Fixtures/wordpress-parity/` holds `do_blocks()` output of
our own snippets from WordPress 7.1.5 (Twenty Twenty-Five), captured with `tools/wp-parity`. The classes match
except the unsupported ones above; WordPress writes per-block values as generated `wp-container-*` CSS rules,
which our inline styles and the layout base styles (§3) reproduce. Re-capture when the pinned packages change.

### 2.3 Added by the renderer (hidden blocks)

"Hide" in the menu of a block saves `metadata.blockVisibility`:

| Saved | Rendered |
|-------|----------|
| `false` | nothing: the block and everything in it is left out, also from the table of contents and from the blocks a Floe gets |
| `{"viewport": {"mobile": false}}`, also `tablet` and `desktop` | the block, with the class `wp-block-hidden-<viewport>` on its first tag |

`frontend.css` hides the classes at the widths of WordPress: up to 480px, from there up to 782px, and above. The HTML is still
in the page, so this is for layout, not for secrets.

## 3. What frontend.css contains

1. **Block styles**: `build-style/<block>/style.css` from `@wordpress/block-library` for our block set
   only (about 54 KB unminified), plus `build-style/common.css` (`has-text-align-*`, `aligncenter`,
   legacy preset classes). Rules for features we don't support are left out (the image lightbox, its
   `--wp--lightbox-*` variables)
2. **Layout base styles**: written by us (not copied), from the layout definitions in `@wordpress/block-editor`
   (`src/_layout-defaults.scss`, shared with the editor canvas):

   | Selector | Rules |
   |----------|-------|
   | `.is-layout-flow > *`, `.is-layout-constrained > *` | vertical spacing: `margin-block-start: var(--blockberg-block-gap, var(--wp--style--block-gap))`, none on the first child |
   | `.is-layout-constrained > :not(.alignleft, .alignright, .alignfull)` | `max-width: var(--blockberg-content-size, <default>)`, centred |
   | `.is-layout-constrained > .alignwide` | `max-width: var(--blockberg-wide-size, <default>)` |
   | `.is-layout-flex` | `display: flex; flex-wrap: wrap; align-items: center; gap: var(--wp--style--block-gap)` |
   | `.is-layout-flex.is-vertical` | `flex-direction: column; align-items: flex-start` |
   | `.is-nowrap` | `flex-wrap: nowrap` |
   | `.is-content-justification-*` | `justify-content` (horizontal) or `align-items` (vertical) |
   | `.is-layout-grid` | `display: grid; gap: var(--wp--style--block-gap)` |
   | `> .alignleft`, `> .alignright`, `> .aligncenter` in flow/constrained | floats and centring |

   Each `--blockberg-*` property is reset on children (`.is-layout-* > * { --blockberg-block-gap: initial; … }`), so
   a value set on one container doesn't leak into nested ones
3. **Global-style values** WordPress would get from the theme, defined on `.blockberg-content`:

   | Variable / class | Used by | Default |
   |------------------|---------|---------|
   | `--wp--style--block-gap` | layout gaps, block-library (4 uses, fallback `0.5em`) | `24px` |
   | `--wp--style--unstable-gallery-gap` | gallery | on `.wp-block-gallery`: `var(--wp--style--gallery-gap-default, var(--gallery-block--gutter-size, var(--wp--style--block-gap, 0.5em)))`, as WordPress sets on every gallery (a custom gap overrides it inline) |
   | `--wp--style--block-background-padding` | blocks with a background | not defined: falls back to `1.25em 2.375em` |
   | `--wp--block-button--width` | button widths | not defined: set inline by the button's width setting |
   | content size / wide size defaults | constrained layout | `650px` / `1000px` (WordPress has none; themes set them) |
   | `--wp--preset--spacing--<slug>` | gap presets | the editor's spacing scale |
   | `--wp--preset--color--<slug>`, `has-<slug>-color`, `has-<slug>-background-color` | colour presets | the editor's palette |
   | `--wp--preset--font-size--<slug>`, `has-<slug>-font-size` | font-size presets | the editor's font sizes |

   The palette and font sizes are the editor's settings (`src/features.js`); it offers custom spacing only, no spacing presets: whatever presets the
   editor offers, `frontend.css` must define the same slugs. Hosts that change the presets override these
   variables and classes in their own CSS.

**Limitation:** a flow or constrained container nested in another one, with its own `blockGap`, uses that gap
for its own top margin too (CSS can't read the parent's value once the child redefines it; WordPress avoids
this with generated per-container rules). Containers without their own gap are not affected.

`frontend.css` also sets what themes usually style: the editor's default palette and font sizes
(`has-<slug>-color`, `has-<slug>-background-color`, `has-<slug>-font-size` and their `--wp--preset--*`
variables), default button colours, and the inner padding of groups with a background
(`src/_content-defaults.scss`, shared with the editor canvas so both look the same).

## 4. Scoping hazards

Prefixing block-library's CSS with `.blockberg-content` is not a plain prefix:

- `:root` (12 rules) and `:root :where(…)`: replace `:root` with `.blockberg-content`
- `:where(…)` (75 uses) keeps specificity at zero on purpose: put the prefix outside it, so specificity rises by
  exactly one class for every rule, consistently
- `html` / `body` selectors: none in the styles of our blocks today; fail the build if one appears
- RTL: build `frontend-rtl.css` the same way

## 5. Licence

block-library's CSS is GPL-2.0-or-later, like its JS, so `frontend.css` is GPL-2.0-or-later like the rest of the
built editor files (`licensing.md`). It is built from the npm package in `packages/editor`'s build, never copied
into the repository, and keeps their licence header.
