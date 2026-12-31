/**
 * This file is part of Blockberg.
 *
 * @copyright 2026 Shareable.Studio
 * @author    Yang <yang@shareable.studio>
 * @link      https://blockberg.dev
 * @license   MIT (see LICENSE)
 */

/* global describe, it, expect, jest, beforeAll, beforeEach, afterEach, MouseEvent */
import { linkLabels, readBlocks, writeBlocks, writeValue } from '../bridge';
import { registerBlocks } from '../blocks';
import { hideTextarea } from '../textarea';

const PARAGRAPH =
	'<!-- wp:paragraph -->\n<p>Hello world</p>\n<!-- /wp:paragraph -->';
const HEADING =
	'<!-- wp:heading -->\n<h2 class="wp-block-heading">A title</h2>\n<!-- /wp:heading -->';
const LIST =
	'<!-- wp:list -->\n<ul class="wp-block-list"><!-- wp:list-item -->\n<li>One</li>\n<!-- /wp:list-item -->\n\n<!-- wp:list-item -->\n<li>Two</li>\n<!-- /wp:list-item --></ul>\n<!-- /wp:list -->';
const QUOTE =
	'<!-- wp:quote -->\n<blockquote class="wp-block-quote"><!-- wp:paragraph -->\n<p>Quoted</p>\n<!-- /wp:paragraph --></blockquote>\n<!-- /wp:quote -->';
const COLUMNS =
	'<!-- wp:columns -->\n<div class="wp-block-columns"><!-- wp:column -->\n<div class="wp-block-column"><!-- wp:paragraph -->\n<p>Left</p>\n<!-- /wp:paragraph --></div>\n<!-- /wp:column --></div>\n<!-- /wp:columns -->';
const UNKNOWN =
	'<!-- wp:my-plugin/unknown {"answer":42} -->\n<div class="my-plugin">Custom</div>\n<!-- /wp:my-plugin/unknown -->';
// Paragraph validates leniently (its content is rich text), so the invalid core block is a heading whose
// markup is not what its save() outputs.
const INVALID_BLOCK =
	'<!-- wp:heading -->\n<p>Not a heading</p>\n<!-- /wp:heading -->';

const allValid = ( blocks ) =>
	blocks.every( ( block ) => block.isValid && allValid( block.innerBlocks ) );

const createTextarea = ( value = '' ) => {
	const textarea = document.createElement( 'textarea' );
	textarea.name = 'content';
	textarea.value = value;
	document.body.appendChild( textarea );
	return textarea;
};

describe( 'bridge', () => {
	let errorSpy;
	let warnSpy;

	beforeAll( () => {
		registerBlocks();
	} );

	beforeEach( () => {
		errorSpy = jest
			.spyOn( console, 'error' )
			.mockImplementation( () => {} );
		warnSpy = jest.spyOn( console, 'warn' ).mockImplementation( () => {} );
	} );

	afterEach( () => {
		document.body.innerHTML = '';
		jest.restoreAllMocks();
	} );

	describe( 'round-trip', () => {
		const validCases = {
			'an empty string': '',
			'one paragraph': PARAGRAPH,
			'a heading and a paragraph': `${ HEADING }\n\n${ PARAGRAPH }`,
			'a list with list items': LIST,
			'a quote with an inner paragraph': QUOTE,
			'columns with a column and a paragraph': COLUMNS,
			'freeform HTML between blocks': `${ PARAGRAPH }\n\n<p>raw</p>\n\n${ HEADING }`,
			'an unknown block with attributes': UNKNOWN,
		};

		it.each( Object.entries( validCases ) )(
			'returns %s byte for byte',
			( name, markup ) => {
				const textarea = createTextarea( markup );
				const blocks = readBlocks( textarea );

				expect( writeBlocks( textarea, blocks ) ).toBe( markup );
				expect( textarea.value ).toBe( markup );
				expect( errorSpy ).not.toHaveBeenCalled();
			}
		);

		it( 'parses the known fixtures as valid blocks', () => {
			for ( const markup of [
				PARAGRAPH,
				HEADING,
				LIST,
				QUOTE,
				COLUMNS,
			] ) {
				expect(
					allValid( readBlocks( createTextarea( markup ) ) )
				).toBe( true );
			}
		} );

		it( 'returns an invalid core block byte for byte', () => {
			const textarea = createTextarea( INVALID_BLOCK );
			const blocks = readBlocks( textarea );

			expect( blocks ).toHaveLength( 1 );
			expect( blocks[ 0 ].isValid ).toBe( false );
			expect( writeBlocks( textarea, blocks ) ).toBe( INVALID_BLOCK );
			expect( textarea.value ).toBe( INVALID_BLOCK );
		} );

		it( 'keeps an unknown block as a block that holds its source', () => {
			const blocks = readBlocks( createTextarea( UNKNOWN ) );

			expect( blocks ).toHaveLength( 1 );
			expect( blocks[ 0 ].name ).toBe( 'core/missing' );
		} );
	} );

	describe( 'writeBlocks', () => {
		const listen = ( textarea ) => {
			const events = [];
			for ( const type of [ 'input', 'change' ] ) {
				textarea.addEventListener( type, ( event ) =>
					events.push( event )
				);
			}
			return events;
		};

		it( 'does not touch the value, fire events or call onChange when nothing changed', () => {
			const textarea = createTextarea( PARAGRAPH );
			const blocks = readBlocks( textarea );
			const events = listen( textarea );
			const onChange = jest.fn();
			const setter = jest.spyOn( textarea, 'value', 'set' );

			writeBlocks( textarea, blocks, onChange );

			expect( setter ).not.toHaveBeenCalled();
			expect( events ).toHaveLength( 0 );
			expect( onChange ).not.toHaveBeenCalled();
		} );

		it( 'sets the value when the blocks changed', () => {
			const textarea = createTextarea( PARAGRAPH );
			const blocks = readBlocks(
				createTextarea( `${ PARAGRAPH }\n\n${ HEADING }` )
			);

			const html = writeBlocks( textarea, blocks );

			expect( html ).toBe( `${ PARAGRAPH }\n\n${ HEADING }` );
			expect( textarea.value ).toBe( html );
		} );

		it( 'fires one bubbling input event and one bubbling change event', () => {
			const textarea = createTextarea( '' );
			const events = listen( textarea );
			const seenOnBody = [];
			document.body.addEventListener( 'input', () =>
				seenOnBody.push( 'input' )
			);
			document.body.addEventListener( 'change', () =>
				seenOnBody.push( 'change' )
			);

			writeBlocks( textarea, readBlocks( createTextarea( PARAGRAPH ) ) );

			expect( events.map( ( event ) => event.type ) ).toEqual( [
				'input',
				'change',
			] );
			expect( events.every( ( event ) => event.bubbles ) ).toBe( true );
			expect( seenOnBody ).toEqual( [ 'input', 'change' ] );
		} );

		it( 'calls onChange once with the new HTML', () => {
			const textarea = createTextarea( '' );
			const onChange = jest.fn();

			writeBlocks(
				textarea,
				readBlocks( createTextarea( PARAGRAPH ) ),
				onChange
			);

			expect( onChange ).toHaveBeenCalledTimes( 1 );
			expect( onChange ).toHaveBeenCalledWith( PARAGRAPH );
		} );

		it( 'works with onChange set to null', () => {
			const textarea = createTextarea( '' );

			expect( () =>
				writeBlocks(
					textarea,
					readBlocks( createTextarea( PARAGRAPH ) ),
					null
				)
			).not.toThrow();
			expect( textarea.value ).toBe( PARAGRAPH );
		} );

		it( 'works when onChange is omitted', () => {
			const textarea = createTextarea( '' );

			expect( () =>
				writeBlocks(
					textarea,
					readBlocks( createTextarea( PARAGRAPH ) )
				)
			).not.toThrow();
		} );
	} );

	describe( 'writeValue', () => {
		const listen = ( textarea ) => {
			const types = [];
			for ( const type of [ 'input', 'change' ] ) {
				textarea.addEventListener( type, () => types.push( type ) );
			}
			return types;
		};

		it( 'fires no events and no onChange when the value is unchanged', () => {
			const textarea = createTextarea( PARAGRAPH );
			const types = listen( textarea );
			const onChange = jest.fn();

			expect( writeValue( textarea, PARAGRAPH, onChange ) ).toBe(
				PARAGRAPH
			);

			expect( types ).toEqual( [] );
			expect( onChange ).not.toHaveBeenCalled();
		} );

		it( 'sets the value, fires input and change once each and calls onChange once', () => {
			const textarea = createTextarea( '' );
			const types = listen( textarea );
			const onChange = jest.fn();

			expect( writeValue( textarea, HEADING, onChange ) ).toBe( HEADING );

			expect( textarea.value ).toBe( HEADING );
			expect( types ).toEqual( [ 'input', 'change' ] );
			expect( onChange ).toHaveBeenCalledTimes( 1 );
			expect( onChange ).toHaveBeenCalledWith( HEADING );
		} );

		it( 'works without onChange', () => {
			const textarea = createTextarea( '' );

			expect( () => writeValue( textarea, HEADING ) ).not.toThrow();
			expect( textarea.value ).toBe( HEADING );
		} );
	} );

	describe( 'hideTextarea', () => {
		it( 'hides the textarea', () => {
			const textarea = createTextarea();

			hideTextarea( textarea );

			expect( textarea.hidden ).toBe( true );
		} );

		it( 'keeps the hidden textarea in its form and submitted', () => {
			const form = document.createElement( 'form' );
			const textarea = createTextarea( PARAGRAPH );
			form.appendChild( textarea );
			document.body.appendChild( form );

			hideTextarea( textarea );

			expect( textarea.form ).toBe( form );
			expect( new FormData( form ).get( 'content' ) ).toBe( PARAGRAPH );
		} );

		it( 'makes the textarea visible again when it was visible before', () => {
			const textarea = createTextarea();

			const restore = hideTextarea( textarea );
			restore();

			expect( textarea.hidden ).toBe( false );
		} );

		it( 'keeps the textarea hidden when it was already hidden before', () => {
			const textarea = createTextarea();
			textarea.hidden = true;

			const restore = hideTextarea( textarea );
			expect( textarea.hidden ).toBe( true );
			restore();

			expect( textarea.hidden ).toBe( true );
		} );
	} );

	describe( 'linkLabels', () => {
		const setup = ( { labelFor = [], wrap = false } = {} ) => {
			const textarea = createTextarea();
			textarea.id = 'content';
			const labels = labelFor.map( ( text ) => {
				const label = document.createElement( 'label' );
				label.htmlFor = 'content';
				label.textContent = text;
				document.body.appendChild( label );
				return label;
			} );
			if ( wrap ) {
				const label = document.createElement( 'label' );
				label.textContent = 'Wrapping';
				document.body.appendChild( label );
				label.appendChild( textarea );
				labels.push( label );
			}
			const container = document.createElement( 'div' );
			document.body.appendChild( container );
			return { textarea, labels, container };
		};

		const click = ( element ) => {
			const event = new MouseEvent( 'click', {
				bubbles: true,
				cancelable: true,
			} );
			element.dispatchEvent( event );
			return event;
		};

		it( 'focuses the first contenteditable on a label click and prevents the default', () => {
			const { textarea, labels, container } = setup( {
				labelFor: [ 'Content' ],
			} );
			container.innerHTML =
				'<div contenteditable="true" tabindex="0" id="a"></div><div contenteditable="true" tabindex="0" id="b"></div>';
			linkLabels( textarea, container );

			const event = click( labels[ 0 ] );

			expect( event.defaultPrevented ).toBe( true );
			expect( document.activeElement.id ).toBe( 'a' );
		} );

		it( 'falls back to the default block appender', () => {
			const { textarea, labels, container } = setup( {
				labelFor: [ 'Content' ],
			} );
			container.innerHTML =
				'<div class="block-editor-default-block-appender__content" tabindex="0" id="appender"></div>';
			linkLabels( textarea, container );

			click( labels[ 0 ] );

			expect( document.activeElement.id ).toBe( 'appender' );
		} );

		it( 'does nothing when there is nothing to focus', () => {
			const { textarea, labels, container } = setup( {
				labelFor: [ 'Content' ],
			} );
			linkLabels( textarea, container );

			expect( () => click( labels[ 0 ] ) ).not.toThrow();
			expect( document.activeElement ).toBe( document.body );
		} );

		it( 'works with a label that wraps the textarea', () => {
			const { textarea, labels, container } = setup( { wrap: true } );
			container.innerHTML =
				'<div contenteditable="true" tabindex="0" id="a"></div>';
			linkLabels( textarea, container );

			const event = click( labels[ 0 ] );

			expect( event.defaultPrevented ).toBe( true );
			expect( document.activeElement.id ).toBe( 'a' );
		} );

		it( 'names the container group from the label text', () => {
			const { textarea, container } = setup( {
				labelFor: [ 'Content' ],
			} );

			linkLabels( textarea, container );

			expect( container.getAttribute( 'role' ) ).toBe( 'group' );
			expect( container.getAttribute( 'aria-label' ) ).toBe( 'Content' );
		} );

		it( 'joins several labels and ignores empty ones', () => {
			const { textarea, container } = setup( {
				labelFor: [ ' Body ', '   ', 'Required' ],
			} );

			linkLabels( textarea, container );

			expect( container.getAttribute( 'aria-label' ) ).toBe(
				'Body Required'
			);
		} );

		it( 'sets no role or aria-label without a label', () => {
			const { textarea, container } = setup();

			linkLabels( textarea, container );

			expect( container.hasAttribute( 'role' ) ).toBe( false );
			expect( container.hasAttribute( 'aria-label' ) ).toBe( false );
		} );

		it( 'sets no role or aria-label when all labels are empty', () => {
			const { textarea, container } = setup( { labelFor: [ '  ' ] } );

			linkLabels( textarea, container );

			expect( container.hasAttribute( 'role' ) ).toBe( false );
			expect( container.hasAttribute( 'aria-label' ) ).toBe( false );
		} );

		it( 'cleanup removes the listener, role and aria-label', () => {
			const { textarea, labels, container } = setup( {
				labelFor: [ 'Content' ],
			} );
			container.innerHTML =
				'<div contenteditable="true" tabindex="0" id="a"></div>';
			const cleanup = linkLabels( textarea, container );

			cleanup();
			const event = click( labels[ 0 ] );

			expect( event.defaultPrevented ).toBe( false );
			expect( document.activeElement ).toBe( document.body );
			expect( container.hasAttribute( 'role' ) ).toBe( false );
			expect( container.hasAttribute( 'aria-label' ) ).toBe( false );
		} );
	} );

	it( 'logged only what the cases above expect', () => {
		// Guards against a silent console.warn from parsing valid markup.
		readBlocks( createTextarea( `${ HEADING }\n\n${ PARAGRAPH }` ) );

		expect( warnSpy ).not.toHaveBeenCalled();
		expect( errorSpy ).not.toHaveBeenCalled();
	} );
} );
