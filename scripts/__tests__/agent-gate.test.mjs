/*
 * Drives the Stop hook in a throwaway checkout whose lint command passes or
 * fails on demand, to pin when it blocks a turn and when it lets one end.
 */
import assert from 'node:assert/strict';
import { spawnSync } from 'node:child_process';
import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';
import { after, test } from 'node:test';
import { fileURLToPath } from 'node:url';

const GATE = path.resolve(
    path.dirname(fileURLToPath(import.meta.url)),
    '../agent-gate.mjs',
);
const roots = [];
after(() =>
    roots.forEach((root) => fs.rmSync(root, { recursive: true, force: true })),
);

function checkout({ installed = true } = {}) {
    const root = fs.mkdtempSync(path.join(os.tmpdir(), 'agent-gate-'));
    roots.push(root);
    const write = (file, content, mode) => {
        fs.mkdirSync(path.dirname(path.join(root, file)), { recursive: true });
        fs.writeFileSync(path.join(root, file), content, { mode });
    };
    write('scripts/agent-gate.mjs', fs.readFileSync(GATE));
    write(
        'composer.json',
        JSON.stringify({ scripts: { 'test:lint': ['sh lint.sh'] } }),
    );
    write('lint.sh', 'if [ -f broken ]; then cat broken; exit 1; fi\n');
    write('.gitignore', '/vendor\n/node_modules\n');
    if (installed) {
        write('vendor/bin/pest', '#!/bin/sh\nexit 0\n', 0o755);
        write('node_modules/.keep', '');
    }
    const git = (...args) =>
        spawnSync('git', [
            '-C',
            root,
            '-c',
            'user.name=t',
            '-c',
            'user.email=t@t',
            ...args,
        ]);
    git('init', '-q');
    git('add', '-A');
    git('commit', '-qm', 'base');

    return {
        write,
        remove: (file) => fs.rmSync(path.join(root, file)),
        stop: () => {
            const run = spawnSync(
                'node',
                [path.join(root, 'scripts/agent-gate.mjs')],
                {
                    input: JSON.stringify({ cwd: root, session_id: 'test' }),
                    encoding: 'utf8',
                },
            );
            return {
                status: run.status,
                stdout: run.stdout,
                stderr: run.stderr,
            };
        },
    };
}

test('a turn that changed nothing ends without running anything', () => {
    assert.deepEqual(checkout().stop(), { status: 0, stdout: '', stderr: '' });
});

test('a change that passes the checks lets the turn end', () => {
    const repo = checkout();
    repo.write('app.php', '<?php');
    assert.deepEqual(repo.stop(), { status: 0, stdout: '', stderr: '' });
});

test('a failing check blocks the turn and shows its output', () => {
    const repo = checkout();
    repo.write('broken', 'app.php: missing return type');
    const { status, stderr } = repo.stop();
    assert.equal(status, 2);
    assert.match(stderr, /\$ sh lint\.sh\napp\.php: missing return type/);
});

test('the same failure blocks once, then is let through until it changes', () => {
    const repo = checkout();
    repo.write('broken', 'first failure');
    assert.equal(repo.stop().status, 2);

    const again = repo.stop();
    assert.equal(again.status, 0);
    assert.match(again.stdout, /the same checks fail as at the last stop/);
    assert.match(repo.stop().stdout, /these checks still fail as before/);

    repo.write('broken', 'a different failure');
    assert.equal(repo.stop().status, 2);
});

test('a failure that differs only in its timings is the same failure', () => {
    const repo = checkout();
    repo.write('broken', 'FAIL layering 0.41s\nDuration: 2.31s');
    assert.equal(repo.stop().status, 2);
    repo.write('broken', 'FAIL layering 0.52s\nDuration: 2.87s');
    const again = repo.stop();
    assert.equal(again.status, 0);
    assert.match(again.stdout, /the same checks fail as at the last stop/);
});

test('a fix clears the memory of a failure, so the same one blocks again', () => {
    const repo = checkout();
    repo.write('broken', 'first failure');
    assert.equal(repo.stop().status, 2);
    repo.remove('broken');
    assert.deepEqual(repo.stop(), { status: 0, stdout: '', stderr: '' });
    repo.write('broken', 'first failure');
    assert.equal(repo.stop().status, 2);
});

test('a failure that keeps changing stops blocking after three attempts', () => {
    const repo = checkout();
    repo.write('broken', 'first failure');
    assert.equal(repo.stop().status, 2);
    repo.write('broken', 'second failure');
    assert.equal(repo.stop().status, 2);
    repo.write('broken', 'third failure');
    assert.equal(repo.stop().status, 2);
    repo.write('broken', 'fourth failure');
    const released = repo.stop();
    assert.equal(released.status, 0);
    assert.match(released.stdout, /still failing after 3 attempts/);
});

test('a checkout that was never installed is skipped, not blocked', () => {
    const repo = checkout({ installed: false });
    repo.write('broken', 'would fail');
    const { status, stdout } = repo.stop();
    assert.equal(status, 0);
    assert.match(stdout, /skipped, this checkout .*is not installed/);
});
