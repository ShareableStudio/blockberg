/**
 * This file is part of Blockberg.
 *
 * @copyright 2026 Shareable.Studio
 * @author    Yang <yang@shareable.studio>
 * @link      https://blockberg.dev
 * @license   MIT (see LICENSE)
 */

import { cpSync, existsSync, mkdirSync, readFileSync, rmSync, writeFileSync } from 'node:fs';
import { join, posix } from 'node:path';

// Makes the npm package @blockberg/editor in runtime/npm, from the files that were released for Composer:
//   node tools/release/npm.mjs v1.2.3 <monorepo at that tag> <blockberg-laravel at that tag>
// The release workflow publishes it. See .claude/reference/tooling.md, "Releasing".

const [tag = '', source = '', released = ''] = process.argv.slice(2);
if (!/^v\d+\.\d+\.\d+(-(alpha|beta|rc)\.\d+)?$/.test(tag)) {
	throw new Error(`"${tag}" is not a version like v1.2.3 or v1.2.3-alpha.1`);
}
const url = 'https://github.com/ShareableStudio/blockberg';
const folder = 'packages/editor';
const output = 'runtime/npm';
const dist = join(released, 'dist');
if (!existsSync(join(dist, 'blockberg.min.js'))) {
	throw new Error(`${dist} has no built editor.`);
}

rmSync(output, { recursive: true, force: true });
mkdirSync(output, { recursive: true });
cpSync(dist, join(output, 'dist'), { recursive: true });

// Everything is in the built files: nobody who installs the package needs our dependencies or scripts.
const { dependencies, devDependencies, scripts, ...manifest } = JSON.parse(
	readFileSync(join(source, folder, 'package.json'), 'utf8'),
);
Object.assign(manifest, {
	version: tag.slice(1),
	// npm compares this with the repository that publishes.
	repository: { type: 'git', url: `git+${url}.git`, directory: folder },
	bugs: `${url}/issues`,
	publishConfig: { access: 'public' },
});
writeFileSync(join(output, 'package.json'), JSON.stringify(manifest, null, 2) + '\n');

// The demo is not in the package, and links that leave it lead to the monorepo at this version.
const readme = readFileSync(join(source, folder, 'README.md'), 'utf8')
	.replace(/\n## Demo\n[\s\S]*?(?=\n## |$)/, '\n## Demo\n\n[Try it in your browser](https://blockberg.dev/demo/).\n')
	.replaceAll(`${url}/blob/main/`, `${url}/blob/${tag}/`)
	.replace(/\]\((\.\.\/[^)]+)\)/g, (_, link) => `](${url}/blob/${tag}/${posix.join(folder, link)})`);
writeFileSync(
	join(output, 'README.md'),
	`${readme.trimEnd()}\n\nThe licences of everything in them are in \`dist/THIRD-PARTY.txt\`.\n`,
);
