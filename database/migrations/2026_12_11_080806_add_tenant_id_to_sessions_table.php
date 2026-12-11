<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Scopes the shared sessions table with RLS, as the version 4 session-scoping
 * documentation prescribes for single-database tenancy: `tenants:rls` writes a
 * policy for it once it has a foreign key to tenants.
 *
 * No model writes this table, so the column fills itself from the session
 * variable the RLS bootstrapper sets. A session written on the central site
 * runs on the central connection, where the variable is unset, and gets null:
 * it belongs to no tenant and no tenant can read it.
 *
 * Its own migration, not a column in create_users_table, because the foreign
 * key needs the tenants table, which that migration runs before.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sessions', function (Blueprint $table): void {
            $table->string('tenant_id')->nullable()->index();
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnUpdate()->cascadeOnDelete();
        });

        DB::statement(sprintf(
            "ALTER TABLE sessions ALTER COLUMN tenant_id SET DEFAULT current_setting('%s', true)",
            Config::string('tenancy.rls.session_variable_name'),
        ));
    }

    public function down(): void
    {
        // Postgres will not drop a column a policy uses.
        tenancy()->dropRLSPolicies('sessions');

        Schema::table('sessions', function (Blueprint $table): void {
            $table->dropColumn('tenant_id');
        });
    }
};
