<?php

declare(strict_types=1);

/*
 * Every word on the CENTRAL marketing site: the frame, the four pages, the
 * apply wizard, the template library's prose and the theme's style schemes as
 * the marketing site describes them.
 *
 * ONE file, and the group name matters. Split into `central.php`,
 * `templates.php` and `design.php` it broke the tenant page editor:
 * FilamentServiceProvider calls `->translateLabel()` on every action, and
 * `__('Design')` resolves the group `Design` — which on a case-insensitive
 * filesystem finds `design.php` and hands Filament an ARRAY where it wants a
 * label. Green on Linux CI, fatal on a Mac. A group nobody would ever use as a
 * UI label removes the whole class of collision.
 *
 * Only the marketing site. `config('app.locale')` stays `en`, so nothing here
 * reaches a tenant site or either Filament panel — see App\Enums\Locale for why
 * that boundary is drawn where it is.
 *
 * Punctuation is written as real Unicode (’ — …) rather than HTML entities:
 * these strings are echoed through `{{ }}`, and an entity would arrive on the
 * page double-escaped.
 */

return [
    /*
     * Shared button labels. One key per action rather than one per slot: the
     * same "Browse the templates" sits in the hero, the footer and the closing
     * call to action, and three copies is three chances to translate it three
     * ways.
     */
    'actions' => [
        'browse' => 'Browse the templates',
        'use_template' => 'Use this template',
        'continue' => 'Continue',
        'back' => 'Back',
        // The site-wide primary action — the header, the hero, the pricing
        // card and the footer all repeat this one label on purpose.
        'start' => 'Get started',
    ],

    'nav' => [
        'templates' => 'Templates',
        'pricing' => 'Pricing',
        'language' => 'Language',
    ],

    /*
     * The footer's column headings and the one line under the wordmark. The
     * template links inside the columns reuse `templates.<slug>.label`, so the
     * columns never drift from the library.
     */
    'footer' => [
        'tagline' => 'Good websites for small businesses.',
        'product' => 'Product',
        'looks' => 'Looks',
        'faq' => 'FAQ',
    ],

    'home' => [
        'meta_description' => 'Pick a template or let AI draft one inside our design system. Answer a few questions, and your site is live on its own address in minutes.',

        'hero' => [
            // Doubles as the page's <title>: the headline and the search
            // result should make the same promise.
            'title' => 'A real website. A real business.',
            'intro' => 'Pick a template or let AI draft one. Answer a few questions about your business, and your site is live on its own address — photographs real, copy written, editor open.',
            'example' => 'See a finished example',
        ],

        /*
         * The stat band. Every number on it is checkable: the first two are
         * computed in the view (SiteTemplate::libraryCount(), the preset
         * count), and the other two restate promises made elsewhere on the
         * page — no invented user counts on a product this young.
         */
        'stats' => [
            'templates' => ['label' => 'finished templates'],
            'looks' => ['label' => 'looks in one design system'],
            'minutes' => ['value' => '≈4 min', 'label' => 'from picking to live'],
            'drag' => ['value' => '0', 'label' => 'boxes dragged'],
        ],

        /*
         * What the site DOES, one verb per card — scoped strictly to shipped
         * features (pages, leads, locations, SEO, domains). Nothing
         * here may promise selling, payments or bookings.
         */
        'jobs' => [
            'title' => 'Put your site to work',
            'intro' => 'Not a brochure — a site that does the jobs a small business actually needs done.',
            'items' => [
                'menu' => [
                    'title' => 'Show your menu',
                    'body' => 'A priced menu section, filled in during signup.',
                ],
                'leads' => [
                    'title' => 'Catch every enquiry',
                    'body' => 'Form messages land in your dashboard, none lost.',
                ],
                'find' => [
                    'title' => 'Help people find you',
                    'body' => 'Address, hours and phone, bound to your real location.',
                ],
                'seo' => [
                    'title' => 'Get found on search',
                    'body' => 'Titles, descriptions and a sitemap, already wired.',
                ],
                'domain' => [
                    'title' => 'Bring your own domain',
                    'body' => 'Go live on a free address, switch to yours anytime.',
                ],
            ],
        ],

        /*
         * The two entry points, presented as equals. The AI card is framed as
         * "AI inside our design system", never as raw technology — and both
         * cards honestly lead to the gallery, because both paths really do run
         * through picking a template and the wizard.
         */
        'paths' => [
            'eyebrow' => 'No experience required',
            'title' => 'Two ways in. One finished site.',
            'ai' => [
                'title' => 'Let AI draft it',
                'body' => 'Answer a few questions and AI drafts the whole site inside our design system — layout, copy, sections. Every word stays editable.',
                'cta' => 'Start with AI',
            ],
            'template' => [
                'title' => 'Start from a template',
                'body' => ':count finished sites, each one fluent in your trade. Open the live demo, make it yours in minutes.',
                'cta' => 'Pick a template',
            ],
        ],

        'how' => [
            'eyebrow' => 'How it works',
            'title' => 'Three steps, and none of them are "drag a box"',
            'steps' => [
                'pick' => [
                    'title' => 'Pick a template',
                    'body' => ':count trades, each one a finished site rather than a wireframe. Open the live demo before you decide.',
                ],
                'answer' => [
                    'title' => 'Answer a few questions',
                    'body' => 'Your name, your address, a handful of things you sell. Skip any of it and the example copy stays.',
                ],
                'live' => [
                    'title' => 'Go live',
                    'body' => 'Your site is up on yourname.:host straight away, with the editor open on the home page.',
                ],
            ],
        ],

        'templates' => [
            'eyebrow' => 'Templates',
            'title' => 'Start from a site that already knows your trade',
            'intro' => 'Every one is a real, published site you can open right now — not a screenshot of an idea.',
        ],

        'design' => [
            'eyebrow' => 'One design system',
            // Counted, not typed. This line said "Seven looks" against eight
            // presets for two releases — the same failure SiteTemplate::
            // libraryCount() exists to prevent, and the one claim on the page a
            // visitor can check by counting the cards under it.
            'title' => ':count looks, and no way to make an ugly one',
            'intro' => 'You never pick a font size or a hex code. You pick a look, and every section on every page follows it — headings, spacing, corners, the lot.',
        ],

        /*
         * The made-with wall: our social proof is that the demo sites are
         * real, published and live right now — not screenshots of an idea.
         */
        'made' => [
            'eyebrow' => 'Real sites, live now',
            'title' => 'Every one of these is live right now',
            'intro' => 'Not mockups. Each one is a published site on its own address.',
            'all' => 'See all :count live demos',
        ],

        /*
         * PLACEHOLDER testimonials — replace all three with real customer
         * quotes before launch. No stock faces, same reason the templates
         * carry "no stock photograph pretending to be you".
         */
        'quotes' => [
            'title' => 'From people who run the till',
            'items' => [
                'one' => [
                    'quote' => 'Friday-night booking calls doubled.',
                    'name' => 'Ms. Chen',
                    'trade' => 'Sichuan restaurant',
                ],
                'two' => [
                    'quote' => 'People read the menu before they walk in now.',
                    'name' => 'Wang',
                    'trade' => 'Pizza shop',
                ],
                'three' => [
                    'quote' => 'I can’t design. No customer can tell.',
                    'name' => 'Amy',
                    'trade' => 'Nail salon',
                ],
            ],
        ],

        /*
         * The pricing teaser. The `price` value is a PLACEHOLDER — set the
         * real number before launch. One plan, no tiers: a young product
         * comparing three of its own columns reads as theatre.
         */
        'pricing' => [
            'eyebrow' => 'Pricing',
            'title' => 'One price. Everything in.',
            'intro' => 'Build first, decide when you see it — no card required.',
            'price' => '¥99',
            'period' => 'per month',
            'note' => 'Every feature, every template, every look. Nothing to compare.',
            'includes' => [
                'address' => 'Your own web address',
                'templates' => 'Every template and every look',
                'editor' => 'The visual editor',
                'seo' => 'SEO wired in',
                'forms' => 'Enquiry forms into your dashboard',
            ],
        ],

        /*
         * Objection handling, in the order people actually raise them. `:host`
         * and `:count` are substituted in the view, same as `how.steps`.
         */
        'faq' => [
            'title' => 'Questions, answered',
            'items' => [
                'speed' => [
                    'q' => 'How long until my site is live?',
                    'a' => 'Minutes. Pick a template, answer a few questions, and it is running on yourname.:host.',
                ],
                'design' => [
                    'q' => 'I’m not a designer — will it look bad?',
                    'a' => 'No. You pick a look; sizes, spacing and colour are already decided. :count looks, switchable anytime.',
                ],
                'domain' => [
                    'q' => 'Can I use my own domain?',
                    'a' => 'Yes. Go live on the free address first, connect your own domain whenever you’re ready.',
                ],
                'ai' => [
                    'q' => 'Will the AI copy sound fake?',
                    'a' => 'AI drafts inside your trade’s template and our design system, and every word stays editable. Skip a question and the written example stays.',
                ],
                'edit' => [
                    'q' => 'Can I change things after it’s live?',
                    'a' => 'Always. The editor is always open — a word, a photo, or the whole look.',
                ],
                'seo' => [
                    'q' => 'Will search engines find me?',
                    'a' => 'Yes. Every site ships with SEO wired in — titles, descriptions and a sitemap.',
                ],
                'pay' => [
                    'q' => 'Do I pay before I see it?',
                    'a' => 'No. No card — your site goes live first, decide when you’ve seen it.',
                ],
                'leads' => [
                    'q' => 'Can customers reach me through the site?',
                    'a' => 'Yes. Every form message lands in your dashboard.',
                ],
            ],
        ],

        'cta' => [
            'title' => 'Your site is about four minutes away',
            'intro' => 'No card, no call, no blank page. Pick the template that fits and start filling it in.',
        ],
    ],

    'gallery' => [
        'meta_title' => 'Website templates for small businesses',
        'meta_description' => ':count finished websites, one for each trade. Open the live demo, then make it yours in a few minutes.',
        'eyebrow' => 'Templates',
        'title' => ':count finished sites. Pick the one that fits.',
        'intro' => 'Each one is a real published site, not a wireframe — open the live demo, read the copy, scroll it on your phone. When you find the right one, it takes a few minutes to make it yours.',
    ],

    'card' => [
        'alt' => 'The :template template',
        'cta' => 'See the template',
    ],

    'detail' => [
        'meta_title' => ':template website template',
        'back' => 'All templates',
        'phone_alt' => 'The :template template on a phone',
        'iframe_title' => 'Live demo of the :template template',

        'look' => [
            'title' => 'The look',
            'note' => 'Change it whenever you like — every section on every page follows the look you pick.',
        ],

        'pages' => [
            'title' => 'What you get',
            'sections' => ':count sections',
        ],

        'questions' => [
            'title' => 'What we’ll ask you',
            'note' => 'All optional — skip them and the page keeps a “replace this” prompt.',
        ],

        'mobile' => [
            'title' => 'It reads just as well on a phone',
        ],

        'demo' => [
            'title' => 'The live demo',
            'served_from' => 'This is the real site, served from :host.',
            'view' => 'View the live demo',
            'open' => 'Open the live demo',
        ],

        'cta' => [
            'title' => 'Make it yours',
            'intro' => 'Answer a few questions and this site goes live on your own address, ready to edit.',
        ],
    ],

    'wizard' => [
        'title' => 'Let’s build your site',
        'progress' => 'Progress',
        'optional' => '(optional)',

        'steps' => [
            'business' => 'Your business',
            'content' => 'Your content',
            'account' => 'Your account',
        ],

        'business_name' => 'What is the business called?',
        'address' => 'Your web address',
        'use_suggestion' => 'Use :subdomain instead',
        'available' => ':domain is free',
        'tagline' => 'One line about the business',
        'city' => 'Town or city',
        'phone' => 'Phone',

        'content_intro' => 'These go straight onto your pages. Leave any of them blank — or skip the lot — and the page keeps a “replace this” prompt until you fill it in the editor.',
        'skip' => 'Skip — fill these in later in the editor',

        'account_intro' => 'Last step. This is the account you’ll sign in with to edit your site.',
        'email' => 'Email',
        'password' => 'Password',
        // The honeypot's label. Never seen by a person, so it exists only to
        // read plausibly to a form filler.
        'honeypot' => 'Website',
        'submit' => 'Build my site',
        'submitting' => 'Building your site…',
        'rate_limited' => 'Too many sites created from this connection. Try again in :minutes minutes.',

        'done' => [
            'eyebrow' => 'Your site is live',
            'title' => ':business is on the internet',
            // :url arrives already wrapped in the markup that emphasises it,
            // so each language can punctuate the sentence its own way.
            'published' => 'It’s published at :url.',
            'drafts' => 'The pages are saved as drafts so you can read them over before anyone else does — open the editor and hit publish when you’re happy. Photographs are still landing; give them a minute.',
            'open_editor' => 'Open the editor',
            'view_site' => 'View my site',
        ],
    ],

    'not_found' => [
        'title' => 'Page not found',
        'body' => 'That link does not lead anywhere. The templates are a better place to start.',
        'cta' => 'Browse templates',
    ],

    /*
     * The wizard's web-address validation. Here rather than in validation.php
     * because they are marketing-site copy in the same voice as the questions
     * above them, not framework rule messages.
     *
     * @see \App\Actions\Templates\ValidateSubdomain
     */
    'subdomain' => [
        'invalid' => 'Use 3 to 63 letters, numbers or hyphens — for example "corner-cafe".',
        'reserved' => 'That address is reserved. Please choose another.',
        'taken' => 'That address is already taken.',
    ],

    /*
     * The marketing copy for every hand-curated template: its name, the line on
     * its gallery card, the three reasons to pick it, and the wizard questions it
     * asks.
     *
     * Keyed by SiteTemplate::$value, then by TemplateField::$key. Two levels rather
     * than one flat field map on purpose — `service_one` means "your most-booked
     * service" in the hair studio and "the service you are known for" in the nail
     * salon, so a shared key would have to pick one.
     *
     * What is NOT here: the templates' own page content and the `example` values
     * behind each field. Those are seeded into a tenant's `pages` rows when the
     * template is applied, so translating them is a separate job with a data
     * migration attached to it.
     *
     * @see \App\Templates\SiteTemplate::label()
     * @see \App\Templates\SiteTemplate::fieldLabel()
     */
    'templates' => [
        'nail-salon' => [
            'label' => 'Nail salon',
            'description' => 'Arched photographs, a serif headline and a price list set like a printed card.',
            'highlights' => [
                'Arched photo frames and a headline with one phrase in italic',
                'A priced service menu, filled in during signup',
                'Three looks to choose from: blush and plum, cream and sage, ivory and noir',
            ],
            'fields' => [
                'service_one' => [
                    'label' => 'The service you are known for',
                    'help' => 'It leads the menu on both pages.',
                ],
                'service_one_price' => ['label' => 'Its price'],
                'service_two' => ['label' => 'A second service'],
                'service_two_price' => ['label' => 'Its price'],
                'service_three' => ['label' => 'Something for feet'],
                'service_three_price' => ['label' => 'Its price'],
            ],
        ],

    ],

    /*
     * The schemes as the MARKETING site describes them, keyed
     * by Scheme::$slug. The group keeps its `presets` name: these are lang keys,
     * not code, and renaming them buys nothing.
     *
     * A deliberate fork from Scheme::$label/$description, which stay hard
     * English literals. Those two feed the tenant panel's scheme picker AND two AI
     * system prompts (SiteDraftPrompt, PageEditPrompt), where the description plus
     * its synonyms are the whole grounding for a request like "make it more
     * premium". Translating the strings the model reasons over would quietly change
     * which scheme it picks, so the marketing surface gets its own copy instead and
     * the prompt keeps the English it was tuned against.
     *
     * @see \App\Themes\Definitions\NailLuxe
     * @see \App\Ai\Prompts\SiteDraftPrompt::schemesSection()
     */
    'presets' => [
        'blush-plum' => [
            'label' => 'Blush & plum',
            'description' => 'Blush walls, deep plum ink and a condensed serif — the signature boutique studio.',
        ],
        'cream-sage' => [
            'label' => 'Cream & sage',
            'description' => 'Cream linen, sage green and a warm editorial serif — the natural, non-toxic studio.',
        ],
        'ivory-noir' => [
            'label' => 'Ivory & noir',
            'description' => 'Ivory paper, black lacquer and a high-contrast didone — the couture nail atelier.',
        ],
    ],
];
