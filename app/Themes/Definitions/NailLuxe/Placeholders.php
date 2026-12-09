<?php

declare(strict_types=1);

namespace App\Themes\Definitions\NailLuxe;

/**
 * The facts a nail studio's pages leave open, declared once.
 *
 * Every `{token}` in this theme's pages and chrome that is not one of the five
 * profile tokens (`{business_name}`, `{tagline}`, `{city}`, `{phone}`,
 * `{email}`) is a FACT about the business — a rating, a price, a quote, a
 * policy, a staff name — that the theme cannot know and must never invent. The
 * value here is what an owner sees until they write their own: an honest
 * "replace this" prompt, never a plausible-looking claim. A demo site swaps
 * each prompt for its template's demo value
 * ({@see \App\Templates\TemplateDefinition::$demoFacts}), which is the only
 * place invented facts live.
 *
 * Fallbacks are literal and contain no tokens: substitution is a single pass.
 */
final readonly class Placeholders
{
    /**
     * @return array<string, string>
     */
    public static function catalog(): array
    {
        $answer = 'Replace this with your own answer.';
        $service = 'Replace with a service';
        $price = '$00';
        $review = 'Replace this with a real review from a client — one honest sentence about their nails.';
        $reviewAuthor = 'A happy client';
        $reviewRole = 'Replace with a short detail about them';
        $photo = 'Replace with a photo of a recent set';
        $about = 'Replace with what is included and how long it takes.';

        return [
            'home_intro' => 'Replace this with one sentence about how an appointment feels.',
            'figure_one' => '0.0',
            'figure_one_label' => 'Replace with your average rating',
            'figure_two' => '00',
            'figure_two_label' => 'Replace with a second figure, such as years open',
            'figure_three' => '000',
            'figure_three_label' => 'Replace with a third figure, such as sets painted',
            'founder_quote' => 'Replace this with a sentence from the owner — why the studio exists and how it treats a client.',
            'founder_name' => "The owner's name",
            'home_menu_intro' => 'Replace this with a line about your menu and how you price it.',
            'gallery_alt_one' => $photo,
            'gallery_alt_two' => $photo,
            'gallery_alt_three' => $photo,
            'review_one' => $review,
            'review_one_author' => $reviewAuthor,
            'review_one_role' => $reviewRole,
            'review_two' => 'Replace this with a second review, or delete it.',
            'review_two_author' => $reviewAuthor,
            'review_two_role' => $reviewRole,
            'offer_heading' => 'Your next set, *booked*',
            'offer_body' => 'Replace this with your offer — a first-visit price, a gift card, or simply how to book.',

            'service_one' => $service,
            'service_one_price' => $price,
            'service_one_about' => $about,
            'service_two' => $service,
            'service_two_price' => $price,
            'service_two_about' => $about,
            'service_three' => $service,
            'service_three_price' => $price,
            'service_three_about' => $about,
            'classic_manicure' => $service,
            'classic_manicure_price' => $price,
            'builder_gel' => $service,
            'builder_gel_price' => $price,
            'removal' => $service,
            'removal_price' => $price,
            'gel_pedicure' => $service,
            'gel_pedicure_price' => $price,
            'chrome_foil' => $service,
            'chrome_or_foil' => $service,
            'chrome_foil_price' => $price,
            'accent_nails' => $service,
            'accent_nails_price' => $price,
            'french_tips' => $service,
            'french_tips_price' => $price,

            'services_intro' => 'Replace this with a line about what every appointment includes and how you price it.',
            'services_menu_intro' => 'Replace every service and price below with your own.',
            'walk_ins_answer' => $answer,
            'fills_answer' => $answer,
            'longevity_answer' => $answer,
            'drill_answer' => $answer,
            'services_cta_heading' => 'Ready for *your* set?',
            'services_cta_body' => 'Replace this with how to book — by phone, by message, or online.',

            'contact_intro' => 'Replace this with how you prefer clients to book.',
            'contact_form_intro' => 'Tell us what you would like done and when suits you — we will reply to confirm.',
            'contact_success' => 'Thank you — we will be in touch to confirm your appointment.',
            'visit_intro' => 'Replace this with how to find you — parking, the entrance, the floor.',
            'cancellation_answer' => $answer,
            'reference_photo_answer' => $answer,
            'payment_answer' => $answer,

            'footer_note' => 'Replace this with a short note, such as how booking works.',
        ];
    }
}
