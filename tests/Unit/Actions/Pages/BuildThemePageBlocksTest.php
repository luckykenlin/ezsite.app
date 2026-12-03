<?php

declare(strict_types=1);

use App\Actions\Pages\BuildThemePageBlocks;
use App\Models\Location;
use App\Models\Tenant;
use App\Site\Blocks\BlockShape;
use App\Templates\SiteTemplate;
use App\Themes\Definitions\NailLuxe;
use App\Themes\Theme;
use App\Themes\ThemePage;
use Filament\Support\Icons\Heroicon;

/**
 * @return array{title: string, metaDescription: string|null, blocks: list<array{type: string, data: array<string, mixed>}>}
 */
function buildThemePageFor(Tenant $tenant, string $key): array
{
    $page = Theme::NailLuxe->definition()->pages[$key];

    return test()->runInTenant($tenant, fn (): array => resolve(BuildThemePageBlocks::class)->handle($page));
}

it('personalizes the copy from the business and its primary location', function (): void {
    $tenant = Tenant::factory()->create();
    $this->createTenantBusiness($tenant, [
        'name' => 'The Lacquer Room',
        'tagline' => 'Hand-painted nails, one chair at a time',
    ]);
    $this->runInTenant($tenant, fn () => Location::query()->firstOrFail()->update([
        'city' => 'Savannah',
        'phone' => '(912) 555-0184',
    ]));

    $built = buildThemePageFor($tenant, 'home');

    expect($built['title'])->toBe('The Lacquer Room')
        ->and($built['metaDescription'])->toBe('The Lacquer Room — Hand-painted nails, one chair at a time. Structured gel and freehand nail art in Savannah, by appointment.')
        ->and($built['blocks'][0]['data']['eyebrow'])->toBe('Nail studio · Savannah')
        ->and($built['blocks'][0]['data']['heading'])->toBe('Nails, painted *slowly* and by hand')
        ->and($built['blocks'][1]['type'])->toBe('credentials')
        ->and($built['blocks'][1]['data']['quote_role'])->toBe('Founder, The Lacquer Room');

    // The contact page's CTA dials the location's phone, not a placeholder.
    $cta = end(buildThemePageFor($tenant, 'services')['blocks']);

    expect($cta['data']['cta_label'])->toBe('Call (912) 555-0184')
        ->and($cta['data']['cta_url'])->toBe('tel:(912) 555-0184');
});

it('falls back from the location to the business for phone and email', function (): void {
    $tenant = Tenant::factory()->create();
    $this->createTenantBusiness($tenant, ['contact_phone' => '(555) 010-0000']);
    $this->runInTenant($tenant, fn () => Location::query()->firstOrFail()->update([
        'phone' => null,
        'email' => null,
    ]));

    $built = buildThemePageFor($tenant, 'services');

    expect(end($built['blocks'])['data']['cta_label'])->toBe('Call (555) 010-0000');
});

it('answers every token with neutral replace-me copy when no rows exist', function (): void {
    $tenant = Tenant::factory()->create();

    $built = buildThemePageFor($tenant, 'home');

    expect($built['blocks'][0]['data']['eyebrow'])->toBe('Nail studio · your area')
        ->and($built['metaDescription'])->toBe('Your business — A line that says what you do. Structured gel and freehand nail art in your area, by appointment.')
        ->and(end(buildThemePageFor($tenant, 'services')['blocks'])['data']['cta_label'])->toBe('Call (000) 000-0000');
});

it("stores the page's authored choices and none of the site scheme's defaults", function (): void {
    $tenant = Tenant::factory()->create();
    $this->createTenantBusiness($tenant, [
        'scheme' => NailLuxe::IVORY_NOIR,
    ]);

    $built = buildThemePageFor($tenant, 'home');

    // The page's designed hero variant is an explicit choice and stays stored;
    // the scheme decides everything the author left unset at render, so no
    // tone or spacing was copied in (the page authors none) and a block that
    // chose no layout stores none.
    $appearances = array_filter(array_map(
        static fn (array $block): mixed => $block['data'][BlockShape::APPEARANCE_KEY] ?? null,
        $built['blocks'],
    ));

    expect($built['blocks'][0]['data'][BlockShape::VARIANT_KEY])->toBe('arch')
        ->and($appearances)->toBeEmpty()
        ->and(array_filter(array_map(
            static fn (array $block): mixed => $block['data'][BlockShape::VARIANT_KEY] ?? null,
            $built['blocks'],
        )))->toHaveSameSize(array_filter(array_column(Theme::NailLuxe->definition()->pages['home']->blocks, 'variant')));
});

it('leaves a page with no meta description without one, rather than inventing it', function (): void {
    $tenant = Tenant::factory()->create();
    $page = new ThemePage(
        key: 'plain',
        label: 'Plain',
        description: 'A page that says nothing to search engines.',
        icon: Heroicon::OutlinedDocument,
        title: 'Plain',
        metaDescription: null,
        blocks: [['type' => 'heading', 'data' => ['content' => '{business_name}']]],
    );

    $built = $this->runInTenant($tenant, fn (): array => resolve(BuildThemePageBlocks::class)->handle($page));

    expect($built['metaDescription'])->toBeNull()
        ->and($built['blocks'][0]['data']['content'])->toBe('Your business');
});

it('carries the image queries through under the reserved transit key', function (): void {
    config(['stock-photos.enabled' => true]);

    $tenant = Tenant::factory()->create();

    $built = buildThemePageFor($tenant, 'home');

    expect($built['blocks'][0]['data'][BlockShape::IMAGE_QUERY_KEY])->toBe('manicure hands soft light');
});

it('keeps the vivid copy and answers every fact with an honest prompt, never a demo value', function (): void {
    $tenant = Tenant::factory()->create();
    $this->createTenantBusiness($tenant, ['name' => 'Jade Pearl', 'tagline' => 'Nails with patience']);
    $this->runInTenant($tenant, fn () => Location::query()->firstOrFail()->update(['city' => 'Portland']));

    $copy = (string) json_encode(buildThemePageFor($tenant, 'home')['blocks'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $demo = SiteTemplate::NailSalon->definition();

    // The theme's own voice and the owner's own details...
    expect($copy)->toContain('Nails, painted *slowly* and by hand')
        ->toContain('Nail studio · Portland')
        ->toContain('Founder, Jade Pearl')
        // ...with a prompt wherever the page would otherwise assert a fact.
        ->toContain('Replace with your average rating')
        ->toContain('Replace this with a sentence from the owner')
        ->toContain('Replace with a service')
        ->not->toContain('4.9')
        ->not->toContain($demo->demoFacts['founder_quote'])
        ->not->toContain($demo->demoFacts['review_one'])
        ->not->toContain($demo->demoFacts['offer_heading']);
});
