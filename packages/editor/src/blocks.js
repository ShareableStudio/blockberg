/**
 * This file is part of Blockberg.
 *
 * @copyright 2026 Shareable.Studio
 * @author    Yang <yang@shareable.studio>
 * @license   MIT (see LICENSE)
 */

/**
 * The blocks Blockberg registers (D2). Each block is imported on its own, so the bundle holds only these;
 * registerCoreBlocks() is never called. Every block is registered once per page, and `options.blocks` narrows
 * what an editor offers through getAllowedBlockTypes(), so several editors on a page can differ.
 */
import {
	registerBlockType,
	setDefaultBlockName,
	setFreeformContentHandlerName,
	setUnregisteredTypeHandlerName,
} from '@wordpress/blocks';
import { init as initButton } from '@wordpress/block-library/build-module/button/index.mjs';
import { init as initButtons } from '@wordpress/block-library/build-module/buttons/index.mjs';
import { init as initCode } from '@wordpress/block-library/build-module/code/index.mjs';
import { init as initColumn } from '@wordpress/block-library/build-module/column/index.mjs';
import { init as initColumns } from '@wordpress/block-library/build-module/columns/index.mjs';
import { init as initDetails } from '@wordpress/block-library/build-module/details/index.mjs';
import { init as initGallery } from '@wordpress/block-library/build-module/gallery/index.mjs';
import { init as initGroup } from '@wordpress/block-library/build-module/group/index.mjs';
import { init as initHeading } from '@wordpress/block-library/build-module/heading/index.mjs';
import { init as initHtml } from '@wordpress/block-library/build-module/html/index.mjs';
import { init as initImage } from '@wordpress/block-library/build-module/image/index.mjs';
import { init as initList } from '@wordpress/block-library/build-module/list/index.mjs';
import { init as initListItem } from '@wordpress/block-library/build-module/list-item/index.mjs';
import { init as initMissing } from '@wordpress/block-library/build-module/missing/index.mjs';
import { init as initParagraph } from '@wordpress/block-library/build-module/paragraph/index.mjs';
import { init as initPreformatted } from '@wordpress/block-library/build-module/preformatted/index.mjs';
import { init as initQuote } from '@wordpress/block-library/build-module/quote/index.mjs';
import { init as initSeparator } from '@wordpress/block-library/build-module/separator/index.mjs';
import { init as initSpacer } from '@wordpress/block-library/build-module/spacer/index.mjs';
import { init as initTable } from '@wordpress/block-library/build-module/table/index.mjs';

import { CLASSIC_BLOCK_NAME, getClassicBlockSettings } from './classic';
import { installRestGuard } from './rest-guard';

// The blocks an editor can offer. Adding one: it must not need WordPress (no dynamic rendering in PHP unless core
// has a DynamicBlockInterface renderer, no media library), see .claude/rules/wordpress-packages.md.
const CONTENT_BLOCKS = {
	'core/paragraph': initParagraph,
	'core/heading': initHeading,
	'core/list': initList,
	'core/list-item': initListItem,
	'core/quote': initQuote,
	'core/image': initImage,
	'core/gallery': initGallery,
	'core/buttons': initButtons,
	'core/button': initButton,
	'core/columns': initColumns,
	'core/column': initColumn,
	'core/group': initGroup,
	'core/separator': initSeparator,
	'core/spacer': initSpacer,
	'core/code': initCode,
	'core/preformatted': initPreformatted,
	'core/table': initTable,
	'core/html': initHtml,
	'core/details': initDetails,
};

// Blocks that only work with their inner blocks: allowing the parent allows these too.
const INNER_BLOCKS = {
	'core/list': [ 'core/list-item' ],
	'core/buttons': [ 'core/button' ],
	'core/columns': [ 'core/column' ],
	'core/gallery': [ 'core/image' ],
};

const DEFAULT_BLOCK_NAME = 'core/paragraph';

let registered = false;

/**
 * Registers every Blockberg block and the two fallbacks, once per page:
 * - `core/missing` holds blocks that aren't registered (pasted from WordPress, or from a newer version), keeping
 *   their markup byte-for-byte; without it the parser would drop them and the next save would delete them
 * - the classic block holds HTML stored without block comments (classic.jsx)
 */
export function registerBlocks() {
	if ( registered ) {
		return;
	}

	installRestGuard();
	Object.values( CONTENT_BLOCKS ).forEach( ( init ) => init() );

	initMissing();
	setUnregisteredTypeHandlerName( 'core/missing' );

	registerBlockType( CLASSIC_BLOCK_NAME, getClassicBlockSettings() );
	setFreeformContentHandlerName( CLASSIC_BLOCK_NAME );

	setDefaultBlockName( DEFAULT_BLOCK_NAME );
	registered = true;
}

/**
 * The `allowedBlockTypes` editor setting for the `blocks` option of init(): every content block when the option
 * is not set, else the listed blocks plus the inner blocks they need.
 *
 * @param {string[]|undefined} names The validated `blocks` option.
 * @return {true|string[]} The block names an editor may insert.
 * @throws {TypeError} When a name is not a block Blockberg supports.
 */
export function getAllowedBlockTypes( names ) {
	if ( names === undefined ) {
		return true;
	}

	names.forEach( ( name ) => {
		if ( ! CONTENT_BLOCKS[ name ] ) {
			throw new TypeError(
				`Blockberg.init: blocks: "${ name }" is not supported. Supported: ${ Object.keys(
					CONTENT_BLOCKS
				).join( ', ' ) }.`
			);
		}
	} );

	const allowed = new Set( names );
	names.forEach( ( name ) =>
		( INNER_BLOCKS[ name ] ?? [] ).forEach( ( inner ) =>
			allowed.add( inner )
		)
	);

	return [ ...allowed ];
}
