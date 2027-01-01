/**
 * This file is part of Blockberg.
 *
 * @copyright 2026 Shareable.Studio
 * @author    Yang <yang@shareable.studio>
 * @link      https://blockberg.dev
 * @license   MIT (see LICENSE)
 */

// A Floe: a block of its own, without a build step. See docs/floes.md.
export default function callout( {
	blocks,
	blockEditor,
	components,
	element,
	i18n,
} ) {
	const { createElement: el, Fragment } = element;
	const { RichText, InspectorControls, useBlockProps } = blockEditor;
	const { PanelBody, SelectControl } = components;
	const { __ } = i18n;

	const props = ( { tone } ) => ( { className: `is-${ tone }` } );

	function Edit( { attributes, setAttributes } ) {
		return el(
			Fragment,
			null,
			el(
				InspectorControls,
				null,
				el(
					PanelBody,
					{ title: __( 'Callout' ) },
					el( SelectControl, {
						label: __( 'Tone' ),
						value: attributes.tone,
						options: [
							{ label: __( 'Info' ), value: 'info' },
							{ label: __( 'Warning' ), value: 'warning' },
						],
						onChange: ( tone ) => setAttributes( { tone } ),
					} )
				)
			),
			el(
				'aside',
				useBlockProps( props( attributes ) ),
				el( RichText, {
					tagName: 'p',
					value: attributes.text,
					placeholder: __( 'Write something…' ),
					onChange: ( text ) => setAttributes( { text } ),
				} )
			)
		);
	}

	blocks.registerBlockType( 'floe/callout', {
		apiVersion: 3,
		title: __( 'Sample Floe' ),
		description: __( 'A short text that stands out.' ),
		category: 'text',
		attributes: {
			text: { type: 'string', source: 'html', selector: 'p' },
			tone: { type: 'string', default: 'info' },
		},
		// Shown in the inserter when the pointer is over the block.
		example: {
			attributes: { text: __( 'A short text that stands out.' ) },
		},
		edit: Edit,
		save: ( { attributes } ) =>
			el(
				'aside',
				useBlockProps.save( props( attributes ) ),
				el( RichText.Content, { tagName: 'p', value: attributes.text } )
			),
	} );
}
