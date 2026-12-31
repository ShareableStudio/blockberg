/**
 * This file is part of Blockberg.
 *
 * @copyright 2026 Shareable.Studio
 * @author    Yang <yang@shareable.studio>
 * @link      https://blockberg.dev
 * @license   MIT (see LICENSE)
 */

// Jest for the editor's unit tests (plan decision D7), run by `wp-scripts test-unit-jest`, which since
// @wordpress/scripts 37 supplies no configuration of its own.
// - jsdom, since the bridge works on a real <textarea>
// - Babel with the WordPress preset; @wordpress/* ship ES modules (.mjs), so node_modules are transformed too
// - stylesheets are stubbed: index.js imports CSS that Jest can't load
module.exports = {
	rootDir: __dirname,
	testEnvironment: 'jsdom',
	testMatch: [ '<rootDir>/src/**/test/*.test.js' ],
	transform: {
		'\\.[cm]?jsx?$': [
			'babel-jest',
			{ presets: [ '@wordpress/babel-preset-default' ] },
		],
	},
	setupFiles: [ '<rootDir>/src/test/setup.js' ],
	transformIgnorePatterns: [],
	moduleFileExtensions: [ 'js', 'mjs', 'cjs', 'jsx', 'json' ],
	moduleNameMapper: {
		'\\.(css|scss)$': '<rootDir>/src/test/style-stub.js',
	},
};
