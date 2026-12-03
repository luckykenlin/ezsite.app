<?php

declare(strict_types=1);

use App\Actions\Pages\ResolveBlockStyles;
use App\Models\Tenant;
use App\Themes\Definitions\DefaultTheme;

/**
 * Resolves the blocks under a tenant whose site is on the given scheme. The
 * active scheme is the saved business's, so the walk needs a real tenant.
 *
 * @param  list<array<string, mixed>>  $blocks
 * @return array<int|string, mixed>
 */
function resolveUnder(string $scheme, array $blocks): array
{
    $tenant = Tenant::factory()->create();
    test()->createTenantBusiness($tenant, ['design_tokens' => defaultScheme($scheme)->tokens]);

    return test()->runInTenant($tenant, fn (): array => resolve(ResolveBlockStyles::class)->handle($blocks));
}

it('fills the scheme default for a variant the block never chose', function (): void {
    $blocks = resolveUnder(DefaultTheme::WARM_CRAFT, [['type' => 'features', 'data' => []]]);

    expect($blocks[0]['data']['variant'])->toBe(defaultScheme(DefaultTheme::WARM_CRAFT)->blockVariantDefaults['features']);
});

it('keeps a stored variant and tone over the scheme, filling only what is unset', function (): void {
    $blocks = resolveUnder(DefaultTheme::WARM_CRAFT, [
        ['type' => 'features', 'data' => ['variant' => 'grid', 'appearance' => ['tone' => 'accent']]],
    ]);

    // WarmCraft says alternating + muted/airy; the block chose grid + accent.
    expect($blocks[0]['data']['variant'])->toBe('grid')
        ->and($blocks[0]['data']['appearance'])->toBe(['tone' => 'accent', 'spacing' => 'airy']);
});

it('leaves a stored variant the type does not offer for the render loop to refuse', function (): void {
    $blocks = resolveUnder(DefaultTheme::WARM_CRAFT, [['type' => 'features', 'data' => ['variant' => 'no-such-layout']]]);

    expect($blocks[0]['data']['variant'])->toBe('no-such-layout');
});

it('alternates a repeating base band instead of stacking it', function (): void {
    // professional-minimal says base for every content type; only the walk over
    // the page can alternate.
    $blocks = resolveUnder(DefaultTheme::PROFESSIONAL_MINIMAL, [
        ['type' => 'features', 'data' => []],
        ['type' => 'offerings', 'data' => []],
        ['type' => 'gallery', 'data' => []],
    ]);

    expect(array_column(array_column(array_column($blocks, 'data'), 'appearance'), 'tone'))->toBe(['base', 'muted', 'base']);
});

it('demotes a dark band that would sit directly under another dark band', function (): void {
    $blocks = resolveUnder(DefaultTheme::BOLD_EDITORIAL, [
        ['type' => 'gallery', 'data' => []],
        ['type' => 'testimonials', 'data' => []],
    ]);

    expect($blocks[0]['data']['appearance'])->toBe(['tone' => 'inverted', 'spacing' => 'tight'])
        ->and($blocks[1]['data']['appearance']['tone'])->toBe('muted');
});

it('never flips a tone someone stored, but lets it seed the next comparison', function (): void {
    $blocks = resolveUnder(DefaultTheme::PROFESSIONAL_MINIMAL, [
        ['type' => 'features', 'data' => ['appearance' => ['tone' => 'base']]],
        ['type' => 'offerings', 'data' => ['appearance' => ['tone' => 'base']]],
        ['type' => 'gallery', 'data' => []],
    ]);

    expect($blocks[0]['data']['appearance']['tone'])->toBe('base')
        ->and($blocks[1]['data']['appearance']['tone'])->toBe('base')
        ->and($blocks[2]['data']['appearance']['tone'])->toBe('muted');
});

it('keeps hero and heading out of the rhythm, and passes unknown or malformed entries through', function (): void {
    $blocks = resolveUnder(DefaultTheme::WARM_CRAFT, [
        ['type' => 'hero', 'data' => []],
        ['type' => 'heading', 'data' => ['content' => 'Divider']],
        ['type' => 'not-a-block', 'data' => ['keep' => 'me']],
        'garbage',
        ['type' => 'features', 'data' => []],
    ]);

    // Neither advances the alternation, so features lands its scheme muted
    // unflipped, against the first real band.
    expect($blocks[1]['data'])->not->toHaveKey('variant')
        ->and($blocks[2]['data'])->toBe(['keep' => 'me'])
        ->and($blocks[3])->toBe('garbage')
        ->and($blocks[4]['data']['appearance'])->toBe(['tone' => 'muted', 'spacing' => 'airy']);
});

it('ignores a structural axis a block carries in its appearance', function (): void {
    $blocks = resolveUnder(DefaultTheme::WARM_CRAFT, [
        ['type' => 'features', 'data' => ['appearance' => ['tone' => 'accent', 'columns' => 'two', 'width' => 'narrow']]],
    ]);

    expect($blocks[0]['data']['appearance'])->toBe(['tone' => 'accent', 'spacing' => 'airy']);
});

it('is idempotent, so a fragment cut from a resolved page resolves to itself', function (): void {
    $once = resolveUnder(DefaultTheme::PROFESSIONAL_MINIMAL, [
        ['type' => 'features', 'data' => []],
        ['type' => 'offerings', 'data' => []],
    ]);

    $tenant = Tenant::factory()->create();
    $this->createTenantBusiness($tenant, ['design_tokens' => defaultScheme(DefaultTheme::PROFESSIONAL_MINIMAL)->tokens]);

    expect($this->runInTenant($tenant, fn (): array => resolve(ResolveBlockStyles::class)->handle([$once[1]])))->toBe([$once[1]]);
});
