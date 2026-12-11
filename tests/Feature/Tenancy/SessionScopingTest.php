<?php

declare(strict_types=1);

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\DB;

/**
 * The sessions table is shared by every tenant and the central site, so RLS
 * scopes it like any tenant table: a row carries the tenant whose request wrote
 * it, filled by the column's default from `my.current_tenant`.
 */
test('a session written on a tenant site belongs to that tenant and is invisible to another', function (): void {
    config()->set('session.driver', 'database');

    $acme = Tenant::factory()->withDomain('acme')->create();
    $globex = Tenant::factory()->withDomain('globex')->create();

    $this->get(sprintf('http://acme.%s/', $this->centralDomain()));

    expect(DB::table('sessions')->sole()->tenant_id)->toBe($acme->id)
        ->and($this->runInTenant($acme, fn (): int => DB::table('sessions')->count()))->toBe(1)
        ->and($this->runInTenant($globex, fn (): int => DB::table('sessions')->count()))->toBe(0);
});

test('a session written on the central site belongs to no tenant', function (): void {
    config()->set('session.driver', 'database');

    $this->get(sprintf('http://%s/admin/login', $this->centralDomain()))->assertOk();

    expect(DB::table('sessions')->sole()->tenant_id)->toBeNull();
});

test('the tenant panel refuses a session scoped to another tenant', function (): void {
    $acme = Tenant::factory()->withDomain('acme')->create();
    Tenant::factory()->withDomain('globex')->create();

    // A super admin may open any panel, so a refusal here can only come from
    // the session's tenant, not from panel access.
    $this->actingAs(User::factory()->superAdmin()->create())
        ->withSession(['_tenant_id' => $acme->id])
        ->get(sprintf('http://globex.%s/admin', $this->centralDomain()))
        ->assertForbidden();
});

test('the Livewire update route refuses a session scoped to another tenant', function (): void {
    $acme = Tenant::factory()->withDomain('acme')->create();
    Tenant::factory()->withDomain('globex')->create();

    $this->withoutMiddleware(PreventRequestForgery::class)
        ->withSession(['_tenant_id' => $acme->id])
        ->post(sprintf('http://globex.%s/livewire/update', $this->centralDomain()), ['components' => []])
        ->assertForbidden();
});
