/**
 * This file is part of Blockberg.
 *
 * @copyright 2026 Shareable.Studio
 * @author    Yang <yang@shareable.studio>
 * @link      https://blockberg.dev
 * @license   MIT (see LICENSE)
 */

/**
 * The only place the editor talks to the host app. Every request carries the CSRF header from the options,
 * and an error response becomes an Error with the server's message.
 */

export class ApiError extends Error {
	constructor( message, status ) {
		super( message );
		this.name = 'ApiError';
		this.status = status;
	}
}

/**
 * @param {Object}      options      Resolved init() options.
 * @param {Object|null} options.csrf `{ header, token }` or null.
 * @return {{ request: function(string, Object=): Promise<Object|null> }} The fetch wrapper.
 */
export function createApi( { csrf } ) {
	/**
	 * @param {string} url  Absolute or same-origin URL.
	 * @param {Object} init `fetch` options; `headers` are merged with the CSRF header.
	 * @return {Promise<Object|null>} The decoded JSON body (null for an empty or non-JSON body).
	 * @throws {ApiError} On a network failure or a 4xx/5xx response.
	 */
	async function request( url, init = {} ) {
		const headers = new window.Headers( init.headers );
		headers.set( 'Accept', 'application/json' );
		if ( csrf ) {
			headers.set( csrf.header, csrf.token );
		}

		let response;
		try {
			response = await window.fetch( url, {
				credentials: 'same-origin',
				...init,
				headers,
			} );
		} catch ( error ) {
			throw new ApiError( `Network error: ${ error.message }`, 0 );
		}

		const body = await readJson( response );

		if ( ! response.ok ) {
			const message =
				body && typeof body.error === 'string'
					? body.error
					: `Request failed with status ${ response.status }`;
			throw new ApiError( message, response.status );
		}

		return body;
	}

	return { request };
}

async function readJson( response ) {
	const text = await response.text();
	if ( text === '' ) {
		return null;
	}
	try {
		return JSON.parse( text );
	} catch {
		return null;
	}
}
