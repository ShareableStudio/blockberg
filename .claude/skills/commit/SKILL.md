---
name: commit
description: Create a commit from the staged changes with a message in the project format — area tag and feature path, issue references and breaking changes in the body.
argument-hint: "[short description]"
disable-model-invocation: true
allowed-tools: Bash(git status *) Bash(git diff *) Bash(git log *) Bash(.claude/hooks/format.sh)
---

# Commit

Input: `$ARGUMENTS` — optional short description of the change.

Follow `.claude/rules/git-commit-and-pr.md` exactly.

## Steps

1. **Inspect** — `git status --short`, `git diff --cached --stat`, `git diff --cached`.
   - Nothing staged: show the changed files and ask what to stage. Never `git add -A`; stage only the files the
     user confirms belong together.
   - Format: run `.claude/hooks/format.sh`. It formats the staged PHP (php-cs-fixer in Docker) and JS/SCSS
     (Prettier) files and stages them again, so check `git diff --cached --stat` after it. A formatter whose
     config doesn't exist yet is skipped. It fails on a file that also has unstaged edits, or on a formatter
     error: show the output and ask, never commit unformatted.
   - Staged changes span unrelated areas: propose a split and ask.
2. **Area tag** — derive from the paths using the rule's area table (`packages/<name>/` → that package;
   root tooling, Docker, `.claude/`, `CLAUDE.md` → `[Repo]`). Ask if two areas are equally plausible.
3. **Subject** — `[<Area>] <Feature> | <Sub-feature> | <What changed>`. Match how recent commits name the
   same feature (`git log -20 --format=%s`), so feature paths stay consistent.
4. **Body** — bullets when the change isn't obvious from the subject. Always list **breaking changes** when
   the diff touches the public API (`init()` options, `Blockberg::parse()`/`render()`, widget/component
   options), the storage format, or a minimum version. Add `Fixes #N` / `Refs #N` when the user named an issue.
5. **Show** the full message, then commit with a heredoc (`git commit -F - <<'EOF' … EOF`) so formatting is
   preserved. Keep any attribution trailers required by the session at the end.
6. **Report** the commit hash and subject (`git log --oneline -1`). Don't push.
