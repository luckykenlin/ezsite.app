<?php

declare(strict_types=1);

use App\Filament\Tenant\Pages\CaptureSettings;
use App\Models\SiteSetting;
use App\Site\SiteCapture;
use Livewire\Livewire;

test('saving the call bar creates the settings row', function (): void {
    Livewire::test(CaptureSettings::class)
        ->fillForm(['call_bar' => ['enabled' => true, 'label' => 'Call the salon']])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNotified();

    $settings = SiteSetting::query()->sole();

    expect($settings->tenant_id)->toBe($this->tenant->id)
        ->and($settings->capture['call_bar']['label'])->toBe('Call the salon');

    // And it reads back through the value object the site renders from.
    $capture = resolve(SiteCapture::class);

    expect($capture->callBarEnabled())->toBeTrue()
        ->and($capture->callBarLabel())->toBe('Call the salon');
});

test('the form loads what was saved before', function (): void {
    SiteSetting::query()->create([
        'tenant_id' => $this->tenant->id,
        'capture' => ['call_bar' => ['enabled' => true, 'label' => 'Stored label']],
    ]);

    Livewire::test(CaptureSettings::class)
        ->assertSchemaStateSet([
            'call_bar.enabled' => true,
            'call_bar.label' => 'Stored label',
        ]);
});

test('saving the call bar leaves the chrome columns alone', function (): void {
    // Both editors write the same row, so the second must not blank the first.
    SiteSetting::query()->create([
        'tenant_id' => $this->tenant->id,
        'header' => [['type' => 'header', 'data' => ['variant' => 'centered']]],
    ]);

    Livewire::test(CaptureSettings::class)
        ->fillForm(['call_bar' => ['enabled' => true]])
        ->call('save')
        ->assertHasNoFormErrors();

    $settings = SiteSetting::query()->sole();

    expect($settings->header[0]['data']['variant'])->toBe('centered')
        ->and($settings->capture['call_bar']['enabled'])->toBeTrue();
});
