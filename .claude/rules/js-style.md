---
paths:
  - "packages/editor/**"
---

# JS Coding Style

Mandatory for new and changed code in `packages/editor`. Never reformat code you are not otherwise changing.

- **ES modules**, React **function components** with hooks; no class components
- **No globals** other than `window.Blockberg.init`. Nothing else is attached to `window`
- `src/index.js` exports `init(textarea, options)` and is the only public entry point. Options are the only
  way environment data gets in (`architecture.md` rule 3): validate them at the top of `init()` and fail with a
  clear console error, not a blank editor
- The textarea stays the source of truth for the form: `bridge.js` parses its value on start and writes the
  serialized blocks back on every change, so a plain form submit saves the content
- Use `@wordpress/element` (`createElement`, `useState` …) rather than importing `react` directly, so the React
  version stays the one WordPress packages expect
- Use `@wordpress/i18n` (`__()`) for every user-visible string; locale data arrives via `init()` options
- All network calls go through `api.js` (base URL and CSRF token from options); never `fetch` directly elsewhere
- **CSS is scoped under `.blockberg`** (`style.scss`), so it can't clash with a host admin theme. No bare
  element selectors, no `:root` variables, no `!important` except to beat a WordPress style we can't scope
- Formatting by Prettier and linting by ESLint once configured (`.claude/hooks/format.sh`, `js-lint.sh`)
- No `console.log` left in committed code; `console.error` / `console.warn` only for real misconfiguration
