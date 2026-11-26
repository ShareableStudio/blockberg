# blockberg/yii3

The Gutenberg block editor for Yii3. An input widget turns a form field into the block editor, a content widget
renders the saved content, and a ready-made route stores media uploads in a public directory.

Content is stored as serialized block HTML (the format WordPress uses) in a normal text column. The editor ships
inside this package: you never need Node.

## Requirements

- PHP 8.2 - 8.5 (`yiisoft/assets` does not allow PHP 8.6 yet)
- A Yii3 application using `yiisoft/config` (such as `yiisoft/app`), with a router implementation (for example
  `yiisoft/router-fastroute`), sessions and `yiisoft/csrf`

## Installation

```
composer require blockberg/yii3
```

The config plugin merges the package's `params`, `di` and `routes` into your app. The layout must output the
asset manager's files, as `yiisoft/app`'s layout does:

```php
$this->addCssFiles($assetManager->getCssFiles());
$this->addJsFiles($assetManager->getJsFiles());
```

The editor files are published to `@assets` (`public/assets/`) on the first page that uses them.

## The input widget

```php
use Blockberg\Yii3\Widget\BlockbergInput;

<label for="content">Content</label>
<?= BlockbergInput::widget()
    ->name('Post[content]')
    ->id('content')
    ->value($post->content)
    ->editorOptions(['blocks' => ['core/paragraph', 'core/heading', 'core/image']]) ?>
```

| Method | |
|--------|--|
| `name(string)` | the field name (required) |
| `value(?string)` | the saved markup |
| `id(string)` | the textarea id; generated from the name when omitted |
| `attributes(array)` | extra textarea attributes |
| `editorOptions(array)` | `Blockberg.init()` options for this field |

The widget renders a textarea holding the serialized blocks and starts `Blockberg.init()` on it. Store the
submitted value as it is: don't trim it. Line endings are LF.

### Init options

The options passed to `Blockberg.init()` are, later winning:

1. the widget's defaults: `uploadUrl` (route `blockberg/media`), `csrf` (`{ header: 'X-CSRF-Token', token }` from
   `CsrfTokenInterface`), `maxUploadSize` and `allowedMimeTypes` (from the `media` params)
2. the `editor` params
3. `editorOptions()`

The UI language is not picked up automatically: set `locale` in the `editor` params (or per field). The full
list of options is in the editor's README (`@blockberg/editor`).

## Showing content

```php
use Blockberg\Yii3\Widget\BlockbergContent;

<?= BlockbergContent::widget()->content($post->content) ?>
```

It renders the markup with Blockberg's core renderer inside a `<div class="blockberg-content">` and registers
`frontend.css` (scoped to `.blockberg-content`). Empty content renders as an empty string.

## Media uploads

The editor sends files to `POST /blockberg/media` (route `blockberg/media`). The route's middlewares run first,
then the action validates the file with Blockberg's core validator (type, size, image dimensions) and stores it in
`media.directory` (default `@public/uploads/blockberg`) at `{year}/{month}/{hash}.{ext}`, served at `media.url`.
It answers the stored item as JSON, or `{"error": "…"}` with 422 or 500. Storage failures are logged.

**Add your authentication middleware.** Yii3 has no built-in login, so the route only checks CSRF by default:
anyone with a session could upload. Add the middleware that protects your admin pages, for example with
`yiisoft/user` and `yiisoft/auth`:

```php
// config/common/params.php
'blockberg/yii3' => [
    'route' => [
        'middlewares' => [Authentication::class],
    ],
],
```

`yiisoft/config` merges params recursively, so this list is added after the default one: the route runs
`CsrfTokenMiddleware`, then `Authentication`.

To store files elsewhere, implement `Blockberg\Core\Media\MediaStorageInterface` and define it in your DI config.

## Configuration

Every key of the `blockberg/yii3` params, with its default (`config/params.php` of this package):

```php
'blockberg/yii3' => [
    'route' => [
        'prefix' => '/blockberg',
        'middlewares' => [CsrfTokenMiddleware::class],
    ],
    'media' => [
        'directory' => '@public/uploads/blockberg',
        'url' => '@baseUrl/uploads/blockberg',
        'maxUploadSize' => 10485760,                 // bytes
        'allowedMimeTypes' => ['image/jpeg', 'image/png', 'image/gif', 'image/webp'],
        'maxWidth' => 10000,                         // pixels; null for no limit
        'maxHeight' => 10000,
    ],
    'sanitizer' => null,                             // container id of a SanitizerInterface
    'editor' => [],                                  // default Blockberg.init() options
],
```

## Output safety

Rendering outputs the saved HTML exactly as stored, like WordPress does for its administrators. That is fine when
only trusted people write content. If less trusted users can save content, set `sanitizer` to the container id of
a class implementing `Blockberg\Core\Renderer\SanitizerInterface` (for example one built on HTMLPurifier); it runs
in `BlockbergContent`. See [docs/output-safety.md](../../docs/output-safety.md).

## Example app

`examples/yii3` is a demo app using this package: `make yii3-example-setup` once, then `make yii3-example`, and
open http://localhost:8101.

## Licence

The PHP code of this package is MIT. The editor files in `dist/` (`blockberg.js`, `blockberg.css`,
`frontend.css`, ...) contain `@wordpress/*` code and are distributed under GPL-2.0-or-later.
