/**
 * This file is part of Blockberg.
 *
 * @copyright 2026 Shareable.Studio
 * @author    Yang <yang@shareable.studio>
 * @link      https://blockberg.dev
 * @license   MIT (see LICENSE)
 */

/**
 * The editor shell: a block canvas, a small toolbar (inserter, undo, redo) and a settings sidebar, all
 * inside the `.blockberg` wrapper that index.js mounts after the textarea.
 */
import { PortalContext } from '@ariakit/react/portal';
import {
	// The only way to output the generated block CSS in our own scope; the package version is pinned.
	// eslint-disable-next-line @wordpress/no-unsafe-wp-apis
	__unstableEditorStyles as EditorStyles,
	BlockEditorKeyboardShortcuts,
	BlockEditorProvider,
	BlockInspector,
	BlockList,
	BlockTools,
	Inserter,
	ObserveTyping,
	WritingFlow,
} from '@wordpress/block-editor';
import {
	Button,
	Notice,
	Popover,
	SlotFillProvider,
	SVG,
	Path,
} from '@wordpress/components';
import {
	useCallback,
	useEffect,
	useMemo,
	useRef,
	useState,
} from '@wordpress/element';
import { serialize } from '@wordpress/blocks';
import { __ } from '@wordpress/i18n';

import { writeBlocks, writeValue } from './bridge';
import { DialogContext } from './dialog-host';
import { BLOCK_FEATURES } from './features';
import { createLibrary, LIBRARY_SETTING } from './library';
import { createMediaUpload } from './media';
import {
	DESKTOP,
	frameHead,
	useBlockedFrames,
	ViewportCanvas,
	ViewportMenu,
} from './viewport';

// Our own icons: the Dashicons font the `icon="undo"` shorthand needs is a WordPress core asset, not in npm.
const undoIcon = (
	<SVG xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
		<Path d="M9 7 4 11.5 9 16v-3.5h5.5a3.5 3.5 0 0 1 0 7H12V21h2.5a5 5 0 0 0 0-10H9V7Z" />
	</SVG>
);
const redoIcon = (
	<SVG xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
		<Path d="m15 7 5 4.5-5 4.5v-3.5H9.5a3.5 3.5 0 0 0 0 7H12V21H9.5a5 5 0 0 1 0-10H15V7Z" />
	</SVG>
);

// Edits closer together than this, that keep the same blocks in the same order, form one undo step.
const UNDO_MERGE_MS = 1000;

/**
 * @param {Array<Object>} blocks Block tree.
 * @return {string} The client IDs in tree order: changes when a block is added, removed or moved.
 */
function structureOf( blocks ) {
	return blocks
		.map(
			( block ) =>
				`${ block.clientId }(${ structureOf( block.innerBlocks ) })`
		)
		.join( ',' );
}

/**
 * Undo history for the blocks. `onInput` (typing inside a block) replaces the current state; `onChange`
 * (a finished edit) records an undo step. The block editor reports a finished edit for almost every
 * keystroke, so quick successive edits that leave the block structure as it was are merged into one step;
 * adding, removing or moving a block always starts a new one.
 *
 * @param {Array<Object>} initialBlocks Blocks parsed from the textarea.
 * @return {Object} `blocks` and the handlers.
 */
function useBlockHistory( initialBlocks ) {
	const [ history, setHistory ] = useState( {
		past: [],
		present: initialBlocks,
		future: [],
	} );
	const lastChange = useRef( { time: 0, structure: null } );

	const onInput = useCallback(
		( blocks ) =>
			setHistory( ( state ) => ( { ...state, present: blocks } ) ),
		[]
	);
	const onChange = useCallback( ( blocks ) => {
		setHistory( ( state ) => {
			// After undo/redo hands it new blocks, the provider can report a "change" with the same
			// content; recording it would cancel the undo. Keep the current blocks (and their identity,
			// which tells the textarea sync it is back at the start).
			if ( serialize( blocks ) === serialize( state.present ) ) {
				return state;
			}

			const now = Date.now();
			const structure = structureOf( blocks );
			const merge =
				state.past.length > 0 &&
				now - lastChange.current.time < UNDO_MERGE_MS &&
				structure === lastChange.current.structure;
			lastChange.current = { time: now, structure };

			return merge
				? { ...state, present: blocks, future: [] }
				: {
						past: [ ...state.past, state.present ],
						present: blocks,
						future: [],
					};
		} );
	}, [] );
	// After undo or redo, the next edit always starts a new step.
	const undo = useCallback( () => {
		lastChange.current = { time: 0, structure: null };
		setHistory( ( state ) =>
			state.past.length === 0
				? state
				: {
						past: state.past.slice( 0, -1 ),
						present: state.past[ state.past.length - 1 ],
						future: [ state.present, ...state.future ],
					}
		);
	}, [] );
	const redo = useCallback( () => {
		lastChange.current = { time: 0, structure: null };
		setHistory( ( state ) =>
			state.future.length === 0
				? state
				: {
						past: [ ...state.past, state.present ],
						present: state.future[ 0 ],
						future: state.future.slice( 1 ),
					}
		);
	}, [] );

	return {
		blocks: history.present,
		onInput,
		onChange,
		undo,
		redo,
		hasUndo: history.past.length > 0,
		hasRedo: history.future.length > 0,
	};
}

/**
 * @param {Object}              props
 * @param {HTMLTextAreaElement} props.textarea          The form field the blocks are written to.
 * @param {HTMLElement}         props.container         The `.blockberg` element the editor is in.
 * @param {Array<Object>}       props.initialBlocks     Blocks parsed from the textarea.
 * @param {string[]}            props.allowedBlockTypes Blocks the inserter offers.
 * @param {Object}              props.api               api.js wrapper.
 * @param {Object}              props.options           Resolved init() options.
 */
export default function Editor( {
	textarea,
	container,
	initialBlocks,
	allowedBlockTypes,
	api,
	options,
} ) {
	const { blocks, onInput, onChange, undo, redo, hasUndo, hasRedo } =
		useBlockHistory( initialBlocks );

	// Opening content must not change the field: serializing re-formats markup (whitespace, legacy
	// attributes upgraded by block deprecations), so the textarea keeps its original value until the
	// user edits, and gets it back when undo returns to the starting blocks.
	const originalValue = useRef( textarea.value );
	useEffect( () => {
		if ( blocks === initialBlocks ) {
			writeValue( textarea, originalValue.current, options.onChange );
			return;
		}
		writeBlocks( textarea, blocks, options.onChange );
	}, [ textarea, blocks, initialBlocks, options.onChange ] );

	// Upload errors. The blocks also report them to @wordpress/notices, whose list Blockberg doesn't render.
	const [ notices, setNotices ] = useState( [] );
	const addNotice = useCallback(
		( message ) =>
			setNotices( ( list ) => [
				...list,
				{ id: `${ Date.now() }-${ list.length }`, message },
			] ),
		[]
	);
	const removeNotice = ( id ) =>
		setNotices( ( list ) => list.filter( ( notice ) => notice.id !== id ) );

	// maxUploadSize and allowedMimeTypes are checked in media.js, so the block editor's own settings for
	// them (a WordPress-style extension map) stay unset.
	// While an upload runs, the image block has no URL yet: a submit then would save it without its image.
	// The form's submit is cancelled with a notice until every upload has finished.
	const uploading = useRef( 0 );
	const onBusy = useCallback( ( change ) => {
		uploading.current += change;
	}, [] );
	useEffect( () => {
		const form = textarea.form;
		if ( ! form ) {
			return undefined;
		}
		const onSubmit = ( event ) => {
			if ( uploading.current > 0 ) {
				event.preventDefault();
				event.stopImmediatePropagation();
				addNotice(
					__(
						'An image is still uploading. Save again when it has finished.'
					)
				);
			}
		};
		form.addEventListener( 'submit', onSubmit, true );
		return () => form.removeEventListener( 'submit', onSubmit, true );
	}, [ textarea, addNotice ] );

	const mediaUpload = useMemo(
		() =>
			createMediaUpload( { api, options, onNotice: addNotice, onBusy } ),
		[ api, options, addNotice, onBusy ]
	);

	const mediaLibrary = useMemo(
		() => createLibrary( { options, onNotice: addNotice } ),
		[ options, addNotice ]
	);

	const [ viewport, setViewport ] = useState( DESKTOP );
	const [ hasPreviews, setHasPreviews ] = useState( true );
	const onBlockedFrame = useCallback( () => {
		// Of the two uses of an iframe, only the author's choice of a device needs an answer.
		setHasPreviews( false );
		if ( viewport !== DESKTOP ) {
			setViewport( DESKTOP );
			const message = __(
				'This page does not allow the tablet and mobile views: its Content-Security-Policy needs "frame-src blob:".'
			);
			setNotices( ( list ) =>
				list.some( ( notice ) => notice.message === message )
					? list
					: [ ...list, { id: 'blocked-frame', message } ]
			);
		}
	}, [ viewport ] );
	useBlockedFrames( onBlockedFrame );
	const resolvedAssets = useMemo(
		() => ( { styles: frameHead( container ) } ),
		[ container ]
	);

	const settings = useMemo(
		() => ( {
			__unstableResolvedAssets: resolvedAssets,
			// The preview in the inserter adds its own CSS only to a list.
			styles: [],
			allowedBlockTypes,
			bodyPlaceholder: options.placeholder || undefined,
			hasFixedToolbar: false,
			mediaUpload,
			[ LIBRARY_SETTING ]: mediaLibrary,
			__experimentalFeatures: BLOCK_FEATURES,
		} ),
		[
			allowedBlockTypes,
			options.placeholder,
			mediaUpload,
			mediaLibrary,
			resolvedAssets,
		]
	);

	// Ctrl/Cmd+Z undoes, Ctrl/Cmd+Shift+Z and Ctrl+Y redo, through Blockberg's history (the same steps as the
	// toolbar). Captured on this editor's root, so other editors on the page and the host page are untouched,
	// and the browser's own contenteditable undo never runs (it would bypass the history).
	const toolbarRef = useRef( null );
	const historyRef = useRef( {} );
	historyRef.current = { undo, redo, hasUndo, hasRedo };
	useEffect( () => {
		const root = toolbarRef.current?.closest( '.blockberg' );
		if ( ! root ) {
			return undefined;
		}
		const onKeyDown = ( event ) => {
			if ( ! ( event.ctrlKey || event.metaKey ) || event.altKey ) {
				return;
			}
			const key = event.key.toLowerCase();
			const isUndo = key === 'z' && ! event.shiftKey;
			const isRedo =
				( key === 'z' && event.shiftKey ) ||
				( key === 'y' && event.ctrlKey && ! event.shiftKey );
			if ( ! isUndo && ! isRedo ) {
				return;
			}
			event.preventDefault();
			event.stopPropagation();
			const current = historyRef.current;
			if ( isUndo && current.hasUndo ) {
				current.undo();
			} else if ( isRedo && current.hasRedo ) {
				current.redo();
			}
		};
		root.addEventListener( 'keydown', onKeyDown, true );
		return () => root.removeEventListener( 'keydown', onKeyDown, true );
	}, [] );

	const page = useMemo(
		() => ( { lang: container.lang, dir: container.dir } ),
		[ container ]
	);

	return (
		<DialogContext.Provider value={ page }>
			{ /* Tooltips go here, not into <body>, where our styles don't reach. */ }
			<PortalContext.Provider value={ container }>
				<SlotFillProvider>
					<BlockEditorProvider
						value={ blocks }
						onInput={ onInput }
						onChange={ onChange }
						settings={ settings }
					>
						<BlockEditorKeyboardShortcuts.Register />
						{ notices.length > 0 && (
							<div className="blockberg__notices">
								{ notices.map( ( notice ) => (
									<Notice
										key={ notice.id }
										status="error"
										onRemove={ () =>
											removeNotice( notice.id )
										}
									>
										{ notice.message }
									</Notice>
								) ) }
							</div>
						) }
						<div className="blockberg__toolbar" ref={ toolbarRef }>
							<Inserter
								rootClientId={ undefined }
								position="bottom right"
								showInserterHelpPanel={ hasPreviews }
							/>
							<Button
								icon={ undoIcon }
								label={ __( 'Undo' ) }
								onClick={ undo }
								disabled={ ! hasUndo }
								accessibleWhenDisabled
								size="compact"
							/>
							<Button
								icon={ redoIcon }
								label={ __( 'Redo' ) }
								onClick={ redo }
								disabled={ ! hasRedo }
								accessibleWhenDisabled
								size="compact"
							/>
							<ViewportMenu
								viewport={ viewport }
								onSelect={ setViewport }
							/>
						</div>
						{ /* The CSS the block editor generates per block: content width, gaps, columns. */ }
						<EditorStyles scope=".blockberg .blockberg__canvas" />
						<div className="blockberg__body">
							{ viewport === DESKTOP ? (
								<div className="blockberg__canvas editor-styles-wrapper">
									<BlockTools>
										<WritingFlow>
											<ObserveTyping>
												<BlockList />
											</ObserveTyping>
										</WritingFlow>
									</BlockTools>
								</div>
							) : (
								<ViewportCanvas
									viewport={ viewport }
									lang={ container.lang }
									dir={ container.dir }
								/>
							) }
							<aside
								className="blockberg__sidebar"
								aria-label={ __( 'Block settings' ) }
							>
								<BlockInspector />
							</aside>
						</div>
						<Popover.Slot />
					</BlockEditorProvider>
				</SlotFillProvider>
			</PortalContext.Provider>
		</DialogContext.Provider>
	);
}
