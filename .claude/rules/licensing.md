# Licensing

Always loaded. Blockberg is public open source; a licensing mistake is expensive to undo.

- The Gutenberg JS packages (`@wordpress/*`) are dual-licensed GPL-2.0-or-later and MPL-2.0. We use them as
  npm dependencies only — never vendored or copied
- PHP code copied from WordPress core is GPL. If any is copied (for example `WP_Block_Parser`), the package
  containing it must be GPL-2.0-or-later
- **Before copying any upstream code — WordPress, Gutenberg or another project — stop and ask.** Prefer writing
  our own implementation. "Inspired by" is fine; pasted or line-by-line translated code is copying
- Do not use "WordPress" in package names, namespaces or branding. Describing compatibility in docs
  ("uses the WordPress block format") is fine
- A new dependency: check its licence is compatible before adding it, and name it in the PR description
