# Why the suite is built this way, and how it fails

## Truncation, not `migrate:fresh` and not transactions

The schema is migrated once per worker and every test starts with a truncate of every table but `migrations`.
`migrate:fresh` per test was tried first: its set-up, the migrations plus the `tenants:rls` run that follows
them, was almost the whole runtime. Transactions are wrong here: tenancy runs its queries on a separate
connection under the restricted RLS role, so a transaction opened on the superuser connection would neither
cover nor roll back what that one writes, and the isolation tests would quietly stop testing anything.
Truncation does not care which connection wrote a row.

## The worker count is capped by Postgres, not by CPU

Each worker holds several connections (pgsql, tenant, tenant_host, the database cache) and all workers peak
together at start-up. Past the server's `max_connections` the suite dies with `FATAL: sorry, too many clients
already`. That is why `test:unit` pins `--processes`: read the current value in `composer.json`. If the error
returns, raise `max_connections`, and measure before raising the pin.

## `--tia` reports a false coverage drop after a refactor

The Tia (test impact analysis) graph lives **outside the repo**, in
`~/.pest/tia/<project-hash>/`, so it never shows in `git status`. After files
move, get renamed, change namespace, or gain/lose tests, the graph goes stale
and the gate reports a **false** coverage drop while every test still passes
(seen twice: `91.3%` then `88.9%` where the truth was `100.0%` both times).

The files Tia lists as under-covered are exactly the ones whose test mapping
changed. Confirm with a non-Tia run — if that says 100% and `--tia` does not,
the graph is stale, not the tests — then fix it with `composer test:tia:clear`
(or `rm -rf ~/.pest`) **followed by `composer test:tia:baseline`**. Since pest
v5.1 a run with an active coverage report skips Tia recording ("an active
coverage report narrows the edges it could record"), so the baseline must come
from that plain `--tia` run; without it, narrowing never comes back and every
`test:unit` runs the whole suite. The first `test:unit` after the baseline
still runs everything (it records the coverage side); from the second run on
an unchanged tree finishes in seconds.
