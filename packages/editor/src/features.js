/**
 * This file is part of Blockberg.
 *
 * @copyright 2026 Shareable.Studio
 * @author    Yang <yang@shareable.studio>
 * @link      https://blockberg.dev
 * @license   MIT (see LICENSE)
 */

/**
 * What the block settings sidebar offers, in the shape WordPress reads from a theme's theme.json. Only features whose
 * result shows up in rendered content too: presets here must exist in _content-defaults.scss, and custom values are
 * saved as inline styles. Link, heading and button colours are left out: WordPress turns those into CSS on render,
 * which core doesn't do.
 */
import { SETTINGS_DEFAULTS } from '@wordpress/block-editor';

export const BLOCK_FEATURES = Object.freeze( {
	color: {
		palette: { default: SETTINGS_DEFAULTS.colors },
		defaultPalette: true,
		custom: true,
		text: true,
		background: true,
	},
	typography: {
		fontSizes: { default: SETTINGS_DEFAULTS.fontSizes },
		defaultFontSizes: true,
		customFontSize: true,
		lineHeight: true,
	},
	spacing: {
		padding: true,
		margin: true,
		blockGap: true,
		customSpacingSize: true,
		units: [ 'px', 'em', 'rem', '%', 'vh', 'vw' ],
	},
} );
