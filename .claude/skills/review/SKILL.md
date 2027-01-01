---
name: review
description: Review Blockberg code against the rules in `.claude/rules/` — package boundaries, public API, storage format, licensing, PHP and JS style, WordPress package usage — and produce a severity-tagged report that /refactor can apply. Use when asked to review code, a package or a diff.
argument-hint: "[file | directory | git range]"
allowed-tools: Read Grep Glob Bash(git diff *) Bash(git log *) Bash(git show *) Bash(git status *)
---

# Code review

Scope: `$ARGUMENTS`.

- A file or directory → review those files
- A git range (`main..HEAD`, a commit sha) → review the changed files and focus on changed lines
- Empty → review uncommitted changes (`git diff HEAD` plus untracked files); if there are none, ask

Before reviewing, read the rules for the files in scope: `architecture.md`, `licensing.md` and
`git-commit-and-pr.md` always; `coding-style.md` for PHP; `js-style.md` and `wordpress-packages.md` for
`packages/editor`. They are the source of truth; the checklists below only tell you where to look.

This is review-only: **edit no files**.

## How to review

1. Identify each file's package and role (parser, renderer, registry, adapter widget, asset bundle, controller,
   editor shell, bridge, test).
2. Run the priority check, then the checklists that apply.
3. Read the whole file around a change, not just the hunk.
4. Verify each finding before reporting it. Prefer few, certain findings; if a rule doesn't cover a case, say so.

## Priority check (run first, never downgrade)

- A framework import (`Symfony\*`, `Yiisoft\*`, `Illuminate\*`) in `packages/core`, or block logic in an adapter →
  **[CRITICAL]**
- Framework-specific knowledge in `packages/editor` (hard-coded URLs, CSRF names, framework globals) →
  **[CRITICAL]**
- Copied or patched Gutenberg / WordPress source, or "WordPress" in a package name or namespace → **[CRITICAL]**
- A change to the public API or the storage format that isn't called out as breaking → **[CRITICAL]**
- Parser/serializer change that can lose or alter saved content (round-trip not exact) → **[CRITICAL]**
- XSS: user-controlled data rendered without escaping, or an upload endpoint without type/size checks or CSRF →
  **[CRITICAL]**

## Checklists

**Boundaries** — `core` defines interfaces, adapters implement them; adapters only wire assets, form field,
routes and storage; environment data reaches `editor` only via `init()` options; adapter + example updated with
an editor change

**PHP** — `declare(strict_types=1)`, `Blockberg\` namespaces, `final` / `readonly`, PHP 8.4-compatible syntax (core: 8.2)
(nothing 8.3+), interfaces over concrete adapter classes, no static per-request state, no debug output

**JS** — function components, no globals beyond `window.Blockberg.init`, `@wordpress/element` not `react`,
`__()` for strings, network only through `api.js`, textarea kept in sync by `bridge.js`

**WordPress packages** — only allowed packages, exact pinned versions, blocks only from `blocks.js` (no
unfiltered `registerCoreBlocks()`), no dynamic block without a `core` renderer, bundle-size impact noted

**CSS** — every selector under `.blockberg`, no bare element or `:root` selectors

**Tests** — new PHP behaviour has a PHPUnit test; parser changes have round-trip cases

## Output format

Start with a one-line summary: files reviewed and counts per severity. Then, most severe first:

````
### [SEVERITY] Issue title

**File:** `path/to/file:line`
**Rule violated:** short rule name and which rules file it comes from
**Current code:**
```php
// problematic snippet
```
**Suggested fix:**
```php
// corrected snippet
```
**Explanation:** why it matters.
````

Severity:
- **[CRITICAL]** must fix before merge — boundary violation, licensing, content loss, security, unflagged break
- **[MAJOR]** should fix — wrong package, missing test, unpinned dependency, unscoped CSS
- **[MINOR]** consider — style, docs, small cleanups
- **[SUGGESTION]** optional improvement (ignored by `/refactor`)

If nothing is found, say so plainly. Finish by telling the user they can run `/refactor <files> <this report>`.
