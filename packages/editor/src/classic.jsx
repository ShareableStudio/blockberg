/**
 * This file is part of Blockberg.
 *
 * @copyright 2026 Shareable.Studio
 * @author    Yang <yang@shareable.studio>
 * @link      https://blockberg.dev
 * @license   MIT (see LICENSE)
 */

/**
 * The block that holds classic HTML: content stored without block comments, such as HTML written by an app's
 * previous rich-text editor. Registered as the freeform content handler (D2), so the parser hands it that HTML
 * and the serializer writes it back without delimiters, byte-for-byte. The user sees it as code and can convert
 * it to real blocks when they choose; nothing is converted on load.
 *
 * Only at the top level: moved into a group or column, it is saved as `<!-- wp:blockberg/classic -->`, as
 * WordPress does with its own Classic block. Nothing is lost, but WordPress shows that part as unsupported.
 */
import {
	BlockControls,
	PlainText,
	store as blockEditorStore,
	useBlockProps,
} from '@wordpress/block-editor';
import { rawHandler } from '@wordpress/blocks';
import { Path, SVG, ToolbarButton, ToolbarGroup } from '@wordpress/components';
import { useDispatch } from '@wordpress/data';
import { RawHTML } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

export const CLASSIC_BLOCK_NAME = 'blockberg/classic';

const icon = (
	<SVG xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
		<Path d="M8 7l-5 5 5 5 1.4-1.4L5.8 12l3.6-3.6zM16 7l-1.4 1.4 3.6 3.6-3.6 3.6L16 17l5-5z" />
	</SVG>
);

function Edit( { attributes, setAttributes, clientId } ) {
	const { replaceBlocks } = useDispatch( blockEditorStore );
	const blockProps = useBlockProps( { className: 'blockberg-classic' } );

	const convertToBlocks = () =>
		replaceBlocks( clientId, rawHandler( { HTML: attributes.content } ) );

	return (
		<>
			<BlockControls>
				<ToolbarGroup>
					<ToolbarButton onClick={ convertToBlocks }>
						{ __( 'Convert to blocks' ) }
					</ToolbarButton>
				</ToolbarGroup>
			</BlockControls>
			<div { ...blockProps }>
				<PlainText
					className="blockberg-classic__code"
					value={ attributes.content }
					onChange={ ( content ) => setAttributes( { content } ) }
					aria-label={ __( 'Classic HTML' ) }
				/>
			</div>
		</>
	);
}

function save( { attributes } ) {
	return <RawHTML>{ attributes.content }</RawHTML>;
}

/**
 * The block's settings for registerBlockType(). Built on call, not on import, so the title and description are
 * translated with the locale init() has set.
 *
 * @return {Object} Block settings.
 */
export function getClassicBlockSettings() {
	return {
		apiVersion: 3,
		title: __( 'Classic HTML' ),
		description: __(
			'HTML saved without block markup, kept exactly as it is until you convert it to blocks.'
		),
		category: 'text',
		icon,
		attributes: {
			content: { type: 'string', source: 'raw' },
		},
		supports: {
			inserter: false,
			html: false,
			className: false,
			customClassName: false,
			reusable: false,
			renaming: false,
			lock: false,
		},
		edit: Edit,
		save,
	};
}
