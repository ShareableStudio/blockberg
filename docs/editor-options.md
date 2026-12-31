# Editor options

`Blockberg.init(textarea, options)` turns a `<textarea>` into the block editor. Everything the editor needs from
your app (where to upload, the CSRF token, the language, which blocks) is passed in `options`. Every option is
optional: `Blockberg.init(textarea)` alone gives an editor with every supported block, in English, with image
upload turned off.

Framework adapters fill these options for you from their configuration; you only write them by hand when you
use `@blockberg/editor` directly.

```js
Blockberg.init( document.querySelector( '#post_content' ), {
	uploadUrl: '/blockberg/media',
	csrf: { header: 'X-CSRF-Token', token: 'k3j4…' },
	locale: 'de_DE',
	translations: { '': { domain: 'default', lang: 'de' }, Paragraph: [ 'Absatz' ] },
	blocks: [ 'core/paragraph', 'core/heading', 'core/image' ],
	maxUploadSize: 10485760,
	allowedMimeTypes: [ 'image/jpeg', 'image/png' ],
	placeholder: 'Start writing…',
	onChange: ( html ) => console.log( html.length ),
} );
```

## Options

| Option | Type | Default | What it does |
|--------|------|---------|--------------|
| `uploadUrl` | string | none: upload off | URL that image uploads are `POST`ed to, absolute or relative to the page. Without it, images can only be inserted by URL. The endpoint returns the upload response below |
| `mediaLibrary` | string, or `function ({ multiple, types })` | none: no button | A media library to choose from in the image and gallery blocks: the address of Blockberg Media, or a function that opens your own; see below. Needs `uploadUrl` too |
| `csrf` | `{ header: string, token: string }` | none | Header added to every request to `uploadUrl`, for example `{ header: 'X-CSRF-Token', token: '…' }` |
| `locale` | string | `'en'` | Editor language: `'de'`, `'de_DE'` and `'de-DE'` are all accepted |
| `translations` | object | none: English | Jed locale data, the object `@wordpress/i18n`'s `setLocaleData()` takes: `{ "": { "domain": "default", "lang": "de" }, "Original": [ "Translation" ] }` |
| `blocks` | string[] | every supported block | Which blocks the editor offers to insert (`'core/paragraph'`); content using other blocks still opens and saves unchanged. List inner blocks too (`core/list` needs `core/list-item`, `core/buttons` `core/button`, `core/columns` `core/column`, `core/gallery` `core/image`, `core/accordion` `core/accordion-item`, `core/accordion-heading` and `core/accordion-panel`). Supported: `core/paragraph`, `heading`, `list`, `list-item`, `quote`, `image`, `gallery`, `buttons`, `button`, `columns`, `column`, `group`, `separator`, `spacer`, `code`, `preformatted`, `table`, `details`, `accordion`, `accordion-item`, `accordion-heading`, `accordion-panel`, `pullquote`, `verse`, `media-text`, `cover`, `video`, `audio`, `file`, `embed`, `html` (all `core/`), `blockberg/callout`, `blockberg/table-of-contents`, and the blocks of your `floes`; any other name is ignored with a console warning |
| `maxUploadSize` | integer, bytes | none: no browser check | Larger files are refused in the browser, before they are sent |
| `allowedMimeTypes` | string[] | none: no browser check | Exact lowercase MIME types (`'image/png'`, no `image/*`) accepted in the browser |
| `placeholder` | string | Gutenberg's default | Text shown in an empty editor |
| `floes` | list of strings and functions | none | [Floes](floes.md): blocks of your own. A string is the address of a script module on the same site |
| `onChange` | `function (html: string)` | none | Called with the serialized block HTML after every change, once the textarea has been updated |

`maxUploadSize` and `allowedMimeTypes` only give users an early error message. Your server always checks
uploads itself (core's `MediaValidator` with `MediaLimits`); adapters pass the same limits to the editor so the
two checks agree.

## Upload response

`uploadUrl` answers a successful upload with:

```json
{ "id": "123", "url": "https://…/image.jpg", "alt": "", "width": 1200, "height": 800, "mime": "image/jpeg" }
```

and a failed one with HTTP 4xx and `{ "error": "<message>" }`, shown in the editor.

## Media library

With `mediaLibrary`, the image and gallery blocks show **Media Library** beside **Upload**.

### Blockberg Media

[Blockberg Media](https://github.com/ShareableStudio/blockberg-media) is a free file manager for any PHP app. Give its
address:

```js
Blockberg.init( textarea, { uploadUrl: '/blockberg/media', mediaLibrary: '/blockberg-media' } );
```

In Laravel, Symfony and Yii3 this is one line in the `editor` settings of the package:

```php
'editor' => [ 'mediaLibrary' => '/blockberg-media' ],
```

The editor loads the library's script on the first click. The library has to be on the same site as the page (scheme,
host and port); another address is refused. It shows the language of the editor when it has it.

### Your own library

Give a function. It opens the library and returns (or resolves to) what the user chose: one item, a list when `multiple` is true, or `null` when
the user closed it. An item has the shape of the upload response; only `url` is required. `types` says what the block
accepts, such as `[ 'image' ]`.

```js
Blockberg.init( textarea, {
	uploadUrl: '/upload',
	mediaLibrary: ( { multiple, types } ) => myLibrary.choose( { multiple, types } ),
} );
```

If the function fails, the message is shown in the editor.

## Invalid options

`init()` checks its arguments before anything else. A wrong type or value (an empty `uploadUrl`,
`maxUploadSize: '10M'` …) throws a `TypeError` whose message names the option, and the
textarea is left untouched, so the form still works as a plain text field. `null` means the
same as leaving the option out. An option name `init()`
doesn't know (a typo such as `uploadURL`) is ignored with a console warning.
