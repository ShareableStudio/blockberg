/**
 * This file is part of Blockberg.
 *
 * @copyright 2026 Shareable.Studio
 * @author    Yang <yang@shareable.studio>
 * @link      https://blockberg.dev
 * @license   MIT (see LICENSE)
 */

/**
 * The block editor's `mediaUpload` setting: sends files to the host app's upload endpoint (`uploadUrl`) and
 * hands the result to the image and gallery blocks.
 *
 * Request: `POST uploadUrl`, multipart form data with the file in the `file` field, CSRF header from the
 * options (api.js). Response contract (core's MediaItem):
 * `{ "id": "123", "url": "…", "alt": "", "width": 1200, "height": 800, "mime": "image/jpeg" }`,
 * or HTTP 4xx with `{ "error": "<message>" }`.
 */
import { __, sprintf } from '@wordpress/i18n';

/**
 * @param {number} bytes A size in bytes.
 * @return {string} The size for messages, e.g. "2 MB".
 */
function formatSize( bytes ) {
	if ( bytes >= 1024 * 1024 ) {
		return `${ Math.round( ( bytes / ( 1024 * 1024 ) ) * 10 ) / 10 } MB`;
	}
	return `${ Math.ceil( bytes / 1024 ) } KB`;
}

/**
 * Turns the upload response into the media object the blocks expect.
 *
 * @param {Object} item Response body.
 * @return {Object} `{ id, url, alt, width, height, mime, type }`.
 * @throws {Error} When the response doesn't follow the contract.
 */
export function toBlockMedia( item ) {
	if ( ! item || typeof item.url !== 'string' || item.url === '' ) {
		throw new Error( __( 'The upload endpoint returned no media URL.' ) );
	}
	const mime = typeof item.mime === 'string' ? item.mime : '';
	// Image and gallery blocks store `id` as a number and write it into a `wp-image-<id>` class. The host's
	// id is a string in the contract (a storage path for the Laravel adapter): pass it on only when it is
	// a whole number, otherwise the block keeps just the URL.
	const id =
		typeof item.id === 'number' ||
		( typeof item.id === 'string' && /^\d+$/.test( item.id ) )
			? Number( item.id )
			: undefined;

	return {
		id: Number.isSafeInteger( id ) && id >= 0 ? id : undefined,
		url: item.url,
		alt: typeof item.alt === 'string' ? item.alt : '',
		width: Number.isInteger( item.width ) ? item.width : undefined,
		height: Number.isInteger( item.height ) ? item.height : undefined,
		mime,
		type: mime.split( '/' )[ 0 ] || undefined,
	};
}

/**
 * The file block shows the name of its file. Pictures get none: their blocks would save it.
 *
 * @param {Object} media From toBlockMedia().
 * @param {string} name  Name of the file.
 * @return {Object} The media object, with the name as `title` unless it is a picture.
 */
export function withTitle( media, name ) {
	return media.type === 'image' ? media : { ...media, title: name };
}

/**
 * Checks a file against the options and the types the block accepts, before anything is sent.
 *
 * @param {File}          file         The file to upload.
 * @param {Object}        options      Resolved init() options.
 * @param {string[]|null} allowedTypes Types the block accepts (`image`, `image/png` …), or null.
 * @return {string|null} An error message, or null when the file may be uploaded.
 */
export function checkFile( file, options, allowedTypes = null ) {
	if ( options.maxUploadSize !== null && file.size > options.maxUploadSize ) {
		return sprintf(
			/* translators: 1: file name, 2: largest allowed size, e.g. "2 MB". */
			__(
				'%1$s is larger than the maximum upload size of %2$s. Choose a smaller file.'
			),
			file.name,
			formatSize( options.maxUploadSize )
		);
	}
	if (
		options.allowedMimeTypes !== null &&
		! options.allowedMimeTypes.includes( file.type )
	) {
		return sprintf(
			/* translators: 1: file name, 2: comma-separated MIME types, e.g. "image/png, image/jpeg". */
			__( '%1$s: this file type is not allowed. Allowed types: %2$s.' ),
			file.name,
			options.allowedMimeTypes.join( ', ' )
		);
	}
	if (
		allowedTypes &&
		allowedTypes.length > 0 &&
		! allowedTypes.some(
			( type ) =>
				file.type === type || file.type.startsWith( `${ type }/` )
		)
	) {
		return sprintf(
			/* translators: %s: file name. */
			__(
				'%s: this block does not accept this file type. Choose another file.'
			),
			file.name
		);
	}
	return null;
}

/**
 * @param {Object}                 deps          Dependencies.
 * @param {Object}                 deps.api      api.js wrapper (`request`).
 * @param {Object}                 deps.options  Resolved init() options.
 * @param {function(string): void} deps.onNotice Shows an error in the editor's notice area.
 * @param {function(number): void} [deps.onBusy] Called with +1 when a file starts uploading and -1 when it ends.
 * @return {function(Object): Promise<void>|undefined} The `mediaUpload` setting, or undefined without `uploadUrl`.
 */
export function createMediaUpload( { api, options, onNotice, onBusy = null } ) {
	if ( options.uploadUrl === null ) {
		return undefined;
	}

	return async function mediaUpload( {
		filesList,
		onFileChange,
		onError,
		allowedTypes = null,
	} ) {
		const report = ( message ) => {
			onNotice( message );
			if ( onError ) {
				onError( message );
			}
		};
		const uploaded = [];

		for ( const file of Array.from( filesList ) ) {
			const problem = checkFile( file, options, allowedTypes );
			if ( problem ) {
				report( problem );
				continue;
			}

			const body = new window.FormData();
			body.append( 'file', file, file.name );
			onBusy?.( 1 );
			try {
				const item = await api.request( options.uploadUrl, {
					method: 'POST',
					body,
				} );
				uploaded.push( withTitle( toBlockMedia( item ), file.name ) );
				onFileChange( [ ...uploaded ] );
			} catch ( error ) {
				report(
					sprintf(
						/* translators: 1: file name, 2: error message. */
						__( 'Upload of %1$s failed: %2$s' ),
						file.name,
						error.message
					)
				);
			} finally {
				onBusy?.( -1 );
			}
		}
	};
}
