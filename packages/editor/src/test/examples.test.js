/**
 * This file is part of Blockberg.
 *
 * @copyright 2026 Shareable.Studio
 * @author    Yang <yang@shareable.studio>
 * @link      https://blockberg.dev
 * @license   MIT (see LICENSE)
 */

/* global describe, it, expect, beforeAll */
import { getBlockType } from '@wordpress/blocks';

import { BLOCK_NAMES, loadOwnBlocks, registerBlocks } from '../blocks';
import { PICTURE, registerExamples, withoutExternalFiles } from '../examples';

describe( 'withoutExternalFiles', () => {
	it( 'replaces pictures, empties links and drops sound and video', () => {
		expect(
			withoutExternalFiles( {
				viewportWidth: 350,
				attributes: {
					url: 'https://example.org/a.jpg',
					mediaUrl: '//example.org/a.jpg',
					href: 'https://example.org/a.ogg',
					src: 'https://example.org/a.webm',
					caption: 'https is a word here',
				},
				innerBlocks: [ { attributes: { url: 'http://example.org' } } ],
			} )
		).toEqual( {
			viewportWidth: 350,
			attributes: {
				url: PICTURE,
				mediaUrl: PICTURE,
				href: '#',
				src: undefined,
				caption: 'https is a word here',
			},
			innerBlocks: [ { attributes: { url: PICTURE } } ],
		} );
	} );

	it( 'keeps what is not an address', () => {
		const example = {
			attributes: { url: '/local.jpg', level: 2, isOpen: true, id: null },
		};
		expect( withoutExternalFiles( example ) ).toEqual( example );
	} );
} );

describe( 'the examples of the registered blocks', () => {
	beforeAll( async () => {
		await loadOwnBlocks( null, '' );
		registerExamples();
		registerBlocks();
	} );

	it( 'name no file of another site', () => {
		const examples = BLOCK_NAMES.flatMap( ( name ) => {
			const { example, variations = [] } = getBlockType( name );
			return [ example, ...variations.map( ( item ) => item.example ) ];
		} );
		// The namespace of an SVG in a data: address is encoded, so it doesn't match.
		expect( JSON.stringify( examples ) ).not.toMatch( /"(https?:)?\/\//i );
		expect( JSON.stringify( examples ) ).toContain( PICTURE );
	} );

	it.each( [
		'core/embed',
		'blockberg/callout',
		'blockberg/table-of-contents',
	] )( 'include one for %s', ( name ) => {
		expect( getBlockType( name ).example ).toBeDefined();
	} );
} );
