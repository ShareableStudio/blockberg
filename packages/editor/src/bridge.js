/**
 * This file is part of Blockberg.
 *
 * @copyright 2026 Shareable.Studio
 * @author    Yang <yang@shareable.studio>
 * @license   MIT (see LICENSE)
 */

/**
 * Keeps the textarea the source of truth for the form: its value is parsed into blocks when the editor
 * starts, and the serialized blocks are written back after every change, so a plain form submit saves them.
 *
 * Markup the editor can't handle is never dropped: invalid blocks serialize back to their original source,
 * unknown blocks go through the unregistered-type handler and top-level raw HTML through the freeform
 * handler (both set in blocks.js), each of which re-emits the original markup.
 */
import { parse, serialize } from '@wordpress/blocks';

/**
 * @param {HTMLTextAreaElement} textarea The form field.
 * @return {Array<Object>} The parsed blocks.
 */
export function readBlocks( textarea ) {
	return parse( textarea.value );
}

/**
 * Sets the textarea's value when it differs, then fires `input` and `change` so frameworks listening on the
 * field notice, and calls `onChange`.
 *
 * @param {HTMLTextAreaElement}         textarea The form field.
 * @param {string}                      html     The new value.
 * @param {function(string): void|null} onChange The `onChange` option.
 * @return {string} The value.
 */
export function writeValue( textarea, html, onChange = null ) {
	if ( html === textarea.value ) {
		return html;
	}

	textarea.value = html;
	textarea.dispatchEvent( new window.Event( 'input', { bubbles: true } ) );
	textarea.dispatchEvent( new window.Event( 'change', { bubbles: true } ) );
	if ( onChange ) {
		onChange( html );
	}

	return html;
}

/**
 * Writes the serialized blocks into the textarea when they changed (see writeValue).
 *
 * @param {HTMLTextAreaElement}         textarea The form field.
 * @param {Array<Object>}               blocks   Current editor blocks.
 * @param {function(string): void|null} onChange The `onChange` option.
 * @return {string} The serialized HTML.
 */
export function writeBlocks( textarea, blocks, onChange = null ) {
	return writeValue( textarea, serialize( blocks ), onChange );
}

/**
 * Hides the textarea while the editor is mounted. It stays in the form, so its value is still submitted.
 *
 * @param {HTMLTextAreaElement} textarea The form field.
 * @return {function(): void} Restores the textarea as it was.
 */
export function hideTextarea( textarea ) {
	const wasHidden = textarea.hidden;
	textarea.hidden = true;

	return () => {
		textarea.hidden = wasHidden;
	};
}

/**
 * Makes the field's labels point at the editor: a click on a `<label for>` of the hidden textarea focuses the
 * editor instead (the first editable block, or the empty-content appender), and the editor region is named
 * after the label for assistive technology.
 *
 * @param {HTMLTextAreaElement} textarea  The form field.
 * @param {HTMLElement}         container The editor's root element.
 * @return {function(): void} Removes the listeners and the name.
 */
export function linkLabels( textarea, container ) {
	const labels = Array.from( textarea.labels ?? [] );
	const onClick = ( event ) => {
		event.preventDefault();
		const target =
			container.querySelector( '[contenteditable="true"]' ) ??
			container.querySelector(
				'.block-editor-default-block-appender__content'
			);
		if ( target ) {
			target.focus();
		}
	};
	labels.forEach( ( label ) => label.addEventListener( 'click', onClick ) );

	const name = labels
		.map( ( label ) => label.textContent.trim() )
		.filter( Boolean )
		.join( ' ' );
	if ( name !== '' ) {
		container.setAttribute( 'role', 'group' );
		container.setAttribute( 'aria-label', name );
	}

	return () => {
		labels.forEach( ( label ) =>
			label.removeEventListener( 'click', onClick )
		);
		container.removeAttribute( 'role' );
		container.removeAttribute( 'aria-label' );
	};
}
