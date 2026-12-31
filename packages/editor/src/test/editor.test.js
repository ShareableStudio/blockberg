/**
 * This file is part of Blockberg.
 *
 * @copyright 2026 Shareable.Studio
 * @author    Yang <yang@shareable.studio>
 * @link      https://blockberg.dev
 * @license   MIT (see LICENSE)
 */

/* global describe, it, expect, jest, beforeEach, afterEach, KeyboardEvent */
import { act } from 'react';
import { createBlock } from '@wordpress/blocks';
import { select } from '@wordpress/data';
import { store as richTextStore } from '@wordpress/rich-text';

import { init } from '../index';
import { BLOCK_FEATURES } from '../features';

// The block editor's provider is replaced by a thin wrapper that hands its onChange to the test, so edits
// (and so undo steps) can be made without typing into a contenteditable, which jsdom doesn't support well.
let mockProviderProps = null;
jest.mock( '@wordpress/block-editor', () => {
	const actual = jest.requireActual( '@wordpress/block-editor' );
	return {
		...actual,
		BlockEditorProvider: ( props ) => {
			mockProviderProps = props;
			return props.children;
		},
	};
} );

// createMediaUpload is replaced to capture what Editor.jsx passes in.
let mockMediaArgs = null;
jest.mock( '../media', () => ( {
	createMediaUpload: ( args ) => {
		mockMediaArgs = args;
		return undefined;
	},
} ) );

const PARAGRAPH =
	'<!-- wp:paragraph -->\n<p>Hello world</p>\n<!-- /wp:paragraph -->';
const CHANGED = '<!-- wp:paragraph -->\n<p>Changed</p>\n<!-- /wp:paragraph -->';
const UPLOADING_NOTICE =
	'An image is still uploading. Save again when it has finished.';

const waitFor = async ( check, tries = 200 ) => {
	for ( let i = 0; ; i++ ) {
		await act( async () => {
			await new Promise( ( resolve ) => setTimeout( resolve, 10 ) );
		} );
		try {
			return check();
		} catch ( error ) {
			if ( i >= tries ) {
				throw error;
			}
		}
	}
};

describe( 'Editor', () => {
	let handle;
	let textarea;
	let form;

	const mount = async ( { withForm = true, value = PARAGRAPH } = {} ) => {
		textarea = document.createElement( 'textarea' );
		textarea.value = value;
		if ( withForm ) {
			form = document.createElement( 'form' );
			form.appendChild( textarea );
			document.body.appendChild( form );
		} else {
			document.body.appendChild( textarea );
		}
		await act( async () => {
			handle = init( textarea, { uploadUrl: '/upload' } );
		} );
		// init() returns at once; the editor is mounted when ./mount has loaded.
		await waitFor( () => {
			if (
				textarea.nextElementSibling.classList.contains(
					'blockberg--loading'
				)
			) {
				throw new Error( 'not mounted' );
			}
		} );
	};

	const submit = () => {
		const event = new window.Event( 'submit', {
			bubbles: true,
			cancelable: true,
		} );
		form.dispatchEvent( event );
		return event;
	};

	const busy = ( change ) =>
		act( async () => {
			mockMediaArgs.onBusy( change );
		} );

	const press = ( target, keys ) => {
		const event = new KeyboardEvent( 'keydown', {
			bubbles: true,
			cancelable: true,
			...keys,
		} );
		target.dispatchEvent( event );
		return event;
	};

	const edit = () =>
		act( async () => {
			mockProviderProps.onChange( [
				createBlock( 'core/paragraph', { content: 'Changed' } ),
			] );
		} );

	beforeEach( () => {
		globalThis.IS_REACT_ACT_ENVIRONMENT = true;
		mockProviderProps = null;
		mockMediaArgs = null;
		form = null;
		jest.spyOn( console, 'error' ).mockImplementation( () => {} );
		jest.spyOn( console, 'warn' ).mockImplementation( () => {} );
	} );

	afterEach( async () => {
		await act( async () => {
			handle.destroy();
		} );
		document.body.innerHTML = '';
		jest.restoreAllMocks();
	} );

	describe( 'submit while uploading', () => {
		it( 'cancels the submit and shows a notice', async () => {
			await mount();
			await busy( 1 );

			let event;
			await act( async () => {
				event = submit();
			} );

			expect( event.defaultPrevented ).toBe( true );
			expect(
				document.querySelector( '.blockberg__notices' ).textContent
			).toContain( UPLOADING_NOTICE );
		} );

		it( 'does not prevent the submit without a pending upload', async () => {
			await mount();

			const event = submit();

			expect( event.defaultPrevented ).toBe( false );
			expect(
				document.querySelector( '.blockberg__notices' )
			).toBeNull();
		} );

		it( 'lets the submit through again once the upload has finished', async () => {
			await mount();
			await busy( 1 );
			await busy( -1 );

			expect( submit().defaultPrevented ).toBe( false );
		} );

		it( 'keeps cancelling while one of two uploads is pending', async () => {
			await mount();
			await busy( 1 );
			await busy( 1 );
			await busy( -1 );

			let event;
			await act( async () => {
				event = submit();
			} );

			expect( event.defaultPrevented ).toBe( true );
		} );

		it( 'does not throw when the textarea has no form', async () => {
			await mount( { withForm: false } );

			await expect( busy( 1 ) ).resolves.toBeUndefined();
		} );
	} );

	describe( 'init', () => {
		it( 'registers the inline formats', async () => {
			await mount();

			expect(
				select( richTextStore ).getFormatType( 'core/bold' )
			).toBeDefined();
			expect(
				select( richTextStore ).getFormatType( 'core/math' )
			).toBeUndefined();
		} );
	} );

	describe( 'settings', () => {
		it( 'passes BLOCK_FEATURES to the provider as __experimentalFeatures', async () => {
			await mount();

			expect( mockProviderProps.settings.__experimentalFeatures ).toBe(
				BLOCK_FEATURES
			);
		} );
	} );

	describe( 'undo and redo shortcuts', () => {
		const toolbar = () =>
			document.querySelector( '.blockberg__toolbar button' );

		it.each( [
			[ 'Ctrl+Z', { key: 'z', ctrlKey: true } ],
			[ 'Cmd+Z', { key: 'z', metaKey: true } ],
		] )( 'undoes with %s', async ( name, keys ) => {
			await mount();
			await edit();
			expect( textarea.value ).toContain( 'Changed' );

			let event;
			await act( async () => {
				event = press( toolbar(), keys );
			} );

			expect( event.defaultPrevented ).toBe( true );
			expect( textarea.value ).toBe( PARAGRAPH );
		} );

		it.each( [
			[ 'Ctrl+Shift+Z', { key: 'Z', ctrlKey: true, shiftKey: true } ],
			[ 'Cmd+Shift+Z', { key: 'z', metaKey: true, shiftKey: true } ],
			[ 'Ctrl+Y', { key: 'y', ctrlKey: true } ],
		] )( 'redoes with %s', async ( name, keys ) => {
			await mount();
			await edit();
			await act( async () => {
				press( toolbar(), { key: 'z', ctrlKey: true } );
			} );
			expect( textarea.value ).toBe( PARAGRAPH );

			let event;
			await act( async () => {
				event = press( toolbar(), keys );
			} );

			expect( event.defaultPrevented ).toBe( true );
			expect( textarea.value ).toBe( CHANGED );
		} );

		it( 'prevents the default even when there is nothing to undo', async () => {
			await mount();

			let event;
			await act( async () => {
				event = press( toolbar(), { key: 'z', ctrlKey: true } );
			} );

			expect( event.defaultPrevented ).toBe( true );
			expect( textarea.value ).toBe( PARAGRAPH );
		} );

		it.each( [
			[ 'Ctrl+Alt+Z', { key: 'z', ctrlKey: true, altKey: true } ],
			[ 'plain Z', { key: 'z' } ],
			[ 'Ctrl+X', { key: 'x', ctrlKey: true } ],
			[ 'Cmd+Y', { key: 'y', metaKey: true } ],
			[ 'Ctrl+Shift+Y', { key: 'y', ctrlKey: true, shiftKey: true } ],
		] )( 'leaves %s untouched', async ( name, keys ) => {
			await mount();
			await edit();

			let event;
			await act( async () => {
				event = press( toolbar(), keys );
			} );

			expect( event.defaultPrevented ).toBe( false );
			expect( textarea.value ).toBe( CHANGED );
		} );

		it( 'ignores a keydown outside this editor', async () => {
			await mount();
			await edit();
			const other = document.createElement( 'div' );
			other.className = 'blockberg';
			other.innerHTML = '<button type="button">x</button>';
			document.body.appendChild( other );

			let onOther;
			let onPage;
			await act( async () => {
				onOther = press( other.querySelector( 'button' ), {
					key: 'z',
					ctrlKey: true,
				} );
				onPage = press( document.body, { key: 'z', ctrlKey: true } );
			} );

			expect( onOther.defaultPrevented ).toBe( false );
			expect( onPage.defaultPrevented ).toBe( false );
			expect( textarea.value ).toBe( CHANGED );
		} );
	} );
} );
