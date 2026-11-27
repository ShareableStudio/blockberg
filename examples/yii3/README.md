# Blockberg Yii3 example

A fresh Yii3 app (`yiisoft/app` 1.4) that uses the `blockberg/yii3` adapter: posts in SQLite with a `content`
text column, a form with the `BlockbergInput` widget and a page that renders the content with the
`BlockbergContent` widget. A demo login protects the pages and the upload route. Plain PHP views with a little
inline CSS: nothing to build.

## Run it

From the repository root (Docker only, no PHP or Node on the host):

```
make editor-build         # builds packages/editor/dist (once, and after editor changes)
make yii3-example-setup   # copies the build into the adapter, composer install, creates the SQLite table
make yii3-example         # serves http://localhost:8101
```

Log in with the demo user `demo@example.test` / `demo` (test credentials for this local example only), then
open **New post**.

The adapter is required through a path repository **with `symlink: false`** (a copy: symlinks made inside Linux
containers break on Windows), so after changing `packages/*` or rebuilding the editor run `make yii3-assets`,
then `composer reinstall blockberg/core blockberg/yii3` in the example. The asset manager publishes the editor
files to `public/assets/` on the first page that uses them.

## What is ours, what is the skeleton

Everything not listed here is the untouched `yiisoft/app` skeleton (its own Docker setup, Makefile, Codeception
tests and the home page are left as they are, but not used by this example).

| File | Change |
|------|--------|
| `composer.json` | requires `blockberg/yii3` and `blockberg/core` (`@dev`) from the path repository `../../packages/*`, plus `yiisoft/db-sqlite`, `yiisoft/user` and `yiisoft/auth`; `minimum-stability: dev` with `prefer-stable` |
| `.gitignore` | also ignores `/public/uploads/` |
| `config/common/params.php` | `blockberg/yii3.route.middlewares`: `UploadAuthentication` after the package's CSRF check, so only logged-in users can upload |
| `config/common/di/example.php` | the SQLite connection (`runtime/data.db`), the demo identity repository, the session for `CurrentUser` |
| `config/common/routes.php` | `/` redirects to the posts; login, logout; the post pages behind `Authentication` |
| `config/console/commands.php`, `src/Console/SetupCommand.php` | `./yii app:setup` creates the table |
| `src/Auth/` | the demo user and its repository; `UploadAuth` / `UploadAuthentication`: the session login for the upload route, answering guests with `401` JSON instead of a redirect |
| `src/Post/PostRepository.php` | the post table through `yiisoft/db` |
| `src/Web/Post/` | list, new, edit, show; `form.php` uses `BlockbergInput::widget()->name('content')->value(...)`, `show.php` uses `BlockbergContent::widget()->content(...)` |
| `src/Web/Login/` | the login form |
| `src/Web/Shared/Layout/Main/layout.php` | a plain layout that outputs the asset manager's files (Blockberg's widgets register theirs) |
