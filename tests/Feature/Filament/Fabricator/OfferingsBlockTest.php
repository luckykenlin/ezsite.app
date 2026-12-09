<?php

declare(strict_types=1);

use App\Models\Tenant;
use Illuminate\Testing\TestResponse;

/**
 * The offerings block's own view logic, in both of nail-luxe's variants: the
 * price list's grouping and leaders, and the category cards' count, cover and
 * name preview. Variant→view routing itself is BlockRenderTest's job.
 */
function renderOfferings(array $data, string $subdomain = 'acme'): TestResponse
{
    $tenant = Tenant::factory()->withDomain($subdomain)->create();
    test()->createTenantPage($tenant, [['type' => 'offerings', 'data' => $data]]);

    return test()->get(sprintf('http://%s.%s/', $subdomain, test()->centralDomain()))->assertOk();
}

it('titles each group of the price list and leaves ungrouped items under no heading', function (): void {
    $response = renderOfferings([
        'variant' => 'price-list',
        'items' => [
            ['name' => 'Gel manicure', 'price' => '$45', 'group' => 'Hands'],
            ['name' => 'Spa pedicure', 'price' => '$60', 'group' => '   '],
        ],
    ]);

    $response->assertSee('Hands')->assertSee('Gel manicure')->assertSee('Spa pedicure');

    // The blank group is trimmed to nothing, so only "Hands" earns a label.
    expect(mb_substr_count($response->getContent(), 'class="site-price-label"'))->toBe(1);
});

it('draws a price leader only for an item that has a price', function (): void {
    $response = renderOfferings([
        'variant' => 'price-list',
        'items' => [['name' => 'Consultation']],
    ]);

    $response->assertSee('Consultation')->assertDontSee('site-price-leader', false);
});

it('counts a category s services and previews the first three names', function (): void {
    $response = renderOfferings([
        'variant' => 'category-cards',
        'items' => [
            ['group' => 'Hands', 'name' => 'Gel manicure'],
            ['group' => 'Hands', 'name' => 'Builder gel'],
            ['group' => 'Hands', 'name' => 'Nail art'],
            ['group' => 'Hands', 'name' => 'Repair'],
            ['group' => 'Feet', 'name' => 'Spa pedicure'],
        ],
    ]);

    $response->assertSee('4 services')
        ->assertSee('1 service')
        ->assertSee('Nail art')
        ->assertDontSee('Repair');
});

it('puts ungrouped items under a Services card, covered by the first photographed item', function (): void {
    renderOfferings([
        'variant' => 'category-cards',
        'items' => [
            ['name' => 'Gel manicure'],
            ['name' => 'Spa pedicure', 'image_url' => 'https://example.com/pedi.jpg'],
        ],
    ])
        ->assertSee('Services')
        ->assertSee('https://example.com/pedi.jpg', false)
        ->assertDontSee('site-arch-empty', false);
});
