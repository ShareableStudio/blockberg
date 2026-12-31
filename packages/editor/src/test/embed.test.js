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

import { videoFrom } from '../own-blocks/embed';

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

// The same addresses core tests in PHP (Renderer\Block\Embed), so the editor and the page agree on a video.
const ADDRESSES = JSON.parse(
	fs.readFileSync(
		path.join(
			__dirname,
			'../../../core/tests/Fixtures/video-addresses.json'
		),
		'utf8'
	)
);

describe( 'videoFrom', () => {
	it( 'has addresses to check', () => {
		expect( ADDRESSES.length ).toBeGreaterThan( 50 );
		expect( ADDRESSES.some( ( { player } ) => player === null ) ).toBe(
			true
		);
		expect( ADDRESSES.some( ( { player } ) => player !== null ) ).toBe(
			true
		);
	} );

	it.each( ADDRESSES.map( ( entry ) => [ entry.name, entry ] ) )(
		'agrees with PHP on %s',
		( name, { url, player } ) => {
			const video = videoFrom( url );

			expect( video?.player ?? null ).toBe( player );
		}
	);

	it( 'names the provider', () => {
		expect( videoFrom( 'https://youtu.be/dQw4w9WgXcQ' ).provider ).toBe(
			'youtube'
		);
		expect( videoFrom( 'https://vimeo.com/76979871' ).provider ).toBe(
			'vimeo'
		);
	} );

	it( 'never builds a player from anything but the video id', () => {
		const { player } = videoFrom(
			'https://user:pw@www.youtube.com:8443/watch?v=dQw4w9WgXcQ&x="><script>'
		);

		expect( player ).toBe(
			'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ'
		);
	} );
} );
