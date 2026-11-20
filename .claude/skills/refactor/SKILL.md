---
name: refactor
description: Refactor-only mode for Blockberg code — apply the project rules, or exactly the issues listed in a /review report, without changing behaviour, the public API or the storage format.
argument-hint: "[files] [review report path or pasted report]"
disable-model-invocation: true
---

# Refactor (refactor-only mode)

Input: `$ARGUMENTS` — files to refactor, and optionally a `/review` report (a path, or pasted in the
conversation). If no files are given, ask.

Read the rules for the files in scope first (`.claude/rules/`); they define the target state.

This mode is strict:
- Refactor the code directly — no review commentary, no alternatives you don't apply, no architecture debate
- Preserve behaviour exactly

## Hard rules

- Never change the public API: `init()` and its options, `Blockberg::parse()` / `render()`, widget/component
  names and options, interface method signatures in `core`
- Never change the storage format or anything that alters parse/serialize output
- Don't delete a class or method unless instructed or it is provably unused (search the whole repo, including
  adapter config, DI definitions and JS imports). If unsure, keep it
- Extract duplicate code only when behaviour is 100% identical
- Moving code across packages is not a refactor if it crosses an `architecture.md` boundary the wrong way
- Never remove error handling or `console.error` for misconfiguration
- Layout: run `.claude/hooks/format.sh <files>` on the files you changed — only those

## Refactor-from-review mode

When a `/review` report is provided, it is the fix specification:

- Fix **only** issues listed in the report, **only** in the files it names
- Apply fixes in order **[CRITICAL] → [MAJOR] → [MINOR]**; ignore **[SUGGESTION]** entirely
- Skip an issue that is ambiguous, conflicts with another issue (skip both) or would break a hard rule above
- No new ideas and no cleanup outside the report's scope

## Verify

- The lint hooks check every PHP and JS file you write; fix anything they report
- Run `make test` (and `make editor-build` for editor changes) and report the real result
- Say which behaviour paths still need manual verification

## Output (mandatory)

1. Files changed (with a one-line summary each)
2. Skipped review issues — titles only, no discussion
3. Confirmation: no behaviour change, no public API or storage-format change, no unsafe deletion
