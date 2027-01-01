# Working with Claude Code

> Reference, read on demand: not loaded into every session. `CLAUDE.md` → *Where to find more* points here.

## Rules — `.claude/rules/`

| Rule | Loaded | Covers |
|------|--------|--------|
| `architecture.md` | always | The five boundary rules (core knows no framework, adapters no block logic, editor no PHP framework, PHP users never need Node, never copy/patch Gutenberg), public API, storage format, dynamic blocks |
| `licensing.md` | always | GPL of `@wordpress/*` and of the built editor files (our source MIT), GPL if WordPress PHP is copied, **ask before copying any upstream code**, no "WordPress" in names |
| `wordpress-packages.md` | `packages/editor/**`, `package.json` | Usable vs avoided packages, `blocks.js` only (no unfiltered `registerCoreBlocks()`), exact pins, upgrade all together in a dedicated PR |
| `coding-style.md` | `**/*.php` | PSR-12, strict types, `Blockberg\` namespace, PHP 8.4–8.6 compatibility (core 8.2–8.6), errors, comments |
| `js-style.md` | `packages/editor/**` | ES modules, function components, one global, `.blockberg` CSS scoping |
| `git-commit-and-pr.md` | always | Commit subject `[Area] Feature \| What changed`, GitHub PRs |

## Skills — `.claude/skills/` (slash commands)

| Command | Use it to |
|---------|-----------|
| `/review [files \| git range]` | Review code against the rules; severity-tagged report |
| `/refactor [files] [review report]` | Refactor strictly without behaviour change, optionally applying a `/review` report |
| `/commit [description]` | Commit staged changes as `[Area] Feature \| What changed` |
| `/pr [target-branch]` | Draft a GitHub PR from the real commits and diff; push and open it on approval |

The built-in `/code-review` and `/security-review` are unaffected.

## Agents — `.claude/agents/`

| Agent | Use it for |
|-------|------------|
| `developer` | Implementing a self-contained change in one or a few packages (writes code; may commit, never pushes or publishes unasked). Also the session's default agent (`.claude/settings.json` → `agent`) |
| `reviewer` | Reviewing a diff, branch or package against the rules (read-only; returns a severity report) |
| `test-generator` | Writing, fixing or reviewing PHPUnit tests; runs them and reports the real result |

## Hooks and settings

- Hooks: every `.php` file Claude writes is checked with `php -l` (`.claude/hooks/php-lint.sh`, host PHP) and
  every `.js`/`.jsx` with ESLint once installed (`js-lint.sh`); `/commit` formats staged files with
  `.claude/hooks/format.sh`
