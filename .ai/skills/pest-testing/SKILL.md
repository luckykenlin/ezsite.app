---
name: pest-testing
description: "Write and organize Pest 5 tests for this project. Activate whenever a test is written, edited, fixed, or refactored — including tests that broke after a code change, adding assertions or datasets, converting PHPUnit to Pest, TDD, browser/smoke tests, arch tests, and when the CI coverage gate (--exactly=100.0) fails or you're deciding where a test belongs. Covers the all-Postgres backend, the type-first tests/ folder taxonomy (Unit vs Feature, mirroring app/ and grouped by concern), naming conventions, the InteractsWithTenancy trait, factory states, datasets, arch tests, Livewire/Filament component tests, Tia (--tia), the per-model test template (relations, side-effects, casts, constraints, `to array`), and the 100% coverage requirement. Do not use for factories, seeders, migrations, controllers, models, or non-test PHP code."
metadata:
  author: ezsite
---

# Pest Testing

This skill is the **single source of truth** for test layout and conventions.
`CLAUDE.md` and the `tenancy` skill only point here — when the test setup
changes, update this file and leave those as pointers, so the three don't drift.
The file's home is `.ai/skills/`, for the reason `.ai/rules/skills.md` gives.

This project runs Pest with a **hard 100% code-coverage gate**. Every runtime
line must be exercised by a test or `composer test:unit` (and therefore CI)
fails. Before finishing any change to `app/`, add or update tests so coverage
stays at 100%.

**Coverage is a floor, not the goal.** The gate counts lines, not value — cover
each line by exercising real behavior with a real assertion. If a line is only
reachable by contrivance, treat that as a signal to question the code (dead
branch? wrong abstraction?), not a license to paint it green with a hollow
`expect(true)->toBeTrue()`. A defensible defensive branch deserves a test that
documents *why* it exists (see the rollback guard in `RlsPolicyTest`).

## Running

Iterate with `php artisan test --compact <path>` or `--filter=<name>`, never the whole suite. The gates and what
each runs are in `composer.json` and CLAUDE.md's Commands. `tests/Browser` is left out of `<testsuites>` in
`phpunit.xml`, which keeps it out of `test:unit` and `test:type-coverage` without a flag: keep it that way.

When the coverage run fails it prints `File .. <uncovered lines> / <pct>%` for
each short file (e.g. `Models/Business .. 50, 69 / 80.0%`). The listed line
numbers are exactly what needs covering — write a test that hits those branches.

If the gate reports a coverage drop although every test passes, the Tia graph is stale: see
[references/suite-internals.md](references/suite-internals.md).

### Creating test files

`php artisan make:test --pest {name}` — `{name}` must **not** repeat the suite
directory, or it nests:

- Wrong: `make:test --pest Feature/LeadResourceTest` → `tests/Feature/Feature/…`
- Right: `make:test --pest LeadResourceTest` → `tests/Feature/LeadResourceTest.php`
- Right: `make:test --pest --unit BusinessTest` → `tests/Unit/BusinessTest.php`

Then move it into the correct concern subfolder (see the taxonomy below); the
generator only knows about the two suite roots.

**Do NOT delete tests without approval** — they are core application code.

## One backend: real Postgres + RLS

The **entire** suite runs against a real Postgres database with RLS — the same
engine as production — configured in `tests/Pest.php` and `phpunit.xml`
(`DB_CONNECTION=pgsql`, `DB_DATABASE=ezsite_testing`). There is no sqlite tier.
Each test gets an empty database (one database per parallel token): the schema
is migrated **once per worker process** and every later test starts with a
`TRUNCATE ... RESTART IDENTITY CASCADE` over every table but `migrations`. The
`InteractsWithTenancy` trait, `freezeTime()`, stray-request/process guards, and
the `database` cache store are applied to every test.

**Do not reach for `RefreshDatabase`.** The generic Pest/Laravel advice to use
it does not apply here — this project's `Pest.php` owns the database lifecycle.
Tenancy runs its queries on a second connection under the RLS role, so a
transaction opened on the superuser connection neither covers nor rolls back
what that one writes. Why the suite truncates, and what caps the worker count:
[references/suite-internals.md](references/suite-internals.md).

Two invariants keep this safe, because the schema now outlives a test:

- **No migration may seed rows** — they would be truncated away, so anything a
  test expects to exist must come from a factory or a seeder it calls itself.
- **No test may create its own table** — it would survive into every later test
  in that worker (and trip `RlsPolicyTest`'s "every table is RLS-protected"
  guard). Assert against the real schema instead.

Key mechanic — **the test connection's role bypasses RLS** (`DB_USERNAME=postgres`,
a superuser; even `FORCE ROW LEVEL SECURITY` is bypassed):

- Tests that do NOT call `tenancy()->initialize()` run as that role → they
  read/write every table freely, RLS is invisible to them.
- Tests that call `tenancy()->initialize($tenant)` switch to the restricted RLS
  role → they observe real per-tenant isolation. `afterEach` ends tenancy so the
  role/session can't leak into the next test.

So "does this test need Postgres?" is never the question — everything is
Postgres. The only question is whether it needs to *initialize tenancy* to
exercise RLS.

> **Hard requirement (load-bearing):** the test DB role MUST be a SUPERUSER or
> have BYPASSRLS. Non-tenancy tests create rows in RLS-protected tables
> (pages/locations) without initializing tenancy and depend on bypassing
> RLS; a non-privileged role makes them fail with opaque policy violations.
> `Feature/Tenancy/DatabaseRoleTest` asserts this invariant so the failure is
> loud and self-explaining instead of mysterious.

## Where a test goes

`tests/` mirrors `app/`: `Unit/` for one class with no HTTP or routing (`Unit/Models/{Model}Test.php` mirrors
`app/Models` one to one), `Feature/` for anything through the framework, grouped by concern (`Filament/Central`,
`Filament/Tenant`, `Tenancy`), `Browser/` for Chromium, `Arch/` for convention guards.

`Pest.php` binds the setup to `->in('Feature', 'Unit')`; `Arch/` runs without the
DB setup (arch expectations need no app/DB).

### Where a test belongs (decision order)

1. Testing one class's logic in isolation (no HTTP/routing)? → `Unit/<mirror
   path>`. Model behavior (relations, casts, slug, soft-delete cascade,
   `toArray()` shape, DB constraints) → `Unit/Models/{Model}Test.php`. These run
   as superuser, so they create tenant-scoped rows without initializing tenancy.
2. A flow through the framework (HTTP, Livewire/Filament, events)? → `Feature/`,
   in the concern subfolder that mirrors `app/` (`Filament/Central`,
   `Filament/Tenant`, `Tenancy/`).
3. RLS isolation / identification / panel gating? → `Feature/Tenancy/`, using
   the trait helpers and `tenancy()->initialize()`.

## Naming

- **One subject under test (SUT) per file, named after it**: `LeadResource.php`
  → `LeadResourceTest.php`; `Business.php` → `BusinessTest.php`.
- **Cross-cutting behavior with no single SUT → name by the concern, not the
  models involved**: `RlsIsolationTest`, `DomainIdentificationTest`,
  `PanelAccessTest`. Never bundle models into an `XAndYTest`.
- **`test()`/`it()` descriptions state behavior, not method names**: CRUD reads
  `can <verb> a <noun>`; rules read `<subject> <present-tense behavior>` (e.g.
  `a tenant sees only its own pages`). Don't restate the class name.
- **Match the surrounding file's choice of `test()` vs `it()`** rather than
  switching styles mid-directory.

## Assertion style

- Prefer the specific response assertion over `assertStatus()`:
  `assertSuccessful()` not `assertStatus(200)`, `assertNotFound()` not
  `assertStatus(404)`, `assertForbidden()` not `assertStatus(403)`.
- **A 404 on a tenant domain needs a published page first.** A tenant with
  nothing published answers every unknown path with the coming-soon page at 200
  (`App\Exceptions\RenderComingSoon`), so `assertNotFound()` fails, and a test
  that expects 200 passes for the wrong reason.
- Prefer a Pest 5 validation matcher over a hand-rolled regex where one exists
  (all support `.not`): `toBeEmail()`, `toBeUlid()`, `toBeIpAddress()`,
  `toBeMacAddress()`, `toBeHostname()`, `toBeDomain()`, `toBeBase64()`,
  `toBeHexadecimal()`. `toBeUlid()`/`toBeDomain()` are the useful ones here —
  tenant ids and `Domain->domain`.
- **Don't reach for Mockery to double a first-party class.** Write an anonymous
  class implementing its interface and bind it with `app()->instance()`; hoist a
  double used by more than one file into a `tests/Concerns` trait
  (`MakesStockPhotos` is the reference). Prefer a class's own static `::fake()`
  where it has one (`PageEditorAgent::fake([...])`). Mockery is for framework
  contracts you cannot cheaply implement.
- Reach for a dataset whenever the same body repeats over inputs (validation
  rules, the `tenant_domains` subdomain/custom-domain pair). Datasets are also
  how you cover two tenants — see `one tenant per test` below.

## Shared setup

Put new shared tenancy setup in `Tests\Concerns\InteractsWithTenancy`, which every test uses: not as free
functions in a test file, and not in a nested `Pest.php` (a nested `beforeEach` does not bind in this project).
Read the trait and the factories for the helpers and states that exist before writing set-up by hand. The
`tenant_domains` dataset yields `[$domain, $isCustom]` for the subdomain and custom-domain pair.

## The browser suite and the model template

| File | Read it when |
|---|---|
| [references/browser-suite.md](references/browser-suite.md) | writing or debugging a test in `tests/Browser`, or a browser run hangs |
| [references/model-tests.md](references/model-tests.md) | adding a model, or a test in `tests/Unit/Models` |
| [references/suite-internals.md](references/suite-internals.md) | coverage drops with every test green, `too many clients`, or changing `tests/Pest.php` |

The one browser rule to know without opening the file: assert on the parent window, never on the canvas iframe,
and end every browser test with `->assertNoJavaScriptErrors()`.

## Architecture tests

`tests/Arch/ConventionsTest.php` turns CLAUDE.md conventions into `arch()`
assertions (strict types everywhere, models & actions `final`, actions expose
`handle()` and carry no `Action` suffix, no `dd`/`dump`/`ray`). CLAUDE.md's
"What enforces each rule" table lists them. Add an expectation here when you introduce a
new structural convention rather than relying on review.

## What a test should assert (four standing conventions)

Derived from full audits of the suite; each one names the shape that keeps a
test from degrading into a change detector.

**1. Enum tests assert structural invariants over `::cases()`, never literal
values.** Iterate every case and assert the shape holds — the full variable set
is emitted, values match the expected format, an ordered scale grows
monotonically, a declared default exists in the referenced vocabulary. A new
case is then covered automatically; a test that copies each constant is a
change detector that a new case silently escapes. See
`Unit/Design/TokenScalesTest` (radius/spacing scales), `ColorPaletteTest`
("every palette emits all 12 variables"), and `Unit/Themes/ThemeTest` (every
scheme's `blockVariantDefaults` cross-checked against the theme's own blocks —
a typo there would silently fall back to the wrong layout).

**2. A `scoped` container binding is guarded by its consequence, not its
identity.** `expect(resolve(X))->toBe(resolve(X))` passes identically for
`scoped`, `singleton` and any already-resolved instance, so it cannot catch the
regression that matters: dropping to `bind()` gives every caller its own
instance, and the memoization those classes exist for disappears. The visible
damage is an N+1 on every public page render — `BindResolver` re-queries the
business and locations once per bound block, `SiteChrome` once per chrome slot.
Assert the query count through a real render instead:
`Feature/Filament/Fabricator/BindResolutionTest` (one businesses + one locations
query per page) and `SiteChromeRenderTest`'s "single settings query" test. Both
fail when the binding degrades; the identity assertion does not.

(`scoped` rather than `singleton` is about long-lived processes: the container
only forgets scoped instances in the queue worker between jobs
(`QueueServiceProvider`), and under Octane between requests. Nothing in this app
resolves these two classes off the render path today, so the distinction is
currently defensive — it becomes load-bearing the moment a job renders a page or
reads tenant business data, where a `singleton` would carry one tenant's
memoized rows into the next tenant's job.)

**3. A shared primitive gets a test named after itself.** When several classes
delegate to one helper, test the helper directly and parameterize the
consumers in a single dataset — do not restate its behavior once per consumer.
`Unit/Actions/Pages/FindPageBlockIndexTest` is the reference: one dataset
invokes all four key-addressed actions, so each delegation is still exercised
while the contract lives under the primitive's own name.

**4. Never re-compute the production expression; assert literals or invariants.**
`expect(AddBlock::types())->toBe(array_values(array_diff(array_keys(
BlockRegistry::vocabulary()), ['header', 'footer'])))` restates the method body,
so it passes by construction and can never fail. Write what the answer *is*
(`->toContain('hero', 'offerings')->not->toContain('header')`) or an invariant
that survives a rewrite (`->toHaveSameSize(Theme::NailLuxe->definition()->schemes)`). The
same rule kills `->and($tool->description())->not->toBeEmpty()`: a description
exists to carry ONE load-bearing instruction to the model — pin that clause
(`->toContain('Send only the fields you want to change')`), not its length.
Prompt/instruction copy is otherwise free to evolve.

### Gotcha: scoped instances survive between `$this->get()` calls

Nothing flushes scoped instances at an HTTP request boundary. Under php-fpm none
is needed — each request is a fresh process with a fresh container, so isolation
comes from the process dying. The test harness instead reuses one application
across every request in a test.

So a test that renders, **mutates the data, and renders again** replays the first
render's memoized `BindResolver` / `SiteChrome` and asserts stale values. Prefer
one render per test — that is what production does, and it keeps the test free of
container-lifecycle knowledge. If a test genuinely needs two renders of changed
data, `$this->app->forgetScopedInstances()` between them reproduces the fresh
container a real second request would get.

### Gotcha: one *domained, rendered* tenant per test

A test that renders a tenant site gets ONE tenant. A second
`Tenant::factory()->withDomain('acme')` in the same test throws "The acme domain
is occupied by another tenant" (stancl's `EnsuresDomainIsNotOccupied`), and
giving the second a *different* subdomain gets past that but then **403**s the
request, because the first render's tenancy context is still in play. This bites
whenever you call a `Feature/Filament/Fabricator/*` render helper twice to
compare two outputs (two style presets, linked vs unlinked, before vs after).

Compare via a **dataset** (`->with([...])`) so each case is its own test with its
own tenant. This is a *domain + HTTP render* constraint, not a rule about
`tenancy()->initialize()` — `RlsIsolationTest` legitimately switches between two
domainless tenants inside one test, which is exactly how it proves isolation.

## Factories

- Always create models through factories; never hand-build with `new`.
- Factories self-provide their FKs — `BusinessFactory` makes its own `Tenant`,
  `LocationFactory` makes its own `Tenant` + `Business` (with matching
  `tenant_id`). Pass explicit ids only when a test needs two models to share a
  tenant: `Location::factory()->create(['tenant_id' => $b->tenant_id, 'business_id' => $b->id])`.
- Models are globally unguarded (`nunomaduro/essentials`), so factory `create`
  with arbitrary attributes works; never add `$fillable`/`#[Fillable]`.

## Filament

- This project drives Livewire with the **`Livewire::test(...)`** facade (not
  the `livewire()` helper), plus `callAction`/`fillForm`/`assertHasNoFormErrors`.
- **`Livewire::test(SomeResourcePage::class)` instantiates the component
  directly and BYPASSES the panel's `canAccessPanel` HTTP gate.** So a
  central-panel component test can act as a plain `User::factory()->create()` —
  it does NOT need `->superAdmin()`, and the existing central tests don't use it.
- The `canAccessPanel` gate is a separate concern, exercised at the HTTP level
  in `Feature/Tenancy/PanelAccessTest` (via `$this->get('…/admin')`) — that is
  where `->superAdmin()` / `->memberOf($tenant)` actually matter.
- Tenant-panel component tests still call
  `$this->tenant = $this->actingAsTenantPanelMember()` in `beforeEach` — not for
  panel access, but because the component needs tenancy initialized (RLS active)
  and Filament pointed at the tenant panel with the current tenant set.
- Central-panel resource tests → `Feature/Filament/Central/`; tenant-panel
  resource tests → `Feature/Filament/Tenant/`.
- **Tables are `deferLoading()` panel-wide** (`FilamentServiceProvider`), so a
  table test calls `->call('loadTable')` before `assertCanSeeTableRecords`, or
  it asserts against a table that has not loaded its rows.
