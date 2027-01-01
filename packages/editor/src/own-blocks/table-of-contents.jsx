/**
 * This file is part of Blockberg.
 *
 * @copyright 2026 Shareable.Studio
 * @author    Yang <yang@shareable.studio>
 * @link      https://blockberg.dev
 * @license   MIT (see LICENSE)
 */

/**
 * blockberg/table-of-contents: links to the headings of the content. Only its settings are saved. PHP writes the list
 * when the page is shown (core's Renderer), so it always matches the headings; the editor shows a preview.
 */
import {
	InspectorControls,
	RichText,
	store as blockEditorStore,
	useBlockProps,
} from '@wordpress/block-editor';
import { registerBlockType } from '@wordpress/blocks';
import {
	PanelBody,
	Path,
	SelectControl,
	SVG,
	ToggleControl,
} from '@wordpress/components';
import { useSelect } from '@wordpress/data';
import { useMemo } from '@wordpress/element';
import { __, _x, sprintf } from '@wordpress/i18n';
import { create, getTextContent, toHTMLString } from '@wordpress/rich-text';

export const name = 'blockberg/table-of-contents';

const icon = (
	<SVG xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
		<Path d="M4 6h2v1.5H4V6Zm4 0h12v1.5H8V6Zm0 5.25h2v1.5H8v-1.5Zm4 0h8v1.5h-8v-1.5ZM4 16.5h2V18H4v-1.5Zm4 0h12V18H8v-1.5Z" />
	</SVG>
);

/**
 * @param {Array<Object>} blocks Block tree.
 * @return {Array<{ level: number, text: string }>} Its headings in order, without the empty ones.
 */
function headingsIn( blocks ) {
	return blocks.flatMap( ( { name: blockName, attributes, innerBlocks } ) => {
		const inner = headingsIn( innerBlocks );
		if ( blockName !== 'core/heading' ) {
			return inner;
		}
		const text = getTextContent(
			create( { html: String( attributes.content ?? '' ) } )
		).trim();
		return text === ''
			? inner
			: [ { level: attributes.level ?? 2, text }, ...inner ];
	} );
}

/**
 * The same nesting as core's TableOfContents.
 *
 * @param {Array<{ level: number, text: string }>} headings
 * @return {Array<{ text: string, children: Array }>} The headings, each with those below it.
 */
export function nest( headings ) {
	const root = { level: 0, children: [] };
	const path = [ root ];
	for ( const { level, text } of headings ) {
		while ( path.length > 1 && level <= path[ path.length - 1 ].level ) {
			path.pop();
		}
		const item = { level, text, children: [] };
		path[ path.length - 1 ].children.push( item );
		path.push( item );
	}
	return root.children;
}

function List( { items, as: Tag } ) {
	return (
		<Tag>
			{ items.map( ( { text, children }, index ) => (
				<li key={ index }>
					{ text }
					{ children.length > 0 && (
						<List items={ children } as={ Tag } />
					) }
				</li>
			) ) }
		</Tag>
	);
}

function Edit( { attributes, setAttributes } ) {
	const { title, maxLevel, ordered } = attributes;
	const blocks = useSelect(
		( select ) => select( blockEditorStore ).getBlocks(),
		[]
	);
	const items = useMemo(
		() =>
			nest(
				headingsIn( blocks ).filter(
					( { level } ) => level <= maxLevel
				)
			),
		[ blocks, maxLevel ]
	);
	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Settings' ) }>
					<SelectControl
						label={ __( 'Include headings down to level' ) }
						value={ String( maxLevel ) }
						options={ [ 2, 3, 4, 5, 6 ].map( ( level ) => ( {
							value: String( level ),
							/* translators: %d: heading level, 1 to 6. */
							label: sprintf( __( 'Heading %d' ), level ),
						} ) ) }
						onChange={ ( value ) =>
							setAttributes( { maxLevel: Number( value ) } )
						}
					/>
					<ToggleControl
						label={ __( 'Numbered list' ) }
						checked={ ordered }
						onChange={ ( value ) =>
							setAttributes( { ordered: value } )
						}
					/>
				</PanelBody>
			</InspectorControls>
			<div { ...useBlockProps() }>
				<RichText
					tagName="p"
					className="wp-block-blockberg-table-of-contents__title"
					// Saved as plain text, since PHP shows it as text.
					value={ toHTMLString( {
						value: create( { text: title } ),
					} ) }
					placeholder={ __( 'Title (optional)' ) }
					allowedFormats={ [] }
					disableLineBreaks
					onChange={ ( value ) =>
						setAttributes( {
							title: getTextContent( create( { html: value } ) ),
						} )
					}
				/>
				{ items.length > 0 ? (
					<List items={ items } as={ ordered ? 'ol' : 'ul' } />
				) : (
					<p>
						{ __(
							'Add headings to the content to see them listed here.'
						) }
					</p>
				) }
			</div>
		</>
	);
}

export function init() {
	registerBlockType( name, {
		apiVersion: 3,
		title: _x( 'Table of contents', 'block title' ),
		description: __( 'Links to the headings of this content.' ),
		category: 'text',
		icon,
		keywords: [ __( 'headings' ), __( 'summary' ), __( 'outline' ) ],
		attributes: {
			title: { type: 'string', default: '' },
			maxLevel: { type: 'integer', default: 3 },
			ordered: { type: 'boolean', default: false },
		},
		supports: { html: false, multiple: false, reusable: false },
		// The block lists the headings it finds, here those in itself.
		example: {
			innerBlocks: [
				[ 2, __( 'Introduction' ) ],
				[ 2, __( 'Getting started' ) ],
				[ 3, __( 'First steps' ) ],
				[ 2, __( 'Summary' ) ],
			].map( ( [ level, content ] ) => ( {
				name: 'core/heading',
				attributes: { level, content },
			} ) ),
		},
		edit: Edit,
		save: () => null,
	} );
}
