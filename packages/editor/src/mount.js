/**
 * This file is part of Blockberg.
 *
 * @copyright 2026 Shareable.Studio
 * @author    Yang <yang@shareable.studio>
 * @link      https://blockberg.dev
 * @license   MIT (see LICENSE)
 */

/**
 * Puts the editor on the page. Loaded on demand by index.js, with everything it imports.
 */
import { createRoot } from '@wordpress/element';

import { createApi } from './api';
import { allowedBlockTypes, registerBlocks } from './blocks';
import { linkLabels, readBlocks } from './bridge';
import Editor from './Editor';
import { registerExamples } from './examples';
import { registerFormats } from './formats';
import { loadTranslations } from './i18n';
import { registerLibrary } from './library';
import { installRestGuard } from './rest-guard';
import { floeBlockNames } from './floes';

export { loadOwnBlocks } from './blocks';
export { loadFloes } from './floes';

/**
 * @param {HTMLTextAreaElement} textarea  The form field holding the serialized block HTML.
 * @param {HTMLElement}         container The `.blockberg` element to render into.
 * @param {Object}              options   Resolved init() options.
 * @return {function(): void} Unmounts the editor.
 */
export function mount( textarea, container, options ) {
	// Before registering: block and format titles are translated when they are registered.
	const { lang, dir } = loadTranslations( options );
	installRestGuard();
	registerExamples();
	registerBlocks();
	registerFormats();
	registerLibrary();

	container.lang = lang;
	container.dir = dir;
	if ( options.placeholder !== '' ) {
		// A CSS string: JSON quoting escapes quotes and backslashes the same way.
		container.classList.add( 'blockberg--has-placeholder' );
		container.style.setProperty(
			'--blockberg-placeholder',
			JSON.stringify( options.placeholder )
		);
	}
	const unlinkLabels = linkLabels( textarea, container );

	const root = createRoot( container );
	root.render(
		<Editor
			textarea={ textarea }
			container={ container }
			initialBlocks={ readBlocks( textarea ) }
			allowedBlockTypes={ allowedBlockTypes(
				options.blocks,
				floeBlockNames( options.floes )
			) }
			api={ createApi( options ) }
			options={ options }
		/>
	);

	return () => {
		root.unmount();
		unlinkLabels();
	};
}
