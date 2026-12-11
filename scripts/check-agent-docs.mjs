#!/usr/bin/env node
/*
 * Fails when the files an agent is told to read name something the repo no
 * longer has.
 *
 * CLAUDE.md, the path-scoped rules, the project skills and the docs are read by
 * every agent and compiled by nothing, so a renamed class or a deleted test
 * leaves them wrong without any failure. This makes that a failure, in the same
 * command locally and in CI (`composer test:lint`).
 *
 * It checks only what can be looked up: a path, a glob, a PHP class, a composer,
 * npm or artisan command, a skill, a test quoted by name, a rule's `paths:`
 * globs, the rules index, and the `.ai/skills` symlinks. A bare identifier in
 * backticks is not looked up: most are framework names, not ours.
 *
 *     node scripts/check-agent-docs.mjs            # this checkout
 *     node scripts/check-agent-docs.mjs --root DIR # another checkout (the tests)
 */
import { spawnSync } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const args = process.argv.slice(2);
const ROOT = fs.realpathSync(
    args.includes('--root')
        ? args[args.indexOf('--root') + 1]
        : path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..'),
);

/* token -> why a doc may name it although the repo does not have it */
const ALLOW = new Map([
    ['app/Data', 'app.md names it as a folder that must not exist'],
    [
        'app/View/Components',
        'views.md names it as a folder that must not exist',
    ],
    [
        'tests/Browser/Pest.php',
        'pest-testing names it as a file that would not bind',
    ],
    [
        'tests/Feature/LeadResourceTest.php',
        "pest-testing's example of what make:test writes",
    ],
    [
        'tests/Unit/BusinessTest.php',
        "pest-testing's example of what make:test writes",
    ],
    [
        'tests/Feature/Feature/',
        "pest-testing's example of a wrong make:test path",
    ],
]);

const DOCS = [
    'CLAUDE.md',
    'README.md',
    '.ai/rules/**/*.md',
    '.ai/skills/**/*.md',
    '.claude/docs/**/*.md',
    '.claude/commands/**/*.md',
    '.agents/playbooks/**/*.md',
    'docs/*.md',
];
/* Rendered by `boost:install` from vendor packages: their examples are not ours. */
const GENERATED_DOCS = ['.ai/rules/boost/**'];
const SOURCES = [
    'app/**',
    'tests/**',
    'resources/**',
    'routes/**',
    'database/**',
    'config/**',
    'scripts/**',
    '.github/**',
];
const COMPOSER_BUILTINS = new Set([
    'install',
    'update',
    'require',
    'remove',
    'show',
    'bump',
    'dump-autoload',
    'run',
    'run-script',
    'global',
    'outdated',
    'audit',
    'validate',
    'why',
    'config',
    'exec',
    'self-update',
    'create-project',
    'diagnose',
    'clear-cache',
    'reinstall',
    'check-platform-reqs',
]);

const git = (...gitArgs) =>
    spawnSync('git', ['-C', ROOT, ...gitArgs], {
        encoding: 'utf8',
        maxBuffer: 64 * 1024 * 1024,
    });
const listed = git('ls-files', '-co', '--exclude-standard', '-z');
if (listed.status !== 0) {
    console.error(
        `check-agent-docs: ${ROOT} is not a git checkout, nothing can be looked up.`,
    );
    process.exit(2);
}
const files = new Set(
    listed.stdout
        .split('\0')
        .filter((file) => file && fs.existsSync(path.join(ROOT, file))),
);
const dirs = new Set();
const basenames = new Set();
for (const file of files) {
    basenames.add(path.basename(file));
    for (let dir = path.dirname(file); dir !== '.'; dir = path.dirname(dir)) {
        dirs.add(dir);
    }
}
const roots = new Set([...files].map((file) => file.split('/')[0]));
const matching = (globs) =>
    [...files].filter((file) =>
        globs.some((glob) => path.matchesGlob(file, glob)),
    );
const globMatches = (glob) =>
    matching([glob]).length > 0 ||
    [...dirs].some((dir) => path.matchesGlob(dir, glob));
const has = (target) => files.has(target) || dirs.has(target);
/* Build output and local files (`public/build`, `.env`) are real but not in a fresh checkout. */
const ignored = (target) => git('check-ignore', '-q', target).status === 0;

const readJson = (file) =>
    files.has(file)
        ? JSON.parse(fs.readFileSync(path.join(ROOT, file), 'utf8'))
        : {};
const composer = readJson('composer.json');
const composerScripts = new Set(Object.keys(composer.scripts ?? {}));
const npmScripts = new Set(Object.keys(readJson('package.json').scripts ?? {}));
const psr4 = Object.entries({
    ...composer.autoload?.['psr-4'],
    ...composer['autoload-dev']?.['psr-4'],
});

let artisanCommands = null;
function artisanHas(command) {
    if (artisanCommands === null) {
        /* Boost registers its commands only in the local environment, and a CI checkout has no .env to say so. */
        const out = spawnSync('php', ['artisan', 'list', '--format=json'], {
            cwd: ROOT,
            encoding: 'utf8',
            env: { ...process.env, APP_ENV: 'local' },
        });
        try {
            artisanCommands = new Set(
                JSON.parse(out.stdout).commands.map((entry) => entry.name),
            );
        } catch {
            artisanCommands = false;
        }
    }
    /* A lookup that cannot run is reported, never read as "the command exists". */
    if (artisanCommands === false) {
        return null;
    }
    /* `make:*` names a family of commands. */
    return command.endsWith('*') ? [...artisanCommands].some((name) => name.startsWith(command.slice(0, -1))) : artisanCommands.has(command);
}

const testCorpus = matching(['tests/**/*.php', 'resources/js/**/*.test.ts'])
    .map((file) => fs.readFileSync(path.join(ROOT, file), 'utf8'))
    .join('\n')
    .replaceAll('\\', '');

const skillExists = (name) =>
    has(`.claude/skills/${name}`) || has(`.ai/skills/${name}`);

function classExists(name) {
    for (const [prefix, base] of psr4) {
        if (name === prefix.replace(/\\$/, '') || name.startsWith(prefix)) {
            const target = path.join(
                base,
                name.slice(prefix.length).replaceAll('\\', '/'),
            );
            if (has(target) || files.has(`${target}.php`)) {
                return true;
            }
        }
    }
    return false;
}

/* What a backticked token is wrong about, or null when it is fine or not something to look up. */
function problemWith(raw) {
    const token = raw.trim().replace(/\s+/g, ' ');
    if (ALLOW.has(token)) {
        return null;
    }

    const command = commandProblem(token);
    if (command !== undefined) {
        return command;
    }
    if (/[\s<>$…[\]]|\.\.\./.test(token) || /\{[^,{}]*\}/.test(token)) {
        return null;
    }

    const classMatch =
        /^\\?((?:App|Tests|Database)\\[\w\\]+?)(?:::.*|\(\))?$/.exec(token);
    if (classMatch) {
        return classExists(classMatch[1]) ? null : 'no such class or namespace';
    }

    const target = token
        .replace(/^\.\//, '')
        .replace(/(:\d+(-\d+)?|::\w+(\(\))?|#[\w-]*|\(\))$/, '')
        .replace(/\/$/, '');
    if (!roots.has(target.split('/')[0])) {
        return target.includes('/') || /[*{]/.test(target)
            ? null
            : bareNameProblem(target);
    }
    /* `{a,b}.css` names two files: each has to exist, or deleting one of them goes unseen. */
    for (const option of alternatives(target)) {
        if (/[*{]/.test(option)) {
            if (!globMatches(option)) {
                return option === target
                    ? 'this glob matches nothing'
                    : `this glob matches nothing for \`${option}\``;
            }
        } else if (option.includes('/') && !has(option) && !ignored(option)) {
            return option === target
                ? 'no such path'
                : `no such path \`${option}\``;
        }
    }
    return target.includes('/') || /[*{]/.test(target)
        ? null
        : bareNameProblem(target);
}

function alternatives(target) {
    const list = /\{([^{}]*,[^{}]*)\}/.exec(target);
    return list
        ? list[1]
              .split(',')
              .flatMap((option) =>
                  alternatives(
                      target.slice(0, list.index) +
                          option.trim() +
                          target.slice(list.index + list[0].length),
                  ),
              )
        : [target];
}

function bareNameProblem(target) {
    if (/^[\w-][\w.-]*\.(php|ts|mjs|css|md|neon)$/.test(target)) {
        return basenames.has(target) || ignored(target)
            ? null
            : 'no file of this name';
    }
    return null;
}

function commandProblem(token) {
    let match = /^composer (?:run(?:-script)? )?([\w:.-]+)/.exec(token);
    if (match) {
        return composerScripts.has(match[1]) || COMPOSER_BUILTINS.has(match[1])
            ? null
            : 'no such composer script';
    }
    match = /^npm run ([\w:.-]+)/.exec(token);
    if (match) {
        return npmScripts.has(match[1]) ? null : 'no such npm script';
    }
    match = /^php artisan ([a-z][\w:.*-]*)/.exec(token);
    if (match) {
        const found = artisanHas(match[1]);
        return found === null
            ? '`php artisan list` did not run, so this command could not be looked up'
            : found
              ? null
              : 'no such artisan command';
    }
    return undefined;
}

const problems = [];
let checked = 0;
const report = (file, line, token, why) =>
    problems.push({ file, line, token, why });
const lineAt = (text, index) => text.slice(0, index).split('\n').length;

function checkDoc(file) {
    const bytes = fs.readFileSync(path.join(ROOT, file));
    let text;
    try {
        text = new TextDecoder('utf-8', { fatal: true }).decode(bytes);
    } catch {
        const broken = bytes.toString('utf8');
        report(
            file,
            lineAt(broken, broken.indexOf('�')),
            '',
            'not valid UTF-8: a character was cut in half',
        );
        text = broken;
    }
    /* Boost writes this block into CLAUDE.md from vendor guidelines. */
    text = text.replace(
        /<laravel-boost-guidelines>[\s\S]*?<\/laravel-boost-guidelines>/,
        (block) => block.replace(/[^\n]/g, ''),
    );

    const prose = text.replace(/^(```|~~~)[\s\S]*?^\1.*$/gm, (fence) => {
        for (const match of fence.matchAll(
            /^\s*\$?\s*((?:composer|npm run|php artisan) .+)$/gm,
        )) {
            const why = commandProblem(match[1]);
            checked += 1;
            if (why) {
                report(
                    file,
                    lineAt(text, text.indexOf(fence) + match.index),
                    match[1],
                    why,
                );
            }
        }
        return fence.replace(/[^\n]/g, '');
    });

    for (const match of prose.matchAll(/`([^`]+)`/g)) {
        if (/\n\s*\n/.test(match[1])) {
            continue;
        }
        checked += 1;
        const why = problemWith(match[1]);
        if (why) {
            report(file, lineAt(prose, match.index), match[1], why);
        }
    }
    for (const match of prose.matchAll(
        /`([a-z][a-z0-9-]+)`\s+skill\b|\bskill\s+`([a-z][a-z0-9-]+)`/g,
    )) {
        checked += 1;
        if (!skillExists(match[1] ?? match[2])) {
            report(
                file,
                lineAt(prose, match.index),
                match[1] ?? match[2],
                'no such skill',
            );
        }
    }
    /* An italic quote is a test's name in a table row and where the sentence says so; elsewhere it is UI copy or a citation. */
    for (const match of prose.matchAll(/\*"([^"*]{12,}?)"\*/g)) {
        const around = prose.slice(
            Math.max(0, match.index - 60),
            match.index + match[0].length + 60,
        );
        const lineStart = prose.lastIndexOf('\n', match.index) + 1;
        if (
            !/^\s*\|/.test(prose.slice(lineStart, match.index)) &&
            !/\btests?\b|Test\b|enforced by|守卫|测试/i.test(
                around.replace(match[0], ''),
            )
        ) {
            continue;
        }
        checked += 1;
        /* The whole name between its quotes: a prefix would keep passing after the test is renamed. */
        const name = match[1].replace(/\s+/g, ' ').replaceAll('\\', '');
        if (
            !testCorpus.includes(`'${name}'`) &&
            !testCorpus.includes(`"${name}"`)
        ) {
            report(
                file,
                lineAt(prose, match.index),
                match[1].replace(/\s+/g, ' '),
                'no test of this name',
            );
        }
    }
    for (const match of prose.matchAll(
        /(?<=^|\s)@((?:\.{0,2}\/)?[\w.-]+(?:\/[\w.-]+)*\.md)\b/gm,
    )) {
        checked += 1;
        if (!has(path.normalize(match[1]))) {
            report(
                file,
                lineAt(prose, match.index),
                `@${match[1]}`,
                'imports a file that does not exist',
            );
        }
    }
    return text;
}

function checkRuleScopes() {
    const index = files.has('.ai/rules/index.md')
        ? fs.readFileSync(path.join(ROOT, '.ai/rules/index.md'), 'utf8')
        : null;
    for (const file of matching(['.ai/rules/**/*.md'])) {
        if (file === '.ai/rules/index.md') {
            continue;
        }
        const frontmatter =
            /^---\n([\s\S]*?)\n---/.exec(
                fs.readFileSync(path.join(ROOT, file), 'utf8'),
            )?.[1] ?? '';
        const globs = [
            ...frontmatter.matchAll(/^\s*-\s*['"]?([^'"\n]+?)['"]?\s*$/gm),
        ].map((match) => match[1]);
        checked += globs.length + 1;
        if (globs.length === 0) {
            report(file, 1, '', 'a rule file with no `paths:` is never loaded');
        }
        for (const glob of globs) {
            if (matching([glob]).length === 0) {
                report(
                    file,
                    1,
                    glob,
                    'this rule is scoped to a glob that matches no file',
                );
            }
        }
        if (index !== null && !index.includes(`| ${file} |`)) {
            report(
                '.ai/rules/index.md',
                1,
                file,
                'this rule file is missing from the index, so nothing sends an agent to it',
            );
        }
    }
    for (const match of (index ?? '').matchAll(
        /\|\s*(\.ai\/rules\/[\w./-]+\.md)\s*\|/g,
    )) {
        checked += 1;
        if (!files.has(match[1])) {
            report(
                '.ai/rules/index.md',
                lineAt(index, match.index),
                match[1],
                'the index names a rule file that does not exist',
            );
        }
    }
}

/* `boost:update` rewrites `.claude/skills`; a project skill survives only as a symlink into `.ai/skills`. */
function checkSkillLinks() {
    const ours = new Set(
        matching(['.ai/skills/*/SKILL.md']).map((file) => file.split('/')[2]),
    );
    for (const name of ours) {
        checked += 1;
        const link = path.join(ROOT, '.claude/skills', name);
        const stat = fs.lstatSync(link, { throwIfNoEntry: false });
        if (
            !stat?.isSymbolicLink() ||
            fs.realpathSync(link) !== path.join(ROOT, '.ai/skills', name)
        ) {
            report(
                `.ai/skills/${name}/SKILL.md`,
                1,
                `.claude/skills/${name}`,
                'must be a symlink to this skill, or Claude Code never loads it',
            );
        }
    }
}

function checkSourceReferences() {
    for (const file of matching(SOURCES)) {
        if (
            !/\.(php|ts|js|mjs|css|ya?ml)$/.test(file) ||
            file === 'scripts/check-agent-docs.mjs' ||
            file.startsWith('scripts/__tests__/')
        ) {
            continue;
        }
        const text = fs.readFileSync(path.join(ROOT, file), 'utf8');
        for (const match of text.matchAll(
            /(?<![\w/.-])((?:\.ai|\.claude|\.agents|docs)\/[\w./-]+\.md)\b/g,
        )) {
            checked += 1;
            if (!has(match[1])) {
                report(
                    file,
                    lineAt(text, match.index),
                    match[1],
                    'this comment points at a doc that does not exist',
                );
            }
        }
        for (const match of text.matchAll(
            /`([a-z][a-z0-9-]+)` skill\b|\.(?:ai|claude)\/skills\/([a-z][a-z0-9-]+)/g,
        )) {
            checked += 1;
            if (!skillExists(match[1] ?? match[2])) {
                report(
                    file,
                    lineAt(text, match.index),
                    match[1] ?? match[2],
                    'this comment names a skill that does not exist',
                );
            }
        }
    }
}

const docs = matching(DOCS).filter(
    (file) => !GENERATED_DOCS.some((glob) => path.matchesGlob(file, glob)),
);
docs.forEach(checkDoc);
checkRuleScopes();
checkSkillLinks();
checkSourceReferences();

problems.sort((a, b) => a.file.localeCompare(b.file) || a.line - b.line);
for (const { file, line, token, why } of problems) {
    console.log(`${file}:${line}  ${token ? `\`${token}\`  ` : ''}${why}`);
}
const inFiles = new Set(problems.map((problem) => problem.file)).size;
console.log(
    `${problems.length ? '\n' : ''}check-agent-docs: ${problems.length} problem${problems.length === 1 ? '' : 's'} in ${inFiles} file${inFiles === 1 ? '' : 's'} (${checked} references in ${docs.length} docs).`,
);
if (problems.length) {
    console.log(
        'Fix the doc, or the code it describes. A name a doc must mention although the repo lacks it goes in ALLOW with its reason.',
    );
}
process.exit(problems.length ? 1 : 0);
