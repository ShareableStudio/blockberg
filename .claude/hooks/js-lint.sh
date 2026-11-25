#!/bin/sh

# This file is part of Blockberg.
#
# @copyright 2026 Shareable.Studio
# @author    Yang <yang@shareable.studio>
# @license   MIT (see LICENSE)

# Claude Code PostToolUse hook — lint JS files right after they are written.
# Exit 2 hands the errors back to Claude so it fixes the file; anything else stays silent.
# Skipped quietly until ESLint is installed (make npm install).

input=$(cat)

if command -v jq >/dev/null 2>&1; then
	file=$(printf '%s' "$input" | jq -r '.tool_input.file_path // empty')
else
	file=$(printf '%s' "$input" | sed -n 's/.*"file_path"[[:space:]]*:[[:space:]]*"\([^"]*\)".*/\1/p' | head -1)
fi

case "$file" in
	*.js|*.jsx|*.mjs) ;;
	*) exit 0 ;;
esac

case "$file" in
	*/node_modules/*|*/dist/*|*/vendor/*) exit 0 ;;
esac

[ -f "$file" ] || exit 0
cd "${CLAUDE_PROJECT_DIR:-.}" || exit 0

[ -x node_modules/.bin/eslint ] || exit 0

output=$(node_modules/.bin/eslint --no-warn-ignored "$file" 2>&1)
if [ $? -ne 0 ]; then
	printf 'eslint failed for %s\n%s\n' "$file" "$output" >&2
	exit 2
fi

exit 0
