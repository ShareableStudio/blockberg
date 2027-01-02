# Tooling, tests, CI and publishing

> Reference, read on demand: not loaded into every session. `CLAUDE.md` → *Where to find more* points here.

## Tooling notes

- Root `composer.json` (`blockberg/monorepo`, not published) requires `blockberg/core` from `packages/*` and the
  dev tools. An adapter is added to it (and its suite to `phpunit.xml.dist`) when the adapter gets code, so the
  root install doesn't pull Symfony, Yii3 and Laravel before they are needed
- Packages require each other as `"blockberg/core": "@dev"`. The release writes the version there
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
  dependencies, plus lowest dependencies on 8.4 and highest on 8.5; `core` on its own on 8.2 and 8.3; `style` (php-cs-fixer dry run); `editor`
  (npm lint + build, bundle sizes in the job summary); `composer` (`composer validate`, and every package's
  `require.php` must be `>=8.4.1 <8.7`, core `>=8.2 <8.7`); each adapter on its own with the newest framework major, on the lowest and highest PHP
- Line endings: `.gitattributes` checks out every text file with LF, also on Windows

## Publishing

- Development, issues and PRs happen only in this monorepo.
- Composer packages are published through read-only repositories, one per package, named `blockberg-core`,
  `blockberg-laravel`, `blockberg-symfony` and `blockberg-yii3`.
- `@blockberg/editor` goes to npm from the release workflow (job `npm`, `tools/release/npm.mjs`), with the same built files as
  the Composer packages. Test versions get the npm tag `next`

## Releasing

All packages have one version. The tag is the version: nothing in the repository has to be raised.

1. Cut `release/vX.Y.Z` from `main`. Fixes for the release go there
2. Write what changed in `CHANGELOG.md`, and raise the version in the CDN addresses of `README.md`
3. Tag test versions on that branch: `v1.1.0-alpha.1`, `.2` …, then `-rc.1`
4. When it is good, bring the branch to `main` and tag `vX.Y.Z` there

`.github/workflows/release.yml` does the rest: it refuses a tag on the wrong branch, runs CI, builds the packages
(`tools/release/build.mjs`), sends them to the read-only repositories (`tools/release/push.sh`) and makes the GitHub
release, then publishes the editor on npm. Packagist reads those repositories. Started by hand (Actions → Release → Run
workflow) it only builds; with a released tag in the field it only publishes that one on npm.

In a built package `@dev` is replaced by `^` and the version, tests are left out, and links to other folders lead to this
repository.

**Before the first release**, once:

- A fine-grained token of the organisation for the read-only repositories, with *Contents: read and write*, as the
  secret `SPLIT_TOKEN` of this repository
- On npmjs.com, in the settings of `@blockberg/editor`: GitHub Actions as trusted publisher, with `ShareableStudio`, `blockberg`
  and `release.yml`, allowed to run `npm publish`. There is no npm token
- After the first tag: submit each read-only repository on packagist.org

A tag that was published is never moved or used again: make the next one.
