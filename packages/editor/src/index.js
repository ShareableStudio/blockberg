// WordPress styles first, so ours (style.scss, scoped under .blockberg) win on equal specificity.
// Scoping the WordPress rules themselves is plan task 3.9.
import '@wordpress/components/build-style/style.css';
import '@wordpress/block-editor/build-style/style.css';
import '@wordpress/block-editor/build-style/content.css';
import '@wordpress/block-library/build-style/style.css';
import '@wordpress/block-library/build-style/editor.css';
import './style.scss';
import { createRoot } from '@wordpress/element';

import { allowedBlockTypes, registerBlocks } from './blocks';
import { hideTextarea, readBlocks } from './bridge';
import Editor from './Editor';
import { resolveOptions } from './options';

/**
 * Turns a textarea into a block editor. The only public entry point (window.Blockberg.init).
 *
 * @param {HTMLTextAreaElement} textarea The form field holding the serialized block HTML.
 * @param {Object}              options  Environment settings from the host app (see README.md, "Options").
 * @return {{ destroy: function(): void }} Unmounts the editor and shows the textarea again.
 */
export function init( textarea, options = {} ) {
	if ( ! ( textarea instanceof window.HTMLTextAreaElement ) ) {
		throw new TypeError(
			'Blockberg.init: the first argument must be a <textarea> element.'
		);
	}
	const resolved = resolveOptions( options );

	registerBlocks();

	const container = document.createElement( 'div' );
	container.className = 'blockberg';
	textarea.after( container );
	const restoreTextarea = hideTextarea( textarea );

	const root = createRoot( container );
	root.render(
		<Editor
			textarea={ textarea }
			initialBlocks={ readBlocks( textarea ) }
			allowedBlockTypes={ allowedBlockTypes( resolved.blocks ) }
			options={ resolved }
		/>
	);

	return {
		destroy() {
			root.unmount();
			container.remove();
			restoreTextarea();
		},
	};
}

window.Blockberg = { init };
