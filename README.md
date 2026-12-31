# Blockberg

The Gutenberg block editor for Symfony, Yii3 and Laravel apps.

Blockberg turns a plain `<textarea>` into the block editor and stores content as serialized block HTML, the
same format WordPress uses, in a normal text column. It uses the `@wordpress/*` npm packages as dependencies,
with no fork, and adds a framework-agnostic PHP parser and renderer plus a thin adapter per framework.

> **Status: early development.** Nothing is released yet.

## Packages

| Package | Registry | What |
|---------|----------|------|
| `@blockberg/editor` | npm | The editor bundle: `Blockberg.init(textarea, options)` |
| `blockberg/core` | Composer | Parser, block registry and renderer, no framework |
| `blockberg/symfony` | Composer | Symfony bundle: form type, Twig filter, media upload |
| `blockberg/yii3` | Composer | Yii3 widget, asset and media upload action |
| `blockberg/laravel` | Composer | Laravel Blade component, media upload, Eloquent cast |

PHP 8.4 – 8.6, with the newest major of each framework: Laravel 13, Symfony 8, Yii3 (Yii3 up to PHP 8.5). PHP users never need Node: the built editor ships inside each adapter.

## Development

Requires Docker only. See `make help`.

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
