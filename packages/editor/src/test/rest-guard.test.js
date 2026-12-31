/**
 * This file is part of Blockberg.
 *
 * @copyright 2026 Shareable.Studio
 * @author    Yang <yang@shareable.studio>
 * @link      https://blockberg.dev
 * @license   MIT (see LICENSE)
 */

/* global describe, it, expect, jest, beforeEach, afterEach */
import { act } from 'react';
import apiFetch from '@wordpress/api-fetch';

import { resolveOptions } from '../options';
import { mount } from '../mount';
import { installRestGuard } from '../rest-guard';

// In Jest the CommonJS build of the block editor fails to load: use the ES module build, as library.test.js does.
jest.mock( '@wordpress/block-editor', () =>
	jest.requireActual(
		require( 'path' ).join(
			require( 'path' ).dirname(
				require.resolve( '@wordpress/block-editor/package.json' )
			),
			'build-module/index.mjs'
		)
	)
);

// The editor itself is not needed: the question is what mount() does to api-fetch.
jest.mock( '../Editor', () => () => null );

describe( 'rest guard', () => {
	let fetchSpy;
	let xhrSpy;

	beforeEach( () => {
		jest.spyOn( console, 'error' ).mockImplementation( () => {} );
		fetchSpy = jest.fn();
		window.fetch = fetchSpy;
		xhrSpy = jest
			.spyOn( window.XMLHttpRequest.prototype, 'open' )
			.mockImplementation( () => {} );
	} );

	afterEach( () => {
		delete window.fetch;
		document.body.innerHTML = '';
		jest.restoreAllMocks();
	} );

	const request = ( args ) =>
		apiFetch( args ).then(
			() => null,
			( error ) => error
		);

	it( 'is installed by mount(): an api-fetch request makes no network call', async () => {
		const textarea = document.createElement( 'textarea' );
		const container = document.createElement( 'div' );
		document.body.append( textarea, container );
		let unmount;
		await act( async () => {
			unmount = mount( textarea, container, resolveOptions( {} ) );
		} );

		const error = await request( { path: '/wp/v2/media/7?context=edit' } );

		expect( error ).toMatchObject( {
			code: 'blockberg_no_rest_api',
			data: { status: 501 },
		} );
		expect( error.message ).toContain( '/wp/v2/media/7' );
		expect( fetchSpy ).not.toHaveBeenCalled();
		expect( xhrSpy ).not.toHaveBeenCalled();
		await act( async () => unmount() );
	} );

	it( 'answers with a status that is not 404, so the image block keeps its id', async () => {
		installRestGuard();

		const error = await request( { path: '/wp/v2/types' } );

		expect( error.data.status ).not.toBe( 404 );
	} );

	it( 'answers a request with a full url the same way', async () => {
		installRestGuard();

		const error = await request( {
			url: 'https://example.test/wp-json/x',
		} );

		expect( error.code ).toBe( 'blockberg_no_rest_api' );
		expect( error.message ).toContain( 'https://example.test/wp-json/x' );
		expect( fetchSpy ).not.toHaveBeenCalled();
	} );

	it( 'can be installed twice', async () => {
		installRestGuard();

		expect( () => installRestGuard() ).not.toThrow();
		expect(
			( await request( { path: '/wp/v2/users/me' } ) ).data.status
		).toBe( 501 );
	} );
} );
