# Commit Message & Pull Request Rules

Always loaded. Applies to every commit Claude creates and every GitHub pull request (PR) it drafts.
Skills: `/commit` (commit from staged changes), `/pr` (draft / open a PR).

## 1) Commit subject format

No ticket ID. Issue references go in the body (`Fixes #12`, `Refs #34`).

```
[<Area>] <Feature> | <Sub-feature> | <What changed>
```

```
[Core] Parser | Keep Freeform HTML Between Blocks
[Editor] Bridge | Write Serialized Blocks On Every Change
[Laravel] Media | Store Uploads On The Configured Disk
```

- Exactly one `[<Area>]` tag, from the table below
- `<Feature> | <Sub-feature>` narrows from the package's feature to the specific part, separated by ` | `;
  as many levels as needed (usually 1–3), in Title Case
- `<What changed>`: the outcome — "Handle Self-Closing Blocks", not "update code" / "fix bug" / "wip"
- One line, ideally under 100 characters, no trailing period

### Area tags

| Tag          | Use for |
|--------------|---------|
| `[Editor]`   | `packages/editor/` — JS bundle, styles, `dist/` |
| `[Core]`     | `packages/core/` — parser, registry, renderer, media interfaces |
| `[Symfony]`  | `packages/symfony/` and `examples/symfony` |
| `[Yii3]`     | `packages/yii3/` and `examples/yii3` |
| `[Laravel]`  | `packages/laravel/` and `examples/laravel` |
| `[Docs]`     | `docs/`, READMEs |
| `[Deps]`     | A dependency upgrade on its own (e.g. all `@wordpress/*` together) |
| `[Repo]`     | Root tooling: `package.json`, `composer.json`, Docker, Makefile, CI, split/publish workflows, `CLAUDE.md`, `.claude/` |

A change in `editor` that also updates an adapter and its example (as `architecture.md` requires) takes the
area of the main change and names the others in the body. Otherwise, if a commit spans several areas, split it.

## 2) Commit body (optional, recommended for non-trivial changes)

Blank line after the subject, then short bullets (wrap at ~72 characters):

- Why the change was needed, when the subject doesn't make it obvious
- **Breaking changes** — always, when present: public API (`init()` options, `parse()`/`render()`, widget or
  component options), storage format, minimum PHP / framework / React version
- Issue references (`Fixes #12`)

Keep any attribution trailers required by the session at the end of the body.

## 3) One commit = one logical change

- Stage only related files; never `git add -A` blindly
- Don't mix reformatting with behaviour changes
- Don't commit `.env`, secrets, `vendor/`, `node_modules/`, `runtime/`, or `.claude/settings.local.json`

## 4) Pull requests (GitHub)

- Short-lived branches from `main`: `feature/<slug>`, `fix/<slug>`, `deps/<slug>`; always target `main`
- **PR title**: same format as a commit subject, describing the PR as a whole
- **PR description** sections: Summary · Changes (by package) · Breaking changes · How it was verified ·
  Checklist. Fill them from the real diff and commits, not guesses; "How it was verified" lists only what was
  actually run
- Link issues with `Fixes #N` so they close on merge
- Pushing and opening a PR are outward-facing on a public repo: ask before `git push` and before
  `gh pr create`, and never force-push without explicit approval
- Releases (tags, split repos, npm publish) are a separate step the user decides — never tag or publish
