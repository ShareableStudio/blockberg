# @blockberg/editor

The Gutenberg block editor for non-WordPress PHP apps, as one script and one stylesheet. It turns a
`<textarea>` into a block editor and writes the serialized block HTML back into it, so a plain form submit
saves the content.

Most apps get it through a framework adapter (`blockberg/symfony`, `blockberg/yii3`, `blockberg/laravel`)
and never call it directly.

## Usage

```html
<link rel="stylesheet" href="dist/blockberg.css">
<script src="dist/blockberg.min.js"></script>

<textarea id="content" name="content"></textarea>
<script>
	const editor = Blockberg.init( document.getElementById( 'content' ), {
		uploadUrl: '/blockberg/media',
		csrf: { header: 'X-CSRF-Token', token: '…' },
	} );
</script>
```

`window.Blockberg.init( textarea, options )` is the only public entry point.

### Files and loading

The editor comes in two forms. Load one of them, with `blockberg.css`; both are used the same way.

| Script | Size (gzip) | Use it when |
|--------|-------------|-------------|
| `blockberg.min.js` | 3 KB, then 1.2 MB in the background | Normal pages: the page isn't held up. The framework adapters use it. Needs the `blockberg-*.min.js` files next to it |
| `blockberg.full.min.js` | 1.2 MB | You want a single file to copy or host, or you bundle the editor into your own script (it is the npm package's `main`). Add `defer` so it doesn't block the page |

`blockberg.min.js` is a few KB. The first `init()` loads the editor itself from the `blockberg-*.min.js` files **in the same
folder**, so the page isn't held up by it:

- Publish the whole `dist/` folder, and load `blockberg.min.js` with a normal `<script src>` tag: it finds the other files
  from its own URL. To bundle the editor or load it as a module, use `blockberg.full.min.js`
- With both files, `init()` returns before the editor is on screen; a loading box shows meanwhile. The textarea keeps its value, so the
  form can be submitted at any time, and `destroy()` cancels the loading
- The video embed, the callout and the table of contents are files of their own. They are loaded only when the option
  `blocks` offers them or the content uses them
- If another file can't be loaded, the textarea is shown again as a plain field and the reason is logged to the console

**Turn on compression** for `.js` and `.css` on your web server. The editor is about 5.4 MB uncompressed, 1.2 MB with
gzip and less with Brotli. For nginx: `gzip on; gzip_types text/css application/javascript text/javascript;`. PHP's
built-in server doesn't compress.

### Behaviour inside the host page

- **The field's label**: a `<label for>` of the textarea focuses the editor, and names the editor region
- **Saving during an upload**: while an image is uploading, a submit of the textarea's form is cancelled (also for
  the form's other `submit` listeners) and the editor shows "An image is still uploading. Save again when it has
  finished." Submit again once the upload is done. A `form.submit()` call bypasses submit events and is not held
- **Undo and redo**: Ctrl/Cmd+Z undoes, Ctrl/Cmd+Shift+Z and Ctrl+Y redo, while the focus is inside the editor
  (the same steps as the toolbar buttons). The page's other fields keep the browser's own undo
- **Tablet and mobile views**: the menu at the right of the toolbar shows the content 780 or 360 pixels wide, in an iframe
  with the stylesheets of the page, so its media queries follow that width. The choice isn't saved
- **Content-Security-Policy**: these views, and the example the inserter shows of a block, need `frame-src blob:`, and the
  pictures in the examples `img-src data:`. Without `frame-src blob:` the editor says so when an author chooses a view,
  and the rest works as before

## Options

Every option is optional. A wrong type throws a `TypeError` naming the option; an unknown option only logs a
warning.

| Option | Type | Default | Meaning |
|--------|------|---------|---------|
| `uploadUrl` | `string` | `null` | Endpoint that receives media uploads. Without it, uploading is off |
| `mediaLibrary` | `string` or `function( { multiple, types } )` | `null` | A media library for the image and gallery blocks: the address of Blockberg Media, or a function of yours. Needs `uploadUrl` too, see [Media library](https://github.com/ShareableStudio/blockberg/blob/main/docs/editor-options.md#media-library) |
| `csrf` | `{ header: string, token: string }` | `null` | Header name and token sent with every request |
| `locale` | `string` | `'en'` | Locale of the editor UI, e.g. `'de_DE'` |
| `translations` | `object` | `null` | Jed-format locale data for `locale` |
| `blocks` | `string[]` | `null` | Allow-list of block names on top of the built-in set, e.g. `['core/paragraph', 'core/image']`. `null` allows the whole set |
| `floes` | `array` | `null` | Blocks of your own: functions and addresses of script modules, see [Floes](https://github.com/ShareableStudio/blockberg/blob/main/docs/floes.md) |
| `maxUploadSize` | `number` | `null` | Largest upload in bytes, checked before sending. `null`: only the server checks |
| `allowedMimeTypes` | `string[]` | `null` | MIME types the upload accepts. `null`: only the server checks |
| `placeholder` | `string` | `''` | Text shown in an empty editor |
| `onChange` | `function( html: string )` | `null` | Called with the serialized blocks after every change |

## Translations

`translations` is Jed 1.x locale data for the `default` text domain, the format `wp i18n make-json` writes for
WordPress scripts, so existing WordPress translation files for the `@wordpress/*` packages can be passed as is:

```js
Blockberg.init( textarea, {
	locale: 'de_DE',
	translations: {
		'': { domain: 'default', lang: 'de_DE', plural_forms: 'nplurals=2; plural=(n != 1);' },
		Undo: [ 'Rückgängig' ],
		// Strings translated with a context are keyed "contexttext", e.g. block titles:
		'block titleParagraph': [ 'Absatz' ],
	},
} );
```

Strings missing from the data stay in English. The `@wordpress/*` packages share one translation instance, so
there is **one UI language per page**: pass the same `locale` and `translations` to every editor on it. An RTL
locale (its data says so) sets `dir="rtl"` on the editor; load `blockberg-rtl.css` instead of `blockberg.css`.

## Demo

`demo/index.html` mounts the editor on a textarea in a form and shows the value a submit would send.
`demo/upload.php` is a mock upload endpoint (stores nothing, answers with a `data:` URL; images up to 2 MB,
CSRF token `demo-token`). Run both with PHP's built-in server:

```
make editor-build
make demo            # http://localhost:8098/demo/
```

`demo/landing.html` (http://localhost:8098/demo/landing.html) is a full-screen landing page about Blockberg, opened
in the editor. It is plain HTML with no PHP, framework or database: any web server that also serves `dist/` can
host it. Uploads are off and nothing is saved.

## Licence

The built files in `dist/` contain `@wordpress/*` code and are distributed under GPL-2.0-or-later.
