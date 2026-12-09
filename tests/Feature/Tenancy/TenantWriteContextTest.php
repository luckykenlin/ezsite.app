<?php

declare(strict_types=1);

use App\Models\SiteSetting;
use App\Models\Tenant;
use Tests\Fixtures\CreateSiteSettingForTenant;

test('the guard rejects writing an RLS-scoped model in central context', function (): void {
    $tenant = Tenant::factory()->create();

    // No tenancy initialized: tenant() is null, so the write would land under the
    // BYPASSRLS central connection with no scope — the guard must fail loud.
    expect(fn () => SiteSetting::query()->create(['tenant_id' => $tenant->id]))
        ->toThrow(RuntimeException::class);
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
