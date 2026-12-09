<?php

declare(strict_types=1);

use App\Models\SiteSetting;
use App\Models\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

it('wraps every page in default chrome as soon as the tenant has a business and a location', function (): void {
    $tenant = Tenant::factory()->withDomain('acme')->create();
    $this->createTenantBusiness($tenant, ['name' => 'Corner Cafe'], 1);
    $this->createTenantPage($tenant, [
        ['type' => 'hero', 'data' => ['variant' => 'arch', 'heading' => 'Welcome']],
    ]);

    $this->get(sprintf('http://acme.%s/', $this->centralDomain()))
        ->assertOk()
        ->assertSee('Welcome')
        ->assertSee('site-nav-studio', false) // default header (studio variant)
        ->assertSee('site-footer-card', false) // default footer (card variant)
        ->assertSeeInOrder(['site-nav', 'Welcome', 'site-footer-card'], false);
});

it('renders the saved chrome configuration instead of the defaults', function (): void {
    $tenant = Tenant::factory()->withDomain('acme')->create();
    $this->createTenantBusiness($tenant, ['name' => 'Corner Cafe'], 1);
    $this->runInTenant($tenant, fn (): SiteSetting => SiteSetting::factory()
        ->withHeader()
        ->withFooter()
        ->create(['tenant_id' => $tenant->id]));
    $this->createTenantPage($tenant, [
        ['type' => 'hero', 'data' => ['variant' => 'arch', 'heading' => 'Welcome']],
    ]);

    $this->get(sprintf('http://acme.%s/', $this->centralDomain()))
        ->assertOk()
        ->assertSee('Saved nav link') // saved header (centered variant)
        ->assertDontSee('site-nav-studio', false)
        ->assertSee('Saved footer note'); // saved footer (card variant)
});

/*
 * Guards the `scoped` container binding on SiteChrome (AppServiceProvider) by its
 * consequence rather than by instance identity: the main layout resolves the class
 * once per slot, so losing the scoped registration would silently double the
 * settings query on every page view. Mirrors BindResolutionTest.
 */
it('resolves the chrome for both slots from a single settings query', function (): void {
    $tenant = Tenant::factory()->withDomain('acme')->create();
    $this->createTenantBusiness($tenant, ['name' => 'Corner Cafe'], 1);
    $this->runInTenant($tenant, fn (): SiteSetting => SiteSetting::factory()
        ->withHeader()
        ->withFooter()
        ->create(['tenant_id' => $tenant->id]));
    $this->createTenantPage($tenant, [
        ['type' => 'hero', 'data' => ['variant' => 'arch', 'heading' => 'Welcome']],
    ]);

    $settingQueries = 0;
    DB::listen(function ($query) use (&$settingQueries): void {
        if (Str::contains($query->sql, 'from "site_settings"')) {
            $settingQueries++;
        }
    });

    $this->get(sprintf('http://acme.%s/', $this->centralDomain()))
        ->assertOk()
        ->assertSee('Saved nav link')
        ->assertSee('Saved footer note');

    expect($settingQueries)->toBe(1);
});

it('renders no chrome and logs nothing for a tenant without a business', function (): void {
    Log::spy();

    $tenant = Tenant::factory()->withDomain('acme')->create();
    $this->createTenantPage($tenant, [
        ['type' => 'hero', 'data' => ['variant' => 'arch', 'heading' => 'Welcome']],
    ]);

    $this->get(sprintf('http://acme.%s/', $this->centralDomain()))
        ->assertOk()
        ->assertSee('Welcome')
        ->assertDontSee('site-nav')
        ->assertDontSee('site-footer-title');

    Log::shouldNotHaveReceived('warning');
});
