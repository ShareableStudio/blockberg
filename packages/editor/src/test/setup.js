/**
 * This file is part of Blockberg.
 *
 * @copyright 2026 Shareable.Studio
 * @author    Yang <yang@shareable.studio>
 * @link      https://blockberg.dev
 * @license   MIT (see LICENSE)
 */

// jsdom doesn't expose TextEncoder/TextDecoder, which @wordpress/sync (pulled in by block-library) needs at load.
const { TextDecoder, TextEncoder } = require( 'util' );

Object.assign( global, { TextDecoder, TextEncoder } );
