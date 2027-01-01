/**
 * This file is part of Blockberg.
 *
 * @copyright 2026 Shareable.Studio
 * @author    Yang <yang@shareable.studio>
 * @link      https://blockberg.dev
 * @license   MIT (see LICENSE)
 */

/**
 * The entry script, kept small so it doesn't hold up the host page: it checks the options, shows a loading box and
 * fetches the editor itself (mount.js and the WordPress packages) in the background.
 */
import './styles';
import { resolveOptions } from './options';
import { hideTextarea } from './textarea';

/**
 * Turns a textarea into a block editor. The only public entry point (window.Blockberg.init).
 *
 * Returns before the editor is on screen. Until then the textarea keeps its value, so the form can be submitted at
 * any time; if the editor can't be loaded, the textarea is shown again as a plain field.
 *
 * @param {HTMLTextAreaElement} textarea The form field holding the serialized block HTML.
 * @param {Object}              options  Environment settings from the host app (see README.md, "Options").
 * @return {{ destroy: function(): void }} Unmounts the editor, or cancels its loading, and shows the textarea again.
 */
export function init( textarea, options = {} ) {
	if ( ! ( textarea instanceof window.HTMLTextAreaElement ) ) {
		throw new TypeError(
			'Blockberg.init: the first argument must be a <textarea> element.'
		);
	}
	const resolved = resolveOptions( options );

	const container = document.createElement( 'div' );
	container.className = 'blockberg blockberg--loading';
	container.setAttribute( 'aria-busy', 'true' );
	textarea.after( container );
	const restoreTextarea = hideTextarea( textarea );

	let unmount = () => {};
	let destroyed = false;
	const destroy = () => {
		if ( destroyed ) {
			return;
		}
		destroyed = true;
		unmount();
		container.remove();
		restoreTextarea();
	};

	import( /* webpackChunkName: "mount" */ './mount' )
		.then( async ( { mount, loadFloes, loadOwnBlocks } ) => {
			if ( resolved.floes !== null ) {
				await loadFloes( resolved );
			}
			await loadOwnBlocks( resolved.blocks, textarea.value );
			if ( destroyed ) {
				return;
			}
			unmount = mount( textarea, container, resolved );
			container.classList.remove( 'blockberg--loading' );
			container.removeAttribute( 'aria-busy' );
		} )
		.catch( ( error ) => {
			// eslint-disable-next-line no-console
			console.error(
				'Blockberg: the editor could not be loaded; the field stays a plain textarea.',
				error
			);
			destroy();
		} );

	return { destroy };
}

window.Blockberg = { init };
