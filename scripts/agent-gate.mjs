#!/usr/bin/env node
/*
 * The project Stop hook (.claude/settings.json): before a turn can end, it runs
 * what `composer test:lint` runs, plus the arch tests, on the checkout the
 * session worked in.
 *
 * CI already ran these and nothing read the result: the linter job stayed red
 * on develop for a week. Here a failure goes back to the agent that caused it
 * while it still holds the context to fix it.
 *
 * PHPStan, type coverage and the exactly-100% coverage run stay in CI: they
 * take minutes, and this runs at the end of every turn.
 */
import { spawn, spawnSync } from 'node:child_process';
import { createHash } from 'node:crypto';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const HOME = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const MAX_BLOCKS = 3;
const ARCH_TESTS = 'pest tests/Arch';
const TRUNK = 'origin/develop';

const gitIn = (dir, ...gitArgs) => {
    const out = spawnSync('git', ['-C', dir, ...gitArgs], { encoding: 'utf8' });
    return out.status === 0 ? out.stdout.trim() : '';
};

let input = {};
try {
    input = JSON.parse(fs.readFileSync(0, 'utf8') || '{}');
} catch {}

/* $CLAUDE_PROJECT_DIR stays on the checkout the session started in; the input's cwd follows it into a worktree. */
function checkoutToCheck(cwd) {
    if (typeof cwd !== 'string' || !fs.existsSync(cwd)) {
        return HOME;
    }
    const top = gitIn(cwd, 'rev-parse', '--show-toplevel');
    if (!top || fs.realpathSync(top) === fs.realpathSync(HOME)) {
        return HOME;
    }
    const common = (dir) =>
        gitIn(dir, 'rev-parse', '--path-format=absolute', '--git-common-dir');
    return common(top) && common(top) === common(HOME) ? top : HOME;
}

const ROOT = checkoutToCheck(input.cwd);
const CACHE = path.join(ROOT, 'node_modules/.cache/agent-gate');
const where = ROOT === HOME ? '' : ` (${ROOT})`;
const say = (message) =>
    console.log(JSON.stringify({ systemMessage: `agent-gate: ${message}` }));

/* A checkout that was never installed (a fresh worktree) cannot run the checks; CI still does. */
if (
    !fs.existsSync(path.join(ROOT, 'vendor')) ||
    !fs.existsSync(path.join(ROOT, 'node_modules'))
) {
    say(
        `skipped, this checkout${where} is not installed. Run: composer install && npm ci`,
    );
    process.exit(0);
}

const base = gitIn(ROOT, 'merge-base', 'HEAD', TRUNK);
const changed = [
    ...gitIn(ROOT, 'status', '--porcelain', '-uall').split('\n'),
    ...(base ? gitIn(ROOT, 'diff', '--name-only', base).split('\n') : []),
].filter(Boolean);
const stateFile = path.join(
    CACHE,
    `blocks-${String(input.session_id ?? 'local').replace(/[^\w-]/g, '')}.json`,
);
if (changed.length === 0) {
    fs.rmSync(stateFile, { force: true });
    process.exit(0);
}

/* The lint commands are read from composer.json, so the gate cannot drift from what CI runs. */
const lint =
    JSON.parse(fs.readFileSync(path.join(ROOT, 'composer.json'), 'utf8'))
        .scripts?.['test:lint'] ?? [];
const commands = [...[lint].flat(), ARCH_TESTS];
const env = {
    ...process.env,
    COLLISION_IGNORE_DURATION: 'true',
    PATH: [
        path.join(ROOT, 'vendor/bin'),
        path.join(ROOT, 'node_modules/.bin'),
        path.dirname(process.execPath),
        process.env.PATH,
    ].join(path.delimiter),
};
const run = (command) =>
    new Promise((resolve) => {
        const child = spawn('sh', ['-c', command], { cwd: ROOT, env });
        let output = '';
        child.stdout.on('data', (chunk) => (output += chunk));
        child.stderr.on('data', (chunk) => (output += chunk));
        child.on('close', (status) => resolve({ command, status, output }));
    });

const clip = (text) => {
    const rows = text.trim().slice(0, 6000).split('\n');
    return rows.length > 40
        ? [...rows.slice(0, 40), `… ${rows.length - 40} more lines`].join('\n')
        : rows.join('\n');
};
const failures = (await Promise.all(commands.map(run)))
    .filter(({ status }) => status !== 0)
    .map(({ command, status, output }) => {
        const hint =
            status === 127
                ? 'The command was not found. Run: composer install && npm ci\n'
                : '';
        return `$ ${command}${where}\n${hint}${clip(output)}`;
    });

if (failures.length === 0) {
    fs.rmSync(stateFile, { force: true });
    process.exit(0);
}

const body = failures.join('\n\n');
/* A run's timings differ every time; without them, the same failure reads as the same failure. */
const digest = createHash('sha1')
    .update(body.replace(/\d+(?:\.\d+)?\s?m?s\b/g, ''))
    .digest('hex');
let state = { blocks: 0, last: null, released: null };
try {
    state = { ...state, ...JSON.parse(fs.readFileSync(stateFile, 'utf8')) };
} catch {}
const save = (next) => {
    fs.mkdirSync(CACHE, { recursive: true });
    fs.writeFileSync(stateFile, JSON.stringify(next));
};
const release = (why) => {
    save({ blocks: 0, last: null, released: digest });
    say(`${why}, letting the turn end.\n${body}`);
    process.exit(0);
};

/*
 * The tree is shared: another session's unfinished files fail here too. The
 * same output twice means this session is not changing it, so it blocks once
 * and is then let through until the output changes.
 */
if (digest === state.released) {
    release('these checks still fail as before');
}
if (digest === state.last) {
    release('the same checks fail as at the last stop');
}
if (state.blocks >= MAX_BLOCKS) {
    release(`still failing after ${MAX_BLOCKS} attempts`);
}

save({ ...state, blocks: state.blocks + 1, last: digest });
console.error(
    `These checks fail. If this session changed the files named, fix them (\`composer lint\` fixes style), then finish. If it did not, say which failures are not yours and stop; the gate lets an unchanged failure through.\n\n${body}`,
);
process.exit(2);
