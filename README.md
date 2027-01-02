# Blockberg

[![Latest version](https://img.shields.io/packagist/v/blockberg/core)](https://packagist.org/packages/blockberg/core)
[![npm](https://img.shields.io/npm/v/@blockberg/editor)](https://www.npmjs.com/package/@blockberg/editor)
[![CI](https://img.shields.io/github/actions/workflow/status/ShareableStudio/blockberg/ci.yml?branch=main&label=CI)](https://github.com/ShareableStudio/blockberg/actions/workflows/ci.yml?query=branch%3Amain)
[![PHP](https://img.shields.io/packagist/dependency-v/blockberg/core/php)](https://packagist.org/packages/blockberg/core)

The Gutenberg block editor for Laravel, Symfony, Yii3 and Drupal, or PHP with no framework.

**[Try it in your browser](https://blockberg.dev/demo/)**, with nothing to install. Your text and files stay on your device.

![The editor: a page with a heading selected, its toolbar above it and its settings on the right](docs/images/editor.png)

Blockberg turns a plain `<textarea>` into the block editor and stores content as serialized block HTML, the
same format WordPress uses, in a normal text column. It uses the `@wordpress/*` npm packages as dependencies,
with no fork, and adds a framework-agnostic PHP parser and renderer plus a thin adapter per framework.

## Contents

- [Features](#features)
- [Screenshots](#screenshots)
- [Quick start](#quick-start)
- [Packages](#packages)
- [Documentation](#documentation)
- [Development](#development)
- [Credits](#credits)
- [License](#license)

## Features

**For the people who write**

- 27 blocks: text, pictures, galleries, video, audio, files, tables, columns, accordions and more
- A callout and a table of contents that keeps itself up to date
- Paste a YouTube or Vimeo address and it becomes a player
- Colours, sizes and spacing for each block, with undo and redo
- See and edit the content as on a tablet or a phone
- Upload pictures, or choose them from [Blockberg Media](https://github.com/ShareableStudio/blockberg-media)

**For your app**

- One form field: a Blade component, a Symfony form type or a Yii3 widget
- Content stays in your own database, in one text column. No extra tables
- PHP renders the page, so visitors load no editor script
- [Blockberg Floes](docs/floes.md), our plugins: add blocks of your own, in the editor and in PHP
- Offer only the blocks you want, and translate the editor
- No Node: the built editor comes with the Composer package, or from a CDN

**Safe by default**

- The type of an upload is read from its content, and the file gets a new name
- Every upload needs a CSRF token
- A sanitizer you can turn on for content from people you don't know: [Output safety](docs/output-safety.md)

## Screenshots

| Choose a block | Choose a picture from Blockberg Media |
|---|---|
| ![The list of blocks, with a search field](docs/images/blocks.png) | ![The media library over the page, with one picture chosen](docs/images/media-library.png) |

## Quick start

### Laravel

```
composer require blockberg/laravel
php artisan vendor:publish --tag=blockberg-assets
php artisan storage:link
```

```blade
<form method="post" action="{{ route('posts.update', $post) }}">
    @csrf
    <x-blockberg::editor name="content" :value="old('content', $post->content)" />
    <button>Save</button>
</form>
```

Show it on a page:

```blade
<link rel="stylesheet" href="{{ asset('vendor/blockberg/frontend.css') }}">

@blockberg($post->content)
```

The full steps, and who may upload: [Laravel](packages/laravel/README.md), [Symfony](packages/symfony/README.md),
[Yii3](packages/yii3/README.md).

For Drupal 11.5 and 12, run `composer require blockberg/drupal` and follow
[its own README](https://github.com/ShareableStudio/blockberg-drupal#readme).

### PHP without a framework

```
composer require blockberg/core
```

The editor comes from npm, here through a CDN:

```html
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@blockberg/editor@1.3.1/dist/blockberg.css">
<script src="https://cdn.jsdelivr.net/npm/@blockberg/editor@1.3.1/dist/blockberg.min.js"></script>

<textarea id="content" name="content"><?= htmlspecialchars($content) ?></textarea>
<script>
    Blockberg.init(document.getElementById('content'));
</script>
```

Show it on a page, with `frontend.css` from the same folder:

```php
use Blockberg\Core\Blockberg;

echo '<div class="blockberg-content">' . Blockberg::render($content) . '</div>';
```

You can also copy the `dist` folder of the package to your site. Uploads need an address of your own that answers as
described in [Editor options](docs/editor-options.md#upload-response).

## Packages

| Package | Registry | What |
|---------|----------|------|
| [`@blockberg/editor`](https://www.npmjs.com/package/@blockberg/editor) | npm | The editor bundle: `Blockberg.init(textarea, options)` |
| [`blockberg/core`](https://packagist.org/packages/blockberg/core) | Composer | Parser, block registry and renderer, no framework |
| [`blockberg/symfony`](https://packagist.org/packages/blockberg/symfony) | Composer | Symfony bundle: form type, Twig filter, media upload |
| [`blockberg/yii3`](https://packagist.org/packages/blockberg/yii3) | Composer | Yii3 widget, asset and media upload action |
| [`blockberg/laravel`](https://packagist.org/packages/blockberg/laravel) | Composer | Laravel Blade component, media upload, Eloquent cast |
| [`blockberg/drupal`](https://packagist.org/packages/blockberg/drupal) | Composer | Drupal modules, in [their own repository](https://github.com/ShareableStudio/blockberg-drupal), under GPL-2.0-or-later |

PHP 8.4 – 8.6, with the newest major of each framework: Laravel 13, Symfony 8, Yii3 (Yii3 up to PHP 8.5). `blockberg/core` on its own runs on PHP 8.2 and newer. PHP users never need Node: the built editor ships inside each adapter.

## Documentation

- [Blocks](docs/blocks.md): what comes with Blockberg
- [Editor options](docs/editor-options.md)
- [Blockberg Floes](docs/floes.md): blocks of your own
- [Styles of the page](docs/frontend-css.md)
- [Upload safety](docs/upload-safety.md) and [Output safety](docs/output-safety.md): read them before you take content
  from people you don't know
- [Report a vulnerability](SECURITY.md)

## Development

Requires Docker only. See `make help` and [CONTRIBUTING.md](CONTRIBUTING.md).

```
make build            # PHP image
make composer install
make npm install
make editor-build
make test
```

## Author

Yang <yang@shareable.studio>, Shareable.Studio · <https://blockberg.dev>

## Credits

[Alan](https://github.com/alanly-20) wrote the first version of the Laravel, Symfony and Yii3 packages and their example apps.

## License

MIT, except the built editor bundle: `@blockberg/editor` (the `dist/` files, also shipped inside the adapters)
contains the GPL-2.0-or-later `@wordpress/*` packages and is distributed under GPL-2.0-or-later. Our own editor
source in `packages/editor/src` is MIT.
