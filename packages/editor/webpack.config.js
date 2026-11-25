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
// - one entry, written as dist/blockberg.js and dist/blockberg.css (no separate style-*.css chunk)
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
