/**
 * This file is part of Blockberg.
 *
 * @copyright 2026 Shareable.Studio
 * @author    Yang <yang@shareable.studio>
 * @link      https://blockberg.dev
 * @license   MIT (see LICENSE)
 */

/**
 * Stops WordPress REST API calls. Some blocks (image, gallery, cover, media and text) read attachments and post types through `core-data`, which
 * requests `/wp/v2/…` with `api-fetch`. The host app has no such endpoint, and the image block clears its saved
 * `id` when a lookup answers 404 (D2). This answers every `api-fetch` request locally instead: no network, and an
 * error whose status is not 404, so blocks keep their attributes. Blockberg's own requests go through api.js.
 */
import apiFetch from '@wordpress/api-fetch';

const NOT_AVAILABLE = 501;

let installed = false;

export function installRestGuard() {
	if ( installed ) {
		return;
	}

	apiFetch.setFetchHandler( ( { path, url } ) =>
		Promise.reject( {
			code: 'blockberg_no_rest_api',
			message: `Blockberg has no WordPress REST API (${ path ?? url }).`,
			data: { status: NOT_AVAILABLE },
		} )
	);
	installed = true;
}
