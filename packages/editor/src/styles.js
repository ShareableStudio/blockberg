/**
 * This file is part of Blockberg.
 *
 * @copyright 2026 Shareable.Studio
 * @author    Yang <yang@shareable.studio>
 * @link      https://blockberg.dev
 * @license   MIT (see LICENSE)
 */

/**
 * Stylesheets bundled into blockberg.css, in cascade order: WordPress first, ours (style.scss) last.
 * Every rule ends up under `.blockberg` (postcss/scope.js). Block styles are imported per block for the
 * blocks in blocks.js only, not block-library's all-blocks style.css / editor.css.
 */
import '@wordpress/components/build-style/style.css';
import '@wordpress/block-editor/build-style/style.css';
import '@wordpress/block-editor/build-style/content.css';
import '@wordpress/block-library/build-style/common.css';
// eslint-disable-next-line import/no-unresolved -- aliased in webpack.config.js, the package doesn't export it
import '@wordpress/format-library/build-style/style.css';

import '@wordpress/block-library/build-style/paragraph/style.css';
import '@wordpress/block-library/build-style/paragraph/editor.css';
import '@wordpress/block-library/build-style/heading/style.css';
import '@wordpress/block-library/build-style/list/style.css';
import '@wordpress/block-library/build-style/quote/style.css';
import '@wordpress/block-library/build-style/image/style.css';
import '@wordpress/block-library/build-style/image/editor.css';
import '@wordpress/block-library/build-style/gallery/style.css';
import '@wordpress/block-library/build-style/gallery/editor.css';
import '@wordpress/block-library/build-style/buttons/style.css';
import '@wordpress/block-library/build-style/buttons/editor.css';
import '@wordpress/block-library/build-style/button/style.css';
import '@wordpress/block-library/build-style/button/editor.css';
import '@wordpress/block-library/build-style/columns/style.css';
import '@wordpress/block-library/build-style/columns/editor.css';
import '@wordpress/block-library/build-style/group/style.css';
import '@wordpress/block-library/build-style/group/editor.css';
import '@wordpress/block-library/build-style/separator/style.css';
import '@wordpress/block-library/build-style/separator/editor.css';
import '@wordpress/block-library/build-style/spacer/style.css';
import '@wordpress/block-library/build-style/spacer/editor.css';
import '@wordpress/block-library/build-style/code/style.css';
import '@wordpress/block-library/build-style/code/editor.css';
import '@wordpress/block-library/build-style/preformatted/style.css';
import '@wordpress/block-library/build-style/table/style.css';
import '@wordpress/block-library/build-style/table/editor.css';
import '@wordpress/block-library/build-style/details/style.css';
import '@wordpress/block-library/build-style/details/editor.css';
import '@wordpress/block-library/build-style/pullquote/style.css';
import '@wordpress/block-library/build-style/pullquote/editor.css';
import '@wordpress/block-library/build-style/verse/style.css';
import '@wordpress/block-library/build-style/media-text/style.css';
import '@wordpress/block-library/build-style/media-text/editor.css';
import '@wordpress/block-library/build-style/cover/style.css';
import '@wordpress/block-library/build-style/cover/editor.css';
import '@wordpress/block-library/build-style/audio/style.css';
import '@wordpress/block-library/build-style/audio/editor.css';
import '@wordpress/block-library/build-style/video/style.css';
import '@wordpress/block-library/build-style/video/editor.css';
import '@wordpress/block-library/build-style/file/style.css';
import '@wordpress/block-library/build-style/file/editor.css';
import '@wordpress/block-library/build-style/embed/style.css';
import '@wordpress/block-library/build-style/embed/editor.css';
import '@wordpress/block-library/build-style/accordion/style.css';
import '@wordpress/block-library/build-style/accordion-item/style.css';
import '@wordpress/block-library/build-style/accordion-heading/style.css';
import '@wordpress/block-library/build-style/accordion-panel/style.css';
import '@wordpress/block-library/build-style/html/editor.css';

import './style.scss';
