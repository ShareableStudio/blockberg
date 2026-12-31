#!/bin/sh

# This file is part of Blockberg.
#
# @copyright 2026 Shareable.Studio
# @author    Yang <yang@shareable.studio>
# @link      https://blockberg.dev
# @license   MIT (see LICENSE)

# Format only the files a change touches, so commits never carry style noise.
#   .claude/hooks/format.sh                 format the staged files and re-stage them (the /commit step)
#   .claude/hooks/format.sh <file>...       format just these files, leave the index alone
# PHP goes through php-cs-fixer in Docker (`make cs-fix`); JS/JSX/SCSS through Prettier (local install).
# Each formatter is skipped until its config exists (.php-cs-fixer.php, .prettierrc.json).
# A staged file that also has unstaged edits is skipped: formatting it would stage those edits too.

cd "${CLAUDE_PROJECT_DIR:-$(git rev-parse --show-toplevel)}" || exit 1

staged=0
if [ $# -eq 0 ]; then
	staged=1
	set -- $(git diff --cached --name-only --diff-filter=ACMR)
	partial=$(git diff --name-only)
fi

status=0
php_files=''
js_files=''
for file in "$@"; do
	file=${file#"$PWD"/}
	case "$file" in
		vendor/*|*/vendor/*|*/node_modules/*|node_modules/*|*/dist/*) continue ;;
		*.php|*.js|*.jsx|*.mjs|*.scss) ;;
		*) continue ;;
	esac
	[ -f "$file" ] || continue
	if [ $staged -eq 1 ] && printf '%s\n' "$partial" | grep -qxF "$file"; then
		printf 'skipped %s: it has unstaged edits too; stage or stash them, then rerun\n' "$file" >&2
		status=1
		continue
	fi
	case "$file" in
		*.php) php_files="$php_files $file" ;;
		*) js_files="$js_files $file" ;;
	esac
done

if [ -n "$php_files" ] && [ -f .php-cs-fixer.php ]; then
	make cs-fix $php_files || status=1
fi

if [ -n "$js_files" ] && [ -f .prettierrc.json ]; then
	if [ -x node_modules/.bin/prettier ]; then
		node_modules/.bin/prettier --write --log-level warn $js_files || status=1
	else
		printf 'Prettier is not installed (make npm install) for:%s\n' "$js_files" >&2
		status=1
	fi
fi

if [ $staged -eq 1 ] && [ -n "$php_files$js_files" ]; then
	git add -- $php_files $js_files
fi

exit $status
