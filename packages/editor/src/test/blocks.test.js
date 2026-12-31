/**
 * This file is part of Blockberg.
 *
 * @copyright 2026 Shareable.Studio
 * @author    Yang <yang@shareable.studio>
 * @link      https://blockberg.dev
 * @license   MIT (see LICENSE)
 */

/* global describe, it, expect, jest, beforeEach, afterEach */
import { getBlockType } from '@wordpress/blocks';
import { allowedBlockTypes, BLOCK_NAMES, registerBlocks } from '../blocks';

describe( 'blocks', () => {
	let warnSpy;
	let errorSpy;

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
	} );
} );
