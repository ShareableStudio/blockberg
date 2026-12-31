/**
 * This file is part of Blockberg.
 *
 * @copyright 2026 Shareable.Studio
 * @author    Yang <yang@shareable.studio>
 * @link      https://blockberg.dev
 * @license   MIT (see LICENSE)
 */

/* eslint-disable import/no-extraneous-dependencies -- @wordpress/scripts is a devDependency of packages/editor, hoisted here */
// ESLint for packages/editor: the @wordpress/scripts flat config, as `wp-scripts lint-js` uses it.
// At the root so `.claude/hooks/js-lint.sh` (node_modules/.bin/eslint <file>) finds it.
module.exports = [
	...require( '@wordpress/scripts/config/eslint.config.cjs' ),
	{
		// @link is in the header of every file.
		rules: {
			'jsdoc/check-tag-names': [ 'error', { definedTags: [ 'link' ] } ],
		},
	},
];
