/**
 * This file is part of Blockberg.
 *
 * @copyright 2026 Shareable.Studio
 * @author    Yang <yang@shareable.studio>
 * @link      https://blockberg.dev
 * @license   MIT (see LICENSE)
 */

/**
 * Floes are the plugins of the editor: each adds blocks of its own (docs/floes.md). A Floe is a function, or the
 * address of a script module whose default export is that function. It gets the tools below, since the packages they
 * come from are inside our bundle; the names are the ones block code for WordPress uses.
 */
import {
	AlignmentControl,
	BlockControls,
	InnerBlocks,
	InspectorControls,
	MediaPlaceholder,
	RichText,
	useBlockProps,
	useInnerBlocksProps,
} from '@wordpress/block-editor';
import {
	createBlock,
	getBlockType,
	registerBlockType,
	registerBlockVariation,
} from '@wordpress/blocks';
import {
	Button,
	Notice,
	PanelBody,
	Path,
	Placeholder,
	RangeControl,
	SelectControl,
	Spinner,
	SVG,
	TextareaControl,
	TextControl,
	ToggleControl,
	ToolbarButton,
	ToolbarGroup,
} from '@wordpress/components';
import {
	createElement,
	Fragment,
	RawHTML,
	useCallback,
	useEffect,
	useMemo,
	useRef,
	useState,
} from '@wordpress/element';
import { __, _n, sprintf } from '@wordpress/i18n';

import { loadTranslations } from './i18n';

const TOOLS = {
	blockEditor: Object.freeze( {
		AlignmentControl,
		BlockControls,
		InnerBlocks,
		InspectorControls,
		MediaPlaceholder,
		RichText,
		useBlockProps,
		useInnerBlocksProps,
	} ),
	components: Object.freeze( {
		Button,
		Notice,
		PanelBody,
		Path,
		Placeholder,
		RangeControl,
		SelectControl,
		Spinner,
		SVG,
		TextareaControl,
		TextControl,
		ToggleControl,
		ToolbarButton,
		ToolbarGroup,
	} ),
	element: Object.freeze( {
		createElement,
		Fragment,
		RawHTML,
		useCallback,
		useEffect,
		useMemo,
		useRef,
		useState,
	} ),
	i18n: Object.freeze( { __, _n, sprintf } ),
};

/** Floes that have started, so two editors on a page share one: Floe → { names, done }. */
const started = new Map();

/**
 * @param {string|function(Object): void} floe An entry of the `floes` option.
 * @return {string|function(Object): void} The full address, or the function itself.
 */
const keyOf = ( floe ) =>
	typeof floe === 'string' ? new URL( floe, document.baseURI ).href : floe;

/**
 * @param {string} address Full address of a script module.
 * @return {Promise<function(Object): void>} The Floe it exports.
 */
async function load( address ) {
	if ( new URL( address ).origin !== window.location.origin ) {
		throw new Error( 'it has to be on the same site as the page' );
	}
	const module = await import( /* webpackIgnore: true */ address );
	if ( typeof module.default !== 'function' ) {
		throw new Error( 'its default export has to be a function' );
	}
	return module.default;
}

/**
 * Adds a ready-made version of a block to the inserter, such as a hero made of a group. What it inserts are normal
 * blocks. Every editor on the page has it: `@wordpress/blocks` keeps variations per page, not per editor.
 *
 * @param {string} blockName Block it is made of, such as `core/group`.
 * @param {Object} variation A variation as `@wordpress/blocks` takes it. Its name needs a prefix, like a block name.
 */
function registerFloeVariation( blockName, variation ) {
	const name = String( variation?.name );
	if ( ! /^(?!(core|blockberg)\/)[a-z][a-z0-9_-]*\/[a-z]/.test( name ) ) {
		throw new Error(
			`the variation name "${ name }" needs a prefix of your own, such as "acme/hero"`
		);
	}
	if ( variation.isDefault ) {
		throw new Error(
			`the variation "${ name }" can't be the default of ${ blockName }`
		);
	}
	registerBlockVariation( blockName, variation );
}

/**
 * @param {string|function(Object): void} key   See keyOf().
 * @param {Set<string>}                   names Filled with the blocks the Floe registers.
 */
async function start( key, names ) {
	const floe = typeof key === 'string' ? await load( key ) : key;

	/**
	 * Adds a block of your own. `registerBlockType` is the same function, under the name WordPress uses.
	 *
	 * @param {string} name     Name of the block, with a prefix such as `acme/`.
	 * @param {Object} settings The block as `@wordpress/blocks` takes it.
	 * @return {Object|undefined} The registered block type.
	 */
	const registerFloe = ( name, settings ) => {
		if ( /^(core|blockberg)\//.test( name ) ) {
			throw new Error(
				`the block name "${ name }" is reserved; use a prefix of your own`
			);
		}
		const type =
			getBlockType( name ) ?? registerBlockType( name, settings );
		if ( type ) {
			names.add( name );
		}
		return type;
	};

	await floe( {
		...TOOLS,
		blocks: Object.freeze( {
			createBlock,
			registerBlockType: registerFloe,
			registerFloe,
			registerFloeVariation,
		} ),
	} );
}

/**
 * Starts the Floes of an editor and waits for them. One that fails is reported and left out: the editor opens
 * without it, and content that uses its blocks stays as it was saved.
 *
 * @param {Object} options Resolved init() options.
 */
export async function loadFloes( options ) {
	// Before the Floes: block titles are translated when they are registered.
	loadTranslations( options );

	for ( const floe of options.floes ) {
		const key = keyOf( floe );
		if ( ! started.has( key ) ) {
			const names = new Set();
			started.set( key, { names, done: start( key, names ) } );
		}
		try {
			// One after the other, so they are registered in the order of the option.
			await started.get( key ).done;
		} catch ( error ) {
			// eslint-disable-next-line no-console
			console.error(
				`Blockberg: the Floe ${
					typeof key === 'string' ? key : key.name || '(function)'
				} failed.`,
				error
			);
		}
	}
}

/**
 * @param {Array<string|function(Object): void>|null} floes The `floes` option, after loadFloes().
 * @return {string[]} Names of the blocks they registered.
 */
export function floeBlockNames( floes ) {
	return ( floes ?? [] ).flatMap( ( floe ) => [
		...( started.get( keyOf( floe ) )?.names ?? [] ),
	] );
}
