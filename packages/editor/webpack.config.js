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
// - .mjs files may import without a file extension: some @wordpress/* build-module files do
//   (e.g. 'fast-deep-equal/es6'), which webpack rejects for strict ESM by default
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
	module: {
		...defaultConfig.module,
		rules: [
			...defaultConfig.module.rules,
			{ test: /.mjs$/, resolve: { fullySpecified: false } },
		],
	},
	plugins: defaultConfig.plugins.filter(
		( plugin ) =>
			plugin.constructor.name !== 'DependencyExtractionWebpackPlugin'
	),
};
