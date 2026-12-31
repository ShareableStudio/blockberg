# Pull requests: branches, title, description, merging

> Reference, read on demand: not loaded into every session. `CLAUDE.md` → *Where to find more* points here.

Used by `/pr`. The rules that always apply are in `.claude/rules/git-commit-and-pr.md` §4.

Until the repository is public, finished work may go straight to `main` when the user says so, without a PR: `main`
can't be protected before that. From then on, every change goes through a PR.

## Branch, title and description

- Short-lived branches from `main`: `feature/<slug>`, `fix/<slug>`, `deps/<slug>`; always target `main`
- **PR title**: same format as a commit subject, describing the PR as a whole
- **PR description** sections: Summary · Changes (by package) · Breaking changes · How it was verified ·
  Checklist. Fill them from the real diff and commits, not guesses; "How it was verified" lists only what was
  actually run
- Link issues with `Fixes #N` so they close on merge

## Before merging

1. CI is green
2. Somebody other than the author has read it
3. The reader looked at: does it do what the description says and nothing else; public API and storage format;
   upload and permission checks; new dependencies and copied code (`licensing.md`)
4. Tests and docs cover what is new
5. A change that can be seen was tried in a browser

## Merging

**Rebase and merge**, or **Squash and merge** when the commits don't stand on their own. The history of `main`
is one straight line: merge commits are turned off in the repository settings.
