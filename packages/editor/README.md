# @blockberg/editor

The Gutenberg block editor for non-WordPress PHP apps, as one script and one stylesheet. It turns a
`<textarea>` into a block editor and writes the serialized block HTML back into it, so a plain form submit
saves the content.

Most apps get it through a framework adapter (`blockberg/symfony`, `blockberg/yii3`, `blockberg/laravel`)
and never call it directly.

## Usage

```html
<link rel="stylesheet" href="dist/blockberg.css">
<script src="dist/blockberg.js"></script>

<textarea id="content" name="content"></textarea>
<script>
	const editor = Blockberg.init( document.getElementById( 'content' ), {
		uploadUrl: '/blockberg/media',
		csrf: { header: 'X-CSRF-Token', token: '…' },
	} );
</script>
```

`window.Blockberg.init( textarea, options )` is the only public entry point.

## Options

Every option is optional. A wrong type throws a `TypeError` naming the option; an unknown option only logs a
warning.

| Option | Type | Default | Meaning |
|--------|------|---------|---------|
| `uploadUrl` | `string` | `null` | Endpoint that receives media uploads. Without it, uploading is off |
| `csrf` | `{ header: string, token: string }` | `null` | Header name and token sent with every request |
| `locale` | `string` | `'en'` | Locale of the editor UI, e.g. `'de_DE'` |
| `translations` | `object` | `null` | Jed-format locale data for `locale` |
| `blocks` | `string[]` | `null` | Allow-list of block names on top of the built-in set, e.g. `['core/paragraph', 'core/image']`. `null` allows the whole set |
| `maxUploadSize` | `number` | `null` | Largest upload in bytes, checked before sending. `null`: only the server checks |
| `allowedMimeTypes` | `string[]` | `null` | MIME types the upload accepts. `null`: only the server checks |
| `placeholder` | `string` | `''` | Text shown in an empty editor |
| `onChange` | `function( html: string )` | `null` | Called with the serialized blocks after every change |

## Demo

`demo/index.html` mounts the editor on a textarea in a form and shows the value a submit would send. Build
first (`make editor-build`), then serve `packages/editor` with any static file server, for example:

```
docker run --rm -p 8098:8000 -v "$PWD/packages/editor:/srv:ro" -w /srv php:8.2-cli php -S 0.0.0.0:8000
```

and open <http://localhost:8098/demo/>.

## Licence

The built files in `dist/` contain `@wordpress/*` code and are distributed under GPL-2.0-or-later.
