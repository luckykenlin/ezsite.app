<?php

declare(strict_types=1);

use App\Models\SiteSetting;
use App\Models\Tenant;
use App\Site\SiteCapture;

/**
 * The capture settings as SiteCapture reads them back, inside tenancy.
 */
function captureFor(array $capture): SiteCapture
{
    $tenant = Tenant::factory()->create();

    test()->runInTenant($tenant, fn (): SiteSetting => SiteSetting::query()->create([
        'tenant_id' => $tenant->id,
        'capture' => $capture,
    ]));

    tenancy()->initialize($tenant);

    return resolve(SiteCapture::class);
}

it('reads a configured call bar', function (): void {
    $capture = captureFor(['call_bar' => ['enabled' => true, 'label' => 'Ring us']]);

    expect($capture->callBarEnabled())->toBeTrue()
        ->and($capture->callBarLabel())->toBe('Ring us');
});

it('defaults the call bar label', function (): void {
    $capture = captureFor(['call_bar' => ['enabled' => true]]);

    expect($capture->callBarEnabled())->toBeTrue()
        ->and($capture->callBarLabel())->toBe('Call now');
});

it('treats an unset capture column as switched off', function (): void {
    $tenant = Tenant::factory()->create();
    tenancy()->initialize($tenant);

    expect(resolve(SiteCapture::class)->callBarEnabled())->toBeFalse();
});

it('degrades every malformed value to a safe default rather than rendering it', function (array $capture): void {
    // Tenant-authored JSON reaching a tel: link's label. Same fail-safe posture
    // the layout axes take.
    $bar = captureFor($capture);

    expect($bar->callBarEnabled())->toBeFalse()
        ->and($bar->callBarLabel())->toBe('Call now');
})->with([
    'a section that is not an array' => [['call_bar' => 'not-an-array']],
    'a toggle that is not a real bool' => [['call_bar' => ['enabled' => 'yes', 'label' => ['nested']]]],
    'a label that is only whitespace' => [['call_bar' => ['label' => '   ']]],
]);

it('reads nothing at all outside tenancy', function (): void {
    // The settings query would be unscoped by RLS there.
    expect(resolve(SiteCapture::class)->callBarEnabled())->toBeFalse();
});
