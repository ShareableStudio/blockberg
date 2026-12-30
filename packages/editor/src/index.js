/**
 * This file is part of Blockberg.
 *
 * @copyright 2026 Shareable.Studio
 * @author    Yang <yang@shareable.studio>
 * @license   MIT (see LICENSE)
 */

import './styles';
import { createRoot } from '@wordpress/element';

import { createApi } from './api';
import { allowedBlockTypes, registerBlocks } from './blocks';
import { hideTextarea, linkLabels, readBlocks } from './bridge';
import Editor from './Editor';
import { registerFormats } from './formats';
import { loadTranslations } from './i18n';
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

	// Before registering: block and format titles are translated when they are registered.
	const { lang, dir } = loadTranslations( resolved );
	registerBlocks();
	registerFormats();

	const container = document.createElement( 'div' );
	container.className = 'blockberg';
	container.lang = lang;
	container.dir = dir;
	if ( resolved.placeholder !== '' ) {
		// A CSS string: JSON quoting escapes quotes and backslashes the same way.
		container.classList.add( 'blockberg--has-placeholder' );
		container.style.setProperty(
			'--blockberg-placeholder',
			JSON.stringify( resolved.placeholder )
		);
	}
	textarea.after( container );
	const restoreTextarea = hideTextarea( textarea );
	const unlinkLabels = linkLabels( textarea, container );

	const root = createRoot( container );
	root.render(
		<Editor
			textarea={ textarea }
			initialBlocks={ readBlocks( textarea ) }
			allowedBlockTypes={ allowedBlockTypes( resolved.blocks ) }
			api={ createApi( resolved ) }
			options={ resolved }
		/>
	);

	return {
		destroy() {
			root.unmount();
			unlinkLabels();
			container.remove();
			restoreTextarea();
		},
	};
}

window.Blockberg = { init };
