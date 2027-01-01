/**
 * This file is part of Blockberg.
 *
 * @copyright 2026 Shareable.Studio
 * @author    Yang <yang@shareable.studio>
 * @link      https://blockberg.dev
 * @license   MIT (see LICENSE)
 */

/**
 * The examples the inserter shows when the pointer is over a block. Those of WordPress load pictures, sound and video
 * from w.org and wikimedia.org. Here they must not: a page of the host app would contact these sites without being asked.
 */
import { addFilter } from '@wordpress/hooks';

const isExternal = ( value ) =>
	typeof value === 'string' && /^(https?:)?\/\//i.test( value );

/** Mountains under a clear sky, our own drawing. */
export const PICTURE =
	'data:image/svg+xml,' +
	encodeURIComponent(
		'<svg xmlns="http://www.w3.org/2000/svg" width="800" height="500" viewBox="0 0 800 500">' +
			'<path fill="#cfe3f1" d="M0 0h800v500H0z"/><circle cx="610" cy="120" r="46" fill="#fff"/>' +
			'<path fill="#8fb3cc" d="m0 380 190-210 150 160 130-130 330 260v40H0z"/>' +
			'<path fill="#4f7f9f" d="m0 500 260-180 170 110 150-90 220 160z"/></svg>'
	);

/**
 * @param {unknown} example An example, or a part of one.
 * @return {unknown} A copy without external addresses: a picture becomes ours, a link leads nowhere, and sound and video have
 *             no file, so their block shows its empty state.
 */
export function withoutExternalFiles( example ) {
	if ( Array.isArray( example ) ) {
		return example.map( withoutExternalFiles );
	}
	if ( example === null || typeof example !== 'object' ) {
		return example;
	}
	return Object.fromEntries(
		Object.entries( example ).map( ( [ key, value ] ) => {
			if ( ! isExternal( value ) ) {
				return [ key, withoutExternalFiles( value ) ];
			}
			if ( key === 'url' || key === 'mediaUrl' ) {
				return [ key, PICTURE ];
			}
			return [ key, key === 'href' ? '#' : undefined ];
		} )
	);
}

/** Call it before the blocks are registered. */
export function registerExamples() {
	addFilter(
		'blocks.registerBlockType',
		'blockberg/examples',
		( settings, name ) =>
			name.startsWith( 'core/' ) && settings.example
				? {
						...settings,
						example: withoutExternalFiles( settings.example ),
					}
				: settings
	);
}
