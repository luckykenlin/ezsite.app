<?php

declare(strict_types=1);

use App\Design\ColorPalette;
use App\Filament\Tenant\Pages\Design;
use App\Models\Business;
use App\Themes\CurrentTheme;
use App\Themes\Definitions\DefaultTheme;
use App\Themes\Theme;
use Livewire\Livewire;

/*
 * The settings-page half of the Site Styles panel. Its behaviour is
 * App\Filament\Tenant\Concerns\EditsSiteStyles, shared with the page editor's
 * rail, so what is worth asserting here is the part that ISN'T shared: this
 * surface stages into its own property and has no canvas, and it is the only way
 * in for a tenant whose site has no pages yet.
 */

test('the page is inaccessible until a business profile exists', function (): void {
    expect(Design::canAccess())->toBeFalse();

    Business::factory()->create(['tenant_id' => $this->tenant->id]);

    expect(Design::canAccess())->toBeTrue();
});

test('a staged look waits for apply, and nothing reaches the site before it', function (): void {
    Business::factory()->themed(DefaultTheme::WARM_CRAFT)->create(['tenant_id' => $this->tenant->id]);

    $component = Livewire::test(Design::class)->call('stageScheme', 'bold-editorial');

    // The panel shows the staged look — resolved through the theme, since the
    // staged selection itself is only the slug...
    expect($component->instance()->activeScheme())->toBe('bold-editorial')
        ->and($component->instance()->styleTokens()->palette)->toBe(ColorPalette::Plum)
        ->and($component->instance()->hasStagedStyles())->toBeTrue()
        // ...while the site is still on the saved one. A stray click used to
        // restyle the whole live site with no undo.
        ->and(Business::query()->sole()->scheme)->toBe(DefaultTheme::WARM_CRAFT);

    $component->call('applySiteStyles')->assertNotified();

    expect(Business::query()->sole()->scheme)->toBe(DefaultTheme::BOLD_EDITORIAL)
        ->and($component->instance()->hasStagedStyles())->toBeFalse();
});

test('applying brand colours updates the business columns', function (): void {
    app()->instance(CurrentTheme::class, new CurrentTheme(brandSchemeTheme()));
    Business::factory()->create([
        'tenant_id' => $this->tenant->id,
        'brand_primary' => '#111111',
        'scheme' => 'house-colours',
    ]);

    Livewire::test(Design::class)
        ->call('stageBrandColor', 'brand_primary', '#ff6b35')
        ->call('applySiteStyles');

    expect(Business::query()->sole()->brand_primary)->toBe('#ff6b35');
});

test('the panel opens on the saved scheme, as the site actually has it', function (): void {
    Business::factory()->themed(DefaultTheme::CALM_COASTAL)->create(['tenant_id' => $this->tenant->id]);

    $instance = Livewire::test(Design::class)->instance();

    expect($instance->activeScheme())->toBe('calm-coastal')
        ->and($instance->styleSelection())->toBe([])
        ->and($instance->styleTokens())->toBe(defaultScheme(DefaultTheme::CALM_COASTAL)->tokens);
});

/*
 * A brand edit is a colour change, not a scheme pick: it stages the hex and no
 * scheme, so Save leaves the saved scheme where it is.
 */
test('a brand edit keeps the saved scheme, staged and saved', function (): void {
    app()->instance(CurrentTheme::class, new CurrentTheme(brandSchemeTheme()));
    Business::factory()->create(['tenant_id' => $this->tenant->id, 'scheme' => 'house-colours']);

    $component = Livewire::test(Design::class)->call('stageBrandColor', 'brand_primary', '#ff6b35');

    expect($component->instance()->styleSelection())->toBe(['scheme' => null, 'brand_primary' => '#ff6b35'])
        ->and($component->instance()->activeScheme())->toBe('house-colours');

    $component->call('applySiteStyles');

    expect(Business::query()->sole()->scheme)->toBe('house-colours')
        ->and(Business::query()->sole()->brand_primary)->toBe('#ff6b35');
});

test('discarding a staged look returns the panel to the saved one', function (): void {
    Business::factory()->themed(DefaultTheme::WARM_CRAFT)->create(['tenant_id' => $this->tenant->id]);

    $component = Livewire::test(Design::class)
        ->call('stageScheme', 'bold-editorial')
        ->call('resetSiteStyles');

    expect($component->instance()->hasStagedStyles())->toBeFalse()
        ->and($component->instance()->activeScheme())->toBe('warm-craft');
});

test('every scheme of the current theme is offered at the top level, each drawn as itself', function (): void {
    // One level, no group to open first. Asserted through the palette only
    // Bold Editorial has, so the tile cannot be the current look repeated.
    Business::factory()->themed(DefaultTheme::WARM_CRAFT)->create(['tenant_id' => $this->tenant->id]);

    $component = Livewire::test(Design::class);

    foreach (Theme::Default->definition()->schemes as $slug => $scheme) {
        $component->assertSee($scheme->label)
            ->assertSeeHtml("stageScheme('{$slug}')");
    }

    $component->assertSeeHtml(defaultScheme(DefaultTheme::BOLD_EDITORIAL)->tokens->palette->colors()['--color-primary'])
        ->assertDontSee('All styles');
});
