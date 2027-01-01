/**
 * This file is part of Blockberg.
 *
 * @copyright 2026 Shareable.Studio
 * @author    Yang <yang@shareable.studio>
 * @link      https://blockberg.dev
 * @license   MIT (see LICENSE)
 */

/**
 * Shows the content as on a tablet or a phone. The canvas then is an iframe: only there do the media queries of the
 * content, and of the app's own stylesheets, see the smaller width. On a desktop the canvas stays part of the page.
 */
import {
	// The only way to output the generated block CSS in our own scope; the package version is pinned.
	// eslint-disable-next-line @wordpress/no-unsafe-wp-apis
	__unstableEditorStyles as EditorStyles,
	BlockCanvas,
	BlockList,
} from '@wordpress/block-editor';
import {
	DropdownMenu,
	MenuGroup,
	MenuItemsChoice,
	Path,
	SVG,
} from '@wordpress/components';
import { useEffect } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

export const DESKTOP = 'desktop';

/** Width of the canvas in pixels. */
const WIDTHS = { tablet: 780, mobile: 360 };

const icon = ( path ) => (
	<SVG xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
		<Path fillRule="evenodd" d={ path } />
	</SVG>
);
const ICONS = {
	desktop: icon( 'M4 5h16v11H4ZM5.5 6.5v8h13v-8ZM2 17.5h20V19H2Z' ),
	tablet: icon( 'M5 3h14v18H5ZM6.5 4.5v15h11v-15ZM10.5 17h3v1.2h-3Z' ),
	mobile: icon( 'M7 3h10v18H7ZM8.5 4.5v15h7v-15ZM10.8 17h2.4v1.2h-2.4Z' ),
};

/**
 * What block-editor puts in the head of its iframes, the canvas of a device and the preview in the inserter: the
 * stylesheets of the page, the editor's own and those of the app, so that blocks look as they do in the page.
 *
 * The `<html>` tag is a second one, whose attributes the browser adds to the first. So the rules under `.blockberg`
 * apply in the iframe too, without a script that a Content-Security-Policy could refuse.
 *
 * @param {HTMLElement} container The `.blockberg` element of the editor.
 * @return {string} HTML.
 */
export function frameHead( container ) {
	const root = document.createElement( 'div' );
	root.className = container.className;
	root.classList.remove( 'blockberg--loading' );
	root.style.cssText = container.style.cssText;
	const tag = root.outerHTML
		.replace( /^<div/, '<html' )
		.replace( '</div>', '' );

	const styles = Array.from(
		document.querySelectorAll( 'link[rel~="stylesheet"], style' ),
		( element ) => {
			const copy = element.cloneNode( true );
			if ( element.href ) {
				copy.setAttribute( 'href', element.href );
			}
			// The browser hides a nonce from the markup.
			if ( element.nonce ) {
				copy.setAttribute( 'nonce', element.nonce );
			}
			return copy.outerHTML;
		}
	);

	return tag + styles.join( '' );
}

/**
 * block-editor's iframes have a `blob:` address, which a Content-Security-Policy may refuse; they then stay empty.
 *
 * @param {function(): void} onBlocked Called when the page refused one.
 */
export function useBlockedFrames( onBlocked ) {
	useEffect( () => {
		const onViolation = ( {
			disposition,
			effectiveDirective,
			blockedURI,
		} ) => {
			if (
				disposition !== 'report' &&
				effectiveDirective === 'frame-src' &&
				blockedURI.startsWith( 'blob' )
			) {
				onBlocked();
			}
		};
		document.addEventListener( 'securitypolicyviolation', onViolation );
		return () =>
			document.removeEventListener(
				'securitypolicyviolation',
				onViolation
			);
	}, [ onBlocked ] );
}

export function ViewportMenu( { viewport, onSelect } ) {
	return (
		<DropdownMenu
			className="blockberg__viewport"
			icon={ ICONS[ viewport ] }
			label={ __( 'View' ) }
			toggleProps={ { size: 'compact' } }
			popoverProps={ { placement: 'bottom-end' } }
		>
			{ ( { onClose } ) => (
				<MenuGroup>
					<MenuItemsChoice
						choices={ [
							{ value: DESKTOP, label: __( 'Desktop' ) },
							{ value: 'tablet', label: __( 'Tablet' ) },
							{ value: 'mobile', label: __( 'Mobile' ) },
						] }
						value={ viewport }
						onSelect={ ( value ) => {
							onSelect( value );
							onClose();
						} }
					/>
				</MenuGroup>
			) }
		</DropdownMenu>
	);
}

export function ViewportCanvas( { viewport, lang, dir } ) {
	return (
		<div className="blockberg__device">
			<div style={ { width: WIDTHS[ viewport ] } }>
				<BlockCanvas height="100%">
					<div lang={ lang } dir={ dir }>
						<EditorStyles scope=".blockberg .block-editor-iframe__body" />
						<BlockList />
					</div>
				</BlockCanvas>
			</div>
		</div>
	);
}
