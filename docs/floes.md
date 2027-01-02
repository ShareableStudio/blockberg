# Blockberg Floes: blocks of your own

A **Floe** is a plugin of Blockberg: a piece of ice next to the big one. It adds a block to the editor, renders a block
on the page, or both.

## A block in the editor

A script module whose default export registers the block. It needs no build step:

```js
// public/floes/callout.js
export default function ( { blocks, blockEditor, element, i18n } ) {
	const { createElement: el } = element;
	const { RichText, useBlockProps } = blockEditor;

	blocks.registerFloe( 'acme/callout', {
		apiVersion: 3,
		title: i18n.__( 'Callout' ),
		category: 'text',
		attributes: { text: { type: 'string', source: 'html', selector: 'p' } },
		edit: ( { attributes, setAttributes } ) =>
			el( 'aside', useBlockProps(),
				el( RichText, {
					tagName: 'p',
					value: attributes.text,
					onChange: ( text ) => setAttributes( { text } ),
				} )
			),
		save: ( { attributes } ) =>
			el( 'aside', useBlockProps.save(),
				el( RichText.Content, { tagName: 'p', value: attributes.text } )
			),
	} );
}
```

```js
Blockberg.init( textarea, { floes: [ '/floes/callout.js' ] } );
```

`floes` takes addresses and functions. An address has to be on the same site as the page (scheme, host and port): the
script can do everything the page can, so give only addresses you trust, never one that a user wrote.

The function gets these tools. Apart from `registerFloe` and `registerFloeVariation`, which are ours, they have the names
of the `@wordpress/*` packages they come from, so what you find about writing blocks applies here too:

| Group | Tools |
|---|---|
| `blocks` | `registerFloe`, `registerFloeVariation` (see below), `createBlock`, `registerBlockType` |
| `blockEditor` | `AlignmentControl`, `BlockControls`, `InnerBlocks`, `InspectorControls`, `MediaPlaceholder`, `RichText`, `useBlockProps`, `useInnerBlocksProps` |
| `components` | `Button`, `Notice`, `PanelBody`, `Path`, `Placeholder`, `RangeControl`, `SelectControl`, `Spinner`, `SVG`, `TextareaControl`, `TextControl`, `ToggleControl`, `ToolbarButton`, `ToolbarGroup` |
| `element` | `createElement`, `Fragment`, `RawHTML`, `useCallback`, `useEffect`, `useMemo`, `useRef`, `useState` |
| `i18n` | `__`, `_n`, `sprintf` |

- `registerFloe` takes what `registerBlockType` of WordPress takes. Both names do the same here; before Blockberg 1.3 only
  `registerBlockType` exists
- Use a prefix of your own, such as `acme/`. `core/` and `blockberg/` are reserved
- The editor offers the block at once. With the option `blocks`, name it there too
- `example: { attributes: { text: 'Hello' } }` in the block shows it in the inserter when the pointer is over it. Without
  one, the inserter says "No preview available."
- A Floe that fails is reported in the console, and the editor opens without it. Content with its blocks stays as it was
  saved
- What `save` returns is what is stored and shown. Changing it later makes older content invalid: see `deprecated` in the
  [Block Editor Handbook](https://developer.wordpress.org/block-editor/reference-guides/block-api/block-deprecation/)

## A ready-made section

A section made of blocks that exist already, such as a hero, needs no block of its own. `registerFloeVariation` adds it
to the inserter:

```js
export default function ( { blocks, i18n } ) {
	blocks.registerFloeVariation( 'core/group', {
		name: 'acme/hero',
		title: i18n.__( 'Hero' ),
		scope: [ 'inserter' ],
		innerBlocks: [
			[ 'core/heading', { level: 1 } ],
			[ 'core/paragraph' ],
		],
	} );
}
```

What it inserts are normal blocks: the content doesn't need the Floe afterwards. The second argument is a
[variation](https://developer.wordpress.org/block-editor/reference-guides/block-api/block-variations/), with two rules:

- Its name needs a prefix of your own, like the name of a block
- It can't be the default of the block (`isDefault`)

With the option `blocks`, name every block it is made of. Variations belong to the page: if one of two editors on a page
has the Floe, the other offers the section too when it allows the block.

## A block rendered by PHP

For what has to be current when the page is shown, such as the newest posts: `save` returns `null`, and PHP writes the
HTML.

```php
use Blockberg\Core\Floe\{EditorScriptInterface, RenderedBlocksInterface};
use Blockberg\Core\Parser\Block;
use Blockberg\Core\Renderer\DynamicBlockInterface;

final class NewestPosts implements DynamicBlockInterface
{
    public function __construct(private readonly PostRepository $posts)
    {
    }

    public function name(): string
    {
        return 'acme/newest-posts';
    }

    public function render(Block $block, string $innerHtml): string
    {
        $items = '';
        foreach ($this->posts->newest(min(20, max(1, (int) ($block->attributes['count'] ?? 5)))) as $post) {
            $items .= '<li>' . htmlspecialchars($post->title) . '</li>';
        }

        return '<ul>' . $items . '</ul>';
    }
}

final class NewestPostsFloe implements EditorScriptInterface, RenderedBlocksInterface
{
    public function __construct(private readonly NewestPosts $block)
    {
    }

    public function editorScript(): string
    {
        return '/floes/newest-posts.js';
    }

    public function renderedBlocks(): iterable
    {
        return [$this->block];
    }
}
```

**Escape everything you print.** The output of `render()` goes to the page as it is, also with a sanitizer, and the
attributes of a block are written by whoever writes the content.

A block that is saved as HTML needs only `EditorScriptInterface`.

## CSS and JavaScript for the page

A Floe names the files that the page needs when it shows one of its blocks:

```php
use Blockberg\Core\Floe\{EditorScriptInterface, PageAsset, PageAssetsInterface};

final class CalloutFloe implements EditorScriptInterface, PageAssetsInterface
{
    public function editorScript(): string
    {
        return '/floes/callout.js';
    }

    public function pageAssets(): array
    {
        return [new PageAsset('acme/callout', stylesheet: '/floes/callout.css')];
    }
}
```

`PageAssets` finds the files that the content needs, each once. Content without the block needs none:

```php
$assets = new PageAssets([new CalloutFloe()]);

foreach ($assets->stylesheets($content) as $address) {
    echo '<link rel="stylesheet" href="' . htmlspecialchars($address) . '">';
}
foreach ($assets->scripts($content) as $address) {
    echo '<script type="module" src="' . htmlspecialchars($address) . '"></script>';
}
```

The Laravel, Symfony and Yii3 packages don't write these tags yet: do it in your template.

## Switch it on

- **Laravel:** `config/blockberg.php`, `'floes' => [NewestPostsFloe::class]`
- **Symfony:** nothing to do for a service in `src/`: it is found by its interface. Otherwise tag it `blockberg.floe`
- **Yii3:** the params of `blockberg/yii3`, `'floes' => [NewestPostsFloe::class]`
- **Plain PHP:** give the address to `Blockberg.init()`, and the blocks to
  `Blockberg::render($content, new BlockRegistry([$newestPosts]))`

The adapters add the scripts to the option `floes` of every editor. A `floes` in the `editor` settings, or on one
field, replaces that list.

## Share it

A Floe is a Composer package that requires `blockberg/core`. Say in its README where its script has to be copied to, and
take the address as an argument of the constructor.
