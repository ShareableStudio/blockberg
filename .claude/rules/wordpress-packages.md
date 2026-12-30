---
paths:
  - "packages/editor/**"
  - "package.json"
  - "package-lock.json"
---

# WordPress Packages

## Which packages

- **Usable standalone:** `block-editor`, `blocks`, `block-library`, `components`, `data`, `rich-text`, `hooks`,
  `i18n`, `compose`, `element`
- **Avoid:** `core-data`, `editor`, `edit-post`, `api-fetch`. They assume the WordPress REST API. Use our
  `api.js` fetch wrapper instead of `api-fetch`
- **One exception (D2):** blocks such as image pull in `core-data`, which calls the WordPress REST API through
  `api-fetch`. We import `api-fetch` only to install a fetch handler (`apiFetch.setFetchHandler`) that answers
  those calls locally, without the network and with a non-404 error, so blocks keep their saved attributes.
  Our own requests still go through `api.js`

## Blocks

- Register only the blocks listed in `src/blocks.js`. Never call `registerCoreBlocks()` with no filter: it
  bloats the bundle and includes blocks that need WordPress
- A block that WordPress renders in PHP (a dynamic block) needs a `DynamicBlockInterface` renderer in `core`
  before it can be enabled (`architecture.md`)

## Versions

- Pin exact versions (`"@wordpress/blocks": "15.2.0"`, never `^` or `~`). These packages break often and are
  strict about the React version
- `react` / `react-dom` match the version the pinned `@wordpress/element` expects
- Upgrade **all** `@wordpress/*` packages together, in a dedicated PR, and only after the user approves the
  plan. No other change in that PR
- Check bundle size (`dist/blockberg.full.min.js`) before and after adding a package or block; report the difference

## Extending

Missing something upstream? Wrap or extend it from our side — filters via `@wordpress/hooks`, our own
components around theirs. Never patch `node_modules` or copy their source (`licensing.md`).
