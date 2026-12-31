/**
 * This file is part of Blockberg.
 *
 * @copyright 2026 Shareable.Studio
 * @author    Yang <yang@shareable.studio>
 * @link      https://blockberg.dev
 * @license   MIT (see LICENSE)
 */

/* global describe, it, expect, jest, beforeEach, afterEach */
import { resolveOptions } from '../options';

const DEFAULTS = {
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
};

describe( 'resolveOptions', () => {
	let warnSpy;

	beforeEach( () => {
		warnSpy = jest.spyOn( console, 'warn' ).mockImplementation( () => {} );
	} );

	afterEach( () => {
		jest.restoreAllMocks();
	} );

	describe( 'defaults', () => {
		it.each( [
			[ 'no argument', undefined ],
			[ 'an empty object', {} ],
		] )( 'returns every default for %s', ( name, input ) => {
			expect(
				input === undefined ? resolveOptions() : resolveOptions( input )
			).toEqual( DEFAULTS );
		} );

		it( 'returns a frozen object', () => {
			expect( Object.isFrozen( resolveOptions() ) ).toBe( true );
			expect(
				Object.isFrozen( resolveOptions( { locale: 'fr' } ) )
			).toBe( true );
		} );

		it( 'does not share state between calls', () => {
			resolveOptions( { locale: 'fr' } );

			expect( resolveOptions().locale ).toBe( 'en' );
		} );
	} );

	describe( 'valid values', () => {
		const onChange = () => {};
		const valid = {
			uploadUrl: '/blockberg/upload',
			mediaLibrary: () => null,
			csrf: { header: 'X-CSRF-TOKEN', token: 'abc123' },
			locale: 'vi',
			translations: { '': { domain: 'messages' } },
			blocks: [ 'core/paragraph', 'core/heading' ],
			maxUploadSize: 1048576,
			allowedMimeTypes: [ 'image/png', 'image/jpeg' ],
			placeholder: 'Write something',
			floes: [ '/floes/callout.js', () => {} ],
			onChange,
		};

		it.each( Object.entries( valid ) )( 'accepts %s', ( name, value ) => {
			expect( resolveOptions( { [ name ]: value } )[ name ] ).toBe(
				value
			);
		} );

		it( 'accepts all options together', () => {
			expect( resolveOptions( valid ) ).toEqual( valid );
		} );

		it( 'accepts an empty csrf token and an empty list', () => {
			const resolved = resolveOptions( {
				csrf: { header: 'X-CSRF', token: '' },
				blocks: [],
			} );

			expect( resolved.csrf.token ).toBe( '' );
			expect( resolved.blocks ).toEqual( [] );
		} );
	} );

	describe( 'invalid values', () => {
		const invalid = [
			[ 'uploadUrl', '' ],
			[ 'uploadUrl', 5 ],
			[ 'mediaLibrary', '' ],
			[ 'mediaLibrary', 5 ],
			[ 'mediaLibrary', {} ],
			[ 'mediaLibrary', true ],
			[ 'csrf', { token: 'abc' } ],
			[ 'csrf', { header: '', token: 'abc' } ],
			[ 'csrf', { header: 'X-CSRF', token: 5 } ],
			[ 'csrf', 'token' ],
			[ 'locale', '' ],
			[ 'locale', 5 ],
			[ 'translations', [] ],
			[ 'translations', 'fr' ],
			[ 'blocks', [ '', 1 ] ],
			[ 'blocks', [ 'core/paragraph', '' ] ],
			[ 'blocks', 'core/paragraph' ],
			[ 'maxUploadSize', 0 ],
			[ 'maxUploadSize', -1 ],
			[ 'maxUploadSize', 1.5 ],
			[ 'maxUploadSize', '10' ],
			[ 'allowedMimeTypes', [ 1 ] ],
			[ 'allowedMimeTypes', 'image/png' ],
			[ 'placeholder', 3 ],
			[ 'floes', '/floes/callout.js' ],
			[ 'floes', [ '' ] ],
			[ 'floes', [ '/floes/callout.js', '' ] ],
			[ 'floes', [ 5 ] ],
			[ 'floes', [ {} ] ],
			[ 'floes', [ null ] ],
			[ 'floes', {} ],
			[ 'floes', true ],
			[ 'onChange', 'fn' ],
		];

		it.each( invalid )(
			'rejects %s = %j with a TypeError naming the option',
			( name, value ) => {
				expect( () => resolveOptions( { [ name ]: value } ) ).toThrow(
					TypeError
				);
				expect( () => resolveOptions( { [ name ]: value } ) ).toThrow(
					`"${ name }"`
				);
			}
		);
	} );

	describe( 'mediaLibrary', () => {
		it( 'accepts the address of a library as a string', () => {
			expect(
				resolveOptions( { mediaLibrary: '/blockberg-media' } )
					.mediaLibrary
			).toBe( '/blockberg-media' );
		} );

		it.each( [
			[ 'an empty string', '' ],
			[ 'a number', 5 ],
			[ 'an object', {} ],
		] )(
			'names what it expects in the TypeError for %s',
			( name, value ) => {
				expect( () =>
					resolveOptions( { mediaLibrary: value } )
				).toThrow(
					/"mediaLibrary".*a function or the address of a Blockberg Media library/
				);
			}
		);
	} );

	describe( 'floes', () => {
		it( 'accepts an empty list', () => {
			expect( resolveOptions( { floes: [] } ).floes ).toEqual( [] );
		} );

		it( 'keeps the order of functions and addresses', () => {
			const floe = () => {};
			const resolved = resolveOptions( {
				floes: [ '/a.js', floe, 'https://example.com/b.js' ],
			} );

			expect( resolved.floes ).toEqual( [
				'/a.js',
				floe,
				'https://example.com/b.js',
			] );
		} );

		it( 'names what it expects in the TypeError', () => {
			expect( () => resolveOptions( { floes: [ '' ] } ) ).toThrow(
				/"floes".*functions and addresses of script modules/
			);
		} );
	} );

	describe( 'null and undefined', () => {
		it.each( Object.keys( DEFAULTS ) )(
			'falls back to the default for %s',
			( name ) => {
				expect( resolveOptions( { [ name ]: null } )[ name ] ).toBe(
					DEFAULTS[ name ]
				);
				expect(
					resolveOptions( { [ name ]: undefined } )[ name ]
				).toBe( DEFAULTS[ name ] );
			}
		);
	} );

	describe( 'unknown keys', () => {
		it( 'warns with the key name, ignores it and does not throw', () => {
			const resolved = resolveOptions( { colour: 'red', locale: 'fr' } );

			expect( warnSpy ).toHaveBeenCalledTimes( 1 );
			expect( warnSpy.mock.calls[ 0 ][ 0 ] ).toContain( 'colour' );
			expect( resolved ).not.toHaveProperty( 'colour' );
			expect( resolved.locale ).toBe( 'fr' );
		} );

		it( 'does not treat inherited object properties as options', () => {
			resolveOptions( { toString: 'x' } );

			expect( warnSpy ).toHaveBeenCalledTimes( 1 );
		} );

		it( 'does not warn for known keys', () => {
			resolveOptions( { locale: 'fr' } );

			expect( warnSpy ).not.toHaveBeenCalled();
		} );
	} );

	describe( 'the options argument itself', () => {
		class Settings {}

		it.each( [
			[ 'an array', [] ],
			[ 'a string', 'locale' ],
			[ 'null', null ],
			[ 'a class instance', new Settings() ],
			[ 'a number', 5 ],
		] )( 'throws a TypeError for %s', ( name, value ) => {
			expect( () => resolveOptions( value ) ).toThrow( TypeError );
		} );

		it( 'accepts an object without a prototype? no: only plain objects', () => {
			expect( () => resolveOptions( Object.create( null ) ) ).toThrow(
				TypeError
			);
		} );
	} );
} );
