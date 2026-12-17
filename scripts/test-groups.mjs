#!/usr/bin/env node
/**
 * Test groups ("celine"): run one group of tests, several, or all — locally and in CI (tests/groups.json).
 *
 *   node scripts/test-groups.mjs --list                  groups with descriptions and file counts
 *   node scripts/test-groups.mjs --check                 fails if a test file is in no group or a pattern matches nothing
 *   node scripts/test-groups.mjs auth,store              run those groups (every kind of test)
 *   node scripts/test-groups.mjs all                     everything
 *   node scripts/test-groups.mjs store --kind=php        one kind only (php, e2e, unit, ci)
 *   node scripts/test-groups.mjs auth --print=php        print the files of a kind, one per line (CI); empty = none
 *
 * npm: `npm run test:groups -- auth,store`. Patterns are repo-relative paths; `*` matches within one folder.
 */
import { readdirSync, readFileSync } from 'node:fs';
import { spawnSync } from 'node:child_process';
import { join, relative } from 'node:path';
import { fileURLToPath } from 'node:url';

const ROOT = join(fileURLToPath(new URL('.', import.meta.url)), '..');
const BACKEND = 'geogalleries.backend/';
const MAX_FILES = 5000; // bounded directory walk

/** Where each kind's test files live, and how a file of that kind is recognised. */
const KINDS = {
    php: { dir: `${BACKEND}tests`, match: /Test\.php$/ },
    e2e: { dir: 'tests/e2e', match: /\.spec\.js$/ },
    unit: { dir: 'tests/unit', match: /\.test\.js$/ },
    ci: { dir: 'tests/ci', match: /\.test\.sh$/ },
};

/** The existing commands of this repo (CLAUDE.md), given the selected files. */
const COMMANDS = {
    php: (files) => ['docker', ['compose', 'exec', '-T', '-u', 'www-data', 'laravel', 'vendor/bin/phpunit', '--colors=never',
        ...files.map((file) => file.slice(BACKEND.length))]],
    e2e: (files) => ['npx', ['playwright', 'test', ...files]],
    unit: (files) => ['node', ['--test', ...files]],
};

export function globToRegExp(pattern) {
    const escaped = pattern.split('*').map((part) => part.replace(/[.+?^${}()|[\]\\]/g, '\\$&')).join('[^/]*');
    return new RegExp(`^${escaped}$`);
}

/** "a,b" → ['a', 'b']; "all" or "" → every group; unknown names throw with the valid ones. */
export function selectGroups(manifest, list) {
    const names = Object.keys(manifest.groups);
    const wanted = String(list ?? '').split(',').map((name) => name.trim()).filter(Boolean);
    if (wanted.length === 0 || wanted.includes('all')) {
        return names;
    }
    for (const name of wanted) {
        if (!names.includes(name)) {
            throw new Error(`Unknown test group "${name}". Valid: all, ${names.join(', ')}`);
        }
    }
    return [...new Set(wanted)];
}

/** Test files of one kind in the selected groups, deduplicated, in the order of `tree`. */
export function filesFor(manifest, groups, kind, tree) {
    const patterns = groups.flatMap((group) => manifest.groups[group][kind] ?? []).map(globToRegExp);
    return tree.filter((file) => patterns.some((pattern) => pattern.test(file)));
}

/** Test files that no group lists, and patterns that match no file. */
export function ungrouped(manifest, tree) {
    const entries = Object.entries(manifest.groups).flatMap(([group, kinds]) => Object.keys(KINDS)
        .flatMap((kind) => (kinds[kind] ?? []).map((pattern) => ({ group, pattern, regexp: globToRegExp(pattern) }))));
    return {
        files: tree.filter((file) => !entries.some(({ regexp }) => regexp.test(file))),
        patterns: entries.filter(({ regexp }) => !tree.some((file) => regexp.test(file))).map(({ group, pattern }) => `${group}: ${pattern}`),
    };
}

/** Every test file of a kind (or all kinds), repo-relative. */
function testFiles(kinds = Object.keys(KINDS)) {
    const found = [];
    for (const kind of kinds) {
        const pending = [join(ROOT, KINDS[kind].dir)];
        while (pending.length > 0 && found.length < MAX_FILES) {
            const dir = pending.pop();
            let entries = [];
            try {
                entries = readdirSync(dir, { withFileTypes: true });
            } catch (error) {
                if (error.code !== 'ENOENT') throw error;
            }
            for (const entry of entries) {
                const path = join(dir, entry.name);
                if (entry.isDirectory()) pending.push(path);
                else if (KINDS[kind].match.test(entry.name)) found.push(relative(ROOT, path));
            }
        }
    }
    return found.sort();
}

function run(kind, files) {
    const commands = kind === 'ci' ? files.map((file) => ['bash', [file]]) : [COMMANDS[kind](files)];
    for (const [command, args] of commands) {
        console.log(`\n▶ ${kind}: ${command} ${args.join(' ')}`);
        const result = spawnSync(command, args, { cwd: ROOT, stdio: 'inherit' });
        if (result.error) throw result.error;
        if (result.status !== 0) return result.status ?? 1;
    }
    return 0;
}

function main(argv) {
    const manifest = JSON.parse(readFileSync(join(ROOT, 'tests/groups.json'), 'utf8'));
    const option = (name) => argv.find((arg) => arg.startsWith(`--${name}=`))?.split('=')[1];
    const list = argv.find((arg) => !arg.startsWith('--'));
    const tree = testFiles();

    if (argv.includes('--list')) {
        for (const [name, group] of Object.entries(manifest.groups)) {
            const counts = Object.keys(KINDS).map((kind) => [kind, filesFor(manifest, [name], kind, tree).length]).filter(([, n]) => n);
            console.log(`${name.padEnd(14)} ${group.description}  (${counts.map(([kind, n]) => `${kind} ${n}`).join(', ')})`);
        }
        return 0;
    }
    if (argv.includes('--check')) {
        const { files, patterns } = ungrouped(manifest, tree);
        files.forEach((file) => console.error(`Not in any group (tests/groups.json): ${file}`));
        patterns.forEach((pattern) => console.error(`Pattern matches no test file: ${pattern}`));
        if (files.length === 0 && patterns.length === 0) console.log(`All ${tree.length} test files are grouped.`);
        return files.length + patterns.length === 0 ? 0 : 1;
    }

    const groups = selectGroups(manifest, list);
    const print = option('print');
    if (print) {
        if (!KINDS[print]) throw new Error(`Unknown kind "${print}". Valid: ${Object.keys(KINDS).join(', ')}`);
        filesFor(manifest, groups, print, tree).forEach((file) => console.log(file));
        return 0;
    }
    const kinds = option('kind') ? [option('kind')] : Object.keys(KINDS);
    console.log(`Test groups: ${groups.join(', ')}`);
    for (const kind of kinds) {
        if (!KINDS[kind]) throw new Error(`Unknown kind "${kind}". Valid: ${Object.keys(KINDS).join(', ')}`);
        const files = filesFor(manifest, groups, kind, tree);
        const status = files.length > 0 ? run(kind, files) : 0;
        if (status !== 0) return status;
    }
    return 0;
}

if (process.argv[1] && fileURLToPath(import.meta.url) === process.argv[1]) {
    try {
        process.exitCode = main(process.argv.slice(2));
    } catch (error) {
        console.error(error.message);
        process.exitCode = 1;
    }
}
