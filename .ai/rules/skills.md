---
paths:
  - '.claude/skills/**'
  - '.ai/skills/**'
  - '.ai/rules/**'
---

# Skills

## Project-authored skills live in .ai/skills, never .claude/skills
`php artisan boost:update` rewrites `.claude/skills/*/SKILL.md` from whatever it
discovers, so a project-authored skill parked there gets silently replaced by the
vendor version — `pest-testing/SKILL.md` was clobbered that way once (the stock
Pest skill ships inside `pestphp/pest`, and because Pest is one of Boost's
first-party packages nothing in `boost.json` can opt out of it).

The fix is structural, not a review ritual: **our copy lives in
`.ai/skills/<name>/`**. Boost merges `.ai/skills/*` last as custom user skills, so
ours wins, and it writes `.claude/skills/<name>` as a symlink to it
(`pest-testing`, `deploying-laravel-cloud` and `verify` are symlinks today). Edit the
`.ai/` file; never the symlink target path under `.claude/`.

**Commit a skill move in the same breath as making it.** While a move is still
uncommitted, `git status` reports the *old* path (`.claude/skills/<name>/SKILL.md`)
while a symlink already sits at `.claude/skills/<name>` — and git refuses any
pathspec that traverses a symlink (`fatal: … is beyond a symbolic link`, exit 128).
Pest's Tia plugin feeds `git status` output straight into `git check-ignore`, reads
that 128 as "git is missing", and kills the run: `composer test:unit` dies with
`The feature "Tia mode" requires "git"` before a single test executes. Committing
clears it (git then knows only the `.ai/` path plus the symlink). If you are stuck
mid-move, run the gate with `--no-tia` or delete the symlink until you commit.

Do **not** try to solve this with `config('boost.skills.exclude')` instead. A name
excluded from discovery while still listed in `boost.json`'s `skills` array counts
as *stale*, and `SkillWriter::sync()` deletes the directory outright.

Anything still under `.claude/skills/` (`laravel-best-practices`,
`filament-compass`, `infer-conventions`, …) is Boost-rendered output from a
package's `*.blade.php`. Take upstream refreshes as-is; if you ever need to change
one, move it to `.ai/skills/` first.

## Boost writes skills and the rules index, never CLAUDE.md
`boost.json` has `"guidelines": false`, so `boost:update` and `boost:install` leave
`CLAUDE.md` alone: it is hand-written, and a package's stock guidelines are not
inlined into it or extracted to `.ai/rules/`. Keep it off. Turning it on appends a
generated block of about 24 KB to `CLAUDE.md` that restates what Pint, Rector,
FilaCheck and the arch tests already enforce, and that contradicts `pest-testing`
on the test database.

Boost itself stays, and so does what its guidelines say. `CLAUDE.md` has a
"Laravel Boost" section that is the generated block distilled by hand: the tools
and how to query `search-docs`, the artisan commands for looking things up, the
conventions, which skill to load for which work, and the four places where the
stock advice is wrong in this project. What a vendor package has to say beyond
that reaches an agent through its skill and through `search-docs`.

To read the guidelines Boost would generate today, without letting it write
here: clone the repo to a scratch folder, link `vendor` into it, copy
`.env.example` to `.env`, set `"guidelines": true` in that copy's `boost.json`
and run `APP_ENV=local php artisan boost:update --no-interaction` there. The
block appears in the copy's `CLAUDE.md` between the `laravel-boost-guidelines`
tags. Compare it with the section after every Boost upgrade and fold in what is
new.

`.ai/rules/index.md` is generated: `RuleRepository::writeIndex()` rewrites it in
full on every `record-rule` call. Do not hand-edit it. After changing a rule
file's `paths:` by hand, run `php artisan boost:index-rules`.
`scripts/check-agent-docs.mjs` fails when a rule file is missing from the index
or scoped to a glob that matches no file.

`boost:update` also refreshes every vendor skill and adds the skills of newly
installed packages to `boost.json`. Commit that as its own change, after reading
what the new text says about tests. A skill it adds gets a row in the skill
table of `CLAUDE.md`.

## Watch for upstream advice that contradicts this project
The stock Pest skill tells you to use `RefreshDatabase`, which is wrong here:
tenancy writes on a separate connection under the RLS role, so a transaction on
the superuser connection neither covers nor rolls it back. `tests/Pest.php` owns
the database lifecycle. When grafting upstream material into one of our skills,
re-check it against the project before keeping it. The Boost-rendered
`testing-best-practices` skill (`.claude/skills/testing-best-practices/`) has the same
problem: `rules/isolation.md` prescribes `LazilyRefreshDatabase` and
`rules/endpoint-tests.md` prescribes `RefreshDatabase` for browser tests — both wrong
here for the reason above. Where it disagrees with `pest-testing`, `pest-testing` wins.
