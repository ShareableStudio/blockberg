/**
 * This file is part of Blockberg.
 *
 * @copyright 2026 Shareable.Studio
 * @author    Yang <yang@shareable.studio>
 * @link      https://blockberg.dev
 * @license   MIT (see LICENSE)
 */

// The editor side of app/Floes/NewestPosts.php. It saves only the number of posts; PHP writes the list.
export default function ( { blocks, blockEditor, components, element } ) {
	const { createElement: el, Fragment } = element;
	const { InspectorControls, useBlockProps } = blockEditor;
	const { PanelBody, Placeholder, RangeControl } = components;

	function Edit( { attributes, setAttributes } ) {
		return el(
			Fragment,
			null,
			el(
				InspectorControls,
				null,
				el(
					PanelBody,
					{ title: 'Newest posts' },
					el( RangeControl, {
						label: 'Number of posts',
						min: 1,
						max: 10,
						value: attributes.count,
						onChange: ( count ) => setAttributes( { count } ),
					} )
				)
			),
			el(
				'div',
				useBlockProps(),
				el( Placeholder, {
					label: 'Newest posts',
					instructions: `The page shows links to the newest posts, ${ attributes.count } at most.`,
				} )
			)
		);
	}

	blocks.registerBlockType( 'example/newest-posts', {
		apiVersion: 3,
		title: 'Newest posts',
		category: 'widgets',
		attributes: { count: { type: 'integer', default: 3 } },
		supports: { html: false },
		edit: Edit,
		save: () => null,
	} );
}
