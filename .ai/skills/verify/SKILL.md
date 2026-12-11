---
name: verify
description: >-
  Prove an ezsite.app change in the real app: drive a tenant's public site, the tenant panel or the central site in
  a real Chromium against the built assets and a real Postgres with RLS, capture screenshots, and read every write
  back from the database. Use when a change has to be shown working rather than tested, when asked to run,
  screenshot or check a page, after a Blade, CSS, TypeScript or Livewire change, or when a browser result
  contradicts the code.
---

# Verify in the running app

The harness is the browser suite's own: Pest's browser plugin serves this application in-process, on the
`ezsite_testing` database, and drives Chromium through Playwright. A drive is a PHP snippet run as one test in
`tests/Browser`, so it gets the tenancy, session and asset setup of `tests/Pest.php`. Tests and their conventions
are the `pest-testing` skill; this skill is for proof.

| File | Read it when |
|---|---|
| [features/README.md](features/README.md) | choosing what to drive for a feature, and what proves it |
| `.ai/skills/pest-testing/SKILL.md`, "The browser suite" | a drive hangs, a tenant URL lands on the central domain, or an asset fails to load |

Do not use `vendor/bin/pest --agent` here. It writes its test to the system temp directory, where none of the
directory-scoped setup in `tests/Pest.php` applies: the cache store stays `array`, which tenancy rejects, and
`app.url` stays the central domain.

## What counts as proof

- The user's real path. The step under test goes through the page: a click, typed input, a submitted form. A
  factory may build the starting state (a tenant, a business, a page), never perform the step under test.
- A before and an after. For a fix, the same snippet fails on the old code and passes on the new. For a look, a
  screenshot of each.
- A write is read back from the database inside the tenant: `$this->runInTenant($tenant, fn () => ...)`. A
  thank-you message or a notification alone is not a read-back.
- `->assertNoJavaScriptErrors()` on every page driven. A page that renders and throws is a failure.
- Not proof: a passing Feature test for a layout, CSS or TypeScript question; a drive taken while doctor's
  `build` line was not PASS.

## Launch

There is no server to start. The only thing to build is the assets, because the browser loads `public/build`:

```bash
npm run build
```

Run it again after any change under `resources/`. It took 2 seconds here.

## Doctor

```bash
node .ai/skills/verify/tools/doctor.mjs
```

Run it before the first drive and whenever a result looks wrong. It is read-only and exits 1 on a FAIL.

- `build`: the bundle is newer than every file under `resources/`. A FAIL means the browser would run the code
  from before your change.
- `database`: Postgres answers. The suite has no SQLite fallback.
- `chromium`: Playwright's Chromium is downloaded.
- `in-use`: no other Pest run. Every non-parallel run shares `ezsite_testing` and truncates it between tests, so
  two at once corrupt each other. Never drive on a FAIL here: wait for the other run.
- `scratch`: no `Verify*Test.php` left in `tests/Browser` by a drive that was killed.

## Drive

Write the snippet to a file outside the repo and run it:

```bash
.ai/skills/verify/tools/drive.sh /path/to/snippet.php
```

The snippet is the body of one test: plain statements, no `<?php`, no `use`, every class fully qualified. `$this`
is the browser test case, so the helpers of `tests/Concerns/InteractsWithTenancy.php` and
`tests/Concerns/VisitsTenantPages.php` are there:

- `\App\Models\Tenant::factory()->withDomain('verify')->create()` makes a tenant on `verify.localhost`.
- `$this->createTenantBusiness($tenant, [...])` and `$this->createTenantPage($tenant, $blocks)` build its site.
- `$this->tenantUrl($tenant, '/path')` is the only way to a tenant page. A relative `visit('/')` lands on the
  central domain.
- `$this->actingAs(\App\Models\User::factory()->memberOf($tenant)->create())` signs in for the tenant panel.
- `$this->runInTenant($tenant, fn () => ...)` reads a tenant's rows back under RLS.

Select by what a user sees or a stable hook: a button's text in `press()`, a field's `name` in `type()`, a
`data-*` attribute. The two snippets in `features/` are complete, working examples.

The database starts empty on every drive and is truncated by the next one. Nothing a drive creates survives it.

## Evidence

Take a screenshot with `->screenshot(fullPage: true, filename: 'verify-<feature>-<step>')`, always passing
`filename:` by name. The browser plugin writes it to `tests/Browser/Screenshots/` and empties that folder when the
next run starts, so `drive.sh` moves each run's screenshots to `storage/app/verify/<time>/`, which git ignores, and
prints that path on its last line. A failed drive leaves the plugin's own `it_verify.png` there, taken at the
failure. Read the PNG before reporting a result. `dump()` in the snippet prints into the run's output: use it for
the value read back.

A full-page screenshot does not load `loading="lazy"` images below the fold. Scroll first, or expect empty bands.

## Cleanup

`drive.sh` deletes its scratch test on exit, including when it is interrupted. The evidence folders under
`storage/app/verify/` stay until you delete them. If doctor's `scratch` line fails, delete the named file once no drive is running. There is no process to stop and no port
to free: the server lives and dies with the test.
