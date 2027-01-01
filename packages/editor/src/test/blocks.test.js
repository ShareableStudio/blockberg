/**
 * This file is part of Blockberg.
 *
 * @copyright 2026 Shareable.Studio
 * @author    Yang <yang@shareable.studio>
 * @link      https://blockberg.dev
 * @license   MIT (see LICENSE)
 */

/* global describe, it, expect, jest, beforeAll, beforeEach, afterEach */
import { getBlockType, getBlockVariations } from '@wordpress/blocks';
import {
	allowedBlockTypes,
	BLOCK_NAMES,
	loadOwnBlocks,
	registerBlocks,
} from '../blocks';

describe( 'blocks', () => {
	let warnSpy;
	let errorSpy;

	// As index.js does, before mount() registers the blocks.
	beforeAll( () => loadOwnBlocks( null, '' ) );

	beforeEach( () => {
		warnSpy = jest.spyOn( console, 'warn' ).mockImplementation( () => {} );
		errorSpy = jest
			.spyOn( console, 'error' )
			.mockImplementation( () => {} );
	} );

	afterEach( () => {
		jest.restoreAllMocks();
	} );

	describe( 'registerBlocks', () => {
		it( 'registers every block of the set and core/missing', () => {
			registerBlocks();

			for ( const name of [ ...BLOCK_NAMES, 'core/missing' ] ) {
				expect( getBlockType( name ) ).toBeDefined();
			}
		} );

		it( 'can be called twice without errors or duplicate registration', () => {
			registerBlocks();

			expect( () => registerBlocks() ).not.toThrow();
			expect( errorSpy ).not.toHaveBeenCalled();
			expect( warnSpy ).not.toHaveBeenCalled();
		} );
	} );

	describe( 'the block set', () => {
		// The blocks of docs/blocks.md.
		const DOCUMENTED = [
			'core/paragraph',
			'core/heading',
			'core/list',
			'core/quote',
			'core/pullquote',
			'core/verse',
			'core/code',
			'core/preformatted',
			'core/table',
			'core/details',
			'core/accordion',
			'core/image',
			'core/gallery',
			'core/video',
			'core/audio',
			'core/file',
			'core/cover',
			'core/media-text',
			'core/embed',
			'core/buttons',
			'core/columns',
			'core/group',
			'core/separator',
			'core/spacer',
			'blockberg/callout',
			'blockberg/table-of-contents',
			'core/html',
		];

		it.each( DOCUMENTED )( 'offers %s', ( name ) => {
			registerBlocks();

			expect( BLOCK_NAMES ).toContain( name );
			expect( getBlockType( name ) ).toBeDefined();
		} );

		it( 'offers exactly the documented blocks and the parts they are made of', () => {
			const parts = [
				'core/list-item',
				'core/button',
				'core/column',
				'core/accordion-item',
				'core/accordion-heading',
				'core/accordion-panel',
			];

			expect( [ ...BLOCK_NAMES ].sort() ).toEqual(
				[ ...DOCUMENTED, ...parts ].sort()
			);
		} );

		it( 'has no block twice', () => {
			expect( new Set( BLOCK_NAMES ).size ).toBe( BLOCK_NAMES.length );
		} );

		it.each( [
			'core/latest-posts',
			'core/query',
			'core/navigation',
			'core/post-title',
			'core/comments',
			'core/archives',
			'core/search',
			'core/shortcode',
		] )( 'has no block that needs a WordPress site: %s', ( name ) => {
			registerBlocks();

			expect( BLOCK_NAMES ).not.toContain( name );
			expect( getBlockType( name ) ).toBeUndefined();
		} );

		it( 'has the embed of our own, titled as a video embed', () => {
			registerBlocks();

			expect( getBlockType( 'core/embed' ).title ).toBe( 'Video embed' );
		} );

		it( 'has the embed without the variations that ask a WordPress site', () => {
			registerBlocks();

			expect( getBlockVariations( 'core/embed' ) ?? [] ).toEqual( [] );
		} );

		it( 'saves nothing for the table of contents but its settings', () => {
			registerBlocks();
			const type = getBlockType( 'blockberg/table-of-contents' );

			expect( type.save( { attributes: {} } ) ).toBeNull();
			expect( type.supports.multiple ).toBe( false );
			expect( Object.keys( type.attributes ) ).toEqual(
				expect.arrayContaining( [ 'maxLevel', 'ordered', 'title' ] )
			);
			expect( type.attributes.maxLevel.default ).toBe( 3 );
		} );

		it( 'registers every block of the set without a message', () => {
			registerBlocks();

			expect( errorSpy ).not.toHaveBeenCalled();
			expect( warnSpy ).not.toHaveBeenCalled();
		} );
	} );

	describe( 'BLOCK_NAMES', () => {
		it( 'does not offer core/missing in the inserter', () => {
			expect( BLOCK_NAMES ).not.toContain( 'core/missing' );
		} );

		it( 'is frozen', () => {
			expect( Object.isFrozen( BLOCK_NAMES ) ).toBe( true );
		} );
	} );

	describe( 'allowedBlockTypes', () => {
		it( 'returns all block names for null', () => {
			expect( allowedBlockTypes( null ) ).toEqual( [ ...BLOCK_NAMES ] );
			expect( warnSpy ).not.toHaveBeenCalled();
		} );

		it( 'returns a copy that does not alias BLOCK_NAMES', () => {
			expect( allowedBlockTypes( null ) ).not.toBe( BLOCK_NAMES );
		} );

		it( 'returns the intersection in BLOCK_NAMES order', () => {
			const result = allowedBlockTypes( [
				'core/heading',
				'core/paragraph',
			] );

			expect( result ).toEqual( [ 'core/paragraph', 'core/heading' ] );
		} );

		it( 'returns an empty list for an empty allow-list', () => {
			expect( allowedBlockTypes( [] ) ).toEqual( [] );
		} );

		it( 'warns about unknown names and drops them', () => {
			const result = allowedBlockTypes( [
				'core/paragraph',
				'my-plugin/nope',
				'core/missing',
			] );

			expect( result ).toEqual( [ 'core/paragraph' ] );
			expect( warnSpy ).toHaveBeenCalledTimes( 1 );
			expect( warnSpy.mock.calls[ 0 ][ 0 ] ).toContain(
				'my-plugin/nope'
			);
			expect( warnSpy.mock.calls[ 0 ][ 0 ] ).toContain( 'core/missing' );
		} );

		describe( 'with blocks of floes', () => {
			it( 'adds them after the built-in blocks without an allow list', () => {
				expect( allowedBlockTypes( null, [ 'acme/callout' ] ) ).toEqual(
					[ ...BLOCK_NAMES, 'acme/callout' ]
				);
				expect( warnSpy ).not.toHaveBeenCalled();
			} );

			it( 'returns only the built-in blocks for an empty list of Floe blocks', () => {
				expect( allowedBlockTypes( null, [] ) ).toEqual( [
					...BLOCK_NAMES,
				] );
			} );

			it( 'keeps a Floe block that the allow list names', () => {
				expect(
					allowedBlockTypes(
						[ 'acme/callout', 'core/paragraph' ],
						[ 'acme/callout' ]
					)
				).toEqual( [ 'core/paragraph', 'acme/callout' ] );
				expect( warnSpy ).not.toHaveBeenCalled();
			} );

			it( 'leaves out a Floe block that the allow list does not name', () => {
				expect(
					allowedBlockTypes(
						[ 'core/paragraph' ],
						[ 'acme/callout' ]
					)
				).toEqual( [ 'core/paragraph' ] );
				expect( warnSpy ).not.toHaveBeenCalled();
			} );

			it( 'still warns about a name that neither the set nor a Floe has', () => {
				const result = allowedBlockTypes(
					[ 'acme/callout', 'acme/nope' ],
					[ 'acme/callout' ]
				);

				expect( result ).toEqual( [ 'acme/callout' ] );
				expect( warnSpy ).toHaveBeenCalledTimes( 1 );
				expect( warnSpy.mock.calls[ 0 ][ 0 ] ).toContain( 'acme/nope' );
			} );

			it( 'warns about a Floe block name when no Floe gave it', () => {
				allowedBlockTypes( [ 'acme/callout' ] );

				expect( warnSpy ).toHaveBeenCalledTimes( 1 );
			} );
		} );
	} );
} );
