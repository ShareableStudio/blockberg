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
 * registerCoreBlocks(), so the bundle holds only these and none that need WordPress (embeds, dynamic blocks).
 */
import {
	getBlockType,
	setDefaultBlockName,
	setFreeformContentHandlerName,
	setGroupingBlockName,
	setUnregisteredTypeHandlerName,
} from '@wordpress/blocks';
import * as button from '@wordpress/block-library/build-module/button/index.mjs';
import * as buttons from '@wordpress/block-library/build-module/buttons/index.mjs';
import * as code from '@wordpress/block-library/build-module/code/index.mjs';
import * as column from '@wordpress/block-library/build-module/column/index.mjs';
import * as columns from '@wordpress/block-library/build-module/columns/index.mjs';
import * as gallery from '@wordpress/block-library/build-module/gallery/index.mjs';
import * as group from '@wordpress/block-library/build-module/group/index.mjs';
import * as heading from '@wordpress/block-library/build-module/heading/index.mjs';
import * as html from '@wordpress/block-library/build-module/html/index.mjs';
import * as image from '@wordpress/block-library/build-module/image/index.mjs';
import * as list from '@wordpress/block-library/build-module/list/index.mjs';
import * as listItem from '@wordpress/block-library/build-module/list-item/index.mjs';
import * as missing from '@wordpress/block-library/build-module/missing/index.mjs';
import * as paragraph from '@wordpress/block-library/build-module/paragraph/index.mjs';
import * as preformatted from '@wordpress/block-library/build-module/preformatted/index.mjs';
import * as quote from '@wordpress/block-library/build-module/quote/index.mjs';
import * as separator from '@wordpress/block-library/build-module/separator/index.mjs';
import * as spacer from '@wordpress/block-library/build-module/spacer/index.mjs';
import * as table from '@wordpress/block-library/build-module/table/index.mjs';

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
	html,
];

/** Names of the blocks users can insert. */
export const BLOCK_NAMES = Object.freeze(
	BLOCKS.map( ( block ) => block.name )
);

/**
 * Registers the block set and the fallback handlers. Safe to call once per editor: blocks already
 * registered (a second editor on the page) are skipped.
 *
 * Fallbacks keep markup the editor can't handle: an unknown block becomes `core/missing`, which re-emits
 * the original, and top-level HTML outside any block becomes `core/html`, which serializes without
 * comment delimiters at the top level.
 * Paragraph is the default block (Enter, the empty-editor placeholder) and group the grouping block, as
 * registerCoreBlocks() would set them.
 */
export function registerBlocks() {
	for ( const block of [ ...BLOCKS, missing ] ) {
		if ( ! getBlockType( block.name ) ) {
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
