/**
 * This file is part of Blockberg.
 *
 * @copyright 2026 Shareable.Studio
 * @author    Yang <yang@shareable.studio>
 * @link      https://blockberg.dev
 * @license   MIT (see LICENSE)
 */

/**
 * blockberg/callout: a note, tip or warning that stands out. Saved as plain HTML, so it needs no PHP.
 */
import {
	InnerBlocks,
	InspectorControls,
	useBlockProps,
	useInnerBlocksProps,
} from '@wordpress/block-editor';
import { registerBlockType } from '@wordpress/blocks';
import { PanelBody, Path, SelectControl, SVG } from '@wordpress/components';
import { __, _x } from '@wordpress/i18n';

export const name = 'blockberg/callout';

const icon = (
	<SVG xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
		<Path d="M4 5h16v14H4V5Zm1.5 1.5v11h13v-11h-13Zm5.75 1.75h1.5v4.5h-1.5v-4.5Zm0 6h1.5v1.5h-1.5v-1.5Z" />
	</SVG>
);

const classOf = ( { tone } ) => ( { className: `is-tone-${ tone }` } );

function Edit( { attributes, setAttributes } ) {
	const innerBlocksProps = useInnerBlocksProps(
		useBlockProps( classOf( attributes ) )
	);
	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Settings' ) }>
					<SelectControl
						label={ __( 'Type' ) }
						value={ attributes.tone }
						options={ [
							{ value: 'info', label: __( 'Info' ) },
							{ value: 'success', label: __( 'Success' ) },
							{ value: 'warning', label: __( 'Warning' ) },
							{ value: 'danger', label: __( 'Danger' ) },
						] }
						onChange={ ( tone ) => setAttributes( { tone } ) }
					/>
				</PanelBody>
			</InspectorControls>
			<div { ...innerBlocksProps } />
		</>
	);
}

export function init() {
	registerBlockType( name, {
		apiVersion: 3,
		title: _x( 'Callout', 'block title' ),
		description: __( 'Make a note, a tip or a warning stand out.' ),
		category: 'text',
		icon,
		keywords: [ __( 'note' ), __( 'warning' ), __( 'alert' ) ],
		attributes: {
			tone: {
				type: 'string',
				enum: [ 'info', 'success', 'warning', 'danger' ],
				default: 'info',
			},
		},
		supports: { anchor: true, html: false },
		example: {
			innerBlocks: [
				{
					name: 'core/paragraph',
					attributes: {
						content: __(
							'Make a note, a tip or a warning stand out.'
						),
					},
				},
			],
		},
		// The cursor goes into the new paragraph.
		template: [ [ 'core/paragraph' ] ],
		templateInsertUpdatesSelection: true,
		edit: Edit,
		save: ( { attributes } ) => (
			<div { ...useBlockProps.save( classOf( attributes ) ) }>
				<InnerBlocks.Content />
			</div>
		),
	} );
}
