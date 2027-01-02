# Changelog

All packages share one version. What changes for users is listed here; versions follow
[Semantic Versioning](https://semver.org).

## 1.3.4

- The dialogs "Hide", "Rename" and "Lock" are seen again: they opened without styles at the end of the page, out of sight.
  The same goes for every other dialog of the editor, and for the tooltips of its buttons

## 1.3.3

- A block changed in PHP and saved again keeps its other values: a text that ended in a backslash made the JSON invalid,
  and an empty object came back as a list
- A row follows "Align vertical", and a block in a row its width. Before, both were seen only in the editor
- YouTube: a playlist plays, and a video starts at the time in its address
- An accordion item that is not one element stays as it was saved, instead of breaking the layout of the page. "Close
  others" works with a ">" in an attribute too
- A heading inside another heading is no longer in the table of contents by itself

## 1.3.2

- A block hidden with "Hide" in the editor is no longer on the page. Until now the menu saved the choice, and
  `blockberg/core` rendered the block all the same: visitors saw it, with its headings in the table of contents. Look
  through pages where you used "Hide": blocks that were meant to be hidden disappear with this update
- "Hide" on a phone, a tablet or a computer only works too. It needs the new `frontend.css`; the text stays in the source
  of the page, as the editor says ([docs](docs/frontend-css.md#23-added-by-the-renderer-hidden-blocks))

## 1.3.1

- **Security, Yii3 only:** the upload route refuses everybody until your app says who may upload. Before, an app that had
  not added its authentication let every visitor upload files of the allowed types. If you have
  `'middlewares' => ['auth' => …]` in the params, as the docs show, nothing changes. If your authentication has another key
  there, rename it to `auth`. If it is somewhere else, set `'auth' => null`
  ([docs](packages/yii3/README.md#media-uploads))

## 1.3.0

- A Floe adds its block with `registerFloe`. `registerBlockType` stays and does the same, so Floes you have keep working
  ([docs](docs/floes.md))

## 1.2.0

- See the content as on a tablet or a phone, and edit it there: the new menu at the right of the toolbar. The content and
  your page's stylesheets follow the smaller width
- The inserter shows an example of the block under the pointer. The examples load nothing from other sites
- Both use an iframe. A page with a Content-Security-Policy must allow it with `frame-src blob:`; without that, the editor
  works as before, without these two ([docs](packages/editor/README.md#behaviour-inside-the-host-page))
- New texts to translate: "View", "Desktop", "Tablet", "Mobile", the examples of the callout and the table of contents,
  and the message of a page that doesn't allow the iframe

## 1.1.0

- The video embed, the callout and the table of contents are files of their own, loaded only when the option `blocks`
  offers them or the content uses them. Publish the editor's files again after the update
- `CollectionInterface`, `Group` and `Entry` in `Blockberg\Core\Floe`: a package can describe a set of Floes and blocks,
  for tools that switch them on and off
- A Floe can name the CSS and JavaScript its blocks need on the page (`PageAssetsInterface`), and `PageAssets` finds the
  files that content needs. The Laravel, Symfony and Yii3 packages don't write them to the page yet
- A Floe can add ready-made sections to the inserter with `registerFloeVariation`
- `blockberg/core` runs on PHP 8.2 and 8.3 too. The Laravel, Symfony and Yii3 packages still need 8.4

## 1.0.0

The first version.

- The block editor for a `<textarea>`: `Blockberg.init(textarea, options)`, loaded in the background or as one file
- `blockberg/core`: reads and renders saved blocks, with an optional sanitizer and blocks rendered by PHP
- `blockberg/laravel` for Laravel 13, `blockberg/symfony` for Symfony 8, `blockberg/yii3` for Yii3: a form field, uploads
  and rendering
- 27 blocks: text, pictures, video, audio, files, columns, tables, accordions, video embeds from YouTube and Vimeo, and two
  of our own, the callout and the table of contents ([docs](docs/blocks.md))
- Blockberg Floes, plugins with blocks of your own: `floes` in `Blockberg.init()`,
  `Blockberg\Core\Floe` in PHP, and a setting in each adapter ([docs](docs/floes.md))
- The image and gallery blocks can choose from Blockberg Media or from a library of your own
