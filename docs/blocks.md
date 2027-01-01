# Blocks

These come with Blockberg. Offer fewer with the option [`blocks`](editor-options.md), add your own with
[Blockberg Floes](floes.md).

| Kind | Blocks |
|---|---|
| Text | Paragraph, Heading, List, Quote, Pullquote, Poetry, Code, Preformatted, Table, Details, Accordion |
| Media | Image, Gallery, Video, Audio, File, Cover, Media & Text, Video embed |
| Layout | Buttons, Columns, Group (also as row, stack and grid), Separator, Spacer |
| Ours | Callout, Table of contents |
| Other | Custom HTML |

The names `core/…` are the blocks of the WordPress editor, saved the same way. Blocks that need a WordPress site, such as
menus, comments or lists of posts, are not here. Content that has one opens and is saved unchanged.

Video embed, Callout and Table of contents are loaded only when they are needed: when `blocks` offers them, or when the
content uses them, so they can still be edited there after you switch them off.

## Callout

`blockberg/callout`: a note with a colour and an icon for information, success, warning or danger. It holds paragraphs,
lists and other blocks. It is saved as HTML. Change a colour in your CSS:

```css
.blockberg-content .wp-block-blockberg-callout.is-tone-info {
	--blockberg-callout-color: #6b21a8;
}
```

## Table of contents

`blockberg/table-of-contents`: links to the headings of the content it is in, down to the level the author chooses. Only
its settings are saved. `Blockberg::render()` writes the list, so it is always up to date.

- In content that has one, every heading without an id gets one from its text, such as `h-getting-started`. An id that the
  author gave stays. An id changes with the text of its heading: give important headings an id under *Advanced*
- Headings in the output of blocks rendered by PHP are not listed
- Render the whole content in one call: the block sees only the headings it is rendered with
- WordPress shows nothing for this block

## Video embed

`core/embed` for videos on YouTube and Vimeo. The author pastes the address; `Blockberg::render()` writes the player, from
`www.youtube-nocookie.com` or `player.vimeo.com`. Nothing is requested when the page is made. An embed of another site,
from content written in WordPress, becomes a link.

With a Content-Security-Policy, allow the players, also on the page with the editor:

```
frame-src https://www.youtube-nocookie.com https://player.vimeo.com
```

## Accordion

`Blockberg::render()` writes each item as `<details>`, so it opens and closes without a script. With *Auto-close*,
opening one closes the others.

## Video, audio and files

Uploads accept only pictures by default, so these blocks take an address. To upload them too, add their types to the
allowed MIME types of your framework's package, such as `video/mp4`, `audio/mpeg` or `application/pdf`, and raise the size
limit: see [Upload safety](upload-safety.md).
