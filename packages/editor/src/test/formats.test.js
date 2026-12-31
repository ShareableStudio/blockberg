/**
 * This file is part of Blockberg.
 *
 * @copyright 2026 Shareable.Studio
 * @author    Yang <yang@shareable.studio>
 * @link      https://blockberg.dev
 * @license   MIT (see LICENSE)
 */

/* global describe, it, expect, jest, beforeEach, afterEach */
// formats.js keeps a module-level "registered" flag, requires the format library lazily and that library
// registers on load, so each test runs in its own module registry (and so its own rich-text store). The test
// body must run inside the registry: the lazy require() happens when registerFormats() is called.
const isolated = ( test ) => () => {
	jest.isolateModules( () => {
		// Loaded first, as in the app (Editor.jsx imports it before formats.js): the format library
		// imports it too, and starting that cycle from inside the library leaves components undefined.
		require( '@wordpress/block-editor' );
		test( {
			formats: require( '../formats' ),
			blocks: require( '../blocks' ),
			richText: require( '@wordpress/rich-text' ),
			i18n: require( '@wordpress/i18n' ),
			data: require( '@wordpress/data' ),
			wpBlocks: require( '@wordpress/blocks' ),
		} );
	} );
};

describe( 'registerFormats', () => {
	let errorSpy;

	beforeEach( () => {
		jest.spyOn( console, 'warn' ).mockImplementation( () => {} );
		errorSpy = jest
			.spyOn( console, 'error' )
			.mockImplementation( () => {} );
	} );

	afterEach( () => {
		jest.restoreAllMocks();
	} );

	it(
		'registers bold, italic and link',
		isolated( ( { formats, richText, data } ) => {
			formats.registerFormats();

			for ( const name of [ 'core/bold', 'core/italic', 'core/link' ] ) {
				expect(
					data.select( richText.store ).getFormatType( name )
				).toBeDefined();
			}
		} )
	);

	it(
		'leaves out the image and math formats',
		isolated( ( { formats, richText, data } ) => {
			formats.registerFormats();

			for ( const name of [ 'core/image', 'core/math' ] ) {
				expect(
					data.select( richText.store ).getFormatType( name )
				).toBeUndefined();
			}
		} )
	);

	it(
		'can be called twice with the same result and no errors',
		isolated( ( { formats, richText, data } ) => {
			const names = () =>
				data
					.select( richText.store )
					.getFormatTypes()
					.map( ( type ) => type.name )
					.sort();
			formats.registerFormats();
			const first = names();
			errorSpy.mockClear();

			expect( () => formats.registerFormats() ).not.toThrow();

			expect( names() ).toEqual( first );
			expect( errorSpy ).not.toHaveBeenCalled();
		} )
	);

	it(
		'uses translations loaded before the call',
		isolated( ( { formats, richText, data, i18n } ) => {
			i18n.setLocaleData(
				{ '': { domain: 'default', lang: 'de_DE' }, Bold: [ 'Fett' ] },
				'default'
			);
			formats.registerFormats();

			expect(
				data.select( richText.store ).getFormatType( 'core/bold' ).title
			).toBe( 'Fett' );
		} )
	);

	it.each( [
		[ 'an inline image', '<img src="https://example.com/a.png" alt="A">' ],
		[ 'inline math', '<math><mi>x</mi></math>' ],
	] )(
		'keeps %s and the registered formats unchanged through parse and serialize',
		( name, inline ) =>
			isolated( ( { formats, blocks, wpBlocks } ) => {
				blocks.registerBlocks();
				formats.registerFormats();
				const markup =
					'<!-- wp:paragraph -->\n<p>Some <strong>bold</strong>, <em>italic</em> and ' +
					'<a href="https://example.com">a link</a> ' +
					inline +
					' end</p>\n<!-- /wp:paragraph -->';

				expect( wpBlocks.serialize( wpBlocks.parse( markup ) ) ).toBe(
					markup
				);
			} )()
	);
} );
