/**
 * This file is part of Blockberg.
 *
 * @copyright 2026 Shareable.Studio
 * @author    Yang <yang@shareable.studio>
 * @link      https://blockberg.dev
 * @license   MIT (see LICENSE)
 */

/**
 * The options contract of Blockberg.init(): every environment setting the host app passes in.
 * All options are optional; resolveOptions() fills in the defaults and rejects wrong types.
 */

const DEFAULTS = Object.freeze( {
	uploadUrl: null,
	mediaLibrary: null,
	csrf: null,
	locale: 'en',
	translations: null,
	blocks: null,
	maxUploadSize: null,
	allowedMimeTypes: null,
	placeholder: '',
	floes: null,
	onChange: null,
} );

const isPlainObject = ( value ) =>
	value !== null &&
	typeof value === 'object' &&
	Object.getPrototypeOf( value ) === Object.prototype;

const isStringList = ( value ) =>
	Array.isArray( value ) &&
	value.every( ( item ) => typeof item === 'string' && item !== '' );

// One check per option: returns true when the value is acceptable. `null` means "use the default".
const CHECKS = {
	uploadUrl: ( value ) => typeof value === 'string' && value !== '',
	mediaLibrary: ( value ) =>
		typeof value === 'function' ||
		( typeof value === 'string' && value !== '' ),
	csrf: ( value ) =>
		isPlainObject( value ) &&
		typeof value.header === 'string' &&
		value.header !== '' &&
		typeof value.token === 'string',
	locale: ( value ) => typeof value === 'string' && value !== '',
	translations: isPlainObject,
	blocks: isStringList,
	maxUploadSize: ( value ) => Number.isInteger( value ) && value > 0,
	allowedMimeTypes: isStringList,
	placeholder: ( value ) => typeof value === 'string',
	floes: ( value ) =>
		Array.isArray( value ) &&
		value.every(
			( item ) =>
				typeof item === 'function' ||
				( typeof item === 'string' && item !== '' )
		),
	onChange: ( value ) => typeof value === 'function',
};

const EXPECTED = {
	uploadUrl: 'a non-empty string',
	mediaLibrary: 'a function or the address of a Blockberg Media library',
	csrf: 'an object { header: string, token: string }',
	locale: 'a non-empty string',
	translations: 'a plain object of locale data',
	blocks: 'an array of block names',
	maxUploadSize: 'a positive integer (bytes)',
	allowedMimeTypes: 'an array of MIME types',
	placeholder: 'a string',
	floes: 'an array of functions and addresses of script modules',
	onChange: 'a function',
};

/**
 * @param {Object} options Options passed to init().
 * @return {Object} A frozen copy with defaults for every missing option.
 * @throws {TypeError} When an option has the wrong type.
 */
export function resolveOptions( options = {} ) {
	if ( ! isPlainObject( options ) ) {
		throw new TypeError(
			'Blockberg.init: the second argument must be an options object.'
		);
	}

	const resolved = { ...DEFAULTS };

	for ( const [ name, value ] of Object.entries( options ) ) {
		if ( ! Object.hasOwn( CHECKS, name ) ) {
			// eslint-disable-next-line no-console
			console.warn( `Blockberg.init: unknown option "${ name }".` );
			continue;
		}
		if ( value === undefined || value === null ) {
			continue;
		}
		if ( ! CHECKS[ name ]( value ) ) {
			throw new TypeError(
				`Blockberg.init: option "${ name }" must be ${ EXPECTED[ name ] }.`
			);
		}
		resolved[ name ] = value;
	}

	return Object.freeze( resolved );
}
