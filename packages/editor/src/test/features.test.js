/**
 * This file is part of Blockberg.
 *
 * @copyright 2026 Shareable.Studio
 * @author    Yang <yang@shareable.studio>
 * @link      https://blockberg.dev
 * @license   MIT (see LICENSE)
 */

/* global describe, it, expect */
import fs from 'fs';
import path from 'path';

import { BLOCK_FEATURES } from '../features';

const scss = fs.readFileSync(
	path.join( __dirname, '..', '_content-defaults.scss' ),
	'utf8'
);

// "$name: ( "slug": value, … );" into { slug: value }.
const scssMap = ( name ) => {
	const body = scss.match(
		new RegExp( '\\$' + name + ':\\s*\\(([^)]*)\\)' )
	)[ 1 ];
	const map = {};
	for ( const m of body.matchAll( /"([^"]+)":\s*([^,\s]+)/g ) ) {
		map[ m[ 1 ] ] = m[ 2 ];
	}
	return map;
};

const hex = ( value ) => {
	let v = value.toLowerCase();
	if ( /^#[0-9a-f]{3}$/.test( v ) ) {
		v = '#' + [ ...v.slice( 1 ) ].map( ( c ) => c + c ).join( '' );
	}
	return v;
};

describe( 'BLOCK_FEATURES presets', () => {
	it( 'has the same colour slugs as _content-defaults.scss', () => {
		const slugs = BLOCK_FEATURES.color.palette.default.map(
			( c ) => c.slug
		);

		expect( [ ...slugs ].sort() ).toEqual(
			Object.keys( scssMap( 'blockberg-colors' ) ).sort()
		);
	} );

	it( 'has the same colour values as _content-defaults.scss', () => {
		const expected = scssMap( 'blockberg-colors' );

		for ( const { slug, color } of BLOCK_FEATURES.color.palette.default ) {
			expect( [ slug, hex( color ) ] ).toEqual( [
				slug,
				hex( expected[ slug ] ),
			] );
		}
	} );

	it( 'has the same font size slugs as _content-defaults.scss', () => {
		const slugs = BLOCK_FEATURES.typography.fontSizes.default.map(
			( s ) => s.slug
		);

		expect( [ ...slugs ].sort() ).toEqual(
			Object.keys( scssMap( 'blockberg-font-sizes' ) ).sort()
		);
	} );

	it( 'has the same font sizes as _content-defaults.scss', () => {
		const expected = scssMap( 'blockberg-font-sizes' );

		for ( const { slug, size } of BLOCK_FEATURES.typography.fontSizes
			.default ) {
			expect( [
				slug,
				typeof size === 'number' ? size + 'px' : size,
			] ).toEqual( [ slug, expected[ slug ] ] );
		}
	} );

	it( 'is frozen at the top level', () => {
		expect( Object.isFrozen( BLOCK_FEATURES ) ).toBe( true );
	} );
} );
