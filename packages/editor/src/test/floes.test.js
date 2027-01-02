/**
 * This file is part of Blockberg.
 *
 * @copyright 2026 Shareable.Studio
 * @author    Yang <yang@shareable.studio>
 * @link      https://blockberg.dev
 * @license   MIT (see LICENSE)
 */

/* global describe, it, expect, jest, beforeEach, afterEach */
import { getBlockType, getBlockVariations } from '@wordpress/blocks';
import { setLocaleData } from '@wordpress/i18n';

import { loadFloes, floeBlockNames } from '../floes';

// floes.js remembers the floes it has started, as it should (two editors on a page share one). So each test
// uses block names and functions of its own.
//
// Jest turns `import( address )` into a require(), which can't fetch a URL: an address resolves to a virtual module
// registered with jest.doMock() under its full address. What this does not cover: the real dynamic import() in a
// browser, and the `webpackIgnore` comment that keeps webpack from bundling it.
const ORIGIN = window.location.origin;

const options = ( floes ) => ( {
	locale: 'en',
	translations: null,
	floes,
} );

const settings = ( title = 'Test' ) => ( {
	apiVersion: 3,
	title,
	category: 'text',
	attributes: {},
	edit: () => null,
	save: () => null,
} );

const registering =
	( ...names ) =>
	( { blocks } ) =>
		names.forEach( ( name ) => blocks.registerFloe( name, settings() ) );

const module = ( floe ) =>
	jest.doMock(
		floe.address,
		() => ( { __esModule: true, default: floe.default } ),
		{ virtual: true }
	);

describe( 'floes', () => {
	let errorSpy;

	beforeEach( () => {
		errorSpy = jest
			.spyOn( console, 'error' )
			.mockImplementation( () => {} );
	} );

	afterEach( () => {
		jest.restoreAllMocks();
	} );

	describe( 'a Floe that is a function', () => {
		it( 'gets the documented groups and tools', async () => {
			let tools = null;

			await loadFloes(
				options( [
					( given ) => {
						tools = given;
					},
				] )
			);

			expect( Object.keys( tools ).sort() ).toEqual( [
				'blockEditor',
				'blocks',
				'components',
				'element',
				'i18n',
			] );
			expect( Object.keys( tools.blocks ).sort() ).toEqual( [
				'createBlock',
				'registerBlockType',
				'registerFloe',
				'registerFloeVariation',
			] );
			expect( Object.keys( tools.blockEditor ).sort() ).toEqual( [
				'AlignmentControl',
				'BlockControls',
				'InnerBlocks',
				'InspectorControls',
				'MediaPlaceholder',
				'RichText',
				'useBlockProps',
				'useInnerBlocksProps',
			] );
			expect( Object.keys( tools.components ).sort() ).toEqual( [
				'Button',
				'Notice',
				'PanelBody',
				'Path',
				'Placeholder',
				'RangeControl',
				'SVG',
				'SelectControl',
				'Spinner',
				'TextControl',
				'TextareaControl',
				'ToggleControl',
				'ToolbarButton',
				'ToolbarGroup',
			] );
			expect( Object.keys( tools.element ).sort() ).toEqual( [
				'Fragment',
				'RawHTML',
				'createElement',
				'useCallback',
				'useEffect',
				'useMemo',
				'useRef',
				'useState',
			] );
			expect( Object.keys( tools.i18n ).sort() ).toEqual( [
				'__',
				'_n',
				'sprintf',
			] );
			expect( errorSpy ).not.toHaveBeenCalled();
		} );

		it( 'gets tools that are defined and cannot be replaced', async () => {
			let tools = null;

			await loadFloes(
				options( [
					( given ) => {
						tools = given;
					},
				] )
			);

			for ( const group of Object.values( tools ) ) {
				expect( Object.isFrozen( group ) ).toBe( true );
				for ( const tool of Object.values( group ) ) {
					expect( tool ).toBeDefined();
				}
			}
		} );

		it( 'registers its blocks and gives their names to floeBlockNames()', async () => {
			const floe = registering( 'acme/one', 'acme/two' );

			await loadFloes( options( [ floe ] ) );

			expect( getBlockType( 'acme/one' ) ).toBeDefined();
			expect( getBlockType( 'acme/two' ) ).toBeDefined();
			expect( floeBlockNames( [ floe ] ) ).toEqual( [
				'acme/one',
				'acme/two',
			] );
			expect( errorSpy ).not.toHaveBeenCalled();
		} );

		it( 'returns the registered block type from registerFloe', async () => {
			let type = null;

			await loadFloes(
				options( [
					( { blocks } ) => {
						type = blocks.registerFloe(
							'acme/returned',
							settings( 'Returned' )
						);
					},
				] )
			);

			expect( type.name ).toBe( 'acme/returned' );
			expect( type.title ).toBe( 'Returned' );
		} );

		it( 'registers a block under the older name registerBlockType too', async () => {
			const floe = ( { blocks } ) => {
				expect( blocks.registerBlockType ).toBe( blocks.registerFloe );
				blocks.registerBlockType( 'acme/older-name', settings() );
			};

			await loadFloes( options( [ floe ] ) );

			expect( getBlockType( 'acme/older-name' ) ).toBeDefined();
			expect( floeBlockNames( [ floe ] ) ).toEqual( [
				'acme/older-name',
			] );
			expect( errorSpy ).not.toHaveBeenCalled();
		} );

		it( 'creates a block with createBlock', async () => {
			let block = null;

			await loadFloes(
				options( [
					( { blocks } ) => {
						blocks.registerBlockType( 'acme/created', {
							...settings(),
							attributes: { text: { type: 'string' } },
						} );
						block = blocks.createBlock( 'acme/created', {
							text: 'Hi',
						} );
					},
				] )
			);

			expect( block.name ).toBe( 'acme/created' );
			expect( block.attributes.text ).toBe( 'Hi' );
		} );

		it( 'waits for an async Floe before it goes on', async () => {
			const order = [];

			await loadFloes(
				options( [
					async () => {
						await new Promise( ( resolve ) =>
							setTimeout( resolve, 20 )
						);
						order.push( 'slow' );
					},
					() => order.push( 'next' ),
				] )
			);

			expect( order ).toEqual( [ 'slow', 'next' ] );
		} );

		it( 'knows no blocks of a list that is null or has nothing registered', () => {
			expect( floeBlockNames( null ) ).toEqual( [] );
			expect( floeBlockNames( [] ) ).toEqual( [] );
			expect( floeBlockNames( [ () => {} ] ) ).toEqual( [] );
		} );
	} );

	describe( 'reserved and taken names', () => {
		it.each( [
			[ 'core/', 'core/acme-reserved' ],
			[ 'blockberg/', 'blockberg/acme-reserved' ],
		] )( 'refuses a name in %s and reports it', async ( prefix, name ) => {
			const floe = registering( name );

			await loadFloes( options( [ floe ] ) );

			expect( getBlockType( name ) ).toBeUndefined();
			expect( floeBlockNames( [ floe ] ) ).toEqual( [] );
			expect( errorSpy ).toHaveBeenCalledTimes( 1 );
			expect( String( errorSpy.mock.calls[ 0 ][ 1 ] ) ).toContain(
				'reserved'
			);
		} );

		it( 'keeps the blocks a Floe registered before the refused one', async () => {
			const floe = registering( 'acme/before-refusal', 'core/nope' );

			await loadFloes( options( [ floe ] ) );

			expect( getBlockType( 'acme/before-refusal' ) ).toBeDefined();
			expect( floeBlockNames( [ floe ] ) ).toEqual( [
				'acme/before-refusal',
			] );
		} );

		it( 'does not touch a block of the editor that has a similar name', async () => {
			const before = getBlockType( 'core/paragraph' );

			await loadFloes( options( [ registering( 'core/paragraph' ) ] ) );

			expect( getBlockType( 'core/paragraph' ) ).toBe( before );
		} );

		it( 'allows a name that only starts like a reserved one', async () => {
			const floe = registering( 'corex/ok', 'blockbergs/ok' );

			await loadFloes( options( [ floe ] ) );

			expect( floeBlockNames( [ floe ] ) ).toEqual( [
				'corex/ok',
				'blockbergs/ok',
			] );
			expect( errorSpy ).not.toHaveBeenCalled();
		} );

		it( 'does not register a name that is registered already, and keeps the first block', async () => {
			const first = ( { blocks } ) =>
				blocks.registerBlockType( 'acme/taken', settings( 'First' ) );
			const second = ( { blocks } ) =>
				blocks.registerBlockType( 'acme/taken', settings( 'Second' ) );

			await loadFloes( options( [ first, second ] ) );

			expect( getBlockType( 'acme/taken' ).title ).toBe( 'First' );
			expect( errorSpy ).not.toHaveBeenCalled();
		} );
	} );

	describe( 'variations', () => {
		const adding =
			( blockName, variation ) =>
			( { blocks } ) =>
				blocks.registerFloeVariation( blockName, variation );
		const namesOf = ( blockName ) =>
			( getBlockVariations( blockName ) ?? [] ).map(
				( { name } ) => name
			);

		it( 'adds a variation to a block, and no block name', async () => {
			const floe = ( tools ) => {
				registering( 'acme/varied' )( tools );
				adding( 'acme/varied', {
					name: 'acme/hero',
					title: 'Hero',
					scope: [ 'inserter' ],
				} )( tools );
			};

			await loadFloes( options( [ floe ] ) );

			expect( namesOf( 'acme/varied' ) ).toEqual( [ 'acme/hero' ] );
			expect( floeBlockNames( [ floe ] ) ).toEqual( [ 'acme/varied' ] );
			expect( errorSpy ).not.toHaveBeenCalled();
		} );

		it( 'keeps a variation of a block that is registered later', async () => {
			await loadFloes(
				options( [
					adding( 'acme/later', { name: 'acme/early', title: 'E' } ),
					registering( 'acme/later' ),
				] )
			);

			expect( namesOf( 'acme/later' ) ).toEqual( [ 'acme/early' ] );
		} );

		it.each( [
			[ 'without a prefix', 'hero' ],
			[ 'with the prefix core/', 'core/hero' ],
			[ 'with the prefix blockberg/', 'blockberg/hero' ],
			[ 'with nothing after the prefix', 'acme/' ],
			[ 'that is missing', undefined ],
		] )( 'refuses a name %s and reports it', async ( label, name ) => {
			await loadFloes(
				options( [
					registering( 'acme/refusing' ),
					adding( 'acme/refusing', { name, title: 'Hero' } ),
				] )
			);

			expect( namesOf( 'acme/refusing' ) ).toEqual( [] );
			expect( errorSpy ).toHaveBeenCalledTimes( 1 );
			expect( errorSpy.mock.calls[ 0 ][ 1 ].message ).toContain(
				'needs a prefix of your own'
			);
		} );

		it( 'refuses to change the default of a block', async () => {
			await loadFloes(
				options( [
					registering( 'acme/defaulted' ),
					adding( 'acme/defaulted', {
						name: 'acme/default',
						title: 'Default',
						isDefault: true,
					} ),
				] )
			);

			expect( namesOf( 'acme/defaulted' ) ).toEqual( [] );
			expect( errorSpy.mock.calls[ 0 ][ 1 ].message ).toContain(
				"can't be the default"
			);
		} );
	} );

	describe( 'starting', () => {
		it( 'runs the same Floe once for two editors', async () => {
			const floe = jest.fn();

			await loadFloes( options( [ floe ] ) );
			await loadFloes( options( [ floe ] ) );

			expect( floe ).toHaveBeenCalledTimes( 1 );
		} );

		it( 'runs the same Floe once when two editors start together', async () => {
			const floe = jest.fn( registering( 'acme/together' ) );

			await Promise.all( [
				loadFloes( options( [ floe ] ) ),
				loadFloes( options( [ floe ] ) ),
			] );

			expect( floe ).toHaveBeenCalledTimes( 1 );
			expect( floeBlockNames( [ floe ] ) ).toEqual( [ 'acme/together' ] );
		} );

		it( 'runs the same Floe once when the option lists it twice', async () => {
			const floe = jest.fn();

			await loadFloes( options( [ floe, floe ] ) );

			expect( floe ).toHaveBeenCalledTimes( 1 );
		} );

		it( 'gives the second editor the blocks of a Floe the first one started', async () => {
			const floe = registering( 'acme/shared' );

			await loadFloes( options( [ floe ] ) );
			await loadFloes( options( [ floe ] ) );

			expect( floeBlockNames( [ floe ] ) ).toEqual( [ 'acme/shared' ] );
		} );

		it( 'runs floes in the order of the option', async () => {
			const order = [];
			const make = ( label ) => () => {
				order.push( label );
			};

			await loadFloes(
				options( [ make( 'a' ), make( 'b' ), make( 'c' ) ] )
			);

			expect( order ).toEqual( [ 'a', 'b', 'c' ] );
		} );

		it( 'lists block names in the order of the option', async () => {
			const one = registering( 'acme/order-one' );
			const two = registering( 'acme/order-two' );

			await loadFloes( options( [ two, one ] ) );

			expect( floeBlockNames( [ two, one ] ) ).toEqual( [
				'acme/order-two',
				'acme/order-one',
			] );
			expect( floeBlockNames( [ one, two ] ) ).toEqual( [
				'acme/order-one',
				'acme/order-two',
			] );
		} );

		it( 'does nothing for an empty list', async () => {
			await expect( loadFloes( options( [] ) ) ).resolves.toBe(
				undefined
			);
			expect( errorSpy ).not.toHaveBeenCalled();
		} );

		it( 'loads translations before a Floe runs', async () => {
			let title = null;
			const translations = {
				'': { domain: 'default', lang: 'de_DE' },
				'Floe title': [ 'Titel des Floes' ],
			};

			try {
				await loadFloes( {
					locale: 'de_DE',
					translations,
					floes: [
						( { i18n } ) => {
							title = i18n.__( 'Floe title' );
						},
					],
				} );
			} finally {
				setLocaleData( { '': { domain: 'default' } } );
			}

			expect( title ).toBe( 'Titel des Floes' );
		} );
	} );

	describe( 'a Floe that fails', () => {
		const expectReported = () => {
			expect( errorSpy ).toHaveBeenCalledTimes( 1 );
			expect( errorSpy.mock.calls[ 0 ][ 0 ] ).toMatch(
				/^Blockberg: the Floe .* failed\.$/
			);
		};

		it( 'is reported when it throws, and the next one still runs', async () => {
			const next = registering( 'acme/after-throw' );
			const failing = function throwing() {
				throw new Error( 'boom' );
			};

			await loadFloes( options( [ failing, next ] ) );

			expectReported();
			expect( errorSpy.mock.calls[ 0 ][ 0 ] ).toContain( 'throwing' );
			expect( errorSpy.mock.calls[ 0 ][ 1 ].message ).toBe( 'boom' );
			expect( getBlockType( 'acme/after-throw' ) ).toBeDefined();
		} );

		it( 'is reported when it rejects, and the next one still runs', async () => {
			const next = registering( 'acme/after-reject' );

			await loadFloes(
				options( [
					() => Promise.reject( new Error( 'later' ) ),
					next,
				] )
			);

			expectReported();
			expect( errorSpy.mock.calls[ 0 ][ 1 ].message ).toBe( 'later' );
			expect( getBlockType( 'acme/after-reject' ) ).toBeDefined();
		} );

		it( 'is reported by each editor that starts without it', async () => {
			const failing = () => {
				throw new Error( 'once' );
			};

			await loadFloes( options( [ failing ] ) );
			await loadFloes( options( [ failing ] ) );

			// The second editor also opens without it, and says so.
			expect( errorSpy ).toHaveBeenCalledTimes( 2 );
		} );

		it( 'is reported when it is an address of a module without a function', async () => {
			module( {
				address: `${ ORIGIN }/floes/no-function.js`,
				default: 'not a function',
			} );
			const next = registering( 'acme/after-export' );

			await loadFloes( options( [ '/floes/no-function.js', next ] ) );

			expectReported();
			expect( errorSpy.mock.calls[ 0 ][ 0 ] ).toContain(
				`${ ORIGIN }/floes/no-function.js`
			);
			expect( errorSpy.mock.calls[ 0 ][ 1 ].message ).toMatch(
				/default export has to be a function/
			);
			expect( getBlockType( 'acme/after-export' ) ).toBeDefined();
		} );

		it( 'is reported when its address has no default export', async () => {
			jest.doMock(
				`${ ORIGIN }/floes/no-default.js`,
				() => ( { __esModule: true, other: () => {} } ),
				{ virtual: true }
			);

			await loadFloes( options( [ '/floes/no-default.js' ] ) );

			expectReported();
			expect( errorSpy.mock.calls[ 0 ][ 1 ].message ).toMatch(
				/default export has to be a function/
			);
		} );

		it( 'is reported when its address cannot be loaded', async () => {
			const next = registering( 'acme/after-missing' );

			await loadFloes( options( [ '/floes/missing.js', next ] ) );

			expectReported();
			expect( getBlockType( 'acme/after-missing' ) ).toBeDefined();
		} );
	} );

	describe( 'an address', () => {
		it.each( [
			[ 'on the same site', '/floes/same.js', 'same' ],
			[ 'relative to the page', 'floes/relative.js', 'relative' ],
			[
				'with the full address of the site',
				`${ ORIGIN }/floes/full.js`,
				'full',
			],
		] )(
			'runs the default export of a script %s',
			async ( name, address, id ) => {
				const floe = jest.fn( registering( `acme/from-${ id }` ) );
				module( {
					address: new URL( address, document.baseURI ).href,
					default: floe,
				} );

				await loadFloes( options( [ address ] ) );

				expect( floe ).toHaveBeenCalledTimes( 1 );
				expect( errorSpy ).not.toHaveBeenCalled();
				expect( floeBlockNames( [ address ] ) ).toEqual( [
					`acme/from-${ id }`,
				] );
			}
		);

		it( 'is loaded once for two editors', async () => {
			let loads = 0;
			const floe = jest.fn();
			jest.doMock(
				`${ ORIGIN }/floes/once.js`,
				() => {
					loads++;
					return { __esModule: true, default: floe };
				},
				{ virtual: true }
			);

			await loadFloes( options( [ '/floes/once.js' ] ) );
			await loadFloes( options( [ '/floes/once.js' ] ) );
			await loadFloes( options( [ `${ ORIGIN }/floes/once.js` ] ) );

			expect( floe ).toHaveBeenCalledTimes( 1 );
			expect( loads ).toBe( 1 );
		} );

		it.each( [
			[ 'another host', 'http://other.example/floes/x.js' ],
			[ 'another port', 'http://localhost:8080/floes/x.js' ],
			[ 'another scheme', 'https://localhost/floes/x.js' ],
			[ 'no scheme, another host', '//other.example/floes/x.js' ],
			[ 'a userinfo trick', 'http://localhost@other.example/x.js' ],
			[ 'javascript:', 'javascript:alert(1)' ],
			[ 'data:', 'data:text/javascript,export default () => {}' ],
		] )( 'is never imported with %s', async ( name, address ) => {
			const floe = jest.fn();
			const full = new URL( address, document.baseURI ).href;
			module( { address: full, default: floe } );

			await loadFloes( options( [ address ] ) );

			expect( floe ).not.toHaveBeenCalled();
			expect( errorSpy ).toHaveBeenCalledTimes( 1 );
			expect( errorSpy.mock.calls[ 0 ][ 1 ].message ).toBe(
				'it has to be on the same site as the page'
			);
		} );
	} );
} );
