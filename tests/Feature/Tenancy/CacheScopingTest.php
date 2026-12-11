<?php

declare(strict_types=1);

use App\Models\Tenant;
use Illuminate\Support\Env;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Request;

test('the default cache store is tenant-scoped even when CACHE_STORE is unset', function (): void {
    // The variable as an environment without it would leave it: phpunit.xml sets
    // it, and Laravel's immutable env repository cannot clear what it did not load.
    $previous = [Env::get('CACHE_STORE'), Request::server('CACHE_STORE') ?? null, getenv('CACHE_STORE')];
    unset($_ENV['CACHE_STORE'], $_SERVER['CACHE_STORE']);
    putenv('CACHE_STORE');

    try {
        expect(Env::get('CACHE_STORE'))->toBeNull();

        config(['tenancy' => require config_path('tenancy.php')]);
    } finally {
        [$_ENV['CACHE_STORE'], $_SERVER['CACHE_STORE']] = $previous;
        putenv('CACHE_STORE='.$previous[2]);
    }

    $tenant = Tenant::factory()->create();

    $this->runInTenant($tenant, fn (): bool => Cache::put('probe', 'tenant value'));

    expect(DB::table('cache')->where('key', 'like', '%tenant_'.$tenant->id.'_probe')->exists())->toBeTrue()
        ->and(Cache::get('probe'))->toBeNull();
});
