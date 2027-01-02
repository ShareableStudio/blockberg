/**
 * This file is part of Blockberg.
 *
 * @copyright 2026 Shareable.Studio
 * @author    Yang <yang@shareable.studio>
 * @link      https://blockberg.dev
 * @license   MIT (see LICENSE)
 */

/**
 * Gives dialogs the editor's styles. WordPress renders a dialog ("Hide", "Rename", "Lock") straight into <body>,
 * and every rule of our stylesheet is under `.blockberg`: the dialog had no styles and no place on the screen.
 *
 * webpack.config.js gives WordPress's Modal component this module in place of `@wordpress/element`. All is the same but
 * createPortal: what is meant for <body> goes into an element of ours in <body>. It can't go into the editor: a dialog
 * has a form, and the editor is often in one.
 */
import { PortalContext } from '@ariakit/react/portal';
import {
	createContext,
	createPortal as createReactPortal,
	useContext,
	useInsertionEffect,
	useState,
} from '@wordpress/element';

export * from '@wordpress/element';

/** The language and direction of the editor: `{ lang, dir }`. */
export const DialogContext = createContext( {} );

/**
 * One element per dialog, in the page only while the dialog is open: an app that makes the rest of the page inert for
 * its full screen must not find it there.
 *
 * @param {Object}  props
 * @param {Element} props.children The dialog.
 * @return {Element} The dialog, in its element at the end of <body>.
 */
function DialogHost( { children } ) {
	const { lang = '', dir = '' } = useContext( DialogContext );
	const [ host ] = useState( () => {
		const element = document.createElement( 'div' );
		element.className = 'blockberg blockberg-dialog';
		// An open dialog hides everything else in <body> from screen readers, except what says this.
		element.setAttribute( 'aria-hidden', 'false' );
		return element;
	} );
	// Before the dialog's own effects, which put the focus into it.
	useInsertionEffect( () => {
		host.lang = lang;
		host.dir = dir;
		document.body.append( host );
		return () => host.remove();
	}, [ host, lang, dir ] );

	// The tooltips in the dialog belong to it too.
	return createReactPortal(
		<PortalContext.Provider value={ host }>
			{ children }
		</PortalContext.Provider>,
		host
	);
}

/**
 * @param {Element}     children  What to render.
 * @param {HTMLElement} container Where.
 * @return {Element} The portal.
 */
export function createPortal( children, container ) {
	return container === document.body ? (
		<DialogHost>{ children }</DialogHost>
	) : (
		createReactPortal( children, container )
	);
}
