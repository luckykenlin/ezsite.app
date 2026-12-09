<?php

declare(strict_types=1);

namespace App\Themes\Definitions\NailLuxe\Pages;

use App\Themes\ThemePage;
use Filament\Support\Icons\Heroicon;

/**
 * How to book: the enquiry form with its call / visit / email cards, the
 * practical strip with today's hours, and the booking questions. The facts come
 * from the business profile and the theme's {@see \App\Themes\Definitions\NailLuxe\Placeholders}, so the page
 * writes only the surrounding voice.
 */
final readonly class Contact
{
    public static function definition(): ThemePage
    {
        return new ThemePage(
            key: 'contact',
            label: 'Contact',
            description: 'Book or ask a question — the enquiry form, hours and how to find the studio.',
            icon: Heroicon::OutlinedEnvelope,
            title: 'Visit',
            metaDescription: 'Address, hours and booking phone for {business_name} in {city}.',
            blocks: [
                ['type' => 'hero', 'variant' => 'editorial', 'data' => [
                    'eyebrow' => '{city}',
                    'heading' => 'Book a *chair*',
                    'subheading' => '{contact_intro}',
                ]],
                ['type' => 'contact', 'tone' => 'base', 'spacing' => 'airy', 'data' => [
                    'heading' => 'Send a *message*',
                    'intro' => '{contact_form_intro}',
                    'show_form' => true,
                    'show_hours' => false,
                    'success_message' => '{contact_success}',
                ]],
                ['type' => 'visit', 'data' => [
                    'heading' => 'The studio *today*',
                    'intro' => '{visit_intro}',
                    'show_hours' => true,
                ]],
                ['type' => 'faq', 'data' => [
                    'heading' => 'Before you *book*',
                    'questions' => [
                        ['question' => 'What is the cancellation policy?', 'answer' => '{cancellation_answer}'],
                        ['question' => 'Can I bring a picture?', 'answer' => '{reference_photo_answer}'],
                        ['question' => 'How do you take payment?', 'answer' => '{payment_answer}'],
                    ],
                ]],
            ],
            draftSlug: '/contact',
        );
    }
}
