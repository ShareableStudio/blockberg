/**
 * This file is part of Blockberg.
 *
 * @copyright 2026 Shareable.Studio
 * @author    Yang <yang@shareable.studio>
 * @link      https://blockberg.dev
 * @license   MIT (see LICENSE)
 */

/* global describe, it, expect, jest, beforeEach, afterEach */

// What is loaded is kept for the page, so each case starts with fresh modules. The files of the blocks are stand-ins
// that note when they are loaded.
const FILES = {
	'core/embed': '../own-blocks/embed',
	'blockberg/callout': '../own-blocks/callout',
	'blockberg/table-of-contents': '../own-blocks/table-of-contents',
};
const ALL = Object.keys( FILES );

describe( 'loadOwnBlocks', () => {
	let loaded;
	let errorSpy;
	let loadOwnBlocks;

	beforeEach( () => {
		jest.resetModules();
		loaded = [];
		for ( const [ name, file ] of Object.entries( FILES ) ) {
			jest.doMock( file, () => {
				loaded.push( name );
				return { init: jest.fn() };
			} );
		}
		errorSpy = jest
			.spyOn( console, 'error' )
			.mockImplementation( () => {} );
		( { loadOwnBlocks } = require( '../blocks' ) );
	} );

	afterEach( () => {
		jest.restoreAllMocks();
	} );

	it( 'loads nothing by itself', () => {
		expect( loaded ).toEqual( [] );
	} );

	it( 'loads all of them without an allow list', async () => {
		await loadOwnBlocks( null, '' );

		expect( loaded.sort() ).toEqual( [ ...ALL ].sort() );
	} );

	it( 'loads only those the allow list names', async () => {
		await loadOwnBlocks( [ 'core/paragraph', 'blockberg/callout' ], '' );

		expect( loaded ).toEqual( [ 'blockberg/callout' ] );
	} );

	it.each( [
		[
			'core/embed',
			'<!-- wp:embed {"url":"https://youtu.be/abcdefgh"} -->',
		],
		[ 'core/embed', '<!-- wp:core/embed {"url":"https://youtu.be/a"} -->' ],
		[ 'core/embed', '<!-- wp:core-embed/youtube {"url":"https://a"} -->' ],
		[ 'blockberg/callout', '<!-- wp:blockberg/callout -->' ],
		[
			'blockberg/table-of-contents',
			'<!-- wp:blockberg/table-of-contents /-->',
		],
	] )(
		'loads %s when it is switched off but used: %s',
		async ( name, html ) => {
			await loadOwnBlocks( [ 'core/paragraph' ], html );

			expect( loaded ).toEqual( [ name ] );
		}
	);

	it.each( [
		'<!-- wp:paragraph --><p>embed blockberg/callout</p><!-- /wp:paragraph -->',
		'<!-- wp:blockberg/callout-box /-->',
		'<!-- wp:acme/embed /-->',
	] )( 'does not take other content for one of them: %s', async ( html ) => {
		await loadOwnBlocks( [], html );

		expect( loaded ).toEqual( [] );
	} );

	it( 'loads another one later, when a second editor needs it', async () => {
		await loadOwnBlocks( [ 'blockberg/callout' ], '' );
		await loadOwnBlocks( [ 'blockberg/callout', 'core/embed' ], '' );

		expect( loaded ).toEqual( [ 'blockberg/callout', 'core/embed' ] );
	} );

	it( 'reports one that cannot be loaded, and loads the others', async () => {
		jest.doMock( FILES[ 'core/embed' ], () => {
			throw new Error( 'chunk missing' );
		} );

		await loadOwnBlocks( null, '' );

		// The packages, loaded anew for each case, have messages of their own.
		const reports = errorSpy.mock.calls
			.map( ( [ message ] ) => String( message ) )
			.filter( ( message ) => message.startsWith( 'Blockberg:' ) );
		expect( reports ).toEqual( [
			'Blockberg: the block core/embed could not be loaded.',
		] );
		expect( loaded.sort() ).toEqual( [
			'blockberg/callout',
			'blockberg/table-of-contents',
		] );
	} );
} );

describe( 'an own block that is switched off', () => {
	beforeEach( () => {
		jest.resetModules();
		for ( const file of Object.values( FILES ) ) {
			jest.dontMock( file );
		}
	} );

	it( 'is registered where the content uses it, and the others are not', async () => {
		const { loadOwnBlocks, registerBlocks } = require( '../blocks' );
		const { getBlockType } = require( '@wordpress/blocks' );

		await loadOwnBlocks( [], '<!-- wp:blockberg/callout -->' );
		registerBlocks();

		expect( getBlockType( 'blockberg/callout' ) ).toBeDefined();
		expect( getBlockType( 'core/embed' ) ).toBeUndefined();
	} );

	it( 'keeps its content when it could not be loaded', async () => {
		const { registerBlocks } = require( '../blocks' );
		const { parse, serialize } = require( '@wordpress/blocks' );
		const html =
			'<!-- wp:blockberg/callout {"tone":"warning"} -->\n<div class="wp-block-blockberg-callout is-tone-warning"><!-- wp:paragraph -->\n<p>Careful</p>\n<!-- /wp:paragraph --></div>\n<!-- /wp:blockberg/callout -->';

		registerBlocks();
		const blocks = parse( html );

		expect( blocks[ 0 ].name ).toBe( 'core/missing' );
		// Gutenberg puts the blocks inside an unknown block on lines of their own; nothing else may change.
		const withoutLines = ( text ) => text.replace( /\n/g, '' );
		expect( withoutLines( serialize( blocks ) ) ).toBe(
			withoutLines( html )
		);
	} );
} );
