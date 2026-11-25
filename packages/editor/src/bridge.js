/**
 * This file is part of Blockberg.
 *
 * @copyright 2026 Shareable.Studio
 * @author    Yang <yang@shareable.studio>
 * @license   MIT (see LICENSE)
 */

/**
 * Keeps the textarea and the editor's blocks in step. The textarea stays the form's source of truth: its value
 * is parsed once when the editor starts, and the serialized blocks are written back on every change, so a plain
 * form submit saves the content.
 */
import { isUnmodifiedDefaultBlock, parse, serialize } from '@wordpress/blocks';

/**
 * Parses the textarea's current value into blocks. The textarea itself is not touched, so content the user never
 * edits is submitted exactly as it was loaded.
 *
 * @param {HTMLTextAreaElement} textarea The form field holding the serialized block HTML.
 * @return {Object[]} The parsed blocks.
 */
export function readBlocks( textarea ) {
	return parse( textarea.value );
}

/**
 * Serializes the blocks into the textarea, then dispatches a bubbling `input` event on it (as typing would) and
 * calls onChange. Does nothing when the serialized HTML equals the current value.
 *
 * @param {HTMLTextAreaElement}    textarea   The form field holding the serialized block HTML.
 * @param {Object[]}               blocks     The editor's current blocks.
 * @param {function(string): void} [onChange] The onChange option of init().
 */
export function writeBlocks( textarea, blocks, onChange ) {
	const html = serializeBlocks( blocks );

	if ( html === textarea.value ) {
		return;
	}

	textarea.value = html;
	textarea.dispatchEvent( new window.Event( 'input', { bubbles: true } ) );

	if ( onChange ) {
		onChange( html );
	}
}

// An editor holding only the untouched default block (the empty paragraph shown in a new editor) saves as an empty
// string, so a host's "required" check still sees an empty field.
function serializeBlocks( blocks ) {
	if ( blocks.length === 1 && isUnmodifiedDefaultBlock( blocks[ 0 ] ) ) {
		return '';
	}

	return serialize( blocks );
}
