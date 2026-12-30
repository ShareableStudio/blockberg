# Licensing

Always loaded. Blockberg is public open source; a licensing mistake is expensive to undo.

- The Gutenberg JS packages (`@wordpress/*`) are GPL-2.0-or-later. Gutenberg is moving to GPL-or-MPL-2.0, but
  only contributions since 2021-04-15 are dual-licensed so far: don't rely on MPL. We use them as npm
  dependencies only — never vendored or copied
- Our own code is MIT everywhere, including `packages/editor/src`. The built editor files (`dist/blockberg*.js`,
  `blockberg.css`, `frontend.css`) contain `@wordpress/*` code, so they are distributed under GPL-2.0-or-later:
  `@blockberg/editor` (which publishes only `dist/`) is declared GPL-2.0-or-later, and adapters that ship
  `dist/` keep their PHP code MIT and carry the GPL notice for those files
- PHP code copied from WordPress core is GPL. If any is copied (for example `WP_Block_Parser`), the package
  containing it must be GPL-2.0-or-later
- **Before copying any upstream code — WordPress, Gutenberg or another project — stop and ask.** Prefer writing
  our own implementation. "Inspired by" is fine; pasted or line-by-line translated code is copying
- Do not use "WordPress" in package names, namespaces or branding. Describing compatibility in docs
  ("uses the WordPress block format") is fine
- A new dependency: check its licence is compatible before adding it, and name it in the PR description
