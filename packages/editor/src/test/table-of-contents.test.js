/**
 * This file is part of Blockberg.
 *
 * @copyright 2026 Shareable.Studio
 * @author    Yang <yang@shareable.studio>
 * @link      https://blockberg.dev
 * @license   MIT (see LICENSE)
 */

/* global describe, it, expect, jest */
import fs from 'fs';
import path from 'path';

import { nest } from '../own-blocks/table-of-contents';

// In Jest the CommonJS build of the block editor fails to load (its components import each other in a circle): use
// the ES module build, as library.test.js does.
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

// The same cases core tests in PHP (Renderer\Block\TableOfContents), so the preview and the page nest alike.
const CASES = JSON.parse(
	fs.readFileSync(
		path.join( __dirname, '../../../core/tests/Fixtures/toc-nesting.json' ),
		'utf8'
	)
);

// nest() adds the level to each item; the shared tree has only the text and the children.
const plain = ( items ) =>
	items.map( ( { text, children } ) => ( {
		text,
		children: plain( children ),
	} ) );

describe( 'nest', () => {
	it.each( CASES.map( ( entry ) => [ entry.name, entry ] ) )(
		'nests like PHP: %s',
		( name, { headings, tree } ) => {
			const result = nest(
				headings.map( ( [ level, text ] ) => ( { level, text } ) )
			);

			expect( plain( result ) ).toEqual( tree );
		}
	);

	it( 'gives nothing for no headings', () => {
		expect( nest( [] ) ).toEqual( [] );
	} );

	it( 'keeps the level of each item', () => {
		const [ first ] = nest( [
			{ level: 2, text: 'A' },
			{ level: 4, text: 'B' },
		] );

		expect( first.level ).toBe( 2 );
		expect( first.children[ 0 ].level ).toBe( 4 );
	} );
} );
