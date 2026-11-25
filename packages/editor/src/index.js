/**
 * This file is part of Blockberg.
 *
 * @copyright 2026 Shareable.Studio
 * @author    Yang <yang@shareable.studio>
 * @license   MIT (see LICENSE)
 */

import { normalizeOptions } from './options';
import './style.scss';

/**
 * Turns a textarea into a block editor. The only public entry point (window.Blockberg.init).
 * The editor shell (Editor.jsx, bridge.js) is not built yet: for now this only checks its input.
 *
 * @param {HTMLTextAreaElement}                  textarea The form field holding the serialized block HTML.
 * @param {import('./options').BlockbergOptions} options  Environment settings from the host app (docs/editor-options.md).
 * @throws {TypeError} When an argument is invalid; the textarea is then left as a plain field.
 */
export function init( textarea, options = {} ) {
	if ( ! ( textarea instanceof window.HTMLTextAreaElement ) ) {
		throw new TypeError(
			'Blockberg.init: the first argument must be a <textarea> element.'
		);
	}

	return { textarea, options: normalizeOptions( options ) };
}

window.Blockberg = { init };
