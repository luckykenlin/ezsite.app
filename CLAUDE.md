# CLAUDE.md

**ezsite.app** is a website builder for local businesses: Laravel 13, Filament 5 panels, Livewire, and one Postgres database that every tenant shares, isolated by row-level security.

## Commands

```bash
composer dev            # artisan serve, the queue, the log tail and Vite together
composer lint           # fix: Rector, then Pint, then the front-end formatter and linter
composer test:lint      # check: Pint, Rector, FilaCheck, front-end lint, agent docs
composer test:types     # PHPStan, then tsc --noEmit
composer test:unit      # Pest in parallel; line coverage must be exactly 100%
composer test:browser   # tests/Browser on a real Chromium, against the built assets
composer test:all       # every gate CI has, plus the build, in one run
npm run test:unit       # Vitest for resources/js, then the tests of scripts/
npm run build           # compile assets; also the fix for "Unable to locate file in Vite manifest"
```

Laravel Herd already serves the site: take a URL from Boost's `get-absolute-url` tool and never start a server for it. Create a class with its `php artisan make:*` command and `--no-interaction`.

## Where things are

- `app/Actions/`: all imperative business logic, one `handle()` per class. `app/Models/`: every Eloquent model, flat.
- `app/<Domain>/` (`Ai`, `Design`, `Site`, `Templates`, `Themes`, `Tenancy`, `StockPhotos`, `Images`): a domain's enums, value objects and pure logic.
- `app/Filament/Resources/`: the central panel (super-admins). `app/Filament/Tenant/`: the tenant panel. `app/Filament/Fabricator/`: the page-block classes and their registry.
- `routes/web.php`: the central domain only. `routes/tenant.php`: tenant routes, mounted by `TenancyServiceProvider`.
- `resources/themes/<theme>/`: a theme's block views and stylesheet. `resources/js/site/`: public-site behaviour. `resources/js/page-editor/`, `resources/js/page-canvas/` and `resources/css/`: the page editor.
- `tests/`: `Unit` and `Feature` mirror `app/`, `Browser` drives Chromium, `Arch` holds the convention and layering guards.
- `docs/`: design notes for features that exist. `docs/archive/`: dated snapshots and finished plans, never a description of the code today.

## Rules

@.ai/rules/index.md

**Project rules.** Before planning or editing, find every row of the index above whose globs cover a file in scope, read those rule files, and run `grep -rin '<keyword>' .ai/rules` for what a path match misses. Record a new decision, trap or standing constraint with Boost's `record-rule` tool so it lands in `.ai/rules/` for the next agent. Run `php artisan boost:index-rules` after changing a rule file's `paths:` by hand.

**Workflow.** A task that touches more than one file, involves a design choice, touches tenant isolation or a migration, or is a bug whose cause is not yet known goes through pstack: invoke `pstack:poteto-mode` before the first edit, even when the request reads as a question. A one-file change with an obvious test, a copy or style tweak, or a question is done directly. The plugin is enabled in `.claude/settings.json`; its session-start reminder alone is easy to miss.

**Tenancy.** One database and Postgres RLS, not a database per tenant. RLS is the only thing isolating tenant rows. Load the `tenancy` skill before adding a tenant-owned table, writing tenant data from outside a tenant request, touching routing, domains, sessions or panel access, or writing a `stancl/tenancy` API: the package is version 4, unreleased, and its version 3 names are wrong here.

- Never hand-write an RLS policy. `tenants:rls` generates them from the foreign-key graph after every migration: give a tenant-owned table its own non-nullable `tenant_id` foreign key to `tenants` and it is scoped.
- A table with no path to `tenants` gets no policy and leaks. A new table either carries `tenant_id` or is added to the exemption list in `RlsPolicyTest` with a reason.
- RLS does nothing on the central connection, where a write with any `tenant_id` succeeds. Tenant data written from a job, command, webhook or the central panel goes through `App\Tenancy\RunInTenant`, and every model on an RLS-protected table uses `App\Tenancy\RequiresTenantContext`. `App\Tenancy\RefuseUnscopedTenantWrite` refuses any write to an RLS-protected table on the central connection, from the query builder, raw SQL or a model loaded before the tenant was initialized. Raw SQL that does not start with `INSERT INTO`, `UPDATE` or `DELETE FROM` gets past it.
- Panel access is separate from RLS: `User::canAccessPanel()` decides it, so a plain `User::factory()->create()` can open no panel.
- Required env: `TENANCY_RLS_USERNAME` and `TENANCY_RLS_PASSWORD`. The test role must be a superuser (`DB_USERNAME=postgres`).

**Testing.** Every change ships with a test for the behaviour it changed and its important failure modes, and nothing beyond them. The `pest-testing` skill is the authority on layout, naming, the Postgres and RLS backend, factories and the 100% coverage gate: read it before writing or changing a test. The suite migrates once per parallel worker and truncates between tests, so no migration seeds rows, no test creates a table, and `RefreshDatabase` is wrong here. Where the vendor `testing-best-practices` skill disagrees, `pest-testing` wins. To prove a change in the running app, use the `verify` skill, not `vendor/bin/pest --agent`: the probe's test file lands outside `tests/`, so the per-folder `beforeEach` setup in `tests/Pest.php` never runs for it.

**Architecture.** Actions are the only behaviour layer: no Service, Repository, Manager, Policy or Observer classes. Models stay flat and unguarded, enums are string-backed, and the domain never imports the admin panel. The rules are in `.ai/rules/app.md` and `.ai/rules/models.md`.

**Filament.** Version 5. Read the `filament-development` skill and the `filament-compass` skill before building a resource, form, table, action or widget, and look up an API in Boost's `search-docs` rather than from memory, because the namespaces changed between versions. `PageResource` keeps its flat layout on purpose: `.ai/rules/page-resource.md`.

**Themes and blocks.** A theme owns a site's look, its pages and its copy. A template is thin fill data over a theme, and a block class owns content only. Read `.ai/rules/themes.md` before adding anything visual.

**Skills.** A project-authored skill lives in `.ai/skills/<name>/` and reaches Claude Code through a symlink at `.claude/skills/<name>`. Everything else under `.claude/skills/` is rendered from a vendor package and is replaced by `php artisan boost:update`. Details: `.ai/rules/skills.md`.

**Conventions.** Do not add, remove or bump a dependency without approval. Do not create a new top-level folder. Write a documentation file only when asked. The product is not live and no tenant has real data (confirmed 2026-12-10): change a schema or a stored shape in place, with no data migration, clean-up command or backwards-compatibility branch.

## Laravel Boost

Boost is Laravel's official agent tooling and it stays: its MCP server, the skills it renders into `.claude/skills/`, and `record-rule`. Only its generated guidelines block is off, so that this file stays hand-written. This section is that block distilled, from Boost 2.11. After a Boost upgrade, run `php artisan boost:update`, commit the refreshed skills as their own change, and fold what is new in its guidelines into this section: `.ai/rules/skills.md` says how to read them.

**Versions.** Write for the installed major version of a package and never assume one: `composer show --direct` or `composer show <vendor/package>` for PHP, `package.json` for JavaScript.

**Tools.** Prefer a Boost tool to a shell command or a file read.

- `search-docs` before a change that depends on a Laravel-ecosystem API, its behaviour, its configuration or version-specific syntax. Send several broad topic queries in one call (`['rate limiting', 'routing']`), leave package names out of the query and scope it with `packages`. Words are ANDed and a `"quoted phrase"` matches exactly. Reuse a result that is already in context.
- `database-schema` before writing a migration or a model. `database-query` for a read-only query, not SQL in tinker.
- `get-absolute-url` before opening or sharing a URL.
- `browser-logs` and `last-error` when a page misbehaves. Only the recent entries count.

**Artisan.** Run `php artisan list` and `php artisan <command> --help` before guessing a command or an option. `php artisan route:list` (`--path=`, `--name=`, `--method=`, `--except-vendor`) inspects routes and `php artisan config:show app.name` reads configuration. A plain class comes from `php artisan make:class`. Tinker is for debugging, with single outer quotes so the shell expands nothing: `php artisan tinker --execute 'User::count();'`. Do not create records in tinker, and do not write a verification script where a test proves the same thing.

**Conventions.** Read the sibling files before writing a new one and follow their structure and naming. Look for an existing component before writing one. Name a method for what it answers: `isRegisteredForDiscounts`, not `discount()`. Link to a page with a named route and `route()`.

**Skills.** Load the matching skill when work in its area starts, not once you are stuck.

| Working on | Load |
|---|---|
| PHP under `app/`: models, queries, jobs, validation, controllers | the `laravel-best-practices` skill |
| A Filament resource, form, table, action or widget | the `filament-development` skill for namespaces and common mistakes, then the `filament-compass` skill |
| A test | the `pest-testing` skill, which wins where the `testing-best-practices` skill disagrees |
| Tailwind classes in a view | the `tailwindcss-development` skill |
| `laravel/ai` agents, tools, structured output, streaming | the `ai-sdk-development` skill |
| A slow page, an N+1 query, a 500 | the `debug-using-debugbar` skill |
| Tenant data, tenant routes, domains, `config/tenancy.php` | the `tenancy` skill |
| Proof in the running app | the `verify` skill |
| The Laravel Cloud CLI | the `deploying-to-cloud` skill |
| Writing the project's conventions down as rules | the `infer-conventions` skill |

**Where the stock advice is wrong here.** The vendor skills are written for any Laravel app. Four things they say do not hold in this one:

- `RefreshDatabase` and `LazilyRefreshDatabase`: `tests/Pest.php` owns the database lifecycle, as Testing says above.
- `$this->actingAs(User::factory()->create())` before a panel test: that user can open no panel. Use `actingAsTenantPanelMember()` and the other helpers of `tests/Concerns/InteractsWithTenancy.php`.
- `vendor/bin/pest --agent` to check a page: use the `verify` skill.
- `vendor/bin/pint --dirty` on its own: run `composer lint`, which runs Rector first.

## What enforces each rule

| Rule | Enforced by |
|---|---|
| Every table is RLS-protected or a documented exemption | *"every table is RLS-protected or an explicitly documented exemption"* in `RlsPolicyTest.php` |
| A tenant-owned table scopes through its own `tenant_id` | *"every RLS-protected table scopes through its own tenant_id in a single hop"* |
| A foreign-key shape `tenants:rls` cannot handle | *"rls policy generation succeeds for the current schema"* |
| A model on an RLS table uses `RequiresTenantContext` | *"every model on an RLS-protected table guards writes with RequiresTenantContext"* |
| A tenant write outside a tenant context, or on the central connection | `RequiresTenantContext` (model writes) and `RefuseUnscopedTenantWrite` (every write on the central connection) throw at runtime |
| No migration seeds rows, no test creates a table | *"the database lifecycle the suite depends on is not undermined"* |
| No `timestampTz()` column | *"migrations store timestamps without a time zone"* |
| A central controller never uses a tenant-scoped model | *"the central controllers never reach for a tenant-scoped model"* |
| The domain never imports the admin panel | `tests/Arch/LayeringTest.php`, one rule per namespace |
| Strict types, no `dd()` or `assert()`, final models | `tests/Arch/ConventionsTest.php` |
| An Action is final readonly with one `handle()` | *"actions are final readonly and expose a single handle entrypoint"* |
| An Action has no `Action` suffix, which `make:action` adds | *"actions carry no Action suffix"* |
| Templates, theme definitions and blocks are final with one entry point | `tests/Arch/ConventionsTest.php` |
| Public views escape their output | *"public site views never use unescaped output"* |
| A block view's `@props` are its stored data keys | *"page block views declare their props exactly as the stored data keys them"* |
| A block view uses the section shell and `.site-*` classes, never utility literals or DaisyUI components | *"every page block view renders through the shared section shell"*, *"the page-block views type through the shared site-* classes, never utility literals"* |
| Editor styles stay in stylesheets with `.pe-` and `.pc-` prefixes | *"the builder views keep their styles in stylesheets, not inline"* |
| The marketing copy has the same keys in both languages | *"both languages of the marketing site carry exactly the same keys"* |
| Braces, constructor promotion and the rest of the code style | Pint and Rector (`composer test:lint`) |
| Every parameter and return is typed | `composer test:type-coverage`, which must be 100% |
| No deprecated Filament API | FilaCheck (`composer test:lint`) |
| Every line of `app/` is covered | `composer test:unit`, which must be exactly 100% |
| Editor and site TypeScript | `tsc --noEmit` and the front-end linter |
| CLAUDE.md, rules, skills and docs name only what exists | `scripts/check-agent-docs.mjs` (`composer test:lint`) |
| The other rules in `.ai/rules/` | review only |

The project Stop hook (`scripts/agent-gate.mjs`) runs what `composer test:lint` runs, plus `tests/Arch`, before a turn ends, in the checkout the session works in. It blocks on a failure once and lets the same failure through the second time, because another session may share the tree. A failure that keeps changing is let through after three blocks. PHPStan, type coverage and the coverage run are CI only.

A rule that is review only and gets broken twice becomes a check: an arch test, a lint, or a line in `scripts/check-agent-docs.mjs`, proven to fail on the mistake before the fix lands. Then it gets a row here.

## Landing a change

- Work on a branch off `develop`. How a change is committed and opened as a pull request here is in `.agents/playbooks/opening-a-pr.md`, which extends pstack's playbook of the same name.
- A push or pull request to `develop` or `main` runs `.github/workflows/lint.yml` (`composer test:lint`, `composer test:types`, the front-end tests, the build, the browser suite) and `.github/workflows/tests.yml` (type coverage and the Pest suite).
- `composer lint` fixes the Rector, Pint and front-end lint failures the Stop hook reports, and `vendor/bin/filacheck --fix` fixes FilaCheck's. An arch test or an agent-docs failure is fixed by hand. `composer lint` runs Rector before Pint on purpose: Pint has to format what Rector rewrote.
- Load the `deploying-to-cloud` skill before running the Laravel Cloud CLI.
