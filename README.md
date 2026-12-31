# Blockberg

The Gutenberg block editor for Symfony, Yii3 and Laravel apps.

Blockberg turns a plain `<textarea>` into the block editor and stores content as serialized block HTML, the
same format WordPress uses, in a normal text column. It uses the `@wordpress/*` npm packages as dependencies,
with no fork, and adds a framework-agnostic PHP parser and renderer plus a thin adapter per framework.

> **Status: alpha.** It works and is tested, but options and file names may still change before 1.0.

## Packages

| Package | Registry | What |
|---------|----------|------|
| `@blockberg/editor` | npm | The editor bundle: `Blockberg.init(textarea, options)` |
| `blockberg/core` | Composer | Parser, block registry and renderer, no framework |
| `blockberg/symfony` | Composer | Symfony bundle: form type, Twig filter, media upload |
| `blockberg/yii3` | Composer | Yii3 widget, asset and media upload action |
| `blockberg/laravel` | Composer | Laravel Blade component, media upload, Eloquent cast |

PHP 8.4 – 8.6, with the newest major of each framework: Laravel 13, Symfony 8, Yii3 (Yii3 up to PHP 8.5). PHP users never need Node: the built editor ships inside each adapter.

## Install

While the packages are alpha, Composer wants every one of them named:

```
composer require blockberg/laravel:^0.1@alpha blockberg/core:^0.1@alpha
```

The same for `blockberg/symfony` and `blockberg/yii3`. Then follow the README of the package:
[Laravel](packages/laravel/README.md), [Symfony](packages/symfony/README.md), [Yii3](packages/yii3/README.md).

What to read before content from people you don't know: [Output safety](docs/output-safety.md) and
[Upload safety](docs/upload-safety.md). Found a hole? See [SECURITY.md](SECURITY.md).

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

[Alan](https://github.com/duyduyly) wrote the first version of the Laravel, Symfony and Yii3 packages and their example apps.

## License

MIT, except the built editor bundle: `@blockberg/editor` (the `dist/` files, also shipped inside the adapters)
contains the GPL-2.0-or-later `@wordpress/*` packages and is distributed under GPL-2.0-or-later. Our own editor
source in `packages/editor/src` is MIT.
