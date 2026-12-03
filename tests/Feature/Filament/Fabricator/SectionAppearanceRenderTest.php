<?php

declare(strict_types=1);

use App\Models\Tenant;
use App\Themes\CurrentTheme;
use App\Themes\Definitions\NailLuxe;
use Illuminate\Testing\TestResponse;

/**
 * The shared `<x-site.section>` shell, from the render side.
 *
 * `renderBlock()` runs on a scheme with no opinions (a site with none follows
 * the theme's default scheme), so what is pinned is the block's own contract.
 *
 * The first test is the whole justification for the shell's design: every page
 * block view used to hard-code its own background and padding, and adopting the
 * shell had to leave all eighteen of them pixel-identical. It pins the DEFAULTS
 * each view declares, so a mistuned `tone`/`spacing` prop — the one mistake this
 * refactor could make silently on every live tenant site — fails here.
 */
function renderBlock(array $block, int $locations = 0): TestResponse
{
    app()->instance(CurrentTheme::class, new CurrentTheme(bareSchemeTheme()));
    $tenant = Tenant::factory()->withDomain('acme')->create();

    test()->createTenantBusiness(
        $tenant,
        ['name' => 'Corner Cafe', 'tagline' => 'Best brews in town', 'logo_path' => null, 'scheme' => 'bare'],
        $locations,
    );

    test()->createTenantPage($tenant, [$block]);

    return test()->get(sprintf('http://acme.%s/', test()->centralDomain()))->assertOk();
}

/**
 * One block on a site saved with the given scheme — structure is the scheme's,
 * so a layout test needs a business that has one.
 *
 * @param  array<string, mixed>  $block
 */
function renderUnderScheme(array $block, string $scheme): TestResponse
{
    $tenant = Tenant::factory()->withDomain('acme')->create();

    test()->createTenantBusiness($tenant, ['name' => 'Corner Cafe', 'scheme' => $scheme], 0);
    test()->createTenantPage($tenant, [$block]);

    return test()->get(sprintf('http://acme.%s/', test()->centralDomain()))->assertOk();
}

/**
 * A whole page of blocks at once, for the preset rhythm test below.
 */
function renderBlocks(array $blocks, string $subdomain, ?string $scheme = null): TestResponse
{
    $tenant = Tenant::factory()->withDomain($subdomain)->create();

    test()->createTenantBusiness($tenant, [
        'name' => 'Corner Cafe',
        'logo_path' => null,
        ...($scheme === null ? [] : ['scheme' => $scheme]),
    ], 0);
    test()->createTenantPage($tenant, $blocks);

    return test()->get(sprintf('http://%s.%s/', $subdomain, test()->centralDomain()))->assertOk();
}

it('keeps every block view on the background and spacing it declared before the shell existed', function (array $block, string $tone, string $spacing, int $locations): void {
    $response = renderBlock($block, $locations);

    // Both halves matter: the tone lands on the section element, the spacing on
    // the shell's inner wrapper. A view that passed its padding on as a tone
    // (or forgot it) would still render — just differently.
    //
    // The reveal marker rides on that same wrapper, so it is pinned here too:
    // it is what App\Design\MotionStyle animates, and a wrapper that lost it
    // would leave the motion token with nothing to act on and no failure
    // anywhere. Inert until a site chooses a motion style.
    $response->assertSeeHtml($tone)->assertSeeHtml('<div data-animate class="'.$spacing.'">');
})->with([
    // The plain white majority, kept honest by naming each one: these are the
    // views whose defaults are the least interesting and the easiest to break
    // wholesale with a bad find-and-replace.
    'hero arch' => [
        ['type' => 'hero', 'data' => ['variant' => 'arch', 'heading' => 'Hello']],
        'bg-base-100 text-base-content', 'py-20 md:py-28', 0,
    ],
    'offerings price list' => [
        ['type' => 'offerings', 'data' => ['variant' => 'price-list', 'heading' => 'Menu']],
        'bg-base-100 text-base-content', 'py-20 md:py-28', 0,
    ],
    'offerings category cards' => [
        ['type' => 'offerings', 'data' => ['variant' => 'category-cards', 'heading' => 'Menu']],
        'bg-base-100 text-base-content', 'py-20 md:py-28', 0,
    ],
    'gallery arch grid' => [
        ['type' => 'gallery', 'data' => ['variant' => 'arch-grid', 'heading' => 'Our work']],
        'bg-base-100 text-base-content', 'py-20 md:py-28', 0,
    ],
    'gallery mosaic' => [
        ['type' => 'gallery', 'data' => ['variant' => 'mosaic', 'heading' => 'Our work']],
        'bg-base-100 text-base-content', 'py-20 md:py-28', 0,
    ],
    'faq' => [
        ['type' => 'faq', 'data' => ['heading' => 'Questions']],
        'bg-base-100 text-base-content', 'py-20 md:py-28', 0,
    ],
    'prose' => [
        ['type' => 'prose', 'data' => ['heading' => 'About us']],
        'bg-base-100 text-base-content', 'py-20 md:py-28', 0,
    ],
    'team' => [
        ['type' => 'team', 'data' => ['heading' => 'Meet the team']],
        'bg-base-100 text-base-content', 'py-20 md:py-28', 0,
    ],
    // The deliberate exceptions, which is why they are worth pinning most.
    'testimonials cards are shaded' => [
        ['type' => 'testimonials', 'data' => ['variant' => 'cards', 'heading' => 'Reviews']],
        'bg-base-200 text-base-content', 'py-20 md:py-28', 0,
    ],
    'testimonials spotlight is shaded' => [
        ['type' => 'testimonials', 'data' => ['variant' => 'spotlight', 'heading' => 'Reviews']],
        'bg-base-200 text-base-content', 'py-20 md:py-28', 0,
    ],
    'credentials is shaded, and roomier' => [
        ['type' => 'credentials', 'data' => ['heading' => 'Why us']],
        'bg-base-200 text-base-content', 'py-24 md:py-32', 0,
    ],
    'visit is shaded, and tighter' => [
        ['type' => 'visit', 'data' => ['heading' => 'Find us']],
        'bg-base-200 text-base-content', 'py-16 md:py-20', 1,
    ],
    'cta offer is the brand colour, and tighter' => [
        ['type' => 'cta', 'data' => ['variant' => 'offer', 'heading' => 'Book now', 'cta_label' => 'Call', 'cta_url' => '/contact']],
        'site-tone-accent', 'py-16 md:py-20', 0,
    ],
    // A heading paints nothing at all: it is a divider inside the page's flow,
    // not a band of its own.
    'heading paints no background' => [
        ['type' => 'heading', 'data' => ['content' => 'Our services', 'level' => 'h2']],
        '<section class="">', 'py-8 md:py-12', 0,
    ],
    // Bound blocks need a location before they render at all.
    'contact' => [
        ['type' => 'contact', 'data' => ['heading' => 'Find us']],
        'bg-base-100 text-base-content', 'py-20 md:py-28', 1,
    ],
]);

/*
 * Structure is the theme's: a stored width/columns/item_style/align must not
 * reach the markup, whatever an old row, an import or a model put in it.
 */
it('ignores stored structural axes and renders what the type and variant declare', function (): void {
    renderBlock([
        'type' => 'offerings',
        'data' => [
            'variant' => 'category-cards',
            'appearance' => ['columns' => 'two', 'item_style' => 'plain', 'align' => 'start', 'width' => 'narrow'],
            'heading' => 'Why us',
            'items' => [['name' => 'Fresh', 'group' => 'One'], ['name' => 'Daily', 'group' => 'Two'], ['name' => 'Cheap', 'group' => 'Three']],
        ],
    ])
        ->assertSeeHtml('lg:grid-cols-3')
        ->assertSeeHtml('max-w-7xl')
        ->assertSeeHtml('site-h2 text-center')
        ->assertSeeHtml('site-card bg-base-200')
        ->assertDontSeeHtml('max-w-3xl');
});

it('renders the contract axis defaults when nothing is stored', function (): void {
    renderBlock([
        'type' => 'offerings',
        'data' => ['variant' => 'category-cards', 'heading' => 'Why us', 'items' => [['name' => 'Fresh']]],
    ])
        ->assertSeeHtml('max-w-7xl')
        ->assertSeeHtml('site-h2 text-center')
        ->assertSeeHtml('site-card bg-base-200');
});

it('lifts cards onto a lighter surface when the tone axis darkens the band', function (): void {
    // The latent bug the tone-aware item surface fixes: bg-base-200 cards on
    // a muted bg-base-200 band used to vanish.
    renderBlock([
        'type' => 'offerings',
        'data' => [
            'variant' => 'category-cards',
            'appearance' => ['tone' => 'muted'],
            'heading' => 'Why us',
            'items' => [['name' => 'Fresh']],
        ],
    ])
        ->assertSeeHtml('site-card bg-base-100')
        ->assertDontSeeHtml('site-card bg-base-200');
});

it('lets a stored appearance override the view defaults', function (): void {
    renderBlock([
        'type' => 'offerings',
        'data' => [
            'variant' => 'price-list',
            'appearance' => ['tone' => 'inverted', 'spacing' => 'tall'],
            'heading' => 'Why us',
        ],
    ])
        // The whole open tag, not just the tone: the site header is itself
        // `bg-base-100 text-base-content`, so a bare assertDontSee for the
        // default would fail on chrome that has nothing to do with this block.
        ->assertSeeHtml('<section class="bg-neutral text-neutral-content">')
        ->assertSeeHtml('<div data-animate class="py-32 md:py-48">');
});

it('overrides one dimension without disturbing the other', function (): void {
    renderBlock([
        'type' => 'testimonials',
        'data' => ['variant' => 'cards', 'appearance' => ['spacing' => 'flush'], 'heading' => 'Reviews'],
    ])
        // The view's own shaded default survives an appearance that says nothing
        // about the background.
        ->assertSeeHtml('bg-base-200 text-base-content')
        ->assertSeeHtml('<div data-animate class="py-8 md:py-12">');
});

it('degrades to the view defaults on a malformed stored appearance rather than failing the page', function (): void {
    renderBlock([
        'type' => 'offerings',
        'data' => [
            'variant' => 'price-list',
            // Every shape the render path must survive: an unknown case, a
            // non-string, and a value that is not even a map.
            'appearance' => ['tone' => 'neon', 'spacing' => ['tall']],
            'heading' => 'Why us',
        ],
    ])
        ->assertSeeHtml('bg-base-100 text-base-content')
        ->assertSeeHtml('<div data-animate class="py-20 md:py-28">')
        ->assertSee('Why us');
});

it('never leaks the appearance value into the markup as an attribute', function (): void {
    // `data` keys become component attributes, so an appearance the view failed
    // to declare as a prop would land in the DOM — and being an array, would
    // fatal on the way. Guarding the rendered output covers every view at once.
    renderBlock([
        'type' => 'prose',
        'data' => [
            'appearance' => ['tone' => 'muted'],
            'heading' => 'About us',
            'paragraphs' => [['text' => 'We have been here a while.']],
        ],
    ])
        ->assertSeeHtml('bg-base-200 text-base-content')
        ->assertDontSeeHtml('appearance=')
        ->assertSee('We have been here a while.');
});

/*
 * The one view that opts out of the shell's reveal, and the reason the `animate`
 * prop exists at all: it stages its own children with a CSS animation instead,
 * and a wrapper revealing at the same time would double every child's travel.
 * Both halves are asserted together because either alone is satisfiable by a
 * mistake — a view that opted out and staged nothing would simply never move.
 */
it('lets a view stage its own children instead of revealing as one block', function (): void {
    renderBlock([
        'type' => 'hero',
        'data' => ['variant' => 'editorial', 'heading' => 'Hello', 'subheading' => 'A quiet line'],
    ])
        ->assertDontSeeHtml('<div data-animate class="py-24 md:py-32">')
        ->assertSeeHtml('site-stage');
});

/*
 * End to end, and the actual point of preset appearances: everything upstream is
 * unit-tested, but only a render proves the whole chain is connected —
 * scheme → render-time resolution → section shell → CSS classes.
 *
 * One scheme per test case rather than two in one: each needs its own tenant, and
 * a domain can only be occupied once per test.
 */
it('renders a scheme section rhythm end to end', function (string $scheme, string $see, string $dontSee): void {
    renderBlocks([
        ['type' => 'offerings', 'data' => ['heading' => 'Our services']],
        ['type' => 'gallery', 'data' => ['heading' => 'Our work']],
    ], 'acme', $scheme)
        ->assertSeeHtml($see)
        ->assertDontSeeHtml($dontSee);
})->with([
    // Blush & plum shades the gallery band after a plain offerings band.
    'blush-plum shades the gallery' => [
        NailLuxe::BLUSH_PLUM,
        '<section class="bg-base-200 text-base-content">',
        'bg-neutral text-neutral-content',
    ],
    // Ivory & noir gives both their room and never goes dark.
    'ivory-noir gives both room' => [
        NailLuxe::IVORY_NOIR,
        '<div data-animate class="py-24 md:py-32">',
        'bg-neutral text-neutral-content',
    ],
]);

/*
 * Structure is the scheme's, read at render: the block stores nothing about
 * its layout, yet the same testimonials draw as cards under one scheme and as a
 * single spotlight under another, and a block that does carry a stored
 * `columns` is ignored.
 */
it('lays a section out from the saved scheme at render, never from the block', function (string $scheme, string $marker): void {
    renderUnderScheme(
        ['type' => 'testimonials', 'data' => ['appearance' => ['columns' => 'one'], 'testimonials' => [['quote' => 'Lovely.', 'author' => 'Amy']]]],
        $scheme,
    )->assertSeeHtml($marker);
})->with([
    'blush-plum draws cards' => [NailLuxe::BLUSH_PLUM, 'site-quote-card'],
    'ivory-noir draws a spotlight' => [NailLuxe::IVORY_NOIR, 'site-spotlight-quote'],
]);
