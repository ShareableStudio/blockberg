/**
 * This file is part of Blockberg.
 *
 * @copyright 2026 Shareable.Studio
 * @author    Yang <yang@shareable.studio>
 * @link      https://blockberg.dev
 * @license   MIT (see LICENSE)
 */

/* global describe, it, expect, jest, beforeEach, afterEach */
import { ApiError, createApi } from '../api';

// jsdom has no fetch API: a minimal Headers (case-insensitive, built from an object, entries or another
// Headers) stands in when window.Headers is missing.
class FakeHeaders {
	constructor( init = {} ) {
		this.map = new Map();
		const entries =
			init instanceof FakeHeaders || init instanceof window.Headers
				? Array.from( init.map ? init.map : init.entries() )
				: Object.entries( init );
		entries.forEach( ( [ name, value ] ) => this.set( name, value ) );
	}

	set( name, value ) {
		this.map.set( name.toLowerCase(), String( value ) );
	}

	get( name ) {
		return this.map.get( name.toLowerCase() ) ?? null;
	}

	has( name ) {
		return this.map.has( name.toLowerCase() );
	}
}

const CSRF = { header: 'X-CSRF-TOKEN', token: 'secret' };

const respond = ( status, text ) => ( {
	ok: status >= 200 && status < 300,
	status,
	text: () => Promise.resolve( text ),
} );

describe( 'createApi', () => {
	let originalFetch;
	let originalHeaders;
	let fetchMock;

	beforeEach( () => {
		originalFetch = window.fetch;
		originalHeaders = window.Headers;
		if ( ! window.Headers ) {
			window.Headers = FakeHeaders;
		}
		fetchMock = jest.fn().mockResolvedValue( respond( 200, '{}' ) );
		window.fetch = fetchMock;
	} );

	afterEach( () => {
		window.fetch = originalFetch;
		window.Headers = originalHeaders;
	} );

	const lastCall = () => fetchMock.mock.calls[ 0 ];

	describe( 'headers', () => {
		it( 'always sends Accept: application/json', async () => {
			await createApi( { csrf: null } ).request( '/x' );

			expect( lastCall()[ 1 ].headers.get( 'Accept' ) ).toBe(
				'application/json'
			);
		} );

		it( 'sends the CSRF header when csrf is given', async () => {
			await createApi( { csrf: CSRF } ).request( '/x' );

			expect( lastCall()[ 1 ].headers.get( 'X-CSRF-TOKEN' ) ).toBe(
				'secret'
			);
		} );

		it( 'sends no CSRF header when csrf is null', async () => {
			await createApi( { csrf: null } ).request( '/x' );

			expect( lastCall()[ 1 ].headers.has( 'X-CSRF-TOKEN' ) ).toBe(
				false
			);
		} );

		it( 'keeps the caller headers given as an object', async () => {
			await createApi( { csrf: CSRF } ).request( '/x', {
				headers: { 'X-Custom': 'one' },
			} );

			const { headers } = lastCall()[ 1 ];
			expect( headers.get( 'X-Custom' ) ).toBe( 'one' );
			expect( headers.get( 'X-CSRF-TOKEN' ) ).toBe( 'secret' );
		} );

		it( 'keeps the caller headers given as a Headers instance', async () => {
			await createApi( { csrf: null } ).request( '/x', {
				headers: new window.Headers( { 'X-Custom': 'two' } ),
			} );

			expect( lastCall()[ 1 ].headers.get( 'X-Custom' ) ).toBe( 'two' );
		} );

		it( 'overrides a caller Accept header', async () => {
			await createApi( { csrf: null } ).request( '/x', {
				headers: { Accept: 'text/html' },
			} );

			expect( lastCall()[ 1 ].headers.get( 'Accept' ) ).toBe(
				'application/json'
			);
		} );
	} );

	describe( 'fetch options', () => {
		it( 'uses same-origin credentials by default', async () => {
			await createApi( { csrf: null } ).request( '/x' );

			expect( lastCall()[ 1 ].credentials ).toBe( 'same-origin' );
		} );

		it( 'lets a caller credentials value win', async () => {
			await createApi( { csrf: null } ).request( '/x', {
				credentials: 'include',
			} );

			expect( lastCall()[ 1 ].credentials ).toBe( 'include' );
		} );

		it( 'passes method and body through and the URL unchanged', async () => {
			const body = new window.FormData();

			await createApi( { csrf: null } ).request(
				'https://example.test/blockberg/upload?x=1',
				{ method: 'POST', body }
			);

			expect( lastCall()[ 0 ] ).toBe(
				'https://example.test/blockberg/upload?x=1'
			);
			expect( lastCall()[ 1 ].method ).toBe( 'POST' );
			expect( lastCall()[ 1 ].body ).toBe( body );
		} );
	} );

	describe( 'success', () => {
		it( 'returns the decoded JSON body', async () => {
			fetchMock.mockResolvedValue( respond( 200, '{"id":"7"}' ) );

			await expect(
				createApi( { csrf: null } ).request( '/x' )
			).resolves.toEqual( { id: '7' } );
		} );

		it( 'returns null for an empty body', async () => {
			fetchMock.mockResolvedValue( respond( 204, '' ) );

			await expect(
				createApi( { csrf: null } ).request( '/x' )
			).resolves.toBeNull();
		} );

		it( 'returns null for a body that is not JSON', async () => {
			fetchMock.mockResolvedValue( respond( 200, '<html></html>' ) );

			await expect(
				createApi( { csrf: null } ).request( '/x' )
			).resolves.toBeNull();
		} );
	} );

	describe( 'errors', () => {
		const failure = ( status, text ) => {
			fetchMock.mockResolvedValue( respond( status, text ) );
			return createApi( { csrf: null } )
				.request( '/x' )
				.then(
					() => null,
					( error ) => error
				);
		};

		it.each( [ [ 422 ], [ 500 ] ] )(
			'throws an ApiError with the server message for status %i',
			async ( status ) => {
				const error = await failure(
					status,
					'{"error":"The file is too large."}'
				);

				expect( error ).toBeInstanceOf( ApiError );
				expect( error.message ).toBe( 'The file is too large.' );
				expect( error.status ).toBe( status );
			}
		);

		it( 'falls back to the status when the error field is not a string', async () => {
			const error = await failure( 400, '{"error":{"code":1}}' );

			expect( error.message ).toBe( 'Request failed with status 400' );
			expect( error.status ).toBe( 400 );
		} );

		it( 'falls back to the status when the body is not JSON', async () => {
			const error = await failure( 502, 'Bad Gateway' );

			expect( error.message ).toBe( 'Request failed with status 502' );
			expect( error.status ).toBe( 502 );
		} );

		it( 'falls back to the status when the body is empty', async () => {
			const error = await failure( 403, '' );

			expect( error.message ).toBe( 'Request failed with status 403' );
		} );

		it( 'names the error ApiError and makes it an Error', async () => {
			const error = await failure( 500, '' );

			expect( error.name ).toBe( 'ApiError' );
			expect( error ).toBeInstanceOf( Error );
		} );

		it( 'wraps a network failure with status 0', async () => {
			fetchMock.mockRejectedValue( new TypeError( 'Failed to fetch' ) );

			const error = await createApi( { csrf: null } )
				.request( '/x' )
				.catch( ( caught ) => caught );

			expect( error ).toBeInstanceOf( ApiError );
			expect( error.message ).toBe( 'Network error: Failed to fetch' );
			expect( error.status ).toBe( 0 );
		} );
	} );
} );
