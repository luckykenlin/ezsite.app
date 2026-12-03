<?php

declare(strict_types=1);

use App\Actions\Pages\CachePageEditorPreview;
use App\Models\Location;
use App\Models\Page;
use App\Models\SiteSetting;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\RunInTenant;

/**
 * A tenant with a home page and the given `site_settings.capture` payload.
 */
function tenantWithCapture(array $capture, array $locationAttributes = []): Tenant
{
    $tenant = Tenant::factory()->withDomain('acme')->create();
    $business = test()->createTenantBusiness($tenant, [
        'name' => 'QQ Nail',
        'contact_phone' => '+1 555 000 1111',
    ], 0);

    test()->runInTenant($tenant, fn (): Location => Location::factory()->create([
        'tenant_id' => $tenant->id,
        'business_id' => $business->id,
        'is_primary' => true,
        ...$locationAttributes,
    ]));

    test()->runInTenant($tenant, fn (): SiteSetting => SiteSetting::query()->create([
        'tenant_id' => $tenant->id,
        'capture' => $capture,
    ]));

    test()->createTenantPage($tenant, [
        ['type' => 'hero', 'data' => ['variant' => 'centered-minimal', 'heading' => 'Welcome']],
    ]);

    return $tenant;
}

it('never puts the call bar on the editor canvas', function (): void {
    // A fixed bar over the block the operator is editing would be a bug. The
    // canvas also gets the marker that tells resources/js/site.ts to stand down.
    $tenant = tenantWithCapture(['call_bar' => ['enabled' => true]]);
    $this->actingAsThroughSession(User::factory()->create());

    $page = $this->runInTenant($tenant, fn (): Page => Page::query()->firstOrFail());

    resolve(RunInTenant::class)->handle(
        $tenant,
        fn () => resolve(CachePageEditorPreview::class)->handle($page, [
            ['key' => 'k1', 'type' => 'hero', 'data' => ['variant' => 'centered-minimal', 'heading' => 'Draft']],
        ], 'valid-token'),
    );

    $this->get(sprintf('http://acme.%s/_editor/preview?token=valid-token', $this->centralDomain()))
        ->assertOk()
        ->assertSee('data-editor-canvas', false)
        ->assertDontSee('data-call-bar', false);
});

it('renders the call bar with the location phone and a spacer', function (): void {
    tenantWithCapture(
        ['call_bar' => ['enabled' => true, 'label' => 'Call the salon']],
        ['phone' => '+1 555 222 3333'],
    );

    $this->get(sprintf('http://acme.%s/', $this->centralDomain()))
        ->assertOk()
        ->assertSee('href="tel:+1 555 222 3333"', false)
        ->assertSee('Call the salon')
        // The bar is fixed, so the page owes the footer its height back.
        ->assertSee('h-16 sm:hidden', false);
});

it('falls back to the business phone when the location has none', function (): void {
    tenantWithCapture(
        ['call_bar' => ['enabled' => true]],
        ['phone' => null],
    );

    $this->get(sprintf('http://acme.%s/', $this->centralDomain()))
        ->assertOk()
        ->assertSee('href="tel:+1 555 000 1111"', false)
        ->assertSee('Call now');
});

it('renders no call bar for a business with no phone number', function (): void {
    $tenant = Tenant::factory()->withDomain('acme')->create();
    $business = $this->createTenantBusiness($tenant, ['contact_phone' => null], 0);
    $this->runInTenant($tenant, fn (): Location => Location::factory()->create([
        'tenant_id' => $tenant->id,
        'business_id' => $business->id,
        'is_primary' => true,
        'phone' => null,
    ]));
    $this->runInTenant($tenant, fn (): SiteSetting => SiteSetting::query()->create([
        'tenant_id' => $tenant->id,
        'capture' => ['call_bar' => ['enabled' => true]],
    ]));
    $this->createTenantPage($tenant, [
        ['type' => 'hero', 'data' => ['variant' => 'centered-minimal', 'heading' => 'Welcome']],
    ]);

    $this->get(sprintf('http://acme.%s/', $this->centralDomain()))
        ->assertOk()
        ->assertDontSee('href="tel:', false);
});
