<?php

declare(strict_types=1);

namespace App\Themes\Definitions\NailLuxe\Pages;

use App\Themes\ThemePage;
use Filament\Support\Icons\Heroicon;

/**
 * The studio's landing page: the arched opening, the studio's credentials,
 * the service categories, recent work, a client's words and the offer band.
 *
 * Trade-specific, because this theme only exists for nail studios, and written
 * as the finished page a client would want to land on. The copy that asserts a
 * fact about the business — a rating, a price, a quote, a name, an offer — is a
 * `{token}` from {@see \App\Themes\Definitions\NailLuxe\Placeholders}, so it reads as an honest prompt on an
 * owner's site and as the template's demo value on a demo site.
 */
final readonly class Home
{
    public static function definition(): ThemePage
    {
        return new ThemePage(
            key: 'home',
            label: 'Home',
            description: 'A studio landing page — arched opening, credentials, service categories, recent work and an offer.',
            icon: Heroicon::OutlinedHome,
            title: '{business_name}',
            metaDescription: '{business_name} — {tagline}. Structured gel and freehand nail art in {city}, by appointment.',
            blocks: [
                ['type' => 'hero', 'variant' => 'arch', 'data' => [
                    'eyebrow' => 'Nail studio · {city}',
                    'heading' => 'Nails, painted *slowly* and by hand',
                    'subheading' => '{home_intro}',
                    'cta_label' => 'Book an appointment',
                    'cta_url' => '/contact',
                    'image_query' => 'manicure hands soft light',
                ]],
                ['type' => 'credentials', 'data' => [
                    'eyebrow' => 'Why clients stay',
                    'heading' => 'Rooted in *calm*',
                    'figures' => [
                        ['value' => '{figure_one}', 'label' => '{figure_one_label}'],
                        ['value' => '{figure_two}', 'label' => '{figure_two_label}'],
                        ['value' => '{figure_three}', 'label' => '{figure_three_label}'],
                    ],
                    'quote' => '{founder_quote}',
                    'quote_author' => '{founder_name}',
                    'quote_role' => 'Founder, {business_name}',
                    'image_query' => 'nail salon interior calm',
                ]],
                ['type' => 'offerings', 'variant' => 'category-cards', 'data' => [
                    'heading' => 'The *menu*',
                    'intro' => '{home_menu_intro}',
                    'items' => [
                        ['group' => 'Hands', 'name' => '{service_one}', 'price' => '{service_one_price}'],
                        ['group' => 'Hands', 'name' => '{classic_manicure}', 'price' => '{classic_manicure_price}'],
                        ['group' => 'Hands', 'name' => '{removal}', 'price' => '{removal_price}'],
                        ['group' => 'Feet', 'name' => '{service_three}', 'price' => '{service_three_price}'],
                        ['group' => 'Feet', 'name' => '{gel_pedicure}', 'price' => '{gel_pedicure_price}'],
                        ['group' => 'Art', 'name' => '{service_two}', 'price' => '{service_two_price}'],
                        ['group' => 'Art', 'name' => '{chrome_foil}', 'price' => '{chrome_foil_price}'],
                        ['group' => 'Art', 'name' => '{accent_nails}', 'price' => '{accent_nails_price}'],
                    ],
                ]],
                ['type' => 'gallery', 'variant' => 'arch-grid', 'data' => [
                    'heading' => 'Recent *sets*',
                    'images' => [
                        ['alt' => '{gallery_alt_one}'],
                        ['alt' => '{gallery_alt_two}'],
                        ['alt' => '{gallery_alt_three}'],
                    ],
                    'image_query' => 'nail art manicure close up',
                ]],
                ['type' => 'testimonials', 'variant' => 'cards', 'data' => [
                    'heading' => 'Why they keep *coming back*',
                    'testimonials' => [
                        ['quote' => '{review_one}', 'author' => '{review_one_author}', 'role' => '{review_one_role}'],
                        ['quote' => '{review_two}', 'author' => '{review_two_author}', 'role' => '{review_two_role}'],
                    ],
                ]],
                ['type' => 'cta', 'variant' => 'offer', 'data' => [
                    'heading' => '{offer_heading}',
                    'body' => '{offer_body}',
                    'cta_label' => 'Book now',
                    'cta_url' => '/contact',
                    'secondary_label' => 'See the full menu',
                    'secondary_url' => '/services',
                    'image_query' => 'manicure pastel nails',
                ]],
            ],
        );
    }
}
