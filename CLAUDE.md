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

What each file and class is for: `.claude/reference/package-layout.md`.

## Architecture, WordPress packages, licensing

These live in `.claude/rules/` so they load where they apply — read them, they are mandatory:

- Always loaded: `architecture.md` (package boundaries, public API, storage format), `licensing.md` (**ask before
  copying any upstream code**), `git-commit-and-pr.md`
- Loaded with the files they cover: `coding-style.md` (PHP), `js-style.md` and `wordpress-packages.md` (`packages/editor`)

## Conventions

- PHP: PSR-12, strict types, namespace root `Blockberg\`. Each package has its own `composer.json` and tests.
- **Supported frameworks: only the newest major** — Laravel 13, Symfony 8, Yii3. Older majors are not supported.
- **Supported PHP: 8.4 – 8.6, and 8.2 – 8.6 for `core`** (`"php": ">=8.4.1 <8.7"`, core `">=8.2 <8.7"`; Symfony 8 needs 8.4.1; Yii3 allows up to 8.5). Docker develops on 8.5 (Xdebug and pcov don't build on
  8.6 yet); CI must also run 8.4, and core on 8.2, to catch newer syntax.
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

## Testing

- PHP: PHPUnit 11, one `tests/` folder per package — `make test`
- JS: Jest 30 in `packages/editor`, `src/**/test/*.test.js` — `make npm test`
- Only the `test-generator` agent writes tests (see Ground rules)

## Working with Claude Code

### Working style

- Make small, focused changes. Refine existing code rather than regenerating whole files.
- Show the plan and wait for approval before large edits, file deletions, dependency upgrades or anything
  touching release/publishing config.
- Prefer clean, readable code over clever or overly compact code.
- When a change in `editor` affects an adapter, update the adapter and the matching example app in the same PR.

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
- Detail that only some tasks need goes in `.claude/reference/<topic>.md` with a row below, not in this file. Don't
  import such a file with `@`: that loads it into every session

## Where to find more

Open the file when the task needs it:

| Topic | File |
|---|---|
| Files and classes of each package | `.claude/reference/package-layout.md` |
| Composer, webpack, caches, test setup, CI, publishing | `.claude/reference/tooling.md` |
| Branches, PR title and description, review and merging | `.claude/reference/pull-requests.md` |
| Rules, skills, agents, hooks | `.claude/reference/claude-workflow.md` |
