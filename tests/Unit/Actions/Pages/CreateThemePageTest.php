<?php

declare(strict_types=1);

use App\Actions\Pages\CreateThemePage;
use App\Enums\PageStatus;
use App\Jobs\PopulateDraftImagesJob;
use App\Models\Location;
use App\Models\Page;
use App\Models\Tenant;
use App\Site\Blocks\BlockShape;
use App\Themes\Theme;
use Illuminate\Support\Facades\Queue;

/**
 * A theme page by key, or null for the picker's blank card.
 */
function createThemePageFor(Tenant $tenant, ?string $key, ?string $title = null): Page
{
    $page = $key === null ? null : Theme::NailLuxe->definition()->pages[$key];

    $id = test()->runInTenant($tenant, fn (): int => (int) resolve(CreateThemePage::class)
        ->handle($page, $title)
        ->getKey());

    return Page::query()->findOrFail($id);
}

it('creates a draft page named after the theme page, seeded with its blocks', function (): void {
    $tenant = Tenant::factory()->create();
    $this->createTenantBusiness($tenant, ['name' => 'The Lacquer Room']);

    $page = createThemePageFor($tenant, 'artists');

    expect($page->title)->toBe('Artists')
        ->and($page->slug)->toBe('artists')
        ->and($page->status)->toBe(PageStatus::Draft)
        ->and($page->seo_description)->toContain('The Lacquer Room')
        ->and($page->blocks)->not->toBeEmpty();

    // Stored shape: variant inside data, never as a flat sibling.
    foreach ($page->blocks as $block) {
        expect(array_keys($block))->toBe(['type', 'data']);
    }

    expect($page->blocks[0]['type'])->toBe('hero')
        ->and($page->blocks[0]['data'][BlockShape::VARIANT_KEY])->toBe('editorial');
});

it("creates the services page with the theme's vivid copy, the owner's details and honest prompts for facts", function (): void {
    $tenant = Tenant::factory()->create();
    $this->createTenantBusiness($tenant, ['name' => 'Jade Pearl', 'contact_phone' => '(415) 555-0199']);
    $this->runInTenant($tenant, fn () => Location::query()->firstOrFail()->update(['city' => 'Portland', 'phone' => '(415) 555-0199']));

    $page = createThemePageFor($tenant, 'services');
    $copy = (string) json_encode($page->blocks, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    expect($page->title)->toBe('Services')
        ->and($page->seo_description)->toBe('Manicures, pedicures and nail art at Jade Pearl in Portland, with prices and how long each appointment takes.')
        ->and($copy)->toContain('What a chair *gets you*')
        ->toContain('Asked at the *desk*')
        ->toContain('Call (415) 555-0199')
        // Every fact is a prompt; none is the demo studio's.
        ->toContain('Replace with a service')
        ->toContain('Replace this with your own answer.')
        ->not->toContain('Structured gel manicure')
        ->not->toContain('Tuesday afternoons')
        ->not->toContain('fifteen dollars');
});

it('lets the operator name the page over the theme page default', function (): void {
    $tenant = Tenant::factory()->create();

    $page = createThemePageFor($tenant, 'artists', 'Our Story');

    expect($page->title)->toBe('Our Story')
        ->and($page->slug)->toBe('our-story')
        ->and($page->blocks)->not->toBeEmpty();
});

it('treats a blank title as absent rather than naming the page nothing', function (): void {
    $tenant = Tenant::factory()->create();

    $page = createThemePageFor($tenant, 'artists', '   ');

    expect($page->title)->toBe('Artists');
});

it('queues the stock-photo pass only when enabled and the page wants imagery', function (): void {
    Queue::fake();
    config(['stock-photos.enabled' => true]);

    $tenant = Tenant::factory()->create();
    createThemePageFor($tenant, 'home');

    Queue::assertPushed(PopulateDraftImagesJob::class, fn (PopulateDraftImagesJob $job): bool => $job->tenantId === $tenant->id);
});

it('skips the photo job when the feature is off', function (): void {
    Queue::fake();
    config(['stock-photos.enabled' => false]);

    $tenant = Tenant::factory()->create();
    createThemePageFor($tenant, 'home');

    Queue::assertNotPushed(PopulateDraftImagesJob::class);
});

it('skips the photo job when the page carries no image query', function (): void {
    Queue::fake();
    config(['stock-photos.enabled' => true]);

    // Contact is all words: a headline, the form, the hours — nothing to photograph.
    $tenant = Tenant::factory()->create();
    $page = createThemePageFor($tenant, 'contact');

    expect($page->blocks)->not->toBeEmpty();
    Queue::assertNotPushed(PopulateDraftImagesJob::class);
});

it('creates an empty untitled draft for a blank page, with no photo job', function (): void {
    Queue::fake();
    config(['stock-photos.enabled' => true]);

    $tenant = Tenant::factory()->create();
    $page = createThemePageFor($tenant, null);

    expect($page->title)->toBe('Untitled page')
        ->and($page->slug)->toBe('untitled-page')
        ->and($page->status)->toBe(PageStatus::Draft)
        ->and($page->blocks)->toBeEmpty()
        ->and($page->seo_description)->toBeNull();

    Queue::assertNotPushed(PopulateDraftImagesJob::class);
});
