<?php

declare(strict_types=1);

use App\Models\SiteSetting;
use App\Models\Tenant;
use Illuminate\Support\Facades\DB;
use Tests\Fixtures\CreateSiteSettingForTenant;

test('the guard rejects writing an RLS-scoped model in central context', function (): void {
    $tenant = Tenant::factory()->create();

    // No tenancy initialized: tenant() is null, so the write would land under the
    // BYPASSRLS central connection with no scope — the guard must fail loud.
    expect(fn () => SiteSetting::query()->create(['tenant_id' => $tenant->id]))
        ->toThrow(RuntimeException::class);
});

test('a query-builder write to an RLS-scoped table is refused in central context', function (Closure $write): void {
    $tenantA = Tenant::factory()->create();
    $tenantB = Tenant::factory()->create();

    foreach ([$tenantA, $tenantB] as $tenant) {
        $this->runInTenant($tenant, fn (): SiteSetting => SiteSetting::query()->create(['tenant_id' => $tenant->id]));
    }

    $before = DB::table('site_settings')->orderBy('id')->get()->toJson();

    expect(fn () => $write($tenantA))
        ->toThrow(RuntimeException::class, 'site_settings is RLS-scoped')
        ->and(DB::table('site_settings')->orderBy('id')->get()->toJson())->toBe($before);
})->with([
    'update' => fn (): int => SiteSetting::query()->update(['updated_at' => now()->addDay()]),
    'delete' => fn (): int => SiteSetting::query()->delete(),
    'insert' => fn (): bool => DB::table('site_settings')->insert(['tenant_id' => Tenant::factory()->create()->id]),
    'upsert' => fn (Tenant $tenant): int => SiteSetting::query()->upsert(
        [['tenant_id' => $tenant->id, 'updated_at' => now()->addDay()]],
        ['tenant_id'],
    ),
    'raw statement' => fn (): int => DB::update('update site_settings set updated_at = now()'),
]);

test('a write sent to the central connection is refused inside a tenant too', function (): void {
    $tenantA = Tenant::factory()->create();
    $tenantB = Tenant::factory()->create();

    foreach ([$tenantA, $tenantB] as $tenant) {
        $this->runInTenant($tenant, fn (): SiteSetting => SiteSetting::query()->create(['tenant_id' => $tenant->id]));
    }

    $loadedCentrally = SiteSetting::query()->where('tenant_id', $tenantB->id)->sole();

    $this->runInTenant($tenantA, function () use ($loadedCentrally): void {
        expect(fn (): int => DB::connection('pgsql')->table('site_settings')->update(['updated_at' => now()->addDay()]))
            ->toThrow(RuntimeException::class, 'site_settings is RLS-scoped')
            ->and(fn (): bool => $loadedCentrally->delete())
            ->toThrow(RuntimeException::class, 'site_settings is RLS-scoped');
    });

    expect(DB::table('site_settings')->count())->toBe(2);
});

test('a query-builder write runs inside a tenant and only on that tenant', function (): void {
    $tenantA = Tenant::factory()->create();
    $tenantB = Tenant::factory()->create();

    foreach ([$tenantA, $tenantB] as $tenant) {
        $this->runInTenant($tenant, fn (): SiteSetting => SiteSetting::query()->create(['tenant_id' => $tenant->id]));
    }

    $deleted = $this->runInTenant($tenantA, fn (): int => SiteSetting::query()->delete());

    expect($deleted)->toBe(1)
        ->and(DB::table('site_settings')->pluck('tenant_id')->all())->toBe([$tenantB->id]);
});

test('a query-builder write to a central table still runs in central context', function (): void {
    $tenant = Tenant::factory()->create();

    expect(DB::table('tenants')->where('id', $tenant->id)->update(['name' => 'Renamed']))->toBe(1);
});

test('the central connection is guarded once however often it reconnects', function (): void {
    $tenant = Tenant::factory()->create();

    DB::purge('pgsql');
    DB::reconnect('pgsql');
    DB::reconnect('pgsql');

    DB::enableQueryLog();
    DB::table('tenants')->where('id', $tenant->id)->update(['name' => 'Renamed']);
    $checks = array_filter(DB::getQueryLog(), fn (array $q): bool => str_contains($q['query'], 'pg_class'));
    DB::disableQueryLog();

    expect($checks)->toHaveCount(1)
        ->and(fn () => SiteSetting::query()->delete())->toThrow(RuntimeException::class, 'site_settings is RLS-scoped');
});

test('RunInTenant writes land under the target tenant and are isolated from others', function (): void {
    $tenantA = Tenant::factory()->create();
    $tenantB = Tenant::factory()->create();

    $settingId = $this->runInTenant($tenantA, fn (): int => SiteSetting::query()->create([
        'tenant_id' => $tenantA->id,
    ])->getKey());

    $visibleToA = $this->runInTenant($tenantA, fn (): bool => SiteSetting::query()->whereKey($settingId)->exists());
    $visibleToB = $this->runInTenant($tenantB, fn (): bool => SiteSetting::query()->whereKey($settingId)->exists());

    expect($visibleToA)->toBeTrue()
        ->and($visibleToB)->toBeFalse();
});

test('RunInTenant reverts the context even when the callback throws', function (): void {
    $tenant = Tenant::factory()->create();

    expect(fn () => $this->runInTenant($tenant, function (): void {
        throw new RuntimeException('boom');
    }))->toThrow(RuntimeException::class, 'boom')
        ->and(tenant())->toBeNull();
});

test('RunInTenant restores the previous tenant context when nested', function (): void {
    $tenantA = Tenant::factory()->create();
    $tenantB = Tenant::factory()->create();

    $this->runInTenant($tenantA, function () use ($tenantA, $tenantB): void {
        expect(tenant()->getTenantKey())->toBe($tenantA->getTenantKey());

        $this->runInTenant($tenantB, function () use ($tenantB): void {
            expect(tenant()->getTenantKey())->toBe($tenantB->getTenantKey());
        });

        // Nested revert restores A, not central.
        expect(tenant()->getTenantKey())->toBe($tenantA->getTenantKey());
    });

    expect(tenant())->toBeNull();
});

test('a TenantAware job dispatched from central writes to the target tenant', function (): void {
    $tenantA = Tenant::factory()->create();
    $tenantB = Tenant::factory()->create();

    // Central context, as a cron/webhook dispatch would be.
    expect(tenant())->toBeNull();

    dispatch_sync(new CreateSiteSettingForTenant($tenantA->id));

    // Context is restored after the job, and the row is scoped to tenant A only.
    expect(tenant())->toBeNull();

    $countA = $this->runInTenant($tenantA, fn (): int => SiteSetting::query()->count());
    $countB = $this->runInTenant($tenantB, fn (): int => SiteSetting::query()->count());

    expect($countA)->toBe(1)
        ->and($countB)->toBe(0);
});
