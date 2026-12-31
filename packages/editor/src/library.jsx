/**
 * This file is part of Blockberg.
 *
 * @copyright 2026 Shareable.Studio
 * @author    Yang <yang@shareable.studio>
 * @link      https://blockberg.dev
 * @license   MIT (see LICENSE)
 */

/**
 * The `mediaLibrary` option: the "Media Library" button of the image and gallery blocks. Gutenberg leaves that button
 * empty and has the filter `editor.MediaUpload` for it. The filter is one for the page, the option one for each
 * editor, so the button finds the option in the settings of its own editor.
 */
import {
	store as blockEditorStore,
	useBlockEditContext,
} from '@wordpress/block-editor';
import { createBlock } from '@wordpress/blocks';
import { useDispatch, useRegistry, useSelect } from '@wordpress/data';
import { addFilter, hasFilter } from '@wordpress/hooks';
import { __, sprintf } from '@wordpress/i18n';

import { toBlockMedia, withTitle } from './media';

const HOOK = 'editor.MediaUpload';
const NAMESPACE = 'blockberg/media-library';

/** Name of the editor setting that holds the function made by createLibrary(). */
export const LIBRARY_SETTING = 'blockbergMediaLibrary';

/** Scripts being loaded or loaded, by address, so two editors on a page share one. */
const pickers = new Map();

/**
 * @param {string} address Address of a Blockberg Media library.
 * @return {Promise<Object>} Its picker, `window.BlockbergMedia`.
 */
function loadPicker( address ) {
	if ( window.BlockbergMedia ) {
		return Promise.resolve( window.BlockbergMedia );
	}

	const url = new URL( address, document.baseURI );
	if ( url.origin !== window.location.origin ) {
		return Promise.reject(
			new Error(
				'Blockberg: mediaLibrary has to be on the same site as the page.'
			)
		);
	}

	url.searchParams.set( 'r', 'picker.js' );
	if ( ! pickers.has( url.href ) ) {
		const picker = new Promise( ( resolve, reject ) => {
			const script = document.createElement( 'script' );
			const fail = () => {
				// The next click tries again.
				pickers.delete( url.href );
				script.remove();
				reject(
					new Error(
						sprintf(
							/* translators: %s: address of a script. */
							__( '%s could not be loaded.' ),
							url.href
						)
					)
				);
			};
			script.src = url.href;
			script.onerror = fail;
			script.onload = () =>
				window.BlockbergMedia
					? resolve( window.BlockbergMedia )
					: fail();
			document.head.append( script );
		} );
		pickers.set( url.href, picker );
	}

	return pickers.get( url.href );
}

/**
 * @param {string} address Address of a Blockberg Media library, the form of the option that PHP can give.
 * @param {string} locale  Language of the editor.
 * @return {function(Object): Promise<Object|Object[]|null>} The same as the function a host gives.
 */
function openerFor( address, locale ) {
	return async ( { multiple, types } ) => {
		const picker = await loadPicker( address );
		return picker.open( {
			url: address,
			multiple,
			types,
			locale: locale.split( /[-_]/ )[ 0 ].toLowerCase(),
		} );
	};
}

/**
 * @param {string} url Address of a file.
 * @return {string} Its name, the last part of the path.
 */
function fileName( url ) {
	const last = new URL( url, document.baseURI ).pathname.split( '/' ).pop();
	try {
		return decodeURIComponent( last );
	} catch {
		return last;
	}
}

/**
 * @param {Object}                 deps          Dependencies.
 * @param {Object}                 deps.options  Resolved init() options.
 * @param {function(string): void} deps.onNotice Shows an error in the editor's notice area.
 * @return {function(Object): Promise<Object[]>|undefined} Opens the host's library and gives the chosen files, an
 *                                                         empty list when it was closed; undefined without the option.
 */
export function createLibrary( { options, onNotice } ) {
	if ( options.mediaLibrary === null ) {
		return undefined;
	}

	const choose =
		typeof options.mediaLibrary === 'string'
			? openerFor( options.mediaLibrary, options.locale )
			: options.mediaLibrary;

	return async ( { multiple, types } ) => {
		try {
			const chosen = await choose( { multiple, types } );
			return [ chosen ?? [] ].flat().map( ( item ) => {
				const media = toBlockMedia( item );
				return withTitle( media, fileName( media.url ) );
			} );
		} catch ( error ) {
			onNotice(
				sprintf(
					/* translators: %s: error message. */
					__( 'The media library failed: %s' ),
					error.message
				)
			);
			return [];
		}
	};
}

function LibraryButton( {
	allowedTypes = [],
	multiple = false,
	onSelect,
	onClose,
	render,
} ) {
	const { clientId, name } = useBlockEditContext();
	const registry = useRegistry();
	const { insertBlocks } = useDispatch( blockEditorStore );
	const openLibrary = useSelect(
		( select ) =>
			select( blockEditorStore ).getSettings()[ LIBRARY_SETTING ],
		[]
	);
	if ( ! openLibrary ) {
		return null;
	}

	const open = async () => {
		const files = await openLibrary( {
			multiple: Boolean( multiple ),
			types: allowedTypes,
		} );
		const count = registry
			.select( blockEditorStore )
			.getBlockCount( clientId );
		if ( files.length > 0 && name === 'core/gallery' && count > 0 ) {
			// The gallery tells its pictures apart by their WordPress id, which ours don't have: it would take the
			// new ones for those it has.
			insertBlocks(
				files.map( ( { id, url, alt } ) =>
					createBlock( 'core/image', { id, url, alt } )
				),
				count,
				clientId
			);
		} else if ( files.length > 0 ) {
			onSelect( multiple ? files : files[ 0 ] );
		}
		onClose?.();
	};

	return render( { open } );
}

/** Fills Gutenberg's library button, once for the page. */
export function registerLibrary() {
	if ( ! hasFilter( HOOK, NAMESPACE ) ) {
		addFilter( HOOK, NAMESPACE, () => LibraryButton );
	}
}
