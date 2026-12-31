#!/bin/sh

# This file is part of Blockberg.
#
# @copyright 2026 Shareable.Studio
# @author    Yang <yang@shareable.studio>
# @link      https://blockberg.dev
# @license   MIT (see LICENSE)

# Claude Code fileSuggestion command — the @ file picker's list (settings.json → fileSuggestion).
# Same files as the built-in picker (tracked and untracked, minus .gitignore), ranked by how well the name matches.
# Input: {"query": "..."} on stdin. Output: up to 15 paths, best matches first.

input=$(cat)
if command -v jq >/dev/null 2>&1; then
	query=$(printf '%s' "$input" | jq -r '.query // empty')
else
	query=$(printf '%s' "$input" | sed -n 's/.*"query"[[:space:]]*:[[:space:]]*"\([^"]*\)".*/\1/p' | head -1)
fi

cd "${CLAUDE_PROJECT_DIR:-.}" || exit 0

{
	if git rev-parse --is-inside-work-tree >/dev/null 2>&1; then
		git ls-files --cached --others --exclude-standard 2>/dev/null
	else
		find . -type f -not -path './.git/*' -not -path './vendor/*' -not -path '*/node_modules/*' 2>/dev/null \
			| sed 's#^\./##'
	fi
} | awk -v q="$query" '
	BEGIN { lq = tolower(q) }
	!seen[$0]++ {
		path = $0; lp = tolower(path)
		n = split(lp, parts, "/"); base = parts[n]
		if (lq == "")                         score = 3
		else if (index(base, lq) == 1)        score = 0   # file name starts with the query
		else if (index(base, lq) > 0)         score = 1   # file name contains it
		else if (index(lp, lq) > 0)           score = 2   # path contains it
		else {                                            # letters in order (fuzzy)
			pos = 1; ok = 1
			for (i = 1; i <= length(lq); i++) {
				c = substr(lq, i, 1); rest = substr(lp, pos); j = index(rest, c)
				if (j == 0) { ok = 0; break }
				pos += j
			}
			if (!ok) next
			score = 3
		}
		print score "\t" (lq == "" ? 0 : length(path)) "\t" NR "\t" path
	}' \
	| sort -t "	" -k1,1n -k2,2n -k3,3n \
	| head -15 \
	| cut -f4

exit 0
