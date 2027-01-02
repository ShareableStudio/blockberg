/**
 * This file is part of Blockberg.
 *
 * @copyright 2026 Shareable.Studio
 * @author    Yang <yang@shareable.studio>
 * @link      https://blockberg.dev
 * @license   MIT (see LICENSE)
 */

/* global describe, it, expect, afterEach */
import { readFileSync } from 'node:fs';
import { act, createRef } from 'react';
import { createRoot } from '@wordpress/element';

import { createPortal, DialogContext } from '../dialog-host';

global.IS_REACT_ACT_ENVIRONMENT = true;

let root;

const show = ( element ) => {
	const place = document.body.appendChild( document.createElement( 'div' ) );
	root = createRoot( place );
	act( () =>
		root.render(
			<DialogContext.Provider value={ { lang: 'ar', dir: 'rtl' } }>
				{ element }
			</DialogContext.Provider>
		)
	);
};

afterEach( () => {
	act( () => root.unmount() );
	document.body.innerHTML = '';
} );

describe( 'dialogs', () => {
	it( 'are in an element with our styles, at the end of the page', () => {
		show( createPortal( <p id="dialog" />, document.body ) );

		const host = document.getElementById( 'dialog' ).parentElement;
		expect( host.matches( '.blockberg.blockberg-dialog' ) ).toBe( true );
		expect( host ).toBe( document.body.lastElementChild );
		expect( host.lang ).toBe( 'ar' );
		expect( host.dir ).toBe( 'rtl' );
		// Else an open dialog hides its own element from screen readers.
		expect( host.getAttribute( 'aria-hidden' ) ).toBe( 'false' );
	} );

	it( 'are in the page before their own effects, which move the focus', () => {
		let connected = null;
		const ref = ( node ) => {
			if ( node ) {
				connected = node.isConnected;
			}
		};
		show( createPortal( <p ref={ ref } />, document.body ) );

		expect( connected ).toBe( true );
	} );

	it( 'leave nothing behind', () => {
		show( createPortal( <p />, document.body ) );
		act( () => root.render( null ) );

		expect( document.querySelector( '.blockberg-dialog' ) ).toBeNull();
	} );

	it( 'leave other portals alone', () => {
		const other = document.createElement( 'div' );
		const ref = createRef();
		show( createPortal( <p ref={ ref } />, other ) );

		expect( ref.current.parentElement ).toBe( other );
	} );

	// webpack.config.js replaces this import. After an update of WordPress's packages it has to be there still.
	it( 'are made by WordPress the way webpack.config.js expects', () => {
		const source = readFileSync(
			require
				.resolve( '@wordpress/components' )
				.replace( /build(-module)?[\\/].*$/, '' ) +
				'build-module/modal/index.mjs',
			'utf8'
		);

		expect( source ).toMatch(
			/import \{[^}]*\bcreatePortal\b[^}]*\} from "@wordpress\/element"/
		);
		expect( source ).toMatch( /createPortal\([\s\S]*, document\.body\)/ );
	} );
} );
