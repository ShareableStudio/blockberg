# What is in each package

> Reference, read on demand: not loaded into every session. `CLAUDE.md` → *Where to find more* points here.

Update this file when a file or class listed here is added, renamed or removed.

## packages/editor

```
src/
  index.js      init(textarea, options) - the only public entry point; small, loads mount.js in the background
  mount.js      registers blocks and formats and renders the editor
  textarea.js   hides and restores the textarea
  options.js    validates init() options (docs/editor-options.md)
  Editor.jsx    BlockEditorProvider shell
  viewport.jsx  tablet and mobile views: the menu and the canvas in an iframe
  bridge.js     parse/serialize between blocks and the textarea value
  floes.js      floes option: loads Floes (plugins with blocks of their own) and gives them their tools (docs/floes.md)
  blocks.js     which core blocks are registered (D2), plus the core/missing and core/html fallbacks
  own-blocks/   blocks written by us: callout, table of contents, and core/embed (the original needs a WordPress site);
                each is a file of its own in dist/, loaded by blocks.js when an editor needs it
  examples.js   the examples the inserter shows of the core blocks, without their files from other sites
  formats.js    inline formats (bold, italic, link ...) from @wordpress/format-library, minus those needing WordPress
  library.jsx   mediaLibrary option (function, or address of Blockberg Media): the button of the image and gallery blocks
  features.js   colour, font size and spacing settings the block sidebar offers
  classic.jsx   blockberg/classic: holds HTML stored without block comments, byte-for-byte (not wired in since the dev merge)
  rest-guard.js answers WordPress REST calls (core-data via api-fetch) locally, so blocks keep their ids
  media.js      mediaUpload adapter
  api.js        fetch wrapper (base URL, CSRF token)
  style.scss    scoped editor styles
dist/           blockberg.min.js (entry) + blockberg-*.min.js (the editor, loaded by the entry), blockberg.full.min.js
                (all in one file), blockberg.css, frontend.css
```

## packages/core

```
src/
  Parser/       BlockParser, BlockSerializer, Block (value object)
  Registry/     BlockRegistry, BlockTypeInterface
  Renderer/     Block/ (@internal): accordion, embed, table of contents and the ids of headings; Renderer, DynamicBlockInterface, LayoutSupport (layout classes WordPress adds at render time),
                SanitizerInterface (optional cleaning of saved HTML, docs/output-safety.md)
  Floe/         FloeInterface, EditorScriptInterface, RenderedBlocksInterface: plugins of an app; FloeList (@internal);
                CollectionInterface, Group, Entry: a set of Floes and blocks with one switch each;
                PageAssetsInterface, PageAsset, PageAssets: CSS and JavaScript for the page, by the blocks in the content
  Media/        UploadedMedia → MediaValidator (MediaLimits) → ValidatedMedia → MediaStorageInterface → MediaItem
  Exception/    one exception class per failure kind (block, block type, media, storage, validation)
  Asset/        TextDirection (@internal): is a locale right to left, so adapters load the -rtl.css builds
  Blockberg.php facade: parse(), render()
tests/
```

## Adapters

- `symfony`: `BlockbergBundle` (config tree), `config/` (services, routes imported by the app),
  `Form/BlockbergType` (form type) + `templates/form/blockberg_theme.html.twig`, `Twig/BlockbergExtension`
  (`blockberg_render` filter, runtimes `ContentRenderer` and `Twig/EditorAssetsRuntime`),
  `Controller/MediaController`, `Storage/SymfonyMediaStorage`, `Sanitizer/HtmlSanitizerSanitizer`, built editor
  assets in `public/` (git-ignored, installed by `assets:install`)
- `yii3`: `config/` (params, di, routes; merged by the `yiisoft/config` plugin), `Widget/BlockbergInput`,
  `Widget/BlockbergContent`, `Asset/BlockbergAsset` + `BlockbergContentAsset`, `Action/MediaUploadAction`,
  `Storage/YiiMediaStorage`, `ContentRenderer`, `Settings`, built editor assets in `dist/` (git-ignored)
- `laravel`: `BlockbergServiceProvider`, `config/blockberg.php`, `routes/blockberg.php` (web group: session + CSRF), Blade component `editor`,
  `Http/Controllers/MediaController`, `Casts/BlockContent`, `Storage/LaravelMediaStorage`
