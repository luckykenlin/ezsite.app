<?php

declare(strict_types=1);

namespace App\Themes\Definitions\NailLuxe\Pages;

use App\Themes\ThemePage;
use Filament\Support\Icons\Heroicon;

/**
 * The price list: a type-only opening, the full menu grouped by category on
 * hairline rules, the questions asked before a first appointment, and the
 * offer. Every service, price, description and answer is a `{token}` from
 * {@see \App\Themes\Definitions\NailLuxe\Placeholders} — a page must never quote a studio's prices or policies
 * for it.
 */
final readonly class Services
{
    public static function definition(): ThemePage
    {
        return new ThemePage(
            key: 'services',
            label: 'Services',
            description: 'The full price list grouped by category, with answers to the questions asked before booking.',
            icon: Heroicon::OutlinedTag,
            title: 'Services',
            metaDescription: 'Manicures, pedicures and nail art at {business_name} in {city}, with prices and how long each appointment takes.',
            blocks: [
                ['type' => 'hero', 'variant' => 'editorial', 'data' => [
                    'eyebrow' => 'Services & prices',
                    'heading' => 'What a chair *gets you*',
                    'subheading' => '{services_intro}',
                    'cta_label' => 'Book an appointment',
                    'cta_url' => '/contact',
                ]],
                ['type' => 'offerings', 'variant' => 'price-list', 'data' => [
                    'heading' => 'The *menu*',
                    'intro' => '{services_menu_intro}',
                    'items' => [
                        ['group' => 'Manicures', 'name' => '{service_one}', 'price' => '{service_one_price}', 'description' => '{service_one_about}'],
                        ['group' => 'Manicures', 'name' => '{classic_manicure}', 'price' => '{classic_manicure_price}'],
                        ['group' => 'Manicures', 'name' => '{builder_gel}', 'price' => '{builder_gel_price}'],
                        ['group' => 'Manicures', 'name' => '{removal}', 'price' => '{removal_price}'],
                        ['group' => 'Pedicures', 'name' => '{service_three}', 'price' => '{service_three_price}', 'description' => '{service_three_about}'],
                        ['group' => 'Pedicures', 'name' => '{gel_pedicure}', 'price' => '{gel_pedicure_price}'],
                        ['group' => 'Nail art', 'name' => '{service_two}', 'price' => 'from {service_two_price}', 'description' => '{service_two_about}'],
                        ['group' => 'Nail art', 'name' => '{chrome_or_foil}', 'price' => '{chrome_foil_price}'],
                        ['group' => 'Nail art', 'name' => '{accent_nails}', 'price' => '{accent_nails_price}'],
                        ['group' => 'Nail art', 'name' => '{french_tips}', 'price' => '{french_tips_price}'],
                    ],
                ]],
                ['type' => 'faq', 'data' => [
                    'heading' => 'Asked at the *desk*',
                    'intro' => 'The questions that come up before a first appointment.',
                    'questions' => [
                        ['question' => 'Do you take walk-ins?', 'answer' => '{walk_ins_answer}'],
                        ['question' => "Can you fill another salon's set?", 'answer' => '{fills_answer}'],
                        ['question' => 'How long does a set actually last?', 'answer' => '{longevity_answer}'],
                        ['question' => 'Do you use a drill?', 'answer' => '{drill_answer}'],
                    ],
                ]],
                ['type' => 'cta', 'variant' => 'offer', 'data' => [
                    'heading' => '{services_cta_heading}',
                    'body' => '{services_cta_body}',
                    'cta_label' => 'Call {phone}',
                    'cta_url' => 'tel:{phone}',
                    'image_query' => 'nail polish bottles pastel',
                ]],
            ],
            draftSlug: '/services',
        );
    }
}
