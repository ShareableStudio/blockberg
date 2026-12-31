/**
 * This file is part of Blockberg.
 *
 * @copyright 2026 Shareable.Studio
 * @author    Yang <yang@shareable.studio>
 * @link      https://blockberg.dev
 * @license   MIT (see LICENSE)
 */

/* global describe, it, expect, jest, beforeEach, afterEach */
import { init } from '../index';

const mockMount = jest.fn();
jest.mock( '../mount', () => ( {
	mount: ( ...args ) => mockMount( ...args ),
} ) );

const VALUE =
	'<!-- wp:paragraph -->\n<p>Hello world</p>\n<!-- /wp:paragraph -->';
const FAILED = 'Blockberg: the editor could not be loaded';

// The dynamic import() settles in a later task, and the first one can be slow on a busy machine: wait until
// init() has settled (mounted or fallen back), which always ends with the box no longer loading or removed.
const loaded = async ( textareas = [] ) => {
	const settled = () =>
		textareas.every(
			( textarea ) =>
				! textarea.nextElementSibling?.classList.contains(
					'blockberg--loading'
				)
		);
	for ( let i = 0; i < 500 && ! settled(); i++ ) {
		await new Promise( ( resolve ) => setTimeout( resolve, 10 ) );
	}
	// One more task, so a call that should not happen has had its chance.
	await new Promise( ( resolve ) => setTimeout( resolve, 0 ) );
};

const createTextarea = ( value = VALUE ) => {
	const textarea = document.createElement( 'textarea' );
	textarea.value = value;
	document.body.appendChild( textarea );
	return textarea;
};

const box = ( textarea ) => textarea.nextElementSibling;

describe( 'init', () => {
	let errorSpy;
	let unmount;

	beforeEach( () => {
		unmount = jest.fn();
		mockMount.mockReset();
		mockMount.mockReturnValue( unmount );
		errorSpy = jest
			.spyOn( console, 'error' )
			.mockImplementation( () => {} );
	} );

	afterEach( async () => {
		await loaded();
		document.body.innerHTML = '';
		jest.restoreAllMocks();
	} );

	describe( 'invalid input', () => {
		it.each( [
			[ 'null', null ],
			[ 'a div', document.createElement( 'div' ) ],
			[ 'a string', '#content' ],
		] )( 'throws synchronously for %s as the textarea', ( name, value ) => {
			expect( () => init( value ) ).toThrow( TypeError );
		} );

		it( 'throws synchronously for an invalid option and leaves the textarea untouched', async () => {
			const textarea = createTextarea();

			expect( () => init( textarea, { uploadUrl: 42 } ) ).toThrow();
			await loaded();

			expect( textarea.hidden ).toBe( false );
			expect( textarea.value ).toBe( VALUE );
			expect( box( textarea ) ).toBeNull();
			expect( mockMount ).not.toHaveBeenCalled();
		} );
	} );

	describe( 'while loading', () => {
		it( 'hides the textarea, keeps its value and adds a busy box after it', () => {
			const textarea = createTextarea();

			init( textarea );

			expect( textarea.hidden ).toBe( true );
			expect( textarea.value ).toBe( VALUE );
			expect( box( textarea ).className ).toBe(
				'blockberg blockberg--loading'
			);
			expect( box( textarea ).getAttribute( 'aria-busy' ) ).toBe(
				'true'
			);
		} );

		it( 'removes both markers once mounted', async () => {
			const textarea = createTextarea();

			init( textarea );
			await loaded( [ textarea ] );

			expect( mockMount ).toHaveBeenCalledTimes( 1 );
			expect( box( textarea ).className ).toBe( 'blockberg' );
			expect( box( textarea ).hasAttribute( 'aria-busy' ) ).toBe( false );
			expect( textarea.hidden ).toBe( true );
		} );

		it( 'mounts into the box with the textarea and the resolved options', async () => {
			const textarea = createTextarea();

			init( textarea, { uploadUrl: '/upload' } );
			await loaded( [ textarea ] );

			const [ arg1, arg2, arg3 ] = mockMount.mock.calls[ 0 ];
			expect( arg1 ).toBe( textarea );
			expect( arg2 ).toBe( box( textarea ) );
			expect( arg3.uploadUrl ).toBe( '/upload' );
		} );
	} );

	describe( 'destroy', () => {
		it( 'before loading finishes removes the box, shows the textarea and never mounts', async () => {
			const textarea = createTextarea();

			const handle = init( textarea );
			handle.destroy();
			await loaded();

			expect( box( textarea ) ).toBeNull();
			expect( textarea.hidden ).toBe( false );
			expect( textarea.value ).toBe( VALUE );
			expect( mockMount ).not.toHaveBeenCalled();
		} );

		it( 'after mounting unmounts the editor and restores the textarea', async () => {
			const textarea = createTextarea();
			const handle = init( textarea );
			await loaded( [ textarea ] );

			handle.destroy();

			expect( unmount ).toHaveBeenCalledTimes( 1 );
			expect( box( textarea ) ).toBeNull();
			expect( textarea.hidden ).toBe( false );
			expect( textarea.value ).toBe( VALUE );
		} );

		it( 'is harmless when called twice', async () => {
			const textarea = createTextarea();
			const handle = init( textarea );
			await loaded( [ textarea ] );

			handle.destroy();

			expect( () => handle.destroy() ).not.toThrow();
			expect( unmount ).toHaveBeenCalledTimes( 1 );
			expect( textarea.hidden ).toBe( false );
		} );

		it( 'keeps a textarea that was hidden before hidden', async () => {
			const textarea = createTextarea();
			textarea.hidden = true;
			const handle = init( textarea );

			handle.destroy();

			expect( textarea.hidden ).toBe( true );
		} );
	} );

	describe( 'when the editor cannot be loaded', () => {
		const expectFallback = ( textarea ) => {
			expect( errorSpy ).toHaveBeenCalledTimes( 1 );
			expect( errorSpy.mock.calls[ 0 ][ 0 ] ).toMatch(
				new RegExp( '^' + FAILED )
			);
			expect( box( textarea ) ).toBeNull();
			expect( textarea.hidden ).toBe( false );
			expect( textarea.value ).toBe( VALUE );
		};

		it( 'falls back to the textarea when mount() throws', async () => {
			const textarea = createTextarea();
			mockMount.mockImplementation( () => {
				throw new Error( 'boom' );
			} );

			init( textarea );
			await loaded( [ textarea ] );

			expectFallback( textarea );
			expect( errorSpy.mock.calls[ 0 ][ 1 ].message ).toBe( 'boom' );
		} );
	} );

	it( 'mounts two textareas initialised in a row', async () => {
		const first = createTextarea( 'one' );
		const second = createTextarea( 'two' );

		init( first );
		init( second );
		await loaded( [ first, second ] );

		expect( mockMount ).toHaveBeenCalledTimes( 2 );
		expect( mockMount.mock.calls.map( ( call ) => call[ 0 ] ) ).toEqual( [
			first,
			second,
		] );
		expect( box( first ).className ).toBe( 'blockberg' );
		expect( box( second ).className ).toBe( 'blockberg' );
	} );
} );
