/**
 * This file is part of Blockberg.
 *
 * @copyright 2026 Shareable.Studio
 * @author    Yang <yang@shareable.studio>
 * @link      https://blockberg.dev
 * @license   MIT (see LICENSE)
 */

import { cpSync, existsSync, mkdirSync, readFileSync, readdirSync, rmSync, statSync, writeFileSync } from 'node:fs';
import { execFileSync } from 'node:child_process';
import { dirname, join } from 'node:path';

// Makes the contents of the read-only repositories, one folder each, in runtime/release:
//   node tools/release/build.mjs v0.1.0-alpha.1
// push.sh sends them. Build the screens or the editor first. See .claude/reference/tooling.md, "Releasing".

const MONOREPO = 'blockberg';
const editor = (to) => ({ from: 'packages/editor/dist', has: 'blockberg.min.js', to, notices: writeNotices });
const PACKAGES = [
	{ folder: 'packages/core', repository: 'blockberg-core' },
	{ folder: 'packages/laravel', repository: 'blockberg-laravel', built: editor('dist') },
	{ folder: 'packages/symfony', repository: 'blockberg-symfony', built: editor('public') },
	{ folder: 'packages/yii3', repository: 'blockberg-yii3', built: editor('dist') },
];

const tag = process.argv[2] ?? '';
if (!/^v\d+\.\d+\.\d+(-(alpha|beta|rc)\.\d+)?$/.test(tag)) {
	throw new Error(`"${tag}" is not a version like v1.2.3 or v1.2.3-alpha.1`);
}
const version = tag.slice(1);
const output = 'runtime/release';
const url = `https://github.com/ShareableStudio/${MONOREPO}`;

rmSync(output, { recursive: true, force: true });

for (const { folder, repository, built } of PACKAGES) {
	const target = join(output, repository);

	// Only what is in Git: no local files, and nothing a user of the package doesn't need.
	const files = execFileSync('git', ['ls-files', '-z', folder], { encoding: 'utf8' }).split('\0').filter(Boolean);
	for (const file of files) {
		const name = file.slice(folder.length + 1);
		if (/^(tests\/|phpunit)|(^|\/)\.git/.test(name)) {
			continue;
		}
		mkdirSync(dirname(join(target, name)), { recursive: true });
		cpSync(file, join(target, name));
	}
	cpSync('LICENSE', join(target, 'LICENSE'));

	if (built) {
		if (!existsSync(join(built.from, built.has))) {
			throw new Error(`${built.from} is not built.`);
		}
		cpSync(built.from, join(target, built.to), { recursive: true });
		built.notices?.(join(target, built.to));
	}

	const composer = JSON.parse(readFileSync(join(target, 'composer.json'), 'utf8'));
	for (const name of Object.keys(composer.require)) {
		if (composer.require[name] === '@dev') {
			composer.require[name] = `^${version}`;
		}
	}
	delete composer['require-dev'];
	delete composer['autoload-dev'];
	composer.support = { issues: `${url}/issues`, source: `${url}/tree/${tag}/${folder}`, docs: `${url}/tree/${tag}/docs` };
	writeFileSync(join(target, 'composer.json'), JSON.stringify(composer, null, 4) + '\n');

	// Links that leave the package lead to the monorepo.
	for (const name of readdirSync(target).filter((file) => file.endsWith('.md'))) {
		const text = readFileSync(join(target, name), 'utf8')
			.replace(/\]\((\.\.\/[^)]+)\)/g, (_, link) => `](${url}/blob/${tag}/${join(folder, link)})`);
		writeFileSync(join(target, name), text);
	}

	console.log(`${repository}: ${execFileSync('find', [target, '-type', 'f'], { encoding: 'utf8' }).trim().split('\n').length} files`);
}

/**
 * The licences of the npm packages in the built editor, beside it. Lists every package the editor depends on, also
 * those of which nothing ends up in the bundle.
 */
function writeNotices(folder) {
	const byText = new Map();
	for (const [path, info] of Object.entries(JSON.parse(readFileSync('package-lock.json', 'utf8')).packages)) {
		if (!path.includes('node_modules/') || info.dev || info.link || info.optional || !existsSync(path)) {
			continue;
		}
		const file = readdirSync(path).find((name) => /^(licen[cs]e|copying)/i.test(name) && statSync(join(path, name)).isFile());
		const text = file ? readFileSync(join(path, file), 'utf8').replaceAll('\r\n', '\n').trim() : '(no licence file in the package)';
		const name = `${path.split('node_modules/').pop()} ${info.version}: ${info.license ?? 'see the package'}`;
		byText.set(text, [...(byText.get(text) ?? []), name]);
	}

	const line = '\n\n' + '-'.repeat(80) + '\n\n';
	writeFileSync(join(folder, 'THIRD-PARTY.txt'), [
		'The JavaScript and CSS files in this folder are built from Blockberg\'s editor source and from the packages\n'
			+ 'below. Because of the @wordpress/* packages they are distributed under GPL-2.0-or-later. The source of the\n'
			+ `editor: ${url}/tree/${tag}/packages/editor`,
		...[...byText].map(([text, names]) => names.sort().join('\n') + '\n\n' + text),
	].join(line) + '\n');
}
