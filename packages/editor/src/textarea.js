/**
 * This file is part of Blockberg.
 *
 * @copyright 2026 Shareable.Studio
 * @author    Yang <yang@shareable.studio>
 * @link      https://blockberg.dev
 * @license   MIT (see LICENSE)
 */

/**
 * Hides the textarea while the editor is mounted. It stays in the form, so its value is still submitted.
 *
 * @param {HTMLTextAreaElement} textarea The form field.
 * @return {function(): void} Restores the textarea as it was.
 */
export function hideTextarea( textarea ) {
	const wasHidden = textarea.hidden;
	textarea.hidden = true;

	return () => {
		textarea.hidden = wasHidden;
	};
}
