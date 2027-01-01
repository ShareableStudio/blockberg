---
name: pr
description: Draft a GitHub pull request for the current branch — a title in the commit format and a description filled from the real commits and diff — then, on approval, push and open it with gh.
argument-hint: "[target-branch]"
disable-model-invocation: true
allowed-tools: Bash(git status *) Bash(git diff *) Bash(git log *) Bash(git branch *) Bash(git remote *) Bash(git rev-parse *) Bash(git fetch *) Bash(gh pr view *) Bash(gh pr list *) Read Grep Glob
---

# Pull request

Input: `$ARGUMENTS` — optional target branch (default `main`).

Follow `.claude/rules/git-commit-and-pr.md` §4 and `.claude/reference/pull-requests.md`.

## Steps

1. **Branches** — source: `git rev-parse --abbrev-ref HEAD`; on `main` → stop and offer to create a branch.
   `git fetch origin` first. Uncommitted changes: warn and ask whether to commit first (`/commit`).
   An open PR for this branch already (`gh pr view`)? Offer to update its description instead.
2. **Commits** — `git log --no-merges --format='%h %s' origin/<target>..HEAD`. A subject without an area tag is
   a **blocker**: list them and stop; offer to help reword (interactive rebase is run by the user).
3. **Diff** — `git diff --stat origin/<target>...HEAD`, then read the relevant parts. Detect:
   - Public API or storage-format changes → Breaking changes
   - `package.json` / `composer.json` dependency changes; any `@wordpress/*` change must be the whole set and
     the only change in the PR (`wordpress-packages.md`) — warn otherwise
   - An `editor` change without the matching adapter / example update (`architecture.md`) — warn
4. **Title** — rule format, describing the PR as a whole.
5. **Description**:
   - **Summary** — 2–5 lines on what the PR delivers; `Fixes #N` for issues the user named
   - **Changes** — grouped by package
   - **Breaking changes** — each one with what users must do, or "None"
   - **How it was verified** — only what was actually run in this session or stated by the user (`make test`
     output, `make editor-build`, an example app checked by hand). Nothing verified → say so
   - **Checklist** — tick only items you actually checked: tests pass · PHP 8.4-compatible (core: 8.2) · editor CSS scoped
     under `.blockberg` · adapters and examples updated · no upstream code copied
6. **Output** the title and description in separate fenced blocks.
7. **Open** — ask before `git push -u origin <branch>` and before `gh pr create --base <target> --title … --body-file …`.
   Never force-push without explicit approval. Report the PR URL.
