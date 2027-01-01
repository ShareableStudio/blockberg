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
import { createRoot } from '@wordpress/element';

import { frameHead, useBlockedFrames } from '../viewport';

describe( 'frameHead', () => {
	afterEach( () => {
		document.head.innerHTML = '';
	} );

	const container = () => {
		const element = document.createElement( 'div' );
		element.className =
			'blockberg blockberg--loading blockberg--has-placeholder';
		element.style.setProperty(
			'--blockberg-placeholder',
			'"Say \\"hi\\""'
		);
		return element;
	};

	// As the browser reads it: inside the head of a document that has an <html> tag already.
	const read = ( html ) =>
		new window.DOMParser().parseFromString(
			`<!doctype html><html><head>${ html }</head></html>`,
			'text/html'
		);

	it( 'gives the root element the classes and the placeholder of the editor', () => {
		const root = read( frameHead( container() ) ).documentElement;
		expect( root.className ).toBe( 'blockberg blockberg--has-placeholder' );
		expect( root.style.getPropertyValue( '--blockberg-placeholder' ) ).toBe(
			'"Say \\"hi\\""'
		);
	} );

	it( 'has every stylesheet of the page, in order, with full addresses', () => {
		document.head.innerHTML =
			'<link rel="stylesheet" href="/a.css"><link rel="icon" href="/i.png"><style>.b > i{color:red}</style><link rel="stylesheet" media="print" href="c.css">';
		const found = Array.from(
			read( frameHead( container() ) ).head.querySelectorAll(
				'link, style'
			)
		);
		expect(
			found.map( ( element ) =>
				element.tagName === 'STYLE'
					? element.textContent
					: element.getAttribute( 'href' )
			)
		).toEqual( [
			'http://localhost/a.css',
			'.b > i{color:red}',
			'http://localhost/c.css',
		] );
		expect( found[ 2 ].media ).toBe( 'print' );
	} );

	it( 'keeps the nonce of a style', () => {
		const style = document.createElement( 'style' );
		style.nonce = 'abc';
		document.head.append( style );
		expect( frameHead( container() ) ).toContain( 'nonce="abc"' );
	} );
} );

describe( 'useBlockedFrames', () => {
	let root;
	let onBlocked;

	beforeEach( async () => {
		globalThis.IS_REACT_ACT_ENVIRONMENT = true;
		onBlocked = jest.fn();
		const Probe = () => {
			useBlockedFrames( onBlocked );
			return null;
		};
		root = createRoot( document.createElement( 'div' ) );
		await act( async () => root.render( <Probe /> ) );
	} );

	afterEach( () => act( async () => root.unmount() ) );

	const violate = ( details ) =>
		document.dispatchEvent(
			Object.assign( new window.Event( 'securitypolicyviolation' ), {
				disposition: 'enforce',
				effectiveDirective: 'frame-src',
				blockedURI: 'blob',
				...details,
			} )
		);

	it( 'tells when the page refuses a blob: iframe', () => {
		violate();
		violate( { blockedURI: 'blob:http://localhost/1' } );
		expect( onBlocked ).toHaveBeenCalledTimes( 2 );
	} );

	it.each( [
		[ 'a policy that only reports', { disposition: 'report' } ],
		[ 'another iframe', { blockedURI: 'https://example.org' } ],
		[ 'another kind of file', { effectiveDirective: 'img-src' } ],
	] )( 'leaves out %s', ( name, details ) => {
		violate( details );
		expect( onBlocked ).not.toHaveBeenCalled();
	} );

	it( 'stops with the editor', async () => {
		await act( async () => root.unmount() );
		violate();
		expect( onBlocked ).not.toHaveBeenCalled();
	} );
} );
