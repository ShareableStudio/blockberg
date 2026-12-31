/**
 * This file is part of Blockberg.
 *
 * @copyright 2026 Shareable.Studio
 * @author    Yang <yang@shareable.studio>
 * @link      https://blockberg.dev
 * @license   MIT (see LICENSE)
 */

/* global describe, it, expect, jest, beforeEach, afterEach */
import { act } from 'react';

import { BLOCK_NAMES } from '../blocks';
import { resolveOptions } from '../options';
import { loadFloes, mount } from '../mount';

// Editor is replaced by a probe: what matters here is the list of blocks mount() offers it.
let mockProps = null;
jest.mock( '../Editor', () => ( props ) => {
	mockProps = props;
	return null;
} );

const floe =
	( name ) =>
	( { blocks } ) =>
		blocks.registerBlockType( name, {
			apiVersion: 3,
			title: 'Test',
			category: 'text',
			attributes: {},
			edit: () => null,
			save: () => null,
		} );

describe( 'mount with Floes', () => {
	let textarea;
	let container;
	let unmount;

	const open = async ( floes, blocks = null ) => {
		const options = resolveOptions( { floes, blocks } );
		// As index.js does: not at all without the option.
		if ( options.floes !== null ) {
			await loadFloes( options );
		}
		await act( async () => {
			unmount = mount( textarea, container, options );
		} );
	};

	beforeEach( () => {
		mockProps = null;
		jest.spyOn( console, 'error' ).mockImplementation( () => {} );
		textarea = document.createElement( 'textarea' );
		container = document.createElement( 'div' );
		document.body.append( textarea, container );
	} );

	afterEach( async () => {
		await act( async () => unmount?.() );
		document.body.innerHTML = '';
		jest.restoreAllMocks();
	} );

	it( 'offers the blocks of a Floe after the built-in ones', async () => {
		await open( [ floe( 'acme/mounted' ) ] );

		expect( mockProps.allowedBlockTypes ).toEqual( [
			...BLOCK_NAMES,
			'acme/mounted',
		] );
	} );

	it( 'offers only the built-in blocks without Floes', async () => {
		await open( null );

		expect( mockProps.allowedBlockTypes ).toEqual( [ ...BLOCK_NAMES ] );
	} );

	it( 'applies the blocks option to the blocks of a Floe too', async () => {
		await open(
			[ floe( 'acme/listed' ), floe( 'acme/unlisted' ) ],
			[ 'core/paragraph', 'acme/listed' ]
		);

		expect( mockProps.allowedBlockTypes ).toEqual( [
			'core/paragraph',
			'acme/listed',
		] );
	} );
} );
