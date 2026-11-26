// jsdom doesn't expose TextEncoder/TextDecoder, which @wordpress/sync (pulled in by block-library) needs at load.
const { TextDecoder, TextEncoder } = require( 'util' );

Object.assign( global, { TextDecoder, TextEncoder } );
