#!/usr/bin/env node
/*
 * Answers one question before a drive: would a result from this checkout be
 * about the code in it? Read-only. Prints one line per check and exits 1 on a
 * FAIL.
 *
 *     node .ai/skills/verify/tools/doctor.mjs
 */
import { spawnSync } from 'node:child_process';
import fs from 'node:fs';
import { createRequire } from 'node:module';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const ROOT = spawnSync('git', ['-C', path.dirname(fileURLToPath(import.meta.url)), 'rev-parse', '--show-toplevel'], { encoding: 'utf8' }).stdout.trim();
const lines = [];
const check = (name, status, detail) => lines.push({ name, status, detail });

function newestIn(dir) {
    let newest = { time: 0, file: '' };
    for (const entry of fs.readdirSync(path.join(ROOT, dir), { withFileTypes: true, recursive: true })) {
        if (entry.isFile()) {
            const file = path.join(entry.parentPath, entry.name);
            const time = fs.statSync(file).mtimeMs;
            if (time > newest.time) {
                newest = { time, file: path.relative(ROOT, file) };
            }
        }
    }
    return newest;
}

/* The browser loads public/build, not resources/: a bundle older than the sources is the code before the change. */
const manifest = path.join(ROOT, 'public/build/manifest.json');
if (!fs.existsSync(manifest)) {
    check('build', 'FAIL', 'public/build/manifest.json is missing. Run: npm run build');
} else {
    const built = fs.statSync(manifest).mtimeMs;
    const newer = ['resources/js', 'resources/css', 'resources/themes', 'resources/views'].map(newestIn).filter(({ time }) => time > built);
    check('build', newer.length ? 'FAIL' : 'PASS', newer.length ? `${newer[0].file} is newer than the bundle. Run: npm run build` : 'the bundle is newer than every file under resources/');
}

const env = Object.fromEntries(
    (fs.existsSync(path.join(ROOT, '.env')) ? fs.readFileSync(path.join(ROOT, '.env'), 'utf8') : '')
        .split('\n')
        .map((row) => /^(DB_HOST|DB_PORT)=(.*)$/.exec(row.trim()))
        .filter(Boolean)
        .map(([, key, value]) => [key, value.replace(/^["']|["']$/g, '')]),
);
const ready = spawnSync('pg_isready', ['-h', env.DB_HOST ?? '127.0.0.1', '-p', env.DB_PORT ?? '5432'], { encoding: 'utf8' });
if (ready.error) {
    check('database', 'SKIP', 'pg_isready is not installed, so Postgres was not checked');
} else {
    check('database', ready.status === 0 ? 'PASS' : 'FAIL', ready.stdout.trim() || 'Postgres does not answer. The suite runs on real Postgres (ezsite_testing).');
}

try {
    const { chromium } = createRequire(path.join(ROOT, 'package.json'))('playwright');
    const binary = chromium.executablePath();
    check('chromium', fs.existsSync(binary) ? 'PASS' : 'FAIL', fs.existsSync(binary) ? binary : 'Chromium is not downloaded. Run: npx playwright install chromium');
} catch {
    check('chromium', 'FAIL', 'playwright is not installed. Run: npm ci');
}

/* Every non-parallel Pest run shares the one ezsite_testing database and truncates it between tests. The arch tests, which the Stop hook runs, use no database. */
const others = spawnSync('pgrep', ['-fl', 'vendor/bin/pest|bin/pest '], { encoding: 'utf8' })
    .stdout.split('\n')
    .filter((row) => row && !/pest tests\/Arch\b/.test(row))
    .join('\n');
check('in-use', others ? 'FAIL' : 'PASS', others ? `another Pest run is using the test database:\n    ${others.replaceAll('\n', '\n    ')}` : 'no other Pest run');

const scratch = fs.readdirSync(path.join(ROOT, 'tests/Browser')).filter((name) => /^Verify\d+Test\.php$/.test(name));
check('scratch', scratch.length ? 'FAIL' : 'PASS', scratch.length ? `a drive left ${scratch.join(', ')} in tests/Browser. Delete it once no drive is running.` : 'no scratch test left in tests/Browser');

for (const { name, status, detail } of lines) {
    console.log(`${status.padEnd(4)}  ${name.padEnd(9)} ${detail}`);
}
process.exit(lines.some(({ status }) => status === 'FAIL') ? 1 : 0);
