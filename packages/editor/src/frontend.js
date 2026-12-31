/**
 * This file is part of Blockberg.
 *
 * @copyright 2026 Shareable.Studio
 * @author    Yang <yang@shareable.studio>
 * @link      https://blockberg.dev
 * @license   MIT (see LICENSE)
 */

/**
 * Entry of frontend.css (webpack.config.js, second build): the styles rendered content needs, under
 * `.blockberg-content` (docs/frontend-css.md). Block styles for the blocks in blocks.js only; editor-only
 * styles are left out. Built to dist/frontend.css; the JS this entry produces is dropped.
 */
import '@wordpress/block-library/build-style/common.css';
import '@wordpress/block-library/build-style/paragraph/style.css';
import '@wordpress/block-library/build-style/heading/style.css';
import '@wordpress/block-library/build-style/list/style.css';
import '@wordpress/block-library/build-style/quote/style.css';
import '@wordpress/block-library/build-style/image/style.css';
import '@wordpress/block-library/build-style/gallery/style.css';
import '@wordpress/block-library/build-style/buttons/style.css';
import '@wordpress/block-library/build-style/button/style.css';
import '@wordpress/block-library/build-style/columns/style.css';
import '@wordpress/block-library/build-style/group/style.css';
import '@wordpress/block-library/build-style/separator/style.css';
import '@wordpress/block-library/build-style/spacer/style.css';
import '@wordpress/block-library/build-style/code/style.css';
import '@wordpress/block-library/build-style/preformatted/style.css';
import '@wordpress/block-library/build-style/table/style.css';
import '@wordpress/block-library/build-style/details/style.css';
import '@wordpress/block-library/build-style/pullquote/style.css';
import '@wordpress/block-library/build-style/verse/style.css';
import '@wordpress/block-library/build-style/media-text/style.css';
import '@wordpress/block-library/build-style/cover/style.css';
import '@wordpress/block-library/build-style/audio/style.css';
import '@wordpress/block-library/build-style/video/style.css';
import '@wordpress/block-library/build-style/file/style.css';
import '@wordpress/block-library/build-style/embed/style.css';
import '@wordpress/block-library/build-style/accordion/style.css';
import '@wordpress/block-library/build-style/accordion-item/style.css';
import '@wordpress/block-library/build-style/accordion-heading/style.css';
import '@wordpress/block-library/build-style/accordion-panel/style.css';

import './frontend.scss';
