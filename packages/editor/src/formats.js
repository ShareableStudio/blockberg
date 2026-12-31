/**
 * This file is part of Blockberg.
 *
 * @copyright 2026 Shareable.Studio
 * @author    Yang <yang@shareable.studio>
 * @link      https://blockberg.dev
 * @license   MIT (see LICENSE)
 */

/**
 * The inline formats (bold, italic, link …) offered on selected text.
 */
import { unregisterFormatType } from '@wordpress/rich-text';

// Formats that can't work here: inline images open WordPress's media library, and math needs a LaTeX parser that
// webpack.config.js leaves out. Content already using them is kept: rich text preserves elements it doesn't know.
const UNSUPPORTED_FORMATS = [ 'core/image', 'core/math' ];

let registered = false;

/**
 * Registers the inline formats, once per page. Call it after loadTranslations(): the package registers its formats
 * and translates their names while it loads, so it is required here instead of imported at the top.
 */
export function registerFormats() {
	if ( registered ) {
		return;
	}

	require( '@wordpress/format-library' );
	UNSUPPORTED_FORMATS.forEach( ( name ) => unregisterFormatType( name ) );
	registered = true;
}
