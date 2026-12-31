/**
 * This file is part of Blockberg.
 *
 * @copyright 2026 Shareable.Studio
 * @author    Yang <yang@shareable.studio>
 * @link      https://blockberg.dev
 * @license   MIT (see LICENSE)
 */

/* global describe, it, expect, afterEach */
import { __, _x, resetLocaleData } from '@wordpress/i18n';
import { loadTranslations } from '../i18n';

describe( 'loadTranslations', () => {
	afterEach( () => {
		resetLocaleData();
	} );

	it( 'returns the language and direction of the locale', () => {
		expect(
			loadTranslations( { locale: 'de_DE', translations: null } )
		).toEqual( { lang: 'de-DE', dir: 'ltr' } );
	} );

	it( 'keeps a locale without an underscore as it is', () => {
		expect(
			loadTranslations( { locale: 'en', translations: null } ).lang
		).toBe( 'en' );
	} );

	it( 'loads the translations into @wordpress/i18n', () => {
		loadTranslations( {
			locale: 'de_DE',
			translations: {
				'': { domain: 'default', lang: 'de_DE' },
				Undo: [ 'Rückgängig' ],
			},
		} );

		expect( __( 'Undo' ) ).toBe( 'Rückgängig' );
	} );

	it( 'supports context keys', () => {
		loadTranslations( {
			locale: 'de_DE',
			translations: {
				'': { domain: 'default', lang: 'de_DE' },
				'block title\u0004Paragraph': [ 'Absatz' ],
			},
		} );

		expect( _x( 'Paragraph', 'block title' ) ).toBe( 'Absatz' );
	} );

	it( 'leaves the English strings without translations', () => {
		loadTranslations( { locale: 'de_DE', translations: null } );

		expect( __( 'Undo' ) ).toBe( 'Undo' );
	} );

	it( 'reports rtl when the locale data says so', () => {
		const result = loadTranslations( {
			locale: 'ar',
			translations: {
				'': { domain: 'default', lang: 'ar' },
				'text direction\u0004ltr': [ 'rtl' ],
			},
		} );

		expect( result ).toEqual( { lang: 'ar', dir: 'rtl' } );
	} );
} );
