/*
 * Each case seeds one mistake the checker claims to catch into a throwaway
 * checkout and asserts it is reported, so a check that silently stops looking
 * fails here instead of passing every doc.
 */
import assert from 'node:assert/strict';
import { spawnSync } from 'node:child_process';
import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';
import { test } from 'node:test';
import { fileURLToPath } from 'node:url';

const CHECKER = path.resolve(
    path.dirname(fileURLToPath(import.meta.url)),
    '../check-agent-docs.mjs',
);

const CLEAN = {
    'composer.json': JSON.stringify({
        scripts: { 'test:lint': 'pint' },
        autoload: { 'psr-4': { 'App\\': 'app/' } },
    }),
    'package.json': JSON.stringify({ scripts: { build: 'vp build' } }),
    '.gitignore': '/public/build\n',
    'app/Models/Page.php': '<?php // see docs/pages.md',
    'docs/pages.md':
        '`app/Models/Page.php` is `App\\Models\\Page`. Run `composer test:lint`, `composer config process-timeout 0` and `npm run build`.',
    'tests/Arch/ConventionsTest.php': "<?php arch('pages stay flat');",
    '.ai/rules/models.md':
        '---\npaths:\n  - \'app/Models/**\'\n---\nEnforced by *"pages stay flat"* in `ConventionsTest.php`.',
    '.ai/rules/index.md': '| app/Models/** | .ai/rules/models.md |',
    'CLAUDE.md':
        'See `resources/js/<name>.ts`, `storage/tenant{uuid}/` and `public/build`.\n<laravel-boost-guidelines>\n`app/Vendor/Example.php`\n</laravel-boost-guidelines>',
};

function check(changes = {}, { git = true } = {}) {
    const root = fs.mkdtempSync(path.join(os.tmpdir(), 'agent-docs-'));
    for (const [file, content] of Object.entries({ ...CLEAN, ...changes })) {
        if (content === null) {
            continue;
        }
        fs.mkdirSync(path.dirname(path.join(root, file)), { recursive: true });
        fs.writeFileSync(path.join(root, file), content);
    }
    if (git) {
        spawnSync('git', ['-C', root, 'init', '-q']);
    }
    const run = spawnSync('node', [CHECKER, '--root', root], {
        encoding: 'utf8',
    });
    fs.rmSync(root, { recursive: true, force: true });
    return { status: run.status, output: run.stdout + run.stderr };
}

test('a checkout whose docs name only what exists passes', () => {
    const { status, output } = check();
    assert.equal(status, 0, output);
    assert.match(output, /0 problems/);
});

const mistakes = {
    'a character cut in half, as in filament.md': [
        {
            'docs/pages.md': Buffer.from([
                0x41, 0x49, 0x20, 0xe5, 0x20, 0xa5, 0x0a,
            ]),
        },
        /docs\/pages\.md:1 {2}not valid UTF-8/,
    ],
    'a path that was deleted': [
        { 'docs/pages.md': '`app/Models/Post.php`' },
        /`app\/Models\/Post\.php` {2}no such path/,
    ],
    'a path that differs only by case': [
        { 'docs/pages.md': '`app/models/Page.php`' },
        /no such path/,
    ],
    'a glob that matches nothing': [
        { 'docs/pages.md': '`app/Services/*.php`' },
        /this glob matches nothing/,
    ],
    'a class that was renamed': [
        { 'docs/pages.md': '`App\\Models\\Post::query()`' },
        /no such class or namespace/,
    ],
    'a bare file name nothing has': [
        { 'docs/pages.md': '`LayeringTest.php`' },
        /no file of this name/,
    ],
    'a composer script that was removed': [
        { 'docs/pages.md': '`composer test:all`' },
        /no such composer script/,
    ],
    'an npm script inside a fence': [
        { 'docs/pages.md': '```bash\nnpm run dev\n```' },
        /docs\/pages\.md:2 .*no such npm script/,
    ],
    'an artisan command when artisan cannot be asked': [
        { 'docs/pages.md': '`php artisan tenants:rls`' },
        /could not be looked up/,
    ],
    'a skill that was deleted': [
        { 'docs/pages.md': 'Read the `pest-testing` skill.' },
        /`pest-testing` {2}no such skill/,
    ],
    'a test quoted by a name it no longer has': [
        {
            '.ai/rules/models.md':
                '---\npaths:\n  - \'app/Models/**\'\n---\nEnforced by *"pages are always flat"*.',
        },
        /no test of this name/,
    ],
    'a test renamed by adding words, quoted by its old shorter name': [
        {
            'tests/Arch/ConventionsTest.php':
                "<?php arch('pages stay flat and final');",
        },
        /`pages stay flat` {2}no test of this name/,
    ],
    'a renamed test in a table row that never says "test"': [
        { 'CLAUDE.md': '| Models | *"pages are always flat"* |' },
        /CLAUDE\.md:1 .*no test of this name/,
    ],
    'one deleted member of a brace list': [
        { 'docs/pages.md': '`app/Models/{Page,Post}.php`' },
        /no such path `app\/Models\/Post\.php`/,
    ],
    'an import of a missing file': [
        { 'CLAUDE.md': 'Details: @.claude/docs/tenancy.md' },
        /imports a file that does not exist/,
    ],
    'a rule scoped to a deleted folder': [
        { '.ai/rules/models.md': "---\npaths:\n  - 'app/Entities/**'\n---\n" },
        /scoped to a glob that matches no file/,
    ],
    'a rule the index lost, as after boost:install': [
        { '.ai/rules/index.md': '| nothing |' },
        /missing from the index/,
    ],
    'an index row for a rule that is gone': [
        {
            '.ai/rules/index.md':
                '| app/Models/** | .ai/rules/models.md |\n| app/** | .ai/rules/app.md |',
        },
        /index names a rule file that does not exist/,
    ],
    'a project skill boost:update replaced with a copy': [
        {
            '.ai/skills/pest-testing/SKILL.md': 'ours',
            '.claude/skills/pest-testing/SKILL.md': 'the vendor copy',
        },
        /must be a symlink to this skill/,
    ],
    'a source comment pointing at a doc that moved': [
        { 'docs/pages.md': null },
        /app\/Models\/Page\.php:1 .*points at a doc that does not exist/,
    ],
};

for (const [name, [changes, expected]] of Object.entries(mistakes)) {
    test(`reports ${name}`, () => {
        const { status, output } = check(changes);
        assert.equal(status, 1, output);
        assert.match(output, expected);
        assert.match(
            output,
            /check-agent-docs: 1 problem /,
            'only the seeded mistake is reported',
        );
    });
}

test('refuses a folder where nothing can be looked up instead of passing it', () => {
    const { status, output } = check({}, { git: false });
    assert.equal(status, 2, output);
});
