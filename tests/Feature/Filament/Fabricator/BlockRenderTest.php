<?php

declare(strict_types=1);

use App\Models\Tenant;
use Illuminate\Support\Facades\Log;

/**
 * Cross-block render behavior shared by every page block: variant→layout
 * routing, XSS escaping, and skip-with-warning on unresolved binds.
 * Block-specific view logic stays in the per-block test files.
 */
it('renders each block variant with its own layout', function (array $block, array $see, string $marker, string $setup): void {
    $tenant = Tenant::factory()->withDomain('acme')->create();

    if ($setup !== 'none') {
        $this->createTenantBusiness(
            $tenant,
            ['name' => 'Corner Cafe', 'tagline' => 'Best brews in town', 'logo_path' => null],
            $setup === 'business with location' ? 1 : 0,
        );
    }

    $this->createTenantPage($tenant, [$block]);

    $response = $this->get(sprintf('http://acme.%s/', $this->centralDomain()))->assertOk();

    foreach ($see as $text) {
        $response->assertSee($text);
    }

    $response->assertSee($marker, false);
})->with([
    'hero arch' => [
        ['type' => 'hero', 'data' => ['variant' => 'arch', 'heading' => 'Welcome friends']],
        ['Welcome friends'], 'site-hero-arch', 'none',
    ],
    'hero editorial' => [
        ['type' => 'hero', 'data' => ['variant' => 'editorial', 'heading' => 'Welcome friends']],
        ['Welcome friends'], 'site-hero-bloom', 'none',
    ],
    'hero arch with an image' => [
        ['type' => 'hero', 'data' => ['variant' => 'arch', 'heading' => 'Welcome friends', 'image_url' => 'https://example.test/room.jpg']],
        ['Welcome friends'], 'room.jpg', 'none',
    ],
    'cta offer' => [
        ['type' => 'cta', 'data' => [
            'variant' => 'offer',
            'heading' => 'Ready to book?',
            'body' => 'Slots fill up fast.',
            'cta_label' => 'Book now',
            'cta_url' => '/contact',
            'secondary_label' => 'Call us',
            'secondary_url' => 'tel:+15551234567',
        ]],
        ['Ready to book?', 'Book now', 'Call us'], 'site-offer-card', 'none',
    ],
    // prose and faq each gained a second COMPOSITION (not a second style): the
    // heading beside the text, and questions in two columns. Both keep every
    // word visible — an accordion is ruled out for faq at any variant, because
    // the editor canvas intercepts clicks and <details> would never open.
    'faq list' => [
        ['type' => 'faq', 'data' => [
            'heading' => 'Questions',
            'questions' => [['question' => 'Do you deliver?', 'answer' => 'Within five miles.']],
        ]],
        ['Questions', 'Do you deliver?', 'Within five miles.'], 'site-faq-list', 'none',
    ],
    'team renders a person with a role' => [
        ['type' => 'team', 'data' => [
            'heading' => 'Meet the team',
            'members' => [['name' => 'Dana Reed', 'role' => 'Head baker', 'bio' => 'Twelve years at the oven.']],
        ]],
        ['Meet the team', 'Dana Reed', 'Head baker', 'Twelve years at the oven.'], 'site-arch-portrait', 'none',
    ],
    // The practical strip. Its open-or-closed line is derived, not authored,
    // so the marker is the lit dot rather than a phrase from the block data —
    // OpeningStateTest pins the wording against a frozen clock.
    'visit' => [
        ['type' => 'visit', 'data' => [
            'heading' => 'Come and find us',
            'intro' => 'Walk in, or call ahead.',
            'note' => 'Street parking after seven.',
        ]],
        ['Come and find us', 'Street parking after seven.'], 'site-open-state', 'business with location',
    ],
    // One block for menus, service lists and packages alike — what differs
    // between those is the content, not the layout.
    'offerings category cards' => [
        ['type' => 'offerings', 'data' => [
            'variant' => 'category-cards',
            'heading' => 'Packages',
            'items' => [
                ['name' => 'Half day', 'price' => 'from $400', 'image_url' => 'https://example.com/shoot.jpg'],
            ],
        ]],
        ['Packages', 'Half day', 'https://example.com/shoot.jpg'], 'site-category-cover', 'none',
    ],
    // The price list: same stored shape as the cards, its own anatomy.
    // OfferingsBlockTest owns the grouping and leader specifics.
    'offerings price list' => [
        ['type' => 'offerings', 'data' => [
            'variant' => 'price-list',
            'heading' => 'Our services',
            'items' => [
                ['group' => 'Manicures', 'name' => 'Gel manicure', 'price' => '$45'],
                ['group' => 'Pedicures', 'name' => 'Spa pedicure', 'price' => '$60'],
            ],
        ]],
        ['Our services', 'Manicures', 'Gel manicure', '$45', 'Pedicures', 'Spa pedicure'], 'site-price-leader', 'none',
    ],
    // Answers stay visible rather than collapsing: the editor canvas swallows
    // clicks, so an accordion would hide the copy the assistant just wrote.
    'faq' => [
        ['type' => 'faq', 'data' => [
            'heading' => 'Questions',
            'intro' => 'The ones we get most.',
            'questions' => [
                ['question' => 'Do you deliver?', 'answer' => 'Within five miles, yes.'],
            ],
        ]],
        ['Questions', 'The ones we get most.', 'Do you deliver?', 'Within five miles, yes.'], 'site-faq-item', 'none',
    ],
    // The only block that holds prose.
    'prose' => [
        ['type' => 'prose', 'data' => [
            'heading' => 'About us',
            'paragraphs' => [
                ['text' => 'We opened in 1998.'],
                ['text' => 'We have been here ever since.'],
            ],
        ]],
        ['About us', 'We opened in 1998.', 'We have been here ever since.'], 'site-h2', 'none',
    ],
    'gallery arch grid' => [
        ['type' => 'gallery', 'data' => [
            'variant' => 'arch-grid',
            'heading' => 'Our work',
            'images' => [
                ['url' => 'https://example.com/one.jpg', 'alt' => 'First shot', 'caption' => 'Signature look'],
                ['url' => 'https://example.com/two.jpg'],
            ],
        ]],
        ['Our work', 'https://example.com/one.jpg', 'Signature look'], 'site-arch-img', 'none',
    ],
    'gallery mosaic' => [
        ['type' => 'gallery', 'data' => [
            'variant' => 'mosaic',
            'heading' => 'Our work',
            'images' => [['url' => 'https://example.com/one.jpg', 'caption' => 'Signature look']],
        ]],
        ['Our work', 'https://example.com/one.jpg', 'Signature look'], 'site-mosaic-tile', 'none',
    ],
    'testimonials cards' => [
        ['type' => 'testimonials', 'data' => [
            'variant' => 'cards',
            'heading' => 'What clients say',
            'testimonials' => [
                ['quote' => 'Absolutely wonderful service', 'author' => 'Amy Chen', 'role' => 'Regular', 'avatar_url' => 'https://example.com/amy.jpg'],
                ['quote' => 'Best in town', 'author' => 'Ben Wu'],
            ],
        ]],
        ['What clients say', 'Absolutely wonderful service', 'Amy Chen', 'Ben Wu'], 'site-quote-card', 'none',
    ],
    // Two quotes stored, but the spotlight renders only the first — one voice
    // at full volume is the layout's whole idea.
    'testimonials spotlight' => [
        ['type' => 'testimonials', 'data' => [
            'variant' => 'spotlight',
            'heading' => 'What clients say',
            'testimonials' => [
                ['quote' => 'Absolutely wonderful service', 'author' => 'Amy Chen', 'role' => 'Regular'],
                ['quote' => 'Best in town', 'author' => 'Ben Wu'],
            ],
        ]],
        ['What clients say', 'Absolutely wonderful service', 'Amy Chen'], 'site-spotlight-quote', 'none',
    ],
    'header studio' => [
        ['type' => 'header', 'data' => [
            'variant' => 'studio',
            'nav_links' => [['label' => 'About', 'url' => '/about'], ['label' => 'Menu', 'url' => '/menu']],
            'cta_label' => 'Book a table',
            'cta_url' => '/contact',
        ]],
        ['Corner Cafe', 'About', 'Menu', 'Book a table'], 'site-nav-studio', 'business',
    ],
    'header centered' => [
        ['type' => 'header', 'data' => [
            'variant' => 'centered',
            'nav_links' => [['label' => 'About', 'url' => '/about']],
            'cta_label' => 'Book a table',
            'cta_url' => '/contact',
        ]],
        ['Corner Cafe', 'About', 'Book a table'], 'site-nav-stack', 'business',
    ],
    'footer card' => [
        ['type' => 'footer', 'data' => [
            'variant' => 'card',
            'nav_links' => [['label' => 'Privacy', 'url' => '/privacy']],
            'note' => 'Licensed and insured.',
        ]],
        ['Corner Cafe', 'Privacy', 'Licensed and insured.'], 'site-footer-card', 'business with location',
    ],
]);

/**
 * The per-block views' conditional branches on partial data — the other side of
 * the happy paths above. Repeater state arrives either uuid-keyed (Filament) or
 * as a plain list (AI output), and individual items may be malformed.
 *
 * @param  array<int, string>  $see
 * @param  array<int, string>  $dontSee
 * @param  array<string, mixed>  $business
 */
it('renders optional fields and skips malformed repeater items per block view', function (array $block, array $see, array $dontSee, array $business): void {
    $tenant = Tenant::factory()->withDomain('acme')->create();

    if ($business !== []) {
        $this->createTenantBusiness($tenant, $business, 0);
    }

    $this->createTenantPage($tenant, [$block]);

    $response = $this->get(sprintf('http://acme.%s/', $this->centralDomain()))->assertOk();

    foreach ($see as $text) {
        $response->assertSee($text);
    }

    foreach ($dontSee as $text) {
        $response->assertDontSee($text);
    }
})->with([
    'cta omits a link button when the url is missing' => [
        ['type' => 'cta', 'data' => [
            'variant' => 'offer',
            'heading' => 'Just a headline',
            'cta_label' => 'Label without url',
        ]],
        ['Just a headline'], ['Label without url'], [],
    ],
    // A paragraph that is missing, blank or not a string leaves no empty <p>
    // behind — an operator who clears an entry rather than deleting it must not
    // get a gap in the rhythm of the page.
    'prose skips empty and malformed paragraphs' => [
        ['type' => 'prose', 'data' => [
            'heading' => 'About us',
            'paragraphs' => [
                'a1b2-uuid' => ['text' => 'A real paragraph.'],
                'blank' => ['text' => '   '],
                'wrong-shape' => ['text' => ['nested' => 'no']],
                'not-an-item' => 'not an array',
            ],
        ]],
        ['A real paragraph.'], ['not an array'], [],
    ],
    // An ungrouped item renders with no heading above it, so a flat list of
    // items never grows a stray empty section title.
    'offerings renders ungrouped items without a group heading' => [
        ['type' => 'offerings', 'data' => [
            'heading' => 'Services',
            'items' => [
                ['name' => 'Consultation', 'price' => 'Free'],
                ['group' => '   ', 'name' => 'Follow-up', 'price' => '$50'],
            ],
        ]],
        ['Consultation', 'Follow-up'], ['site-ornament-sm'], [],
    ],
    'faq skips a question with no text' => [
        ['type' => 'faq', 'data' => [
            'questions' => [
                'a1b2-uuid' => ['question' => 'A real question?', 'answer' => 'A real answer.'],
                'blank' => ['question' => '  ', 'answer' => 'Orphaned answer.'],
                'not-an-item' => 'not an array',
            ],
        ]],
        ['A real question?'], ['Orphaned answer.', 'not an array'], [],
    ],
    // A photo-less entry keeps its arch as an empty frame by design, so only
    // a non-array entry is dropped.
    'gallery skips a malformed image entry' => [
        ['type' => 'gallery', 'data' => [
            'variant' => 'arch-grid',
            'images' => [
                'a1b2-uuid' => ['url' => 'https://example.com/panel.jpg'],
                'not-an-item' => 'not an array',
            ],
        ]],
        ['https://example.com/panel.jpg'], ['not an array'], [],
    ],
    'testimonials skips a malformed repeater item' => [
        ['type' => 'testimonials', 'data' => [
            'variant' => 'cards',
            'testimonials' => [
                'a1b2-uuid' => ['quote' => 'Panel-authored quote', 'author' => 'Cara'],
                'bad-item' => 'not an array',
            ],
        ]],
        ['Panel-authored quote', 'Cara'], ['not an array'], [],
    ],
    'header renders the business logo when one is set' => [
        ['type' => 'header', 'data' => ['variant' => 'studio']],
        ['logos/corner.png'], [], ['name' => 'Corner Cafe', 'logo_path' => 'logos/corner.png'],
    ],
]);

it('escapes authored block content to prevent stored XSS', function (): void {
    $payload = '<script>alert(1)</script>';
    $tenant = Tenant::factory()->withDomain('acme')->create();
    $this->createTenantPage($tenant, [
        ['type' => 'hero', 'data' => ['variant' => 'editorial', 'heading' => $payload]],
        ['type' => 'cta', 'data' => ['variant' => 'offer', 'heading' => $payload, 'cta_label' => 'Go', 'cta_url' => '/x']],
        ['type' => 'offerings', 'data' => ['variant' => 'price-list', 'items' => [['name' => $payload]]]],
        ['type' => 'gallery', 'data' => ['variant' => 'arch-grid', 'images' => [['url' => 'https://example.com/x.jpg', 'caption' => $payload]]]],
        ['type' => 'testimonials', 'data' => ['variant' => 'cards', 'testimonials' => [['quote' => $payload, 'author' => 'Eve']]]],
    ]);

    $this->get(sprintf('http://acme.%s/', $this->centralDomain()))
        ->assertOk()
        ->assertDontSee($payload, false)
        ->assertSee('&lt;script&gt;', false);
});

it('escapes authored block content exactly once, whatever the prop is named', function (): void {
    // A snake_case prop used to come out double-escaped: rendering the block
    // through `<x-dynamic-component :attributes="...">` camel-cased the bag's
    // keys into view data, so `@props(['cta_label'])` fell back to the bag's
    // already-escaped copy and `{{ }}` escaped it a second time. "See
    // tonight's menu" shipped to a live demo site as "See tonight&#039;s menu".
    // `heading` (one word, so the camel-cased key still matched) was fine,
    // which is why this went unnoticed — both are asserted here.
    $tenant = Tenant::factory()->withDomain('acme')->create();
    $this->createTenantPage($tenant, [
        ['type' => 'hero', 'data' => [
            'variant' => 'editorial',
            'heading' => "Tonight's specials & more",
            'cta_label' => "See tonight's menu",
            'cta_url' => '/menu',
        ]],
    ]);

    $this->get(sprintf('http://acme.%s/', $this->centralDomain()))
        ->assertOk()
        ->assertSee('See tonight&#039;s menu', false)
        ->assertSee('Tonight&#039;s specials &amp; more', false)
        ->assertDontSee('&amp;#039;', false);
});

it('strips executable url schemes out of every rendered href and src', function (): void {
    // Blade's {{ }} escapes the VALUE but not the SCHEME, so a stored
    // `javascript:` cta_url would render as a live link. Covers both nesting
    // levels (top-level props and repeater items) and both contexts (href, src).
    $tenant = Tenant::factory()->withDomain('acme')->create();
    $this->createTenantBusiness($tenant, ['name' => 'Corner Cafe']);
    $this->createTenantPage($tenant, [
        ['type' => 'cta', 'data' => [
            'variant' => 'offer',
            'heading' => 'Book now',
            'cta_label' => 'Go',
            'cta_url' => 'javascript:alert(1)',
            'secondary_label' => 'Later',
            'secondary_url' => "java\tscript:alert(2)",
        ]],
        ['type' => 'hero', 'data' => [
            'variant' => 'arch',
            'heading' => 'Welcome',
            'image_url' => 'data:text/html;base64,PHNjcmlwdD4x',
        ]],
        ['type' => 'gallery', 'data' => ['variant' => 'arch-grid', 'images' => [
            ['url' => 'JaVaScRiPt:alert(3)', 'alt' => 'Bad'],
            ['url' => 'https://example.com/good.jpg', 'alt' => 'Good'],
        ]]],
    ]);

    $response = $this->get(sprintf('http://acme.%s/', $this->centralDomain()));

    $response->assertOk()
        ->assertDontSee('javascript:', false)
        ->assertDontSee('vbscript:', false)
        ->assertDontSee('data:text/html', false)
        // The legitimate sibling still renders, so the guard is not blanket.
        ->assertSee('https://example.com/good.jpg', false)
        // Labels survive: only the url key is dropped, not the whole block.
        ->assertSee('Book now', false)
        ->assertSee('Welcome', false);
});

it('skips a bound block with a warning when its bind cannot resolve, while siblings render', function (array $block, string $dontSee, bool $withBusiness, int $warnings): void {
    Log::spy();

    $tenant = Tenant::factory()->withDomain('acme')->create();

    if ($withBusiness) {
        $this->createTenantBusiness($tenant, [], 0);
    }

    $this->createTenantPage($tenant, [
        $block,
        ['type' => 'hero', 'data' => ['variant' => 'editorial', 'heading' => 'Still here']],
    ]);

    $this->get(sprintf('http://acme.%s/', $this->centralDomain()))
        ->assertOk()
        ->assertSee('Still here')
        ->assertDontSee($dontSee);

    Log::shouldHaveReceived('warning')
        ->withArgs(fn (string $message, array $context): bool => $message === 'fabricator.block_skipped'
            && $context['reason'] === 'unresolved_bind'
            && $context['type'] === $block['type'])
        ->times($warnings);
})->with([
    'header without a business' => [
        ['type' => 'header', 'data' => ['variant' => 'studio']], 'site-nav-studio', false, 1,
    ],
    'contact without a business' => [
        ['type' => 'contact', 'data' => ['heading' => 'Ghost contact']], 'Ghost contact', false, 1,
    ],
    // The default footer chrome also fails to bind (business without
    // locations) but warns with its own type, so the filter keeps this at 1.
    'contact without locations' => [
        ['type' => 'contact', 'data' => ['heading' => 'Ghost contact']], 'Ghost contact', true, 1,
    ],
    'visit without locations' => [
        ['type' => 'visit', 'data' => ['heading' => 'Ghost visit']], 'Ghost visit', true, 1,
    ],
    // Here the failing type IS footer: the page's block and the default
    // footer chrome each warn.
    'footer without locations' => [
        ['type' => 'footer', 'data' => ['variant' => 'card']], 'site-footer-card', true, 2,
    ],
]);

/*
 * The craft layer (resources/themes/nail-luxe/theme.css) reaches the page through
 * exactly these hooks — the arched photo frame, the price leader, the quote
 * mark and the arrow-link secondary CTA. One page exercises all of them so a
 * view refactor cannot silently drop a detail.
 */
it('renders the craft details through the shared site-* classes', function (): void {
    $tenant = Tenant::factory()->withDomain('acme')->create();

    $this->createTenantPage($tenant, [
        ['type' => 'hero', 'data' => [
            'variant' => 'arch',
            'heading' => 'Welcome friends',
            'image_url' => 'https://example.com/hero.jpg',
        ]],
        ['type' => 'offerings', 'data' => [
            'variant' => 'price-list',
            'items' => [['name' => 'Espresso', 'price' => '$4']],
        ]],
        ['type' => 'testimonials', 'data' => [
            'variant' => 'cards',
            'testimonials' => [['quote' => 'Absolutely wonderful service', 'author' => 'Amy Chen']],
        ]],
        ['type' => 'cta', 'data' => [
            'variant' => 'offer',
            'heading' => 'Ready to book?',
            'cta_label' => 'Book now',
            'cta_url' => '/contact',
            'secondary_label' => 'Call us',
            'secondary_url' => 'tel:+15551234567',
        ]],
    ]);

    $this->get(sprintf('http://acme.%s/', $this->centralDomain()))
        ->assertOk()
        ->assertSeeHtml('site-arch')
        ->assertSeeHtml('site-price-leader')
        ->assertSeeHtml('site-quote-mark')
        ->assertSeeHtml('site-link-cta');
});

/*
 * Double-click-to-edit on the editor canvas resolves what it clicked through
 * these annotations. A repeater item is the case that cannot be resolved any
 * other way: the editor has to be told WHICH item, and the position it is
 * given here is what gets translated into the uuid Filament keys the draft by
 * (resources/js/page-editor/draft-fields.ts).
 */
it('annotates repeater item text with the draft path the inline editor writes to', function (): void {
    $tenant = Tenant::factory()->withDomain('acme')->create();

    $this->createTenantPage($tenant, [
        ['type' => 'offerings', 'data' => ['variant' => 'price-list', 'heading' => 'Why us', 'items' => [
            ['name' => 'Fast turnaround', 'description' => 'Same-day, most days.'],
            ['name' => 'Fair pricing', 'description' => 'No surprises.'],
        ]]],
        ['type' => 'faq', 'data' => ['questions' => [
            ['question' => 'Do you deliver?', 'answer' => 'Within five miles.'],
        ]]],
    ]);

    $this->get(sprintf('http://acme.%s/', $this->centralDomain()))
        ->assertOk()
        // The shared section header names the two fields every block spells
        // the same way...
        ->assertSeeHtml('data-editor-field="heading"')
        // ...and each item is addressed by its position in the repeater.
        ->assertSeeHtml('data-editor-field="items.0.name"')
        ->assertSeeHtml('data-editor-field="items.1.description"')
        ->assertSeeHtml('data-editor-field="questions.0.question"');
});
