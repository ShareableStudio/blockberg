# Tooling, tests, CI and publishing

> Reference, read on demand: not loaded into every session. `CLAUDE.md` → *Where to find more* points here.

## Tooling notes

- Root `composer.json` (`blockberg/monorepo`, not published) requires `blockberg/core` from `packages/*` and the
  dev tools. An adapter is added to it (and its suite to `phpunit.xml.dist`) when the adapter gets code, so the
  root install doesn't pull Symfony, Yii3 and Laravel before they are needed
- Packages require each other as `"blockberg/core": "@dev"` for now. TODO: replace with the shared version
  constraint at the first release (release tooling decision)
- `packages/editor/webpack.config.js` changes the wp-scripts preset: `@wordpress/*` are **bundled** (the
  dependency-extraction plugin, which maps them to WordPress's `wp.*` globals, is removed) and the output is one
  `blockberg.min.js` + `blockberg.css` (+ `-rtl.css`), where `blockberg.min.js` loads the editor from `blockberg-*.min.js` next to it; `blockberg.full.min.js` is the same editor in one file. The in-browser media workers (`@wordpress/vips/worker`, `video-conversion/worker`,
  ~15 MB) are aliased to empty modules: they only run when WordPress sets `window.__clientSideMediaProcessing`
- `packages/editor/dist/` is git-ignored; CI builds it and copies it into each adapter's release
- JS formatting: `@wordpress/prettier-config` (tabs), ESLint: `@wordpress/scripts` flat config (`eslint.config.cjs`)
- Caches (Composer, npm, PHPUnit, php-cs-fixer) live in `runtime/cache/`
- Root `composer.json` sets `config.platform.php` to `8.4.1`, so `composer.lock` always resolves for the lowest
  supported PHP (Docker runs 8.5 and would otherwise lock versions 8.4 can't install). Keep it when updating

## Testing

- PHP: **PHPUnit 11**, one `tests/` folder per package, suites in the root
  `phpunit.xml.dist`, run through `make test`. Tests are written by the `test-generator` agent (conventions in
  `.claude/agents/test-generator.md`)
- JS: Jest 30 (plan decision D7) in `packages/editor` — `make npm test`; `jest.config.js` (jsdom, Babel with the WordPress preset); tests in `src/**/test/*.test.js`, written by the `test-generator` agent like the PHP tests
- CI (`.github/workflows/ci.yml`, on push to `main` and on PRs): PHPUnit on PHP 8.4–8.6 with the locked
  dependencies, plus lowest dependencies on 8.4 and highest on 8.5; `style` (php-cs-fixer dry run); `editor`
  (npm lint + build, bundle sizes in the job summary); `composer` (`composer validate`, and every package's
  `require.php` must be `>=8.4.1 <8.7`); each adapter on its own with the newest framework major, on the lowest and highest PHP
- Line endings: `.gitattributes` checks out every text file with LF, also on Windows

## Publishing

- Development, issues and PRs happen only in this monorepo.
- Composer packages are published through read-only split repositories (one per package), pushed by a GitHub
  Action on every commit and tag. Packagist points at the split repos.
- `@blockberg/editor` is published to npm directly from `packages/editor`.
