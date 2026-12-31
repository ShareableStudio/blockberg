/**
 * This file is part of Blockberg.
 *
 * @copyright 2026 Shareable.Studio
 * @author    Yang <yang@shareable.studio>
 * @link      https://blockberg.dev
 * @license   MIT (see LICENSE)
 */

/* global describe, it, expect, jest, beforeEach, afterEach */

// A real editor, real parser and real serializer: no mocks. Only what leaves the process is out of the picture.
import { act } from 'react';

import { init } from '../index';

const CALLOUT =
	'<!-- wp:acme/callout -->\n<aside class="wp-block-acme-callout"><p>Look <strong>here</strong></p></aside>\n<!-- /wp:acme/callout -->';
const CONTENT =
	'<!-- wp:paragraph -->\n<p>Before</p>\n<!-- /wp:paragraph -->\n\n' +
	CALLOUT +
	'\n\n<!-- wp:paragraph -->\n<p>After</p>\n<!-- /wp:paragraph -->';

// The block of the documented example (docs/floes.md), written with the tools a Floe gets.
const callout = ( { blocks, blockEditor, element } ) => {
	const { createElement: el } = element;
	const { RichText, useBlockProps } = blockEditor;

	blocks.registerBlockType( 'acme/callout', {
		apiVersion: 3,
		title: 'Callout',
		category: 'text',
		attributes: { text: { type: 'string', source: 'html', selector: 'p' } },
		edit: function Edit( { attributes, setAttributes } ) {
			return el(
				'aside',
				useBlockProps(),
				el( RichText, {
					tagName: 'p',
					value: attributes.text,
					onChange: ( text ) => setAttributes( { text } ),
				} )
			);
		},
		save: ( { attributes } ) =>
			el(
				'aside',
				useBlockProps.save(),
				el( RichText.Content, { tagName: 'p', value: attributes.text } )
			),
	} );
};

const waitFor = async ( check, tries = 6000 ) => {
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

// The first editor loads the whole WordPress editor in jsdom, which is slow.
jest.setTimeout( 120000 );

describe( 'an editor with a Floe', () => {
	let textarea;
	let handle;
	let errorSpy;

	const start = async ( content, floes ) => {
		textarea = document.createElement( 'textarea' );
		textarea.value = content;
		document.body.appendChild( textarea );
		await act( async () => {
			handle = init( textarea, { floes } );
		} );
		await waitFor( () => {
			if (
				! textarea.nextElementSibling?.querySelector( '[data-type]' )
			) {
				throw new Error( 'not mounted' );
			}
		} );
		// Time for anything that would rewrite the field after the editor opened.
		await act( async () => {
			await new Promise( ( resolve ) => setTimeout( resolve, 200 ) );
		} );
	};

	const types = () =>
		Array.from(
			textarea.nextElementSibling.querySelectorAll( '[data-type]' )
		).map( ( node ) => node.getAttribute( 'data-type' ) );

	// React and the editor packages log their own noise in jsdom: only what Blockberg reports counts.
	const reported = () =>
		errorSpy.mock.calls.filter(
			( call ) =>
				typeof call[ 0 ] === 'string' &&
				/^Blockberg: the Floe .* failed\.$/.test( call[ 0 ] )
		);

	beforeEach( () => {
		errorSpy = jest
			.spyOn( console, 'error' )
			.mockImplementation( () => {} );
	} );

	afterEach( async () => {
		await act( async () => {
			handle?.destroy();
		} );
		document.body.innerHTML = '';
		jest.restoreAllMocks();
	} );

	it( 'shows the block of the Floe and leaves the textarea byte-identical', async () => {
		await start( CONTENT, [ callout ] );

		expect( types() ).toEqual( [
			'core/paragraph',
			'acme/callout',
			'core/paragraph',
		] );
		expect(
			textarea.nextElementSibling.querySelector(
				'[data-type="acme/callout"] strong'
			).textContent
		).toBe( 'here' );
		expect( textarea.value ).toBe( CONTENT );
		expect( reported() ).toEqual( [] );
	} );

	it( 'keeps the content unchanged when the Floe fails', async () => {
		const content = CONTENT.replace( 'acme/callout', 'acme/failing-box' );
		const failing = () => {
			throw new Error( 'broken Floe' );
		};

		await start( content, [ failing ] );

		expect( types() ).toContain( 'core/missing' );
		expect( types() ).not.toContain( 'acme/failing-box' );
		expect( textarea.value ).toBe( content );
		expect( reported() ).toHaveLength( 1 );
	} );

	it( 'opens the editor without a Floe that rejects, and the next Floe still works', async () => {
		const content = CONTENT.replace( 'acme/callout', 'acme/other-box' );
		const other = ( { blocks, blockEditor, element } ) => {
			const { createElement: el } = element;
			blocks.registerBlockType( 'acme/other-box', {
				apiVersion: 3,
				title: 'Other',
				category: 'text',
				attributes: {},
				edit: () => el( 'div', blockEditor.useBlockProps(), 'other' ),
				save: () => null,
			} );
		};

		await start( content, [
			() => Promise.reject( new Error( 'no' ) ),
			other,
		] );

		expect( reported() ).toHaveLength( 1 );
		expect( types() ).toContain( 'acme/other-box' );
		expect( textarea.value ).toBe( content );
	} );
} );
