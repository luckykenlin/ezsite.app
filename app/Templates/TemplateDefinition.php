<?php

declare(strict_types=1);

namespace App\Templates;

use App\Themes\Scheme;
use App\Themes\Theme;
use App\Themes\ThemePage;
use InvalidArgumentException;
use Spatie\OpeningHours\OpeningHours;

/**
 * Everything one hand-curated industry template is: a theme to render
 * through, a scheme of that theme, the theme pages it includes, the demo
 * values that make its showcase site read like a real shop, and the
 * questions to ask before applying it.
 *
 * A template is thin fill data, and that is the product decision this class
 * encodes. The THEME is the unit of design: it owns every page's structure
 * and copy ({@see ThemePage}) and its header and footer, and it
 * declares which parts of that copy are facts about a business as `{token}`
 * placeholders ({@see \App\Themes\ThemeDefinition::$placeholders}). A template
 * lists which pages it includes by key and says what the demo business is —
 * {@see $demoProfile} for the profile tokens, {@see $demoFacts} for the fact
 * tokens — and nothing about blocks. The demo site fills the placeholders with
 * those values; an owner's signup fills them from their own answers and leaves
 * every fact they did not give as the theme's honest prompt, so the invented
 * facts never leave the demo.
 *
 * {@see pages()} comes out in the validator's INPUT shape, so a template can
 * only ever produce what the AI path is allowed to produce — `SiteTemplateTest`
 * runs every one of them through {@see \App\Ai\SiteDraftValidator} and fails
 * on a single dropped block.
 */
final readonly class TemplateDefinition
{
    /**
     * @param  Theme  $theme  the theme the provisioned tenant renders through, and
     *                        the owner of every page and the chrome
     * @param  string  $scheme  the slug of a scheme in `$theme`; the whole look,
     *                          used as it is — a template picks a scheme and
     *                          nothing finer
     * @param  string  $category  the Business `category`, which also seeds the
     *                            per-item photo searches
     * @param  non-empty-list<string>  $pageKeys  keys of `$theme`'s pages, in site
     *                                            order; the first is the home page
     * @param  list<PhotoQuery>  $photoQueries
     * @param  array<string, string>  $demoFacts  the demo business's value for each
     *                                            fact token its pages use, keyed like the
     *                                            theme catalog; the only place invented
     *                                            facts live
     * @param  list<TemplateField>  $extraFields  the facts an owner types at signup
     */
    public function __construct(
        public Theme $theme,
        public string $scheme,
        public string $brandPrimary,
        public string $brandSecondary,
        public string $brandAccent,
        public string $category,
        public array $pageKeys,
        public array $photoQueries,
        public DemoProfile $demoProfile,
        public array $demoFacts = [],
        public array $extraFields = [],
    ) {
        //
    }

    /**
     * The theme's pages this template includes, in the validator's INPUT shape
     * and still carrying their `{tokens}`.
     *
     * Throws on a key the theme does not design: a template is hand-authored
     * PHP, so that is an authoring error to surface at the first call, not a
     * page to silently skip.
     *
     * @return non-empty-list<array<string, mixed>>
     */
    public function pages(): array
    {
        $pages = [];

        foreach ($this->pageKeys as $key) {
            $page = $this->theme->definition()->page($key);

            throw_if(
                ! $page instanceof ThemePage,
                InvalidArgumentException::class,
                sprintf('The %s theme has no "%s" page.', $this->theme->value, $key),
            );

            $pages[] = [
                'slug' => $page->slug(),
                'title' => $page->title,
                'meta_description' => $page->metaDescription,
                'blocks' => $page->blocks,
            ];
        }

        return $pages;
    }

    /**
     * Header and footer block entries — the theme's, unchanged.
     *
     * @return list<array{type: string, data: array<string, mixed>}>
     */
    public function chrome(): array
    {
        return $this->theme->definition()->chrome;
    }

    /**
     * The demo site's answer to every token: the demo profile for the five
     * profile tokens, {@see $demoFacts} for the rest.
     *
     * @return array<string, string>
     */
    public function demoValues(): array
    {
        return [
            'business_name' => $this->demoProfile->name,
            'tagline' => $this->demoProfile->tagline,
            'city' => $this->demoProfile->city,
            'phone' => $this->demoProfile->phone,
            'email' => $this->demoProfile->email,
            ...$this->demoFacts,
        ];
    }

    /**
     * The scheme this template names, resolved through its theme.
     *
     * Throws on a slug the template's theme does not offer: a template is
     * hand-authored PHP, so that is an authoring error to surface at the first
     * call (`SiteTemplateTest` makes it every template, every run), not a look
     * to silently substitute.
     */
    public function resolvedScheme(): Scheme
    {
        $scheme = $this->theme->definition()->scheme($this->scheme);

        throw_if(
            ! $scheme instanceof Scheme,
            InvalidArgumentException::class,
            sprintf('The %s theme has no "%s" scheme.', $this->theme->value, $this->scheme),
        );

        return $scheme;
    }

    /**
     * The Business attributes this template's demo site is built from — also
     * the shape {@see \App\Actions\Templates\ProvisionSiteFromTemplate}
     * overwrites with the applying user's own answers.
     *
     * @return array<string, mixed>
     */
    public function businessAttributes(): array
    {
        return [
            'name' => $this->demoProfile->name,
            'category' => $this->category,
            'tagline' => $this->demoProfile->tagline,
            'description' => $this->demoProfile->description,
            'brand_primary' => $this->brandPrimary,
            'brand_secondary' => $this->brandSecondary,
            'brand_accent' => $this->brandAccent,
            'contact_email' => $this->demoProfile->email,
            'contact_phone' => $this->demoProfile->phone,
            'timezone' => $this->demoProfile->timezone,
            'scheme' => $this->resolvedScheme()->slug,
        ];
    }

    /**
     * The single Location the bound blocks resolve against.
     *
     * @return array<string, mixed>
     */
    public function locationAttributes(): array
    {
        return [
            'label' => $this->demoProfile->city,
            'is_primary' => true,
            'address_line1' => $this->demoProfile->addressLine1,
            'city' => $this->demoProfile->city,
            'state' => $this->demoProfile->state,
            'postal_code' => $this->demoProfile->postalCode,
            'country' => $this->demoProfile->country,
            'phone' => $this->demoProfile->phone,
            'email' => $this->demoProfile->email,
            'timezone' => $this->demoProfile->timezone,
            'latitude' => $this->demoProfile->latitude,
            'longitude' => $this->demoProfile->longitude,
            'opening_hours' => OpeningHours::create($this->demoProfile->openingHours),
        ];
    }
}
