import './style.scss';

/**
 * Turns a textarea into a block editor. The only public entry point (window.Blockberg.init).
 * The editor shell (Editor.jsx, bridge.js) is not built yet: for now this only checks its input.
 *
 * @param {HTMLTextAreaElement} textarea The form field holding the serialized block HTML.
 * @param {Object}              options  Environment settings from the host app (upload URL, CSRF token, locale, blocks).
 */
export function init( textarea, options = {} ) {
	if ( ! ( textarea instanceof window.HTMLTextAreaElement ) ) {
		throw new TypeError(
			'Blockberg.init: the first argument must be a <textarea> element.'
		);
	}

	return { textarea, options };
}

window.Blockberg = { init };
