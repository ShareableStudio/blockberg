/**
 * This file is part of Blockberg.
 *
 * @copyright 2026 Shareable.Studio
 * @author    Yang <yang@shareable.studio>
 * @link      https://blockberg.dev
 * @license   MIT (see LICENSE)
 */

/* global describe, it, expect, jest, beforeEach, afterEach */

// Content with each block that came with the default set, in the format the blocks save: it opens as that block,
// is valid, and goes back byte for byte. The bridge is tested on each sample; one real editor holds all of them.
import { act } from 'react';
import { parse, serialize } from '@wordpress/blocks';

import { loadOwnBlocks, registerBlocks } from '../blocks';
import { init } from '../index';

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

// [ name, the block it opens as, what the editor saves for it ]
const SAMPLES = [
	[
		'accordion',
		'core/accordion',
		'<!-- wp:accordion {"autoclose":true} -->\n<div role="group" class="wp-block-accordion"><!-- wp:accordion-item {"openByDefault":true} -->\n<div class="wp-block-accordion-item is-open"><!-- wp:accordion-heading -->\n<h3 class="wp-block-accordion-heading has-icon has-icon-right"><button type="button" class="wp-block-accordion-heading__toggle"><span class="wp-block-accordion-heading__toggle-title">Q?</span><span class="wp-block-accordion-heading__toggle-icon" aria-hidden="true">+</span></button></h3>\n<!-- /wp:accordion-heading -->\n\n<!-- wp:accordion-panel -->\n<div role="region" class="wp-block-accordion-panel"><!-- wp:paragraph -->\n<p>A.</p>\n<!-- /wp:paragraph --></div>\n<!-- /wp:accordion-panel --></div>\n<!-- /wp:accordion-item -->\n\n<!-- wp:accordion-item -->\n<div class="wp-block-accordion-item"><!-- wp:accordion-heading -->\n<h3 class="wp-block-accordion-heading has-icon has-icon-right"><button type="button" class="wp-block-accordion-heading__toggle"><span class="wp-block-accordion-heading__toggle-title">Q?</span><span class="wp-block-accordion-heading__toggle-icon" aria-hidden="true">+</span></button></h3>\n<!-- /wp:accordion-heading -->\n\n<!-- wp:accordion-panel -->\n<div role="region" class="wp-block-accordion-panel"><!-- wp:paragraph -->\n<p>A.</p>\n<!-- /wp:paragraph --></div>\n<!-- /wp:accordion-panel --></div>\n<!-- /wp:accordion-item --></div>\n<!-- /wp:accordion -->',
	],
	[
		'details',
		'core/details',
		'<!-- wp:details -->\n<details class="wp-block-details"><summary>More</summary><!-- wp:paragraph -->\n<p>Hidden</p>\n<!-- /wp:paragraph --></details>\n<!-- /wp:details -->',
	],
	[
		'pullquote',
		'core/pullquote',
		'<!-- wp:pullquote -->\n<figure class="wp-block-pullquote"><blockquote><p>Wise words</p><cite>Someone</cite></blockquote></figure>\n<!-- /wp:pullquote -->',
	],
	[
		'verse',
		'core/verse',
		'<!-- wp:verse -->\n<pre class="wp-block-verse">Roses<br>are red</pre>\n<!-- /wp:verse -->',
	],
	[
		'media-text',
		'core/media-text',
		'<!-- wp:media-text {"mediaId":5,"mediaType":"image"} -->\n<div class="wp-block-media-text is-stacked-on-mobile"><figure class="wp-block-media-text__media"><img src="https://example.test/a.jpg" alt="A" class="wp-image-5 size-full"/></figure><div class="wp-block-media-text__content"><!-- wp:paragraph -->\n<p>Side</p>\n<!-- /wp:paragraph --></div></div>\n<!-- /wp:media-text -->',
	],
	[
		'cover',
		'core/cover',
		'<!-- wp:cover {"url":"https://example.test/c.jpg","alt":"C","dimRatio":50} -->\n<div class="wp-block-cover"><img class="wp-block-cover__image-background" alt="C" src="https://example.test/c.jpg"/><span aria-hidden="true" class="wp-block-cover__background has-background-dim"></span><div class="wp-block-cover__inner-container"><!-- wp:paragraph -->\n<p>On top</p>\n<!-- /wp:paragraph --></div></div>\n<!-- /wp:cover -->',
	],
	[
		'video',
		'core/video',
		'<!-- wp:video -->\n<figure class="wp-block-video"><video controls src="https://example.test/v.mp4"></video><figcaption class="wp-element-caption">Cap</figcaption></figure>\n<!-- /wp:video -->',
	],
	[
		'audio',
		'core/audio',
		'<!-- wp:audio -->\n<figure class="wp-block-audio"><audio controls src="https://example.test/a.mp3"></audio></figure>\n<!-- /wp:audio -->',
	],
	[
		'file',
		'core/file',
		'<!-- wp:file {"href":"https://example.test/f.pdf"} -->\n<div class="wp-block-file"><a>f.pdf</a><a href="https://example.test/f.pdf" class="wp-block-file__button wp-element-button" download>Download</a></div>\n<!-- /wp:file -->',
	],
	[
		'embed',
		'core/embed',
		'<!-- wp:embed {"url":"https://youtu.be/dQw4w9WgXcQ","type":"video","providerNameSlug":"youtube","responsive":true,"className":"wp-embed-aspect-16-9 wp-has-aspect-ratio"} -->\n<figure class="wp-block-embed is-type-video is-provider-youtube wp-block-embed-youtube wp-embed-aspect-16-9 wp-has-aspect-ratio"><div class="wp-block-embed__wrapper">\nhttps://youtu.be/dQw4w9WgXcQ\n</div><figcaption class="wp-element-caption">Cap</figcaption></figure>\n<!-- /wp:embed -->',
	],
	[
		'callout (default tone)',
		'blockberg/callout',
		'<!-- wp:blockberg/callout -->\n<div class="wp-block-blockberg-callout is-tone-info"><!-- wp:paragraph -->\n<p>Note</p>\n<!-- /wp:paragraph --></div>\n<!-- /wp:blockberg/callout -->',
	],
	[
		'callout (warning)',
		'blockberg/callout',
		'<!-- wp:blockberg/callout {"tone":"warning"} -->\n<div class="wp-block-blockberg-callout is-tone-warning"><!-- wp:paragraph -->\n<p>Careful</p>\n<!-- /wp:paragraph --></div>\n<!-- /wp:blockberg/callout -->',
	],
	[
		'table of contents (with settings)',
		'blockberg/table-of-contents',
		'<!-- wp:blockberg/table-of-contents {"title":"Contents","maxLevel":4,"ordered":true} /-->',
	],
	[
		'table of contents (default)',
		'blockberg/table-of-contents',
		'<!-- wp:blockberg/table-of-contents /-->',
	],
];

const all = ( blocks ) =>
	blocks.flatMap( ( block ) => [ block, ...all( block.innerBlocks ) ] );

describe( 'content with the blocks of the default set', () => {
	beforeEach( async () => {
		jest.spyOn( console, 'error' ).mockImplementation( () => {} );
		jest.spyOn( console, 'warn' ).mockImplementation( () => {} );
		await loadOwnBlocks( null, '' );
		registerBlocks();
	} );

	afterEach( () => {
		jest.restoreAllMocks();
	} );

	it.each( SAMPLES )( 'opens %s as a valid block', ( name, type, markup ) => {
		const blocks = parse( markup );

		expect( blocks ).toHaveLength( 1 );
		expect( blocks[ 0 ].name ).toBe( type );
		expect( all( blocks ).filter( ( block ) => ! block.isValid ) ).toEqual(
			[]
		);
	} );

	it.each( SAMPLES )(
		'gives %s back byte for byte',
		( name, type, markup ) => {
			expect( serialize( parse( markup ) ) ).toBe( markup );
		}
	);

	it( 'gives all of them back byte for byte, between a paragraph and some freeform HTML', () => {
		const markup = [
			'<!-- wp:paragraph -->\n<p>Before</p>\n<!-- /wp:paragraph -->',
			...SAMPLES.map( ( [ , , sample ] ) => sample ),
			'<!-- wp:paragraph -->\n<p>After</p>\n<!-- /wp:paragraph -->',
		].join( '\n\n' );

		expect( serialize( parse( markup ) ) ).toBe( markup );
	} );

	it( 'keeps the address of an embed of another site, as WordPress saves it', () => {
		const markup =
			'<!-- wp:embed {"url":"https://example.com/video","type":"video","providerNameSlug":"example"} -->\n<figure class="wp-block-embed is-type-video is-provider-example wp-block-embed-example"><div class="wp-block-embed__wrapper">\nhttps://example.com/video\n</div></figure>\n<!-- /wp:embed -->';

		expect( serialize( parse( markup ) ) ).toBe( markup );
	} );
} );

// The first editor loads the whole WordPress editor in jsdom, which is slow.
jest.setTimeout( 120000 );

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

describe( 'an editor with content of the default set', () => {
	let textarea;
	let handle;

	beforeEach( () => {
		jest.spyOn( console, 'error' ).mockImplementation( () => {} );
		jest.spyOn( console, 'warn' ).mockImplementation( () => {} );
	} );

	afterEach( async () => {
		await act( async () => {
			handle?.destroy();
		} );
		document.body.innerHTML = '';
		jest.restoreAllMocks();
	} );

	it( 'shows every block and leaves the textarea byte-identical', async () => {
		const content = SAMPLES.map( ( [ , , sample ] ) => sample ).join(
			'\n\n'
		);
		textarea = document.createElement( 'textarea' );
		textarea.value = content;
		document.body.appendChild( textarea );
		await act( async () => {
			handle = init( textarea );
		} );
		await waitFor( () => {
			const shown =
				textarea.nextElementSibling?.querySelectorAll( '[data-type]' );
			if ( ! shown || shown.length < SAMPLES.length ) {
				throw new Error( 'not mounted' );
			}
		} );
		// Time for anything that would rewrite the field after the editor opened.
		await act( async () => {
			await new Promise( ( resolve ) => setTimeout( resolve, 300 ) );
		} );

		const shown = Array.from(
			textarea.nextElementSibling.querySelectorAll( '[data-type]' )
		).map( ( node ) => node.getAttribute( 'data-type' ) );
		for ( const type of new Set(
			SAMPLES.map( ( sample ) => sample[ 1 ] )
		) ) {
			expect( shown ).toContain( type );
		}
		expect( textarea.value ).toBe( content );
	} );
} );
