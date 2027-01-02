/**
 * This file is part of Blockberg.
 *
 * @copyright 2026 Shareable.Studio
 * @author    Yang <yang@shareable.studio>
 * @link      https://blockberg.dev
 * @license   MIT (see LICENSE)
 */

// The @wordpress/scripts webpack preset, changed for use outside WordPress:
// - @wordpress/* packages are bundled, not mapped to the `wp.*` globals WordPress provides
//   (DependencyExtractionWebpackPlugin removed), so host apps need nothing but dist/
// - one entry, written as dist/blockberg.min.js and dist/blockberg.css (no separate style-*.css chunk). The script is
//   small and loads the editor from blockberg-*.min.js next to it: react, ui (WordPress's component libraries), vendor
//   (the other packages) and mount (our code). Their URLs carry a content hash, so an upgrade isn't served stale
// - .mjs files may import without a file extension: some @wordpress/* build-module files do
//   (e.g. 'fast-deep-equal/es6'), which webpack rejects for strict ESM by default
// - client-side media processing (wasm-vips, GIF to video) is left out: @wordpress/upload-media only loads
//   its workers when window.__clientSideMediaProcessing is set, which Blockberg never does; bundled, they
//   added 15 MB of lazy chunks to dist/
// - a second build of the same entry writes everything into one file, blockberg.full.min.js
// - every CSS rule is put under .blockberg (postcss/scope.js), added to the preset's own PostCSS plugins
//   (before cssnano) so the WordPress stylesheets can't reach the host page
// - a last build writes frontend.css (+ -rtl) for rendered content, scoped under .blockberg-content
//   (docs/frontend-css.md); it runs after the editor build, which cleans dist/, and drops its empty JS
const path = require( 'path' );
const defaultConfig = require( '@wordpress/scripts/config/webpack.config' );
const scope = require( './postcss/scope' );

const formatLibrary = path.dirname(
	require.resolve( '@wordpress/format-library/package.json' )
);

/**
 * Adds the scope plugin to every postcss-loader in the preset's rules, before cssnano when present.
 *
 * @param {Array<Object>} rules       webpack module rules.
 * @param {Object}        scopePlugin The configured scope plugin.
 * @return {Array<Object>} Copies of the rules with the plugin added.
 */
function withScope( rules, scopePlugin ) {
	return rules.map( ( rule ) => {
		if ( ! Array.isArray( rule.use ) ) {
			return rule;
		}
		return {
			...rule,
			use: rule.use.map( ( entry ) => {
				const plugins = entry?.options?.postcssOptions?.plugins;
				if (
					! String( entry?.loader ).includes( 'postcss-loader' ) ||
					! Array.isArray( plugins )
				) {
					return entry;
				}
				const nano = plugins.findIndex(
					( plugin ) => plugin?.postcssPlugin === 'cssnano'
				);
				const at = nano === -1 ? plugins.length : nano;
				return {
					...entry,
					options: {
						...entry.options,
						postcssOptions: {
							...entry.options.postcssOptions,
							plugins: [
								...plugins.slice( 0, at ),
								scopePlugin,
								...plugins.slice( at ),
							],
						},
					},
				};
			} ),
		};
	} );
}

/**
 * @param {Object} scopePlugin The configured scope plugin for this build.
 * @return {Object} The preset's module settings with our rules.
 */
const moduleWith = ( scopePlugin ) => ( {
	...defaultConfig.module,
	rules: [
		...withScope( defaultConfig.module.rules, scopePlugin ),
		{ test: /\.mjs$/, resolve: { fullySpecified: false } },
		// Dialogs are rendered into <body>, where our styles don't reach: see src/dialog-host.jsx.
		{
			test: /@wordpress[\\/]components[\\/]build-module[\\/]modal[\\/]index\.mjs$/,
			resolve: {
				alias: {
					'@wordpress/element$': path.resolve(
						__dirname,
						'src/dialog-host.jsx'
					),
				},
			},
		},
	],
} );

const plugins = defaultConfig.plugins.filter(
	( plugin ) =>
		plugin.constructor.name !== 'DependencyExtractionWebpackPlugin'
);

// Says in each built file whose it is and under which licence. Added after minifying, which drops comments.
class Banner {
	apply( compiler ) {
		const { Compilation, sources } = compiler.webpack;
		const line =
			'/*! Blockberg | (c) 2026 Shareable.Studio | Yang <yang@shareable.studio> | https://blockberg.dev | GPL-2.0-or-later: contains @wordpress/* packages */\n';
		compiler.hooks.thisCompilation.tap( 'Banner', ( compilation ) => {
			compilation.hooks.processAssets.tap(
				{
					name: 'Banner',
					stage: Compilation.PROCESS_ASSETS_STAGE_REPORT,
				},
				( assets ) => {
					for ( const name of Object.keys( assets ) ) {
						// The names of the parts end with ?v=hash.
						if ( ! /\.(js|css)(\?|$)/.test( name ) ) {
							continue;
						}
						compilation.updateAsset( name, ( source ) => {
							const code = String( source.source() );
							// A stylesheet's @charset counts only as its first characters.
							const [ charset ] = /^(@charset "[^"]*";)?/.exec(
								code
							);
							return new sources.RawSource(
								charset + line + code.slice( charset.length )
							);
						} );
					}
				}
			);
		} );
	}
}

const editor = {
	...defaultConfig,
	name: 'editor',
	entry: {
		blockberg: path.resolve( __dirname, 'src/index.js' ),
	},
	output: {
		...defaultConfig.output,
		path: path.resolve( __dirname, 'dist' ),
		filename: '[name].min.js',
		chunkFilename: 'blockberg-[name].min.js?v=[contenthash:8]',
	},
	optimization: {
		...defaultConfig.optimization,
		splitChunks: {
			chunks: 'async',
			minSize: 0,
			cacheGroups: {
				default: false,
				defaultVendors: false,
				react: {
					name: 'react',
					test: /node_modules[\\/](react|react-dom|scheduler)[\\/]/,
					priority: 30,
				},
				ui: {
					name: 'ui',
					test: /node_modules[\\/](@wordpress[\\/](components|ui|dataviews|icons|theme)|@base-ui|@ariakit|@react-spring|framer-motion|date-fns|react-day-picker|colorjs\.io)[\\/]/,
					priority: 20,
				},
				vendor: {
					name: 'vendor',
					test: /node_modules[\\/]/,
					priority: 10,
				},
			},
		},
	},
	resolve: {
		...defaultConfig.resolve,
		alias: {
			...defaultConfig.resolve?.alias,
			'@wordpress/vips/worker': false,
			'@wordpress/video-conversion/worker': false,
			'@wordpress/latex-to-mathml': false,
			// formats.js loads it with require(), which would pick the package's CommonJS build and, through it, second
			// copies of block-editor and rich-text.
			'@wordpress/format-library$': path.join(
				formatLibrary,
				'build-module/index.mjs'
			),
			// Its stylesheet isn't in the package's exports.
			'@wordpress/format-library/build-style': path.join(
				formatLibrary,
				'build-style'
			),
		},
	},
	module: moduleWith( scope( { wrapperFor: () => '.blockberg' } ) ),
	plugins: [ ...plugins, new Banner() ],
};

// The same editor in one file, for pages that want a single script and for apps that bundle it. It uses the
// stylesheet of the build above.
const full = {
	...editor,
	name: 'full',
	dependencies: [ 'editor' ],
	entry: {
		'blockberg.full': path.resolve( __dirname, 'src/index.js' ),
	},
	output: {
		...editor.output,
		asyncChunks: false,
		publicPath: '',
		clean: false,
	},
	optimization: {
		...defaultConfig.optimization,
		splitChunks: false,
	},
	resolve: {
		...editor.resolve,
		alias: {
			...editor.resolve.alias,
			[ path.resolve( __dirname, 'src/styles.js' ) ]: false,
		},
	},
};

// Removes the JS a CSS-only entry produces.
class DropEntryScript {
	constructor( name ) {
		this.name = name;
	}

	apply( compiler ) {
		compiler.hooks.thisCompilation.tap(
			'DropEntryScript',
			( compilation ) => {
				compilation.hooks.processAssets.tap(
					{
						name: 'DropEntryScript',
						stage: compilation.constructor
							.PROCESS_ASSETS_STAGE_SUMMARIZE,
					},
					() => {
						compilation.deleteAsset( `${ this.name }.js` );
					}
				);
			}
		);
	}
}

const frontend = {
	...defaultConfig,
	name: 'frontend',
	dependencies: [ 'editor' ],
	entry: {
		frontend: path.resolve( __dirname, 'src/frontend.js' ),
	},
	output: {
		...defaultConfig.output,
		path: path.resolve( __dirname, 'dist' ),
		filename: '[name].js',
		clean: false,
	},
	optimization: {
		...defaultConfig.optimization,
		splitChunks: false,
	},
	module: moduleWith(
		scope( {
			wrapperFor: () => '.blockberg-content',
			// The image lightbox needs WordPress's interactivity script, which Blockberg doesn't ship.
			drop: /lightbox/,
		} )
	),
	plugins: [ ...plugins, new DropEntryScript( 'frontend' ), new Banner() ],
};

module.exports = [ editor, full, frontend ];
