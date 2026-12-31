/**
 * This file is part of Blockberg.
 *
 * @copyright 2026 Shareable.Studio
 * @author    Yang <yang@shareable.studio>
 * @link      https://blockberg.dev
 * @license   MIT (see LICENSE)
 */

/**
 * PostCSS plugin: puts every rule of the bundled WordPress stylesheets under one wrapper class, so they can't
 * reach the host page (`.blockberg` for the editor, `.blockberg-content` for frontend.css).
 *
 * - `.a .b` becomes `.wrapper .a .b`: every rule gains exactly one class of specificity, so their order
 *   among themselves is unchanged. Inside `:where()` nothing changes, the prefix stays outside it
 * - `:root`, `html` and `body` stand for the page root in WordPress CSS: they become the wrapper itself
 *   (`:root .a` → `.wrapper .a`, `body.rtl .a` → `.wrapper.rtl .a`)
 * - Selectors already starting with the wrapper (our own style.scss) and keyframe steps are left alone
 * - Optionally drops rules and custom properties of features Blockberg doesn't ship (the image lightbox)
 *
 * Our own code (MIT), not derived from WordPress.
 */

const ROOT_SELECTOR = /^(?::root|html|body)(?![\w-])/;

/**
 * @param {string} selector One selector of a selector list.
 * @param {string} wrapper  The wrapper class selector, e.g. `.blockberg`.
 * @return {string} The scoped selector.
 */
function scopeSelector( selector, wrapper ) {
	const trimmed = selector.trim();
	if ( trimmed === '' ) {
		return trimmed;
	}
	const ownPrefix = new RegExp(
		`^${ wrapper.replace( /[.*+?^${}()|[\]\\]/g, '\\$&' ) }(?![\\w-])`
	);
	if ( ownPrefix.test( trimmed ) ) {
		return trimmed;
	}
	if ( ROOT_SELECTOR.test( trimmed ) ) {
		return trimmed.replace( ROOT_SELECTOR, wrapper );
	}
	return `${ wrapper } ${ trimmed }`;
}

/**
 * @param {Object}                   options
 * @param {function(string): string} options.wrapperFor Wrapper class for a source file path; return '' to
 *                                                      leave that file unchanged.
 * @param {RegExp|null}              options.drop       Selectors, keyframes and custom properties matching
 *                                                      this are removed; a rule left without selectors goes.
 * @return {Object} The PostCSS plugin.
 */
function scope( { wrapperFor, drop = null } ) {
	return {
		postcssPlugin: 'blockberg-scope',
		Once( root, { result } ) {
			const wrapper = wrapperFor( result.opts.from || '' );
			if ( ! wrapper ) {
				return;
			}
			root.walkRules( ( rule ) => {
				const parent = rule.parent;
				if (
					parent &&
					parent.type === 'atrule' &&
					/keyframes$/i.test( parent.name )
				) {
					return;
				}
				const kept = drop
					? rule.selectors.filter(
							( selector ) => ! drop.test( selector )
						)
					: rule.selectors;
				if ( kept.length === 0 ) {
					rule.remove();
					return;
				}
				rule.selectors = kept.map( ( selector ) =>
					scopeSelector( selector, wrapper )
				);
			} );
			if ( drop ) {
				root.walkAtRules( /keyframes$/i, ( atRule ) => {
					if ( drop.test( atRule.params ) ) {
						atRule.remove();
					}
				} );
				root.walkDecls( /^--/, ( decl ) => {
					if ( drop.test( decl.prop ) ) {
						decl.remove();
					}
				} );
			}
		},
	};
}
scope.postcss = true;

module.exports = scope;
module.exports.scopeSelector = scopeSelector;
