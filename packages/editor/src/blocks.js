/**
 * This file is part of Blockberg.
 *
 * @copyright 2026 Shareable.Studio
 * @author    Yang <yang@shareable.studio>
 * @link      https://blockberg.dev
 * @license   MIT (see LICENSE)
 */

/**
 * The blocks Blockberg ships (plan decision D2). Each one is imported on its own, never through
 * registerCoreBlocks(), so the bundle holds only these and none that need WordPress. Those in own-blocks/ are ours:
 * new ones, and core/embed, whose original needs a WordPress site. Each of those is a file of its own, loaded only when
 * an editor needs it: see loadOwnBlocks().
 */
import {
	getBlockType,
	setDefaultBlockName,
	setFreeformContentHandlerName,
	setGroupingBlockName,
	setUnregisteredTypeHandlerName,
} from '@wordpress/blocks';
import * as accordion from '@wordpress/block-library/build-module/accordion/index.mjs';
import * as accordionHeading from '@wordpress/block-library/build-module/accordion-heading/index.mjs';
import * as accordionItem from '@wordpress/block-library/build-module/accordion-item/index.mjs';
import * as accordionPanel from '@wordpress/block-library/build-module/accordion-panel/index.mjs';
import * as audio from '@wordpress/block-library/build-module/audio/index.mjs';
import * as button from '@wordpress/block-library/build-module/button/index.mjs';
import * as buttons from '@wordpress/block-library/build-module/buttons/index.mjs';
import * as code from '@wordpress/block-library/build-module/code/index.mjs';
import * as column from '@wordpress/block-library/build-module/column/index.mjs';
import * as columns from '@wordpress/block-library/build-module/columns/index.mjs';
import * as cover from '@wordpress/block-library/build-module/cover/index.mjs';
import * as details from '@wordpress/block-library/build-module/details/index.mjs';
import * as file from '@wordpress/block-library/build-module/file/index.mjs';
import * as gallery from '@wordpress/block-library/build-module/gallery/index.mjs';
import * as group from '@wordpress/block-library/build-module/group/index.mjs';
import * as heading from '@wordpress/block-library/build-module/heading/index.mjs';
import * as html from '@wordpress/block-library/build-module/html/index.mjs';
import * as image from '@wordpress/block-library/build-module/image/index.mjs';
import * as list from '@wordpress/block-library/build-module/list/index.mjs';
import * as listItem from '@wordpress/block-library/build-module/list-item/index.mjs';
import * as mediaText from '@wordpress/block-library/build-module/media-text/index.mjs';
import * as missing from '@wordpress/block-library/build-module/missing/index.mjs';
import * as paragraph from '@wordpress/block-library/build-module/paragraph/index.mjs';
import * as preformatted from '@wordpress/block-library/build-module/preformatted/index.mjs';
import * as pullquote from '@wordpress/block-library/build-module/pullquote/index.mjs';
import * as quote from '@wordpress/block-library/build-module/quote/index.mjs';
import * as separator from '@wordpress/block-library/build-module/separator/index.mjs';
import * as spacer from '@wordpress/block-library/build-module/spacer/index.mjs';
import * as table from '@wordpress/block-library/build-module/table/index.mjs';
import * as verse from '@wordpress/block-library/build-module/verse/index.mjs';
import * as video from '@wordpress/block-library/build-module/video/index.mjs';

/** Blocks in files of their own. `init` is there once loadOwnBlocks() has loaded the file. */
const embed = {
	name: 'core/embed',
	load: () => import( /* webpackChunkName: "embed" */ './own-blocks/embed' ),
};
const callout = {
	name: 'blockberg/callout',
	load: () =>
		import( /* webpackChunkName: "callout" */ './own-blocks/callout' ),
};
const tableOfContents = {
	name: 'blockberg/table-of-contents',
	load: () =>
		import(
			/* webpackChunkName: "table-of-contents" */ './own-blocks/table-of-contents'
		),
};

const BLOCKS = [
	paragraph,
	heading,
	list,
	listItem,
	quote,
	image,
	gallery,
	buttons,
	button,
	columns,
	column,
	group,
	separator,
	spacer,
	code,
	preformatted,
	table,
	details,
	accordion,
	accordionItem,
	accordionHeading,
	accordionPanel,
	pullquote,
	verse,
	mediaText,
	cover,
	video,
	audio,
	file,
	embed,
	callout,
	tableOfContents,
	html,
];

/** Names of the blocks users can insert. */
export const BLOCK_NAMES = Object.freeze(
	BLOCKS.map( ( block ) => block.name )
);

/**
 * @param {string} name    Block name.
 * @param {string} content Serialized blocks.
 * @return {boolean} Whether the content has the block. `core/` is left out when a block is saved, and old content
 *                   has names such as `core-embed/youtube`, which the parser reads as `core/embed`.
 */
function isIn( name, content ) {
	const saved =
		name === 'core/embed'
			? '(?:(?:core/)?embed|core-embed/[a-z0-9_-]+)'
			: name;
	return new RegExp( `<!--\\s+wp:${ saved }\\s` ).test( content );
}

/**
 * Loads the blocks of our own that an editor needs: those it offers and those its content has, so a block that is
 * switched off can still be edited where it is used. Call it before registerBlocks().
 *
 * One that can't be loaded is reported and left out: the editor opens without it and keeps the content that uses it,
 * as it does for any unknown block.
 *
 * @param {string[]|null} allowList The `blocks` option.
 * @param {string}        content   The value of the textarea.
 */
export async function loadOwnBlocks( allowList, content ) {
	await Promise.all(
		[ embed, callout, tableOfContents ]
			.filter(
				( { name, init } ) =>
					! init &&
					( allowList === null ||
						allowList.includes( name ) ||
						isIn( name, content ) )
			)
			.map( async ( block ) => {
				try {
					block.init = ( await block.load() ).init;
				} catch ( error ) {
					// eslint-disable-next-line no-console
					console.error(
						`Blockberg: the block ${ block.name } could not be loaded.`,
						error
					);
				}
			} )
	);
}

/**
 * Registers the block set and the fallback handlers. Safe to call once per editor: blocks already
 * registered (a second editor on the page) are skipped, and so are blocks of our own that are not loaded.
 *
 * Fallbacks keep markup the editor can't handle: an unknown block becomes `core/missing`, which re-emits
 * the original, and top-level HTML outside any block becomes `core/html`, which serializes without
 * comment delimiters at the top level.
 * Paragraph is the default block (Enter, the empty-editor placeholder) and group the grouping block, as
 * registerCoreBlocks() would set them.
 */
export function registerBlocks() {
	for ( const block of [ ...BLOCKS, missing ] ) {
		if ( block.init && ! getBlockType( block.name ) ) {
			block.init();
		}
	}
	setUnregisteredTypeHandlerName( missing.name );
	setFreeformContentHandlerName( html.name );
	setDefaultBlockName( paragraph.name );
	setGroupingBlockName( group.name );
}

/**
 * @param {string[]|null} allowList The `blocks` option.
 * @param {string[]}      floeNames Blocks added by Floes.
 * @return {string[]} Block names the inserter offers: the whole set, or its intersection with the option.
 */
export function allowedBlockTypes( allowList, floeNames = [] ) {
	const available = [ ...BLOCK_NAMES, ...floeNames ];
	if ( allowList === null ) {
		return available;
	}

	const unknown = allowList.filter(
		( name ) => ! available.includes( name )
	);
	if ( unknown.length > 0 ) {
		// eslint-disable-next-line no-console
		console.warn(
			`Blockberg.init: option "blocks" names blocks that are not available: ${ unknown.join( ', ' ) }.`
		);
	}

	return available.filter( ( name ) => allowList.includes( name ) );
}
