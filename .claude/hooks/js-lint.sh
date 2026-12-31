#!/bin/sh

# This file is part of Blockberg.
#
# @copyright 2026 Shareable.Studio
# @author    Yang <yang@shareable.studio>
# @link      https://blockberg.dev
# @license   MIT (see LICENSE)

# Claude Code PostToolUse hook — lint JS files right after they are written.
# Exit 2 hands the errors back to Claude so it fixes the file; anything else stays silent.
# Skipped quietly until ESLint is installed (make npm install).
#
# node_modules is normally installed by the Linux `node` container (make npm install). Running that copy with
# the host's Node fails on Windows (the .bin entries are Linux symlinks, native bindings are for Linux) and can
# even make npm-postinstall helpers download host binaries into node_modules. So ESLint runs on the host only
# when node_modules was installed for the host's platform, and in the `node` container otherwise.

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
	*/node_modules/*|*/dist/*|*/vendor/*|*\\node_modules\\*|*\\dist\\*|*\\vendor\\*) exit 0 ;;
esac

[ -f "$file" ] || exit 0
project=${CLAUDE_PROJECT_DIR:-.}
cd "$project" || exit 0

[ -f node_modules/eslint/bin/eslint.js ] || exit 0

# The platform node_modules was installed for, from the native binding npm picked (Linux container: linux-*).
host_platform=$(node -p 'process.platform' 2>/dev/null)
if [ -n "$host_platform" ] && ls node_modules/@unrs 2>/dev/null | grep -q "binding-$host_platform"; then
	output=$(node node_modules/eslint/bin/eslint.js --no-warn-ignored "$file" 2>&1)
	status=$?
elif command -v docker >/dev/null 2>&1 && [ -f compose.yaml ]; then
	# The container sees the project at /app: pass the path relative to the project root.
	# Without jq the path keeps its JSON escaping (D:\\dir\\file), so slashes are collapsed after converting.
	slashes() { tr '\\' '/' | sed 's#//*#/#g'; }
	relative=$(printf '%s' "$file" | slashes | sed "s#^$(printf '%s' "$project" | slashes)/##")
	output=$(MSYS_NO_PATHCONV=1 COMPOSE_PROJECT_NAME=blockberg docker compose run --rm -T node \
		node node_modules/eslint/bin/eslint.js --no-warn-ignored "$relative" 2>&1)
	status=$?
	output=$(printf '%s\n' "$output" | grep -v ' Container ')
else
	exit 0
fi

if [ "$status" -ne 0 ]; then
	printf 'eslint failed for %s\n%s\n' "$file" "$output" >&2
	exit 2
fi

exit 0
