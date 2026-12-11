<?php

declare(strict_types=1);

namespace App\Tenancy;

use Illuminate\Database\Connection;
use RuntimeException;

/**
 * Refuses an INSERT, UPDATE or DELETE on an RLS-protected table that is about
 * to run on the central connection.
 *
 * The central role bypasses RLS, so such a statement changes the rows of every
 * tenant. RequiresTenantContext catches a model write made with no tenant, but a
 * query-builder `update()`, `delete()`, `insert()` or `upsert()` fires no model
 * event, and a model loaded before `tenancy()->initialize()` keeps the central
 * connection and writes on it even inside a tenant. Checking the SQL on the
 * connection it runs on covers all three. Inside a tenant the default
 * connection is `tenant`, so a correct write never reaches this check.
 *
 * The table is looked up in `pg_class.relrowsecurity` on every central write
 * rather than cached: `tenants:rls` enables RLS after each migration, and a
 * cache built earlier in the same process (the test suite migrates once per
 * worker, then runs) would miss every table and let the write through.
 * An arch rule against builder writes was rejected because it cannot tell a
 * write inside RunInTenant from one outside it.
 *
 * @see RunInTenant the sanctioned way to write tenant data from central context
 */
final readonly class RefuseUnscopedTenantWrite
{
    private const string WRITE = '/^\s*(?:insert\s+into|update|delete\s+from)\s+((?:"[^"]+"|\w+)(?:\.(?:"[^"]+"|\w+))?)/i';

    /**
     * RLS-scoped tables the central site writes rows of its own into. A session
     * started on the central domain is stored on the central connection with a
     * null tenant_id, which no tenant can read, and session garbage collection
     * deletes expired rows from there.
     */
    private const array SHARED = ['sessions'];

    public function handle(string $query, Connection $connection): void
    {
        if (preg_match(self::WRITE, $query, $match) !== 1 || in_array(mb_trim($match[1], '"'), self::SHARED, true)) {
            return;
        }

        $protected = $connection->scalar(
            'select relrowsecurity from pg_class where oid = to_regclass(?)',
            [$match[1]],
        );

        if ($protected === true) {
            throw new RuntimeException(sprintf(
                '%s is RLS-scoped and cannot be written on the central connection, which bypasses RLS. '
                .'Write it inside RunInTenant through a model or query loaded there (see docs/tenant-write-context.md).',
                mb_trim($match[1], '"'),
            ));
        }
    }
}
