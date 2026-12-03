<?php

declare(strict_types=1);

namespace App\Templates\Definitions;

use App\Enums\PhotoCategory;
use App\StockPhotos\PhotoOrientation;
use App\Templates\DemoProfile;
use App\Templates\PhotoQuery;
use App\Templates\TemplateDefinition;
use App\Templates\TemplateField;
use App\Themes\Definitions\NailLuxe;
use App\Themes\Theme;

/**
 * Independent nail studio — the template for {@see Theme::NailLuxe}: that
 * theme's home, services and contact pages, in its blush-and-plum scheme,
 * filled with the invented studio below.
 *
 * Everything about HOW those pages are built and worded lives in the theme
 * ({@see NailLuxe}); this class only says who the demo business is. A
 * `{token}` the theme leaves open is answered here for the demo site, and
 * for an owner's signup it is answered by the owner or left as the theme's
 * honest prompt — never by anything below.
 */
final readonly class NailSalon
{
    public static function definition(): TemplateDefinition
    {
        $profile = self::demoProfile();

        return new TemplateDefinition(
            theme: Theme::NailLuxe,
            scheme: NailLuxe::BLUSH_PLUM,
            brandPrimary: '#6E1E3A',
            brandSecondary: '#F7EDE8',
            brandAccent: '#C9708A',
            category: 'nail salon',
            pageKeys: ['home', 'services', 'contact'],
            photoQueries: self::photoQueries(),
            demoProfile: $profile,
            demoFacts: self::demoFacts($profile),
            extraFields: self::extraFields(),
        );
    }

    private static function demoProfile(): DemoProfile
    {
        return new DemoProfile(
            name: 'The Lacquer Room',
            tagline: 'Hand-painted nails, one chair at a time',
            description: 'A six-chair nail studio doing structured gel, freehand art and unhurried appointments — low light in the room, colour-true light at the chair.',
            city: 'Savannah',
            phone: '(912) 555-0184',
            email: 'hello@lacquerroom.example',
            addressLine1: '41 Whitaker Street',
            state: 'GA',
            postalCode: '31401',
            timezone: 'America/New_York',
        );
    }

    /**
     * @return list<TemplateField>
     */
    private static function extraFields(): array
    {
        return [
            new TemplateField('service_one'),
            new TemplateField('service_one_price'),
            new TemplateField('service_two'),
            new TemplateField('service_two_price'),
            new TemplateField('service_three'),
            new TemplateField('service_three_price'),
        ];
    }

    /**
     * @return list<PhotoQuery>
     */
    private static function photoQueries(): array
    {
        return [
            new PhotoQuery('nail art manicure close up', category: PhotoCategory::Product, count: 6),
            new PhotoQuery('nail salon interior calm', category: PhotoCategory::Interior, count: 4),
            new PhotoQuery('manicure hands soft light', category: PhotoCategory::People, count: 4),
            new PhotoQuery('manicure pastel nails', category: PhotoCategory::Product, count: 3),
            new PhotoQuery('nail polish bottles pastel', category: PhotoCategory::Product, count: 2),
            new PhotoQuery('nail technician portrait salon', PhotoOrientation::Portrait, PhotoCategory::People, 3),
        ];
    }

    /**
     * What the demo studio claims at every fact token of {@see NailLuxe}'s
     * catalog its three pages use. These are the invented facts, and they stop
     * here: an owner's signup never reads them.
     *
     * @return array<string, string>
     */
    private static function demoFacts(DemoProfile $profile): array
    {
        return [
            'home_intro' => 'Six chairs, ninety-minute appointments, and a lamp bright enough to catch every edge. No double-booking, no rushing the cuticle work.',
            'figure_one' => '4.9',
            'figure_one_label' => 'Average rating, two hundred reviews',
            'figure_two' => '6',
            'figure_two_label' => 'Chairs, never double-booked',
            'figure_three' => '90',
            'figure_three_label' => 'Minutes for every set',
            'founder_quote' => 'I opened the studio I wanted to sit in: quiet, unhurried, and honest about what will still look good in week three.',
            'founder_name' => 'Mara Ellison',
            'home_menu_intro' => 'Hands, feet and everything painted. Every price is the price of the appointment, not the opening bid.',
            'gallery_alt_one' => 'Milky pink almond set with a gold cuff ring',
            'gallery_alt_two' => 'Micro-French in oxblood',
            'gallery_alt_three' => 'Hand-painted florals on a nude base',
            'review_one' => 'Three weeks in and not one lift. I keep checking the edges, and they keep being fine.',
            'review_one_author' => 'Priya N.',
            'review_one_role' => 'In every month since 2023',
            'review_two' => 'I asked for something loud for a wedding and got the exact shade that was in my head, which has genuinely never happened to me before.',
            'review_two_author' => 'Dominique R.',
            'review_two_role' => 'Bride, June',
            'offer_heading' => 'Your first set, *fifteen off*',
            'offer_body' => 'New to the studio? Mention the website when you book and your first appointment is fifteen percent off.',

            'service_one' => 'Structured gel manicure',
            'service_one_price' => '$65',
            'service_one_about' => 'Ninety minutes. Cuticle work under magnification and a built apex that grows out flat.',
            'service_two' => 'Hand-painted art set',
            'service_two_price' => '$95',
            'service_two_about' => 'Line work, chrome, foil or hand-painted — priced by what is on the nail, agreed before we start.',
            'service_three' => 'Dry pedicure',
            'service_three_price' => '$75',
            'service_three_about' => 'No basin and no soaking — dry work holds longer. Callus work included.',
            'classic_manicure' => 'Classic manicure',
            'classic_manicure_price' => '$40',
            'builder_gel' => 'Builder gel overlay',
            'builder_gel_price' => '$60',
            'removal' => 'Removal and reset',
            'removal_price' => '$20',
            'gel_pedicure' => 'Gel pedicure',
            'gel_pedicure_price' => '$70',
            'chrome_foil' => 'Chrome and foil',
            'chrome_or_foil' => 'Chrome or foil',
            'chrome_foil_price' => '$15',
            'accent_nails' => 'Accent nails',
            'accent_nails_price' => '$10',
            'french_tips' => 'French tips',
            'french_tips_price' => '$12',

            'services_intro' => 'Every price below is the price of the appointment, not the opening bid. Art is quoted at the chair before anything is painted.',
            'services_menu_intro' => "Removal of our own work is included. Removal of somebody else's is fifteen dollars and no commentary.",
            'walk_ins_answer' => 'Rarely, and only when somebody cancels. Call '.$profile->phone.' and ask — Tuesday afternoons are the likeliest.',
            'fills_answer' => 'We will take it off and start clean instead. There is no way to know what is underneath, and we would rather own the whole thing.',
            'longevity_answer' => 'Three to four weeks before a fill, longer if you are gentle with them. Anything lifting inside two weeks is our problem to fix, free.',
            'drill_answer' => 'On product, yes. On your natural nail, never — that is where the thinning and the sensitivity come from.',
            'services_cta_heading' => 'The book opens *on Sundays*',
            'services_cta_body' => 'Appointments go up a week at a time. Call and we will find you a chair — or a cancellation, which comes up more often than you would think.',

            'contact_intro' => 'The phone is answered between clients, so leave a message if it rings out. Everybody gets called back the same day.',
            'contact_form_intro' => 'Street parking is free after six. If the door is locked we are mid-appointment — buzz once and give us a minute.',
            'contact_success' => 'Thank you — we will call you back the same day to put you in the book.',
            'visit_intro' => 'Six chairs, by appointment. Call for a cancellation — they come up more often than you would think.',
            'cancellation_answer' => 'Twenty-four hours, and we mean it kindly — the chair is ninety minutes that somebody else wanted.',
            'reference_photo_answer' => 'Please do. It is by far the fastest way to get what is in your head onto your hands.',
            'payment_answer' => 'Card, tap or cash, and tips in any of the three.',

            'footer_note' => 'The book opens a week at a time.',
        ];
    }
}
