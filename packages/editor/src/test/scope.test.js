/**
 * This file is part of Blockberg.
 *
 * @copyright 2026 Shareable.Studio
 * @author    Yang <yang@shareable.studio>
 * @link      https://blockberg.dev
 * @license   MIT (see LICENSE)
 */

/* @jest-environment node */
/* global describe, it, expect */
// eslint-disable-next-line import/no-extraneous-dependencies
const postcss = require( 'postcss' );
const scope = require( '../../postcss/scope' );

const run = ( css, options = {} ) =>
	postcss( [
		scope( { wrapperFor: () => '.blockberg', ...options } ),
	] ).process( css, { from: 'x.css' } ).css;

describe( 'scopeSelector', () => {
	const { scopeSelector } = scope;

	it.each( [
		[ '.a .b', '.blockberg .a .b' ],
		[ ':root', '.blockberg' ],
		[ ':root .a', '.blockberg .a' ],
		[ 'html.lockscroll', '.blockberg.lockscroll' ],
		[ 'body .x', '.blockberg .x' ],
		[ '.bodyish', '.blockberg .bodyish' ],
		[ 'htmlx', '.blockberg htmlx' ],
		[ 'body-foo', '.blockberg body-foo' ],
		[ ':where(.a)', '.blockberg :where(.a)' ],
		[ '.blockberg', '.blockberg' ],
		[ '.blockberg.blockberg--x', '.blockberg.blockberg--x' ],
		[ '.blockberg .y', '.blockberg .y' ],
		[ '.blockberg__toolbar', '.blockberg .blockberg__toolbar' ],
		[ '.blockberg-content .z', '.blockberg .blockberg-content .z' ],
	] )( 'turns %s into %s', ( selector, expected ) => {
		expect( scopeSelector( selector, '.blockberg' ) ).toBe( expected );
	} );

	it( 'returns an empty selector as it is', () => {
		expect( scopeSelector( '  ', '.blockberg' ) ).toBe( '' );
	} );
} );

describe( 'scope plugin', () => {
	it( 'prefixes a descendant selector', () => {
		expect( run( '.a .b { color: red; }' ) ).toBe(
			'.blockberg .a .b { color: red; }'
		);
	} );

	it( 'prefixes each selector of a list', () => {
		expect( run( '.a, .b .c { color: red; }' ) ).toBe(
			'.blockberg .a, .blockberg .b .c { color: red; }'
		);
	} );

	it( 'turns page root selectors into the wrapper', () => {
		const css = run(
			':root { --x: 1; } :root .a { top: 0; } html.lockscroll { overflow: hidden; } body .x { margin: 0; }'
		);

		expect( css ).toContain( '.blockberg { --x: 1; }' );
		expect( css ).toContain( '.blockberg .a { top: 0; }' );
		expect( css ).toContain(
			'.blockberg.lockscroll { overflow: hidden; }'
		);
		expect( css ).toContain( '.blockberg .x { margin: 0; }' );
	} );

	it( 'does not treat .bodyish or htmlx as page root', () => {
		expect( run( '.bodyish { a: b; } htmlx { a: b; }' ) ).toBe(
			'.blockberg .bodyish { a: b; } .blockberg htmlx { a: b; }'
		);
	} );

	it( 'keeps :where() intact behind the prefix', () => {
		expect( run( ':where(.a) { a: b; }' ) ).toBe(
			'.blockberg :where(.a) { a: b; }'
		);
	} );

	it( 'leaves selectors that already start with the wrapper', () => {
		const css = '.blockberg.blockberg--x { a: b; } .blockberg .y { a: b; }';

		expect( run( css ) ).toBe( css );
	} );

	it( 'prefixes similar class names that are not the wrapper', () => {
		expect(
			run(
				'.blockberg__toolbar { a: b; } .blockberg-content .z { a: b; }'
			)
		).toBe(
			'.blockberg .blockberg__toolbar { a: b; } .blockberg .blockberg-content .z { a: b; }'
		);
	} );

	it( 'prefixes rules inside @media', () => {
		expect( run( '@media (min-width: 600px) { .a { a: b; } }' ) ).toBe(
			'@media (min-width: 600px) { .blockberg .a { a: b; } }'
		);
	} );

	it( 'leaves keyframe steps untouched', () => {
		const css =
			'@keyframes spin { from { a: 0; } 50% { a: 1; } to { a: 2; } }';

		expect( run( css ) ).toBe( css );
	} );

	it( 'leaves the file unchanged when wrapperFor returns an empty string', () => {
		const css = '.a .b { color: red; } :root { --x: 1; }';

		expect( run( css, { wrapperFor: () => '' } ) ).toBe( css );
	} );

	it( 'passes the source path to wrapperFor', () => {
		let seen = null;
		const plugin = scope( {
			wrapperFor: ( file ) => {
				seen = file;
				return '';
			},
		} );

		const { css } = postcss( [ plugin ] ).process( '.a { a: b; }', {
			from: 'dir/frontend.css',
		} );

		expect( css ).toBe( '.a { a: b; }' );
		expect( seen ).toContain( 'frontend.css' );
	} );

	it( 'works the same with the .blockberg-content wrapper', () => {
		const css = run(
			'.a .b { a: b; } body .x { a: b; } .blockberg-content .y { a: b; } .blockberg .z { a: b; }',
			{ wrapperFor: () => '.blockberg-content' }
		);

		expect( css ).toBe(
			'.blockberg-content .a .b { a: b; } .blockberg-content .x { a: b; } .blockberg-content .y { a: b; } .blockberg-content .blockberg .z { a: b; }'
		);
	} );

	describe( 'drop', () => {
		const drop = /lightbox/;

		it( 'removes a rule whose selectors all match', () => {
			const css = run(
				'.lightbox-a, .lightbox-b { a: b; } .keep { a: b; }',
				{ drop }
			);

			expect( css ).not.toContain( 'lightbox' );
			expect( css ).toContain( '.blockberg .keep { a: b; }' );
		} );

		it( 'keeps only the non-matching selector of a mixed rule', () => {
			expect( run( '.lightbox-a, .keep { a: b; }', { drop } ) ).toBe(
				'.blockberg .keep { a: b; }'
			);
		} );

		it( 'removes a matching @keyframes', () => {
			const css = run(
				'@keyframes lightbox-zoom-in { from { a: 0; } to { a: 1; } } @keyframes spin { from { a: 0; } to { a: 1; } }',
				{ drop }
			);

			expect( css ).not.toContain( 'lightbox-zoom-in' );
			expect( css ).toContain( '@keyframes spin' );
		} );

		it( 'removes matching custom properties and keeps other declarations', () => {
			const css = run(
				':root { --wp--lightbox-x: 1; --wp--other: 2; color: red; }',
				{ drop }
			);

			expect( css ).not.toContain( '--wp--lightbox-x' );
			expect( css ).toContain( '--wp--other: 2' );
			expect( css ).toContain( 'color: red' );
		} );

		it( 'drops nothing without the drop option', () => {
			expect( run( '.lightbox-a { a: b; }' ) ).toBe(
				'.blockberg .lightbox-a { a: b; }'
			);
		} );
	} );
} );
