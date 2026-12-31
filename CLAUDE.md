# Blockberg

Blockberg brings the WordPress Gutenberg block editor to other PHP frameworks: Symfony, Yii3 and Laravel. It is an
open-source project, developed in public on GitHub.

## Core idea

- We do NOT fork Gutenberg. The `@wordpress/*` npm packages are plain dependencies, pinned to exact versions.
- We write only the glue: the editor shell, the textarea bridge, the media/API adapters, a PHP parser and
  renderer, and thin framework adapters.
- Content is stored as serialized block HTML (the same format WordPress uses), in a normal text column.

## Repository layout

Monorepo. Each folder under `packages/` is one publishable package. **Status:** `core`, `editor` and the
`laravel`, `symfony` and `yii3` adapters are implemented with tests, each adapter with its example app. Update
this section as things land.

```
packages/
  editor/    @blockberg/editor   (npm)       JS bundle built on @wordpress/*
  core/      blockberg/core      (Composer)  parser, block registry, renderer
  symfony/   blockberg/symfony   (Composer)  Symfony bundle
  yii3/      blockberg/yii3      (Composer)  Yii3 adapter
  laravel/   blockberg/laravel   (Composer)  Laravel adapter
examples/    one demo app per framework
docs/
tools/wp-parity/  throwaway WordPress in Docker; captures real WP layout output as core test fixtures
docker/php/  PHP dev image (compose.yaml at the root)
```

### packages/editor

```
src/
  index.js      init(textarea, options) - the only public entry point; small, loads mount.js in the background
  mount.js      registers blocks and formats and renders the editor
  textarea.js   hides and restores the textarea
  options.js    validates init() options (docs/editor-options.md)
  Editor.jsx    BlockEditorProvider shell
  bridge.js     parse/serialize between blocks and the textarea value
  blocks.js     which core blocks are registered (D2), plus the core/missing and core/html fallbacks
  formats.js    inline formats (bold, italic, link ...) from @wordpress/format-library, minus those needing WordPress
  library.jsx   mediaLibrary option (function, or address of Blockberg Media): the button of the image and gallery blocks
  features.js   colour, font size and spacing settings the block sidebar offers
  classic.jsx   blockberg/classic: holds HTML stored without block comments, byte-for-byte (not wired in since the dev merge)
  rest-guard.js answers WordPress REST calls (core-data via api-fetch) locally, so blocks keep their ids (not wired in)
  media.js      mediaUpload adapter
  api.js        fetch wrapper (base URL, CSRF token)
  style.scss    scoped editor styles
dist/           blockberg.min.js (entry) + blockberg-*.min.js (the editor, loaded by the entry), blockberg.full.min.js
                (all in one file), blockberg.css, frontend.css
```

### packages/core

```
src/
  Parser/       BlockParser, BlockSerializer, Block (value object)
  Registry/     BlockRegistry, BlockTypeInterface
  Renderer/     Renderer, DynamicBlockInterface, LayoutSupport (layout classes WordPress adds at render time),
                SanitizerInterface (optional cleaning of saved HTML, docs/output-safety.md)
  Media/        UploadedMedia → MediaValidator (MediaLimits) → ValidatedMedia → MediaStorageInterface → MediaItem
  Exception/    one exception class per failure kind (block, block type, media, storage, validation)
  Asset/        TextDirection (@internal): is a locale right to left, so adapters load the -rtl.css builds
  Blockberg.php facade: parse(), render()
tests/
```

### Adapters

- `symfony`: `BlockbergBundle` (config tree), `config/` (services, routes imported by the app),
  `Form/BlockbergType` (form type) + `templates/form/blockberg_theme.html.twig`, `Twig/BlockbergExtension`
  (`blockberg_render` filter, runtimes `ContentRenderer` and `Twig/EditorAssetsRuntime`),
  `Controller/MediaController`, `Storage/SymfonyMediaStorage`, `Sanitizer/HtmlSanitizerSanitizer`, built editor
  assets in `public/` (git-ignored, installed by `assets:install`)
- `yii3`: `config/` (params, di, routes; merged by the `yiisoft/config` plugin), `Widget/BlockbergInput`,
  `Widget/BlockbergContent`, `Asset/BlockbergAsset` + `BlockbergContentAsset`, `Action/MediaUploadAction`,
  `Storage/YiiMediaStorage`, `ContentRenderer`, `Settings`, built editor assets in `dist/` (git-ignored)
- `laravel`: `BlockbergServiceProvider`, `config/blockberg.php`, `routes/blockberg.php` (web group: session + CSRF), Blade component `editor`,
  `Http/Controllers/MediaController`, `Casts/BlockContent`, `Storage/LaravelMediaStorage`

## Architecture, WordPress packages, licensing

These live in `.claude/rules/` so they load where they apply — read them, they are mandatory:

| Rule | Loaded | Covers |
|------|--------|--------|
| `architecture.md` | always | The five boundary rules (core knows no framework, adapters no block logic, editor no PHP framework, PHP users never need Node, never copy/patch Gutenberg), public API, storage format, dynamic blocks |
| `licensing.md` | always | GPL of `@wordpress/*` and of the built editor files (our source MIT), GPL if WordPress PHP is copied, **ask before copying any upstream code**, no "WordPress" in names |
| `wordpress-packages.md` | `packages/editor/**`, `package.json` | Usable vs avoided packages, `blocks.js` only (no unfiltered `registerCoreBlocks()`), exact pins, upgrade all together in a dedicated PR |
| `coding-style.md` | `**/*.php` | PSR-12, strict types, `Blockberg\` namespace, PHP 8.4–8.6 compatibility, errors, comments |
| `js-style.md` | `packages/editor/**` | ES modules, function components, one global, `.blockberg` CSS scoping |
| `git-commit-and-pr.md` | always | Commit subject `[Area] Feature \| What changed`, GitHub PRs |

## Conventions

- PHP: PSR-12, strict types, namespace root `Blockberg\`. Each package has its own `composer.json` and tests.
- **Supported frameworks: only the newest major** — Laravel 13, Symfony 8, Yii3. Older majors are not supported.
- **Supported PHP: 8.4 – 8.6** (`"php": ">=8.4.1 <8.7"`; Symfony 8 needs 8.4.1; Yii3 allows up to 8.5). Docker develops on 8.5 (Xdebug and pcov don't build on
  8.6 yet); CI must also run 8.4 to catch newer syntax.
- JS: ES modules, React function components, no globals other than `window.Blockberg.init`.
- Editor CSS must be scoped under a `.blockberg` wrapper so it cannot clash with a host admin theme.
- All packages share one version number and are released together.
- Keep the public API small: `Blockberg.init()` in JS, `Blockberg::parse()` and `Blockberg::render()` in PHP,
  plus one widget/component per adapter.

## Commands

Everything runs in Docker (`compose.yaml`: a `php` service with PHP 8.5 + Composer + Xdebug, a `node` service
with Node 24). Nothing needs PHP, Composer or Node on the host. `make help` lists the targets.

```
make build                          # build the PHP image (once, and after docker/php/Dockerfile changes)
make composer install               # root composer.json; packages/* linked as path repositories
make test                           # PHPUnit 11 (phpunit.xml.dist), all suites
make test packages/core             # core tests only
make test-coverage                  # HTML coverage in runtime/coverage
make cs-fix [files]                 # php-cs-fixer (.php-cs-fixer.php: PSR-12 + strict types)
make npm install                    # root package.json, npm workspaces (packages/editor)
make editor-build                   # wp-scripts build → packages/editor/dist/blockberg.min.js, blockberg.css
make npm run dev                    # wp-scripts watch mode
make npm run lint                   # ESLint + stylelint (@wordpress/scripts configs)
make shell                          # sh in the PHP container
make php <script>                   # run a PHP script in the container
make clear                          # remove containers and cache volumes
```

Make treats `-x` flags as its own, so commands with flags run through compose directly:
`docker compose run --rm php vendor/bin/phpunit --filter <name>`, `docker compose run --rm node npx prettier --check .`.

### Tooling notes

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

## Working with Claude Code

### Working style

- Make small, focused changes. Refine existing code rather than regenerating whole files.
- Show the plan and wait for approval before large edits, file deletions, dependency upgrades or anything
  touching release/publishing config.
- Prefer clean, readable code over clever or overly compact code.
- When a change in `editor` affects an adapter, update the adapter and the matching example app in the same PR.

### Skills — `.claude/skills/` (slash commands)

| Command | Use it to |
|---------|-----------|
| `/plan <task>` | Research every place to change, write a commit table + checklist (`runtime/plans/`), work through it, then `/review` and fix until done |
| `/review [files \| git range]` | Review code against the rules; severity-tagged report |
| `/refactor [files] [review report]` | Refactor strictly without behaviour change, optionally applying a `/review` report |
| `/commit [description]` | Commit staged changes as `[Area] Feature \| What changed` |
| `/pr [target-branch]` | Draft a GitHub PR from the real commits and diff; push and open it on approval |

The built-in `/code-review` and `/security-review` are unaffected.

### Agents — `.claude/agents/`

| Agent | Use it for |
|-------|------------|
| `developer` | Implementing a self-contained change in one or a few packages (writes code; may commit, never pushes or publishes unasked). Also the session's default agent (`.claude/settings.json` → `agent`) |
| `reviewer` | Reviewing a diff, branch or package against the rules (read-only; returns a severity report) |
| `test-generator` | Writing, fixing or reviewing PHPUnit tests; runs them and reports the real result |

### Ground rules

- New code follows `.claude/rules/`
- Don't reformat or restyle code you aren't otherwise changing
- Verify with `make test` (and `make editor-build` for editor changes), and state what was and was not verified
- Tests are written only by the `test-generator` agent: to add, fix or change a test, call it with the files
  under test and the cases to cover. When a test fails because the source is wrong, it reports it and the
  current agent fixes the source
- Commit only when asked; push, open PRs, tag or publish only when asked — this is a public repository
- `.claude/settings.json` is shared; personal permissions go in `.claude/settings.local.json` (git-ignored)
- `AGENTS.md` is a symlink to this file for other AI tools. On Windows, clone with `git config core.symlinks true`
- Hooks: every `.php` file Claude writes is checked with `php -l` (`.claude/hooks/php-lint.sh`, host PHP) and
  every `.js`/`.jsx` with ESLint once installed (`js-lint.sh`); `/commit` formats staged files with
  `.claude/hooks/format.sh`
