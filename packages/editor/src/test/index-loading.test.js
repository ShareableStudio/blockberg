/**
 * This file is part of Blockberg.
 *
 * @copyright 2026 Shareable.Studio
 * @author    Yang <yang@shareable.studio>
 * @link      https://blockberg.dev
 * @license   MIT (see LICENSE)
 */

/* global describe, it, expect, jest, beforeEach, afterEach */

// These cases change what ./mount and the WordPress packages resolve to, so they live apart from index.test.js,
// where ./mount is a plain mock for the whole file.
const VALUE =
	'<!-- wp:paragraph -->\n<p>Hello world</p>\n<!-- /wp:paragraph -->';

describe( 'index.js loading', () => {
	beforeEach( () => {
		jest.resetModules();
	} );

	afterEach( () => {
		document.body.innerHTML = '';
		jest.restoreAllMocks();
	} );

	it( 'does not load the WordPress editor packages when imported', () => {
		const loadedPackages = [];
		jest.doMock( '../mount', () => ( { mount: jest.fn() } ) );
		[ '@wordpress/blocks', '@wordpress/block-editor' ].forEach( ( name ) =>
			jest.doMock( name, () => {
				loadedPackages.push( name );
				return {};
			} )
		);

		const { init } = require( '../index' );

		expect( init ).toBeInstanceOf( Function );
		expect( loadedPackages ).toEqual( [] );
	} );

	it( 'falls back to the textarea when ./mount fails to load', async () => {
		const errorSpy = jest
			.spyOn( console, 'error' )
			.mockImplementation( () => {} );
		jest.doMock( '../mount', () => {
			throw new Error( 'chunk missing' );
		} );
		const { init } = require( '../index' );
		const textarea = document.createElement( 'textarea' );
		textarea.value = VALUE;
		document.body.appendChild( textarea );

		init( textarea );
		for ( let i = 0; i < 100 && ! errorSpy.mock.calls.length; i++ ) {
			await new Promise( ( resolve ) => setTimeout( resolve, 10 ) );
		}

		expect( errorSpy ).toHaveBeenCalledTimes( 1 );
		expect( errorSpy.mock.calls[ 0 ][ 0 ] ).toMatch(
			/^Blockberg: the editor could not be loaded/
		);
		expect( errorSpy.mock.calls[ 0 ][ 1 ].message ).toBe( 'chunk missing' );
		expect( textarea.nextElementSibling ).toBeNull();
		expect( textarea.hidden ).toBe( false );
		expect( textarea.value ).toBe( VALUE );
	} );
} );
