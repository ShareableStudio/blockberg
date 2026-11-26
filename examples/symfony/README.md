# Blockberg Symfony example

A fresh Symfony 7.4 app (`symfony/skeleton`) that uses the `blockberg/symfony` bundle: a `Post` entity whose
`content` is a plain text column, a form with `BlockbergType` and a page that renders the content with the
`blockberg_render` Twig filter. Plain Twig and a little inline CSS: no AssetMapper or Encore, nothing to build.

## Run it

From the repository root (Docker only, no PHP or Node on the host):

```
make editor-build           # builds packages/editor/dist (once, and after editor changes)
make symfony-example-setup  # copies the build into the bundle, composer install, SQLite schema, assets:install
make symfony-example        # serves http://localhost:8100
```

Log in with the in-memory demo user `demo@example.test` / `demo` (test credentials for this local example
only), then open **New post**.

`make symfony-example-setup` copies `packages/editor/dist` into the bundle's `public/` and installs it with
`php bin/console assets:install public` to `public/bundles/blockberg`. The bundle is required through a path
repository **with `symlink: false`** (a copy: symlinks made inside Linux containers break on Windows), so after
changing `packages/*` or rebuilding the editor run `make symfony-assets`, then
`composer reinstall blockberg/core blockberg/symfony` and `php bin/console assets:install public` in the example.

## What is ours, what is the skeleton

Everything not listed here is the Symfony skeleton and the recipes of the packages it requires
(twig-bundle, form, security-bundle, security-csrf, asset, orm-pack).

| File | Change |
|------|--------|
| `composer.json` | requires `blockberg/symfony` and `blockberg/core` (`@dev`) from the path repository `../../packages/*`; `minimum-stability: dev` with `prefer-stable`; `extra.symfony.docker: false` (no Docker recipes) |
| `.env.dist` | the environment, instead of a committed `.env` (Symfony reads `.env.dist` when there is no `.env`) |
| `.gitignore` | also ignores `.env`, `.env.dev` and `/public/uploads/` |
| `config/bundles.php` | registers `BlockbergBundle` (it has no Flex recipe yet) |
| `config/packages/blockberg.yaml` | the bundle configuration: uploads only for logged-in users (the default, written out) |
| `config/routes/blockberg.yaml` | imports the upload route `POST /blockberg/media` |
| `config/packages/doctrine.yaml` | SQLite in `var/data.db`, so no database server is needed |
| `config/packages/security.yaml` | the in-memory demo user, a form login, logout, and `/posts` behind `ROLE_USER` |
| `src/Entity/Post.php`, `src/Repository/PostRepository.php` | the post: `title`, `content` (text) |
| `src/Form/PostType.php` | `title` and `content` with `BlockbergType` |
| `src/Controller/PostController.php` | index, new, show, edit |
| `src/Controller/SecurityController.php` | the login page |
| `templates/` | the pages; `post/show.html.twig` outputs `{{ post.content\|blockberg_render }}` and loads `bundles/blockberg/frontend.css` |

The schema is created with `doctrine:schema:update --force` (no migrations: the example has one table).
