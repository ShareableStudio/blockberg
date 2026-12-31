/**
 * This file is part of Blockberg.
 *
 * @copyright 2026 Shareable.Studio
 * @author    Yang <yang@shareable.studio>
 * @link      https://blockberg.dev
 * @license   MIT (see LICENSE)
 */

/**
 * Loads the editor's UI translations from the `locale` and `translations` options.
 *
 * `translations` is Jed 1.x locale data, the format `wp i18n make-json` writes for WordPress scripts:
 * `{ "": { "domain": "default", "lang": "de_DE", "plural_forms": "nplurals=2; plural=(n != 1);" },
 *    "Undo": [ "Rückgängig" ] }`. The `@wordpress/*` packages translate through the shared default instance,
 * so there is one UI language per page: the first editor's data is loaded before the blocks are registered
 * (block titles are translated at registration), and a later editor's data is merged into it.
 */
import { isRTL, setLocaleData } from '@wordpress/i18n';

/**
 * @param {Object}      options              Resolved init() options.
 * @param {string}      options.locale       Locale code, e.g. `de_DE`.
 * @param {Object|null} options.translations Jed locale data, or null for the built-in English.
 * @return {{ lang: string, dir: string }} Attributes for the editor wrapper.
 */
export function loadTranslations( { locale, translations } ) {
	if ( translations ) {
		setLocaleData( translations );
	}

	return {
		lang: locale.replace( '_', '-' ),
		dir: isRTL() ? 'rtl' : 'ltr',
	};
}
