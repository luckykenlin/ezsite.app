---
name: tenancy
description: >-
  How this project isolates tenants: one Postgres database, row-level security and stancl/tenancy version 4
  (dev-master, not yet released). Load it before adding or changing a table that holds tenant data, writing tenant
  data from a job, command, webhook or the central panel, adding a route that tenants reach, touching domains,
  sessions, cache, queues or tenant file storage, changing config/tenancy.php or TenancyServiceProvider, or writing
  any stancl/tenancy API from memory. Load it too when a query returns another tenant's rows or no rows, or fails
  with "row-level security" or "permission denied".
---

# Tenancy

The package is `stancl/tenancy` at `dev-master`. That is version 4, which has no tagged release, and what a model
remembers is version 3. Before writing one of its APIs, read [references/v4.md](references/v4.md): the names that
changed, and which page of the official documentation to read for which change.

This file holds what the code does not say by itself: consequences, the order of steps, and traps. For how a
thing is wired, read `config/tenancy.php`, `app/Providers/TenancyServiceProvider.php` and `app/Tenancy/`.

## What isolates what

- One database, two roles. Outside a tenant, queries run on the `pgsql` connection as the central role, which
  bypasses RLS and sees every tenant. `tenancy()->initialize($tenant)` makes `tenant` the default connection: the
  RLS role, with the session variable `my.current_tenant` set.
- Inside a tenant, a policy scopes reads and writes alike. A row carrying another tenant's `tenant_id` is refused
  with `new row violates row-level security policy`.
- On the central connection nothing is scoped: a write with any `tenant_id` succeeds. The classes in
  `app/Tenancy/` exist to close that hole, as "Write tenant data from outside a tenant request" explains.
- A table with no policy is open to every tenant, for reads and writes.

## Add a table that holds tenant data

1. Give it its own non-nullable `tenant_id` foreign key to `tenants`, indexed (a plain index, or a unique or
   composite index that leads with `tenant_id`), even when it could reach `tenants` through a parent. The policy
   is then a flat comparison and not a subquery through the parent. Copy the column from
   `database/migrations/2026_07_26_205646_create_leads_table.php`.
2. Migrate. The policy is generated from the foreign-key graph. Never write one by hand.
3. Put `App\Tenancy\RequiresTenantContext` on the model, and set `tenant_id` in the code that creates the row
   (`tenant('id')`). No trait fills it and no global scope reads it.
4. Run `tests/Feature/Tenancy/RlsPolicyTest.php`. It fails for a table with no policy, for a policy that goes
   through a parent, and for a model without the trait.

A table that holds no tenant data goes in that test's `$exempt` list with its reason. `->comment('no-rls')` on a
foreign key takes the table out of scoping altogether. It is for a column that has to be readable before a tenant
is known (`domains.tenant_id`, `tenant_user.tenant_id`), never for tenant data.

What a policy does not cover:

- A foreign key check bypasses RLS, so any column but `tenant_id` can point at another tenant's row
  (`locations.business_id`). Validate an id that comes from input inside the tenant, where `exists` is scoped.
- A foreign key action bypasses RLS. `ON DELETE CASCADE` from a table without a policy deletes rows of every
  tenant.
- A unique index is checked across all tenants. Make it `(tenant_id, <column>)`, or one tenant's value blocks
  another's and reveals that it exists.
- `TRUNCATE` is revoked from the RLS role and fails with `permission denied`. Truncate on the central connection.

What makes policy generation throw, and with it the migration that triggered it: a recursive or cyclic foreign
key with no other path to `tenants`, a composite foreign key, a malformed `rls <table>.<column>` comment, and a
table name longer than 45 bytes (the policy's name has to fit in Postgres's 63). *"rls policy generation succeeds
for the current schema"* catches these in CI.

## Change a column that a policy uses

Postgres will not change the type of, or drop, a column a policy references, and Laravel's `->change()` always
restates the type. Call `tenancy()->dropRLSPolicies('<table>')` at the top of the migration. The policy is written
again when the migration ends.

## Write tenant data from outside a tenant request

A job, a command, a webhook, an AI tool and the central panel have no tenant. Wrap the write in
`App\Tenancy\RunInTenant`; a queued job extends `App\Jobs\TenantAware` and gets that for free.

- A write to an RLS-protected table on the central connection throws. `RequiresTenantContext` refuses a model
  write with no tenant (`create()`, `save()`, `update()`, `delete()` on an instance). `RefuseUnscopedTenantWrite`,
  hooked in front of every statement on the central connection by `TenancyServiceProvider`, refuses the rest: a
  builder `update()`, `delete()`, `insert()` or `upsert()`, a raw `DB::update()`, and a write inside a tenant
  through `DB::connection('pgsql')` or through a model loaded before the tenant was initialized. Load the model
  inside `RunInTenant`. The guard reads the statement's first words, so raw SQL that starts with a comment,
  `WITH`, `MERGE`, `UPDATE ONLY` or `EXPLAIN` gets past it: the query builder never writes those. `sessions` is
  its one exception, because the central site stores its own sessions there.
- Work for all tenants (a nightly clean-up) is one `TenantAware` job per tenant, dispatched by a command that reads
  the tenant ids on the central connection. It is never one statement across tenants. A job dispatched with no
  tenant carries none: the queue bootstrapper only restores a tenant that was current at dispatch.
- Finish the work inside the callback and return a scalar or an id. A model returned from it holds the `tenant`
  connection, which is purged on the way out.
- `tenancy()->initialize()` with the tenant that is already current does not run the bootstrappers again.
  `tenancy()->reinitialize()` does.

Why it is built this way: `docs/tenant-write-context.md`.

## Add a route

- Two routes with the same method and path overwrite each other unless one is bound to a domain, and
  `tenancy.default_route_mode` does not prevent it. Wrap a central route that shares a path with a tenant route
  in `Route::domain(config('tenancy.identification.central_domains')[0])`.
- A URL served on both kinds of domain (Livewire's update route, upload previews) takes the `universal`
  middleware flag and the identification middleware, as `TenancyServiceProvider::boot()` shows. A package route
  that reads tenant data needs the same: the Curator media route is patched there.

## See what RLS is doing

```bash
php artisan tinker --execute 'dump(app(config("tenancy.rls.manager"))->shortestPaths());'   # the path per table
php artisan tinker --execute 'dump(app(config("tenancy.rls.manager"))->generateQueries());' # the policy SQL
php artisan tenants:rls --force                                                              # recreate every policy
php artisan tenant:tinker <tenant-id>                                                        # tinker inside a tenant
```

`tenants:migrate`, `tenants:migrate-fresh`, `tenants:rollback` and `tenants:seed` assume a database per tenant.
Do not run them here.

## Traps

- `Tenant` keeps `HasDatabase` although no tenant has a database: the RLS bootstrapper only accepts a
  `TenantWithDatabase`.
- The cache bootstrapper throws on the `array` store. That is why tests run on the `database` store, and why a
  test written outside `tests/` cannot initialize a tenant.
- A `Domain` that was just saved carries a `tenant` key in `toArray()`: the package's resolver-cache listener
  loads the relation on `saved`, and `refresh()` keeps it. Fetch the row again with `findOrFail()` in a shape test.
- The official page on single-database tenancy says to add `BelongsToTenant` to models and to remove
  `DatabaseSessionBootstrapper`. Both are wrong here: isolation is RLS alone, and the session bootstrapper is
  required with it.
- `sessions` is RLS-scoped, as the version 4 session-scoping page prescribes. Its nullable `tenant_id` has no
  writer in PHP: its default reads `my.current_tenant`, so a tenant request's session belongs to that tenant and a
  central-site session gets null. `DatabaseSessionBootstrapper` must stay after `PostgresRLSBootstrapper`, or the
  session is written on the central connection with a null `tenant_id` that the tenant then cannot read, and no
  one stays logged in. `ScopeSessions` sits on every tenant route, the panel and the Livewire update route.
- Tests: the `pest-testing` skill. Its "One backend" section says when RLS is visible in a test, and
  `.ai/skills/pest-testing/references/model-tests.md` what a new tenant-owned model needs.
