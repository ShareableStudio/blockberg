/**
 * This file is part of Blockberg.
 *
 * @copyright 2026 Shareable.Studio
 * @author    Yang <yang@shareable.studio>
 * @link      https://blockberg.dev
 * @license   MIT (see LICENSE)
 */
/* global describe, it, expect, jest, beforeAll, afterAll, beforeEach, afterEach */
import { act } from 'react';
import { hasFilter } from '@wordpress/hooks';

import { init } from '../index';
import { createLibrary, registerLibrary } from '../library';
import { resolveOptions } from '../options';

const IMAGE =
	'<!-- wp:image -->\n<figure class="wp-block-image"><img alt=""/></figure>\n<!-- /wp:image -->';
const GALLERY =
	'<!-- wp:gallery -->\n<figure class="wp-block-gallery has-nested-images columns-default is-cropped"></figure>\n<!-- /wp:gallery -->';
const GALLERY_WITH_IMAGE =
	'<!-- wp:gallery {"linkTo":"none"} -->\n<figure class="wp-block-gallery has-nested-images columns-default is-cropped"><!-- wp:image {"sizeSlug":"large","linkDestination":"none"} -->\n<figure class="wp-block-image size-large"><img src="https://example.test/old.jpg" alt="Old"/></figure>\n<!-- /wp:image --></figure>\n<!-- /wp:gallery -->';

// In Jest the CommonJS build of the block editor fails to load: its components import each other in a circle, and the
// gallery's InnerBlocks stays undefined, so the gallery block crashes. The ES module build loads fine.
jest.mock( '@wordpress/block-editor', () =>
	jest.requireActual(
		require( 'path' ).join(
			require( 'path' ).dirname(
				require.resolve( '@wordpress/block-editor/package.json' )
			),
			'build-module/index.mjs'
		)
	)
);

describe( 'createLibrary', () => {
	const make = ( mediaLibrary ) => {
		const onNotice = jest.fn();
		const library = createLibrary( {
			options: resolveOptions( { mediaLibrary } ),
			onNotice,
		} );
		return { library, onNotice };
	};
	const ask = { multiple: false, types: [ 'image' ] };

	it( 'is undefined without the option', () => {
		expect( make( undefined ).library ).toBeUndefined();
		expect( make( null ).library ).toBeUndefined();
	} );

	it( 'passes multiple and types to the function', async () => {
		const open = jest.fn().mockResolvedValue( null );
		await make( open ).library( { multiple: true, types: [ 'image' ] } );

		expect( open ).toHaveBeenCalledWith( {
			multiple: true,
			types: [ 'image' ],
		} );
	} );

	it( 'gives one chosen item as a list of one', async () => {
		const { library } = make( () => ( {
			id: '7',
			url: 'https://example.test/a.jpg',
			alt: 'A',
			mime: 'image/jpeg',
		} ) );

		expect( await library( ask ) ).toEqual( [
			expect.objectContaining( {
				id: 7,
				url: 'https://example.test/a.jpg',
				alt: 'A',
				type: 'image',
			} ),
		] );
	} );

	it( 'gives a list of items, also from a promise', async () => {
		const { library } = make( () =>
			Promise.resolve( [
				{ url: 'https://example.test/a.jpg' },
				{ url: 'https://example.test/b.jpg' },
			] )
		);

		const files = await library( { multiple: true, types: [ 'image' ] } );

		expect( files.map( ( file ) => file.url ) ).toEqual( [
			'https://example.test/a.jpg',
			'https://example.test/b.jpg',
		] );
	} );

	it.each( [
		[ 'null', null ],
		[ 'undefined', undefined ],
		[ 'an empty list', [] ],
	] )(
		'gives an empty list for %s, without a notice',
		async ( name, value ) => {
			const { library, onNotice } = make( () => value );

			expect( await library( ask ) ).toEqual( [] );
			expect( onNotice ).not.toHaveBeenCalled();
		}
	);

	it.each( [
		[ 'a string', 'abc' ],
		[ 'a negative number', -3 ],
		[ 'a decimal', '1.5' ],
		[ 'an object', {} ],
	] )( 'drops an id that is %s, as toBlockMedia does', async ( name, id ) => {
		const { library } = make( () => ( {
			id,
			url: 'https://example.test/a.jpg',
		} ) );

		const [ file ] = await library( ask );

		expect( file.id ).toBeUndefined();
		expect( file.url ).toBe( 'https://example.test/a.jpg' );
	} );

	it.each( [
		[
			'a rejected promise',
			() => Promise.reject( new Error( 'Offline' ) ),
			'Offline',
		],
		[
			'a function that throws',
			() => {
				throw new Error( 'Broken' );
			},
			'Broken',
		],
		[ 'an item without url', () => ( { id: 1 } ), 'no media URL' ],
		[
			'a list with an item without url',
			() => [ { url: 'x' }, {} ],
			'no media URL',
		],
	] )(
		'shows a notice and gives an empty list for %s',
		async ( name, fn, text ) => {
			const { library, onNotice } = make( fn );

			expect( await library( ask ) ).toEqual( [] );
			expect( onNotice ).toHaveBeenCalledTimes( 1 );
			expect( onNotice.mock.calls[ 0 ][ 0 ] ).toContain(
				'The media library failed:'
			);
			expect( onNotice.mock.calls[ 0 ][ 0 ] ).toContain( text );
		}
	);
} );

describe( 'createLibrary with the address of a Blockberg Media library', () => {
	let createLibraryFresh;
	let scripts;
	const ask = { multiple: true, types: [ 'image' ] };

	const make = ( mediaLibrary, locale = 'en' ) => {
		const onNotice = jest.fn();
		const library = createLibraryFresh( {
			options: resolveOptions( { mediaLibrary, locale } ),
			onNotice,
		} );
		return { library, onNotice };
	};

	// jsdom loads no scripts: catch them as they are appended and fire the events by hand.
	const fire = ( script, type ) =>
		script.dispatchEvent( new window.Event( type ) );
	const flush = () => new Promise( ( resolve ) => setTimeout( resolve, 0 ) );

	beforeEach( () => {
		// A fresh module, so the scripts loaded by an earlier test are forgotten.
		jest.isolateModules( () => {
			createLibraryFresh = require( '../library' ).createLibrary;
		} );
		scripts = [];
		const append = document.head.append.bind( document.head );
		jest.spyOn( document.head, 'append' ).mockImplementation(
			( ...nodes ) => {
				nodes.forEach( ( node ) => {
					if ( node.tagName === 'SCRIPT' ) {
						scripts.push( node );
					} else {
						append( node );
					}
				} );
			}
		);
	} );

	afterEach( () => {
		delete window.BlockbergMedia;
		document.querySelectorAll( 'script' ).forEach( ( s ) => s.remove() );
		jest.restoreAllMocks();
	} );

	it( 'loads nothing before the first click', () => {
		make( '/blockberg-media' );

		expect( scripts ).toHaveLength( 0 );
	} );

	it.each( [
		[
			'a relative address',
			'/blockberg-media',
			'http://localhost/blockberg-media?r=picker.js',
		],
		[
			'an absolute address on the same origin',
			'http://localhost/media.php',
			'http://localhost/media.php?r=picker.js',
		],
		[
			'an address with a query',
			'/media.php?token=abc&r=other',
			'http://localhost/media.php?token=abc&r=picker.js',
		],
	] )(
		'loads the script of %s with r=picker.js',
		async ( name, address, expected ) => {
			window.BlockbergMedia = undefined;
			const { library } = make( address );

			const pending = library( ask );
			await flush();

			expect( scripts ).toHaveLength( 1 );
			expect( scripts[ 0 ].src ).toBe( expected );

			window.BlockbergMedia = {
				open: jest.fn().mockResolvedValue( null ),
			};
			fire( scripts[ 0 ], 'load' );
			await pending;
		}
	);

	it.each( [
		[ 'another origin', 'https://files.example.test/media.php' ],
		[ 'another port', 'http://localhost:8080/media.php' ],
		[ 'another scheme', 'https://localhost/media.php' ],
		[ 'another subdomain', 'http://cdn.localhost/media.php' ],
		[ 'a protocol-relative address', '//files.example.test/media.php' ],
		[ 'a javascript: address', 'javascript:alert(1)' ],
	] )(
		'refuses %s with a notice and adds no script',
		async ( name, address ) => {
			window.BlockbergMedia = undefined;
			const { library, onNotice } = make( address );

			expect( await library( ask ) ).toEqual( [] );
			await flush();

			expect( scripts ).toHaveLength( 0 );
			expect( onNotice ).toHaveBeenCalledTimes( 1 );
			expect( onNotice.mock.calls[ 0 ][ 0 ] ).toContain(
				'The media library failed:'
			);
			expect( onNotice.mock.calls[ 0 ][ 0 ] ).toContain(
				'has to be on the same site as the page'
			);
		}
	);

	it( 'refuses an address of another origin on every click', async () => {
		const { library, onNotice } = make(
			'https://files.example.test/m.php'
		);

		await library( ask );
		await library( ask );

		expect( onNotice ).toHaveBeenCalledTimes( 2 );
		expect( scripts ).toHaveLength( 0 );
	} );

	it( 'still loads a same-origin address after another editor refused its own', async () => {
		const refused = make( 'https://files.example.test/m.php' ).library;
		const { library } = make( '/blockberg-media' );

		await refused( ask );
		const pending = library( ask );
		await flush();

		expect( scripts ).toHaveLength( 1 );
		expect( scripts[ 0 ].src ).toBe(
			'http://localhost/blockberg-media?r=picker.js'
		);

		window.BlockbergMedia = { open: jest.fn().mockResolvedValue( null ) };
		fire( scripts[ 0 ], 'load' );
		await pending;
	} );

	it( 'loads one script for two clicks', async () => {
		const { library } = make( '/blockberg-media' );

		const first = library( ask );
		const second = library( ask );
		await flush();
		window.BlockbergMedia = { open: jest.fn().mockResolvedValue( null ) };
		fire( scripts[ 0 ], 'load' );
		await Promise.all( [ first, second ] );
		await library( ask );

		expect( scripts ).toHaveLength( 1 );
		expect( window.BlockbergMedia.open ).toHaveBeenCalledTimes( 3 );
	} );

	it( 'loads one script for two editors with the same address', async () => {
		const a = make( '/blockberg-media' ).library;
		const b = make( '/blockberg-media' ).library;

		const pending = [ a( ask ), b( ask ) ];
		await flush();
		window.BlockbergMedia = { open: jest.fn().mockResolvedValue( null ) };
		fire( scripts[ 0 ], 'load' );
		await Promise.all( pending );

		expect( scripts ).toHaveLength( 1 );
	} );

	it( 'uses a BlockbergMedia that is already there without loading', async () => {
		window.BlockbergMedia = { open: jest.fn().mockResolvedValue( null ) };

		await make( '/blockberg-media' ).library( ask );

		expect( scripts ).toHaveLength( 0 );
		expect( window.BlockbergMedia.open ).toHaveBeenCalledTimes( 1 );
	} );

	it.each( [
		[ 'the script fails to load', ( script ) => fire( script, 'error' ) ],
		[
			'the script loads without BlockbergMedia',
			( script ) => fire( script, 'load' ),
		],
	] )(
		'shows the notice and tries again on the next click when %s',
		async ( name, fail ) => {
			const { library, onNotice } = make( '/blockberg-media' );

			const first = library( ask );
			await flush();
			fail( scripts[ 0 ] );

			expect( await first ).toEqual( [] );
			expect( onNotice ).toHaveBeenCalledTimes( 1 );
			expect( onNotice.mock.calls[ 0 ][ 0 ] ).toContain(
				'The media library failed:'
			);
			expect( onNotice.mock.calls[ 0 ][ 0 ] ).toContain(
				'http://localhost/blockberg-media?r=picker.js could not be loaded.'
			);

			const second = library( ask );
			await flush();

			expect( scripts ).toHaveLength( 2 );

			window.BlockbergMedia = {
				open: jest
					.fn()
					.mockResolvedValue( { url: 'https://example.test/a.jpg' } ),
			};
			fire( scripts[ 1 ], 'load' );
			expect( ( await second )[ 0 ].url ).toBe(
				'https://example.test/a.jpg'
			);
		}
	);

	it.each( [
		[ 'de_DE', 'de' ],
		[ 'de-DE', 'de' ],
		[ 'vi', 'vi' ],
		[ 'en', 'en' ],
	] )(
		'opens with url, multiple, types and the language of %s',
		async ( locale, language ) => {
			window.BlockbergMedia = {
				open: jest.fn().mockResolvedValue( null ),
			};

			await make( '/blockberg-media', locale ).library( {
				multiple: false,
				types: [ 'image' ],
			} );

			expect( window.BlockbergMedia.open ).toHaveBeenCalledWith( {
				url: '/blockberg-media',
				multiple: false,
				types: [ 'image' ],
				locale: language,
			} );
		}
	);

	it( 'gives the chosen file and an empty list when closed', async () => {
		window.BlockbergMedia = {
			open: jest
				.fn()
				.mockResolvedValueOnce( {
					url: 'https://example.test/a.jpg',
					mime: 'image/jpeg',
				} )
				.mockResolvedValueOnce( null ),
		};
		const { library, onNotice } = make( '/blockberg-media' );

		expect( ( await library( ask ) ).map( ( f ) => f.url ) ).toEqual( [
			'https://example.test/a.jpg',
		] );
		expect( await library( ask ) ).toEqual( [] );
		expect( onNotice ).not.toHaveBeenCalled();
	} );
} );

describe( 'registerLibrary', () => {
	it( 'is harmless when called twice', () => {
		registerLibrary();
		registerLibrary();

		expect(
			hasFilter( 'editor.MediaUpload', 'blockberg/media-library' )
		).toBe( true );
	} );
} );

describe( 'the Media Library button in an editor', () => {
	// jsdom has no ResizeObserver, which the image block's placeholder needs.
	const resizeObserver = global.ResizeObserver;
	beforeAll( () => {
		global.ResizeObserver = class {
			observe() {}
			unobserve() {}
			disconnect() {}
		};
	} );
	afterAll( () => {
		global.ResizeObserver = resizeObserver;
	} );

	const handles = [];

	const waitFor = async ( check, tries = 300 ) => {
		for ( let i = 0; ; i++ ) {
			await act( async () => {
				await new Promise( ( resolve ) => setTimeout( resolve, 10 ) );
			} );
			try {
				return check();
			} catch ( error ) {
				if ( i >= tries ) {
					throw error;
				}
			}
		}
	};

	const mountEditor = async ( value, options ) => {
		const textarea = document.createElement( 'textarea' );
		textarea.value = value;
		const wrapper = document.createElement( 'div' );
		wrapper.appendChild( textarea );
		document.body.appendChild( wrapper );
		await act( async () => {
			handles.push( init( textarea, options ) );
		} );
		await waitFor( () => {
			if (
				! wrapper.querySelector( '.blockberg' ) ||
				wrapper.querySelector( '.blockberg--loading' )
			) {
				throw new Error( 'not mounted' );
			}
			if ( ! wrapper.querySelector( '.wp-block' ) ) {
				throw new Error( 'no block yet' );
			}
		} );
		return { textarea, wrapper };
	};

	const libraryButton = ( wrapper ) =>
		Array.from(
			wrapper.querySelectorAll( 'button, [role="menuitem"]' )
		).find( ( button ) =>
			/^(Open )?Media Library$/.test( button.textContent.trim() )
		);

	// A gallery that has pictures shows no placeholder: select it and open the "Add" menu of its toolbar.
	const openGalleryAddMenu = async ( wrapper ) => {
		const gallery = wrapper.querySelector( '.wp-block-gallery' );
		await act( async () => {
			gallery.focus();
			gallery.dispatchEvent(
				new window.FocusEvent( 'focusin', { bubbles: true } )
			);
			gallery.click();
		} );
		const add = await waitFor( () => {
			const found = Array.from(
				wrapper.ownerDocument.querySelectorAll( 'button' )
			).find( ( button ) => button.textContent.trim() === 'Add' );
			if ( ! found ) {
				throw new Error( 'no Add button' );
			}
			return found;
		} );
		await act( async () => {
			add.click();
		} );
		await waitFor( () => {
			if ( ! libraryButton( wrapper ) ) {
				throw new Error( 'no Media Library item' );
			}
		} );
	};

	const click = ( button ) =>
		act( async () => {
			button.click();
			await new Promise( ( resolve ) => setTimeout( resolve, 50 ) );
		} );

	const item = ( name ) => ( {
		id: '5',
		url: `https://example.test/${ name }.jpg`,
		alt: `Alt ${ name }`,
		mime: 'image/jpeg',
	} );

	beforeEach( () => {
		globalThis.IS_REACT_ACT_ENVIRONMENT = true;
		jest.spyOn( console, 'error' ).mockImplementation( () => {} );
		jest.spyOn( console, 'warn' ).mockImplementation( () => {} );
	} );

	afterEach( async () => {
		await act( async () => {
			handles.splice( 0 ).forEach( ( handle ) => handle.destroy() );
		} );
		document.body.innerHTML = '';
		jest.restoreAllMocks();
	} );

	it( 'is not in an image placeholder without the option', async () => {
		const { wrapper } = await mountEditor( IMAGE, {
			uploadUrl: '/upload',
		} );

		expect( wrapper.querySelector( '.blockberg' ).textContent ).toContain(
			'Upload'
		);
		expect( libraryButton( wrapper ) ).toBeUndefined();
	} );

	it( 'is in an image placeholder with the option, and writes the chosen picture', async () => {
		const open = jest.fn().mockResolvedValue( item( 'a' ) );
		const { textarea, wrapper } = await mountEditor( IMAGE, {
			uploadUrl: '/upload',
			mediaLibrary: open,
		} );

		await click( libraryButton( wrapper ) );

		expect( open ).toHaveBeenCalledWith( {
			multiple: false,
			types: [ 'image' ],
		} );
		expect( textarea.value ).toContain(
			'src="https://example.test/a.jpg"'
		);
		expect( textarea.value ).toContain( 'alt="Alt a"' );
	} );

	it( 'writes all chosen images into an empty gallery', async () => {
		const open = jest
			.fn()
			.mockResolvedValue( [ item( 'a' ), item( 'b' ) ] );
		const { textarea, wrapper } = await mountEditor( GALLERY, {
			uploadUrl: '/upload',
			mediaLibrary: open,
		} );

		await click( libraryButton( wrapper ) );

		expect( open ).toHaveBeenCalledWith( {
			multiple: true,
			types: [ 'image' ],
		} );
		expect( textarea.value ).toContain( 'https://example.test/a.jpg' );
		expect( textarea.value ).toContain( 'https://example.test/b.jpg' );
	} );

	it( 'adds to the images a gallery already has and keeps the old ones', async () => {
		const open = jest
			.fn()
			.mockResolvedValue( [ item( 'a' ), item( 'b' ) ] );
		const { textarea, wrapper } = await mountEditor( GALLERY_WITH_IMAGE, {
			uploadUrl: '/upload',
			mediaLibrary: open,
		} );

		await openGalleryAddMenu( wrapper );
		await click( libraryButton( wrapper ) );

		const value = textarea.value;
		expect( value ).toContain( 'https://example.test/old.jpg' );
		expect( value ).toContain( 'https://example.test/a.jpg' );
		expect( value ).toContain( 'https://example.test/b.jpg' );
		expect( value.indexOf( 'old.jpg' ) ).toBeLessThan(
			value.indexOf( 'a.jpg' )
		);
		expect( value.indexOf( 'a.jpg' ) ).toBeLessThan(
			value.indexOf( 'b.jpg' )
		);
	} );

	it( 'changes nothing when the library is closed', async () => {
		const open = jest.fn().mockResolvedValue( null );
		const { textarea, wrapper } = await mountEditor( IMAGE, {
			uploadUrl: '/upload',
			mediaLibrary: open,
		} );
		const before = textarea.value;

		await click( libraryButton( wrapper ) );

		expect( open ).toHaveBeenCalledTimes( 1 );
		expect( textarea.value ).toBe( before );
	} );

	it( 'changes nothing for a gallery with images when the library is closed', async () => {
		const open = jest.fn().mockResolvedValue( [] );
		const { textarea, wrapper } = await mountEditor( GALLERY_WITH_IMAGE, {
			uploadUrl: '/upload',
			mediaLibrary: open,
		} );
		const before = textarea.value;

		await openGalleryAddMenu( wrapper );
		await click( libraryButton( wrapper ) );

		expect( textarea.value ).toBe( before );
	} );

	it( 'shows the failure in the editor and writes nothing', async () => {
		const { textarea, wrapper } = await mountEditor( IMAGE, {
			uploadUrl: '/upload',
			mediaLibrary: () => Promise.reject( new Error( 'Offline' ) ),
		} );
		const before = textarea.value;

		await click( libraryButton( wrapper ) );

		expect(
			wrapper.querySelector( '.blockberg__notices' ).textContent
		).toContain( 'The media library failed: Offline' );
		expect( textarea.value ).toBe( before );
	} );

	it( 'gives each of two editors on a page its own function', async () => {
		const openA = jest.fn().mockResolvedValue( item( 'a' ) );
		const openB = jest.fn().mockResolvedValue( item( 'b' ) );
		const first = await mountEditor( IMAGE, {
			uploadUrl: '/upload',
			mediaLibrary: openA,
		} );
		const second = await mountEditor( IMAGE, {
			uploadUrl: '/upload',
			mediaLibrary: openB,
		} );

		await click( libraryButton( second.wrapper ) );

		expect( openA ).not.toHaveBeenCalled();
		expect( openB ).toHaveBeenCalledTimes( 1 );
		expect( second.textarea.value ).toContain( 'b.jpg' );
		expect( first.textarea.value ).not.toContain( 'b.jpg' );

		await click( libraryButton( first.wrapper ) );

		expect( openA ).toHaveBeenCalledTimes( 1 );
		expect( openB ).toHaveBeenCalledTimes( 1 );
		expect( first.textarea.value ).toContain( 'a.jpg' );
	} );

	it( 'shows the button only in the editor that has the option', async () => {
		const open = jest.fn().mockResolvedValue( item( 'a' ) );
		const without = await mountEditor( IMAGE, { uploadUrl: '/upload' } );
		const withLibrary = await mountEditor( IMAGE, {
			uploadUrl: '/upload',
			mediaLibrary: open,
		} );

		expect( libraryButton( without.wrapper ) ).toBeUndefined();
		expect( libraryButton( withLibrary.wrapper ) ).toBeDefined();
	} );

	describe( 'with the address of a Blockberg Media library', () => {
		let scripts;
		let address = 0;
		// The editor keeps the scripts it loaded by address: a new address for each test.
		const nextAddress = () => `/blockberg-media-${ ++address }`;

		beforeEach( () => {
			scripts = [];
			const append = document.head.append.bind( document.head );
			jest.spyOn( document.head, 'append' ).mockImplementation(
				( ...nodes ) => {
					nodes.forEach( ( node ) => {
						if ( node.tagName === 'SCRIPT' ) {
							scripts.push( node );
						} else {
							append( node );
						}
					} );
				}
			);
		} );

		afterEach( () => {
			delete window.BlockbergMedia;
		} );

		const loaded = async ( open ) => {
			await waitFor( () => {
				if ( scripts.length === 0 ) {
					throw new Error( 'no script yet' );
				}
			} );
			window.BlockbergMedia = { open };
			await act( async () => {
				scripts[ 0 ].dispatchEvent( new window.Event( 'load' ) );
			} );
		};

		it( 'loads nothing before the click, then writes the chosen picture', async () => {
			const open = jest.fn().mockResolvedValue( item( 'a' ) );
			const url = nextAddress();
			const { textarea, wrapper } = await mountEditor( IMAGE, {
				uploadUrl: '/upload',
				mediaLibrary: url,
			} );

			expect( scripts ).toHaveLength( 0 );

			const clicking = click( libraryButton( wrapper ) );
			await loaded( open );
			await clicking;

			expect( open ).toHaveBeenCalledWith( {
				url,
				multiple: false,
				types: [ 'image' ],
				locale: 'en',
			} );
			expect( textarea.value ).toContain(
				'src="https://example.test/a.jpg"'
			);
		} );

		it( 'changes nothing when the library is closed', async () => {
			const { textarea, wrapper } = await mountEditor( IMAGE, {
				uploadUrl: '/upload',
				mediaLibrary: nextAddress(),
			} );
			const before = textarea.value;

			const clicking = click( libraryButton( wrapper ) );
			await loaded( jest.fn().mockResolvedValue( null ) );
			await clicking;

			expect( textarea.value ).toBe( before );
		} );
	} );
} );

describe( 'createLibrary titles', () => {
	const choose = async ( item ) => {
		const library = createLibrary( {
			options: resolveOptions( { mediaLibrary: () => item } ),
			onNotice: jest.fn(),
		} );
		return library( { multiple: false, types: [] } );
	};

	it( 'gives a file that is no picture its name as title', async () => {
		const [ file ] = await choose( {
			url: 'https://example.test/files/report.pdf',
			mime: 'application/pdf',
		} );

		expect( file.title ).toBe( 'report.pdf' );
	} );

	it( 'takes the name from the path, not from the query or the fragment', async () => {
		const [ file ] = await choose( {
			url: 'https://example.test/a/b/talk.mp4?token=1&x=/y#t=5',
			mime: 'video/mp4',
		} );

		expect( file.title ).toBe( 'talk.mp4' );
	} );

	it( 'decodes the name', async () => {
		const [ file ] = await choose( {
			url: 'https://example.test/files/B%C3%A1o%20c%C3%A1o%20n%C4%83m.pdf',
			mime: 'application/pdf',
		} );

		expect( file.title ).toBe( 'Báo cáo năm.pdf' );
	} );

	it( 'keeps the name as it is when it cannot be decoded', async () => {
		const [ file ] = await choose( {
			url: 'https://example.test/files/100%.pdf',
			mime: 'application/pdf',
		} );

		expect( file.title ).toBe( '100%.pdf' );
	} );

	it( 'takes the name of a file at a path without a host', async () => {
		const [ file ] = await choose( {
			url: '/uploads/song.mp3',
			mime: 'audio/mpeg',
		} );

		expect( file.title ).toBe( 'song.mp3' );
	} );

	it( 'gives a picture no title', async () => {
		const [ file ] = await choose( {
			url: 'https://example.test/files/a.jpg',
			mime: 'image/jpeg',
		} );

		expect( file ).not.toHaveProperty( 'title' );
	} );

	it( 'gives each file of a list its own title', async () => {
		const library = createLibrary( {
			options: resolveOptions( {
				mediaLibrary: () => [
					{
						url: 'https://example.test/a.pdf',
						mime: 'application/pdf',
					},
					{ url: 'https://example.test/b.jpg', mime: 'image/jpeg' },
				],
			} ),
			onNotice: jest.fn(),
		} );

		const files = await library( { multiple: true, types: [] } );

		expect( files.map( ( file ) => file.title ) ).toEqual( [
			'a.pdf',
			undefined,
		] );
	} );
} );
