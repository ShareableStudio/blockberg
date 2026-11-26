# Blockberg Laravel example

A fresh Laravel 13 app (`laravel/laravel`) that uses the `blockberg/laravel` adapter: a `Post` model whose
`content` column is cast with `BlockContent`, a form with the `<x-blockberg::editor>` component and a page that
shows the rendered content. Plain Blade and a little inline CSS: no Vite, nothing needs `npm run build`.

## Run it

From the repository root (Docker only, no PHP or Node on the host):

```
make editor-build           # builds packages/editor/dist (once, and after editor changes)
make laravel-example-setup  # composer install, .env, key, SQLite, migrate --seed, storage:link, publish assets
make laravel-example        # serves http://localhost:8099
```

Log in with the seeded demo user `demo@example.test` / `demo` (test credentials for this local example only),
then open **New post**.

`make laravel-example-setup` copies `packages/editor/dist` into `packages/laravel/dist` and publishes it with
`php artisan vendor:publish --tag=blockberg-assets` to `public/vendor/blockberg`. The adapter is required
through a path repository **with `symlink: false`** (a copy: symlinks made inside Linux containers break on
Windows), so after changing `packages/*` or rebuilding the editor run `make laravel-assets`, then
`composer reinstall blockberg/core blockberg/laravel` (`update` does not copy again while the lock's reference
is unchanged) and `php artisan vendor:publish --tag=blockberg-assets --force` in the example.

## What is ours, what is the skeleton

Everything not listed here is the untouched Laravel skeleton.

| File | Change |
|------|--------|
| `composer.json` | requires `blockberg/laravel` and `blockberg/core` (`@dev`) from the path repository `../../packages/*`; `minimum-stability: dev` with `prefer-stable` |
| `.env.example` | `APP_URL=http://localhost:8099`, so uploaded file URLs (`/storage/...`) match the served port |
| `.gitignore` | also ignores `/public/vendor` (the published editor assets) |
| `app/Models/Post.php`, `database/migrations/*_create_posts_table.php` | the post: `title`, `content` (cast with `Blockberg\Laravel\Casts\BlockContent`) |
| `app/Http/Controllers/PostController.php` | index, create, store, show, edit, update |
| `app/Http/Controllers/LoginController.php` | a tiny login form with `Auth::attempt` (no Breeze or Jetstream) |
| `routes/web.php` | `login` route and the posts resource behind `auth`; the adapter's upload route also needs `auth` |
| `database/seeders/DatabaseSeeder.php` | the demo user |
| `resources/views/layouts`, `auth`, `posts` | the pages; the post form uses `<x-blockberg::editor name="content" :value="$post->content ?? ''" />`, the show page outputs `{{ $post->content }}` and loads `vendor/blockberg/frontend.css` |

The skeleton's `CLAUDE.md` and `AGENTS.md` were removed (they would shadow this repository's), and uploads go
to the `public` disk (`php artisan storage:link`).
