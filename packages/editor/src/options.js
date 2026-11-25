/**
 * This file is part of Blockberg.
 *
 * @copyright 2026 Shareable.Studio
 * @author    Yang <yang@shareable.studio>
 * @license   MIT (see LICENSE)
 */

/**
 * The options contract of Blockberg.init(textarea, options): every environment setting reaches the editor
 * through here. Documented in docs/editor-options.md.
 */

/**
 * @typedef {Object} BlockbergOptions
 * @property {string}                          [uploadUrl]        Where image uploads are POSTed. Absolute or relative. Without it, upload is off and images are inserted by URL only.
 * @property {{header: string, token: string}} [csrf]             Header sent with every request to uploadUrl.
 * @property {string}                          [locale]           Editor language ('de', 'de_DE' or 'de-DE'). Default 'en'.
 * @property {Object}                          [translations]     Jed locale data, as `@wordpress/i18n` setLocaleData() takes it.
 * @property {string[]}                        [blocks]           Allow-list of block names ('core/paragraph'). Default: every block Blockberg supports.
 * @property {number}                          [maxUploadSize]    Largest upload, in bytes, checked in the browser. Default: no browser check.
 * @property {string[]}                        [allowedMimeTypes] Exact lowercase MIME types checked in the browser. Default: no browser check.
 * @property {string}                          [placeholder]      Text shown in an empty editor.
 * @property {function(string): void}          [onChange]         Called with the serialized block HTML after every change.
 */

const KNOWN_OPTIONS = [
	'uploadUrl',
	'csrf',
	'locale',
	'translations',
	'blocks',
	'maxUploadSize',
	'allowedMimeTypes',
	'placeholder',
	'onChange',
];

const DEFAULT_LOCALE = 'en';

// Same rule as core's MediaLimits, so the browser and the server agree on what a MIME type is.
const MIME_TYPE = /^[a-z0-9][a-z0-9!#$&^_.+-]*\/[a-z0-9][a-z0-9!#$&^_.+-]*$/;
const BLOCK_NAME = /^[a-z][a-z0-9-]*\/[a-z][a-z0-9-]*$/;
const HTTP_HEADER_NAME = /^[!#$%&'*+.^_`|~0-9A-Za-z-]+$/;

/**
 * Checks the options passed to init() and returns them with defaults applied.
 *
 * @param {Object} options The second argument of init().
 * @return {Readonly<BlockbergOptions>} The validated options; absent optional ones stay undefined.
 * @throws {TypeError} When an option has the wrong type or value.
 */
export function normalizeOptions( options = {} ) {
	if ( ! isPlainObject( options ) ) {
		fail( 'options must be an object.' );
	}

	Object.keys( options )
		.filter( ( key ) => ! KNOWN_OPTIONS.includes( key ) )
		.forEach( ( key ) =>
			// eslint-disable-next-line no-console
			console.warn( `Blockberg.init: unknown option "${ key }" ignored.` )
		);

	return Object.freeze( {
		uploadUrl: optional( options.uploadUrl, checkUploadUrl ),
		csrf: optional( options.csrf, checkCsrf ),
		locale: optional( options.locale, checkLocale ) ?? DEFAULT_LOCALE,
		translations: optional( options.translations, checkTranslations ),
		blocks: optional( options.blocks, checkBlocks ),
		maxUploadSize: optional( options.maxUploadSize, checkMaxUploadSize ),
		allowedMimeTypes: optional(
			options.allowedMimeTypes,
			checkAllowedMimeTypes
		),
		placeholder: optional( options.placeholder, checkPlaceholder ),
		onChange: optional( options.onChange, checkOnChange ),
	} );
}

function checkUploadUrl( value ) {
	if ( ! isNonEmptyString( value ) ) {
		fail( 'uploadUrl must be a non-empty URL string.' );
	}

	return value.trim();
}

function checkCsrf( value ) {
	if (
		! isPlainObject( value ) ||
		! isNonEmptyString( value.header ) ||
		! isNonEmptyString( value.token )
	) {
		fail(
			'csrf must be an object { header, token } with two non-empty strings.'
		);
	}

	if ( ! HTTP_HEADER_NAME.test( value.header ) ) {
		fail(
			`csrf.header "${ value.header }" is not a valid HTTP header name.`
		);
	}

	return Object.freeze( { header: value.header, token: value.token } );
}

function checkLocale( value ) {
	if ( ! isNonEmptyString( value ) ) {
		fail(
			'locale must be a non-empty string, for example "de" or "de_DE".'
		);
	}

	return value.trim();
}

function checkTranslations( value ) {
	if ( ! isPlainObject( value ) ) {
		fail(
			'translations must be a Jed locale data object ({ "": { domain, lang }, "Original": [ "Translation" ] }).'
		);
	}

	return value;
}

function checkBlocks( value ) {
	if ( ! Array.isArray( value ) || value.length === 0 ) {
		fail( 'blocks must be a non-empty array of block names.' );
	}

	value.forEach( ( name ) => {
		if ( typeof name !== 'string' || ! BLOCK_NAME.test( name ) ) {
			fail(
				`blocks: "${ name }" is not a block name like "core/paragraph".`
			);
		}
	} );

	return Object.freeze( [ ...new Set( value ) ] );
}

function checkMaxUploadSize( value ) {
	if ( ! Number.isInteger( value ) || value <= 0 ) {
		fail( 'maxUploadSize must be a positive whole number of bytes.' );
	}

	return value;
}

function checkAllowedMimeTypes( value ) {
	if ( ! Array.isArray( value ) || value.length === 0 ) {
		fail( 'allowedMimeTypes must be a non-empty array of MIME types.' );
	}

	value.forEach( ( type ) => {
		if ( typeof type !== 'string' || ! MIME_TYPE.test( type ) ) {
			fail(
				`allowedMimeTypes: "${ type }" is not a lowercase "type/subtype" without wildcards.`
			);
		}
	} );

	return Object.freeze( [ ...new Set( value ) ] );
}

function checkPlaceholder( value ) {
	if ( typeof value !== 'string' ) {
		fail( 'placeholder must be a string.' );
	}

	return value;
}

function checkOnChange( value ) {
	if ( typeof value !== 'function' ) {
		fail( 'onChange must be a function.' );
	}

	return value;
}

function optional( value, check ) {
	return value === undefined ? undefined : check( value );
}

function isPlainObject( value ) {
	if ( value === null || typeof value !== 'object' ) {
		return false;
	}

	const prototype = Object.getPrototypeOf( value );

	return prototype === Object.prototype || prototype === null;
}

function isNonEmptyString( value ) {
	return typeof value === 'string' && value.trim() !== '';
}

function fail( message ) {
	throw new TypeError( `Blockberg.init: ${ message }` );
}
