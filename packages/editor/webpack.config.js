/**
 * This file is part of Blockberg.
 *
 * @copyright 2026 Shareable.Studio
 * @author    Yang <yang@shareable.studio>
 * @license   MIT (see LICENSE)
 */

// The @wordpress/scripts webpack preset, changed for use outside WordPress:
// - @wordpress/* packages are bundled, not mapped to the `wp.*` globals WordPress provides
//   (DependencyExtractionWebpackPlugin removed), so host apps need nothing but dist/
// - one entry, written as dist/blockberg.js and dist/blockberg.css (no separate style-*.css chunk, and lazy
//   import() chunks merged in, so dist/ holds no numbered chunk files)
// - package .mjs files may import without a file extension (@wordpress/sync, pulled in by core-data, imports
//   'fast-deep-equal/es6'), which webpack refuses in strict ESM unless fullySpecified is off
// - the in-browser image and video processing workers (wasm-vips, ~15 MB of lazy chunks) are replaced by empty
//   modules: block-editor loads them only when WordPress's server sets window.__clientSideMediaProcessing,
//   which a host app never does, so they could never run and would only ship as dead weight
const path = require( 'path' );
const defaultConfig = require( '@wordpress/scripts/config/webpack.config' );

module.exports = {
	...defaultConfig,
	entry: {
		blockberg: path.resolve( __dirname, 'src/index.js' ),
	},
	output: {
		...defaultConfig.output,
		path: path.resolve( __dirname, 'dist' ),
		filename: '[name].js',
		asyncChunks: false,
	},
	resolve: {
		...defaultConfig.resolve,
		alias: {
			...defaultConfig.resolve.alias,
			'@wordpress/vips/worker': false,
			'@wordpress/video-conversion/worker': false,
		},
	},
	module: {
		...defaultConfig.module,
		rules: [
			...defaultConfig.module.rules,
			{
				test: /\.mjs$/,
				include: /node_modules/,
				resolve: { fullySpecified: false },
			},
		],
	},
	optimization: {
		...defaultConfig.optimization,
		splitChunks: false,
	},
	plugins: defaultConfig.plugins.filter(
		( plugin ) =>
			plugin.constructor.name !== 'DependencyExtractionWebpackPlugin'
	),
};
