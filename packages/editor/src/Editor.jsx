/**
 * The editor shell: a block canvas, a small toolbar (inserter, undo, redo) and a settings sidebar, all
 * inside the `.blockberg` wrapper that index.js mounts after the textarea.
 */
import {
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
import { __ } from '@wordpress/i18n';

import { writeBlocks } from './bridge';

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
		const now = Date.now();
		const structure = structureOf( blocks );
		const merge =
			now - lastChange.current.time < UNDO_MERGE_MS &&
			structure === lastChange.current.structure;
		lastChange.current = { time: now, structure };

		setHistory( ( state ) =>
			merge && state.past.length > 0
				? { ...state, present: blocks, future: [] }
				: {
						past: [ ...state.past, state.present ],
						present: blocks,
						future: [],
					}
		);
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
 * @param {Array<Object>}       props.initialBlocks     Blocks parsed from the textarea.
 * @param {string[]}            props.allowedBlockTypes Blocks the inserter offers.
 * @param {Object}              props.options           Resolved init() options.
 */
export default function Editor( {
	textarea,
	initialBlocks,
	allowedBlockTypes,
	options,
} ) {
	const { blocks, onInput, onChange, undo, redo, hasUndo, hasRedo } =
		useBlockHistory( initialBlocks );

	useEffect( () => {
		writeBlocks( textarea, blocks, options.onChange );
	}, [ textarea, blocks, options.onChange ] );

	const settings = useMemo(
		() => ( {
			allowedBlockTypes,
			bodyPlaceholder: options.placeholder || undefined,
			hasFixedToolbar: false,
		} ),
		[ allowedBlockTypes, options.placeholder ]
	);

	return (
		<SlotFillProvider>
			<BlockEditorProvider
				value={ blocks }
				onInput={ onInput }
				onChange={ onChange }
				settings={ settings }
			>
				<BlockEditorKeyboardShortcuts.Register />
				<div className="blockberg__toolbar">
					<Inserter
						rootClientId={ undefined }
						position="bottom right"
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
				</div>
				<div className="blockberg__body">
					<div className="blockberg__canvas editor-styles-wrapper">
						<BlockTools>
							<WritingFlow>
								<ObserveTyping>
									<BlockList />
								</ObserveTyping>
							</WritingFlow>
						</BlockTools>
					</div>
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
	);
}
