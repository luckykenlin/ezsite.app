<?php

declare(strict_types=1);

namespace App\Templates;

use App\Themes\Scheme;
use App\Themes\Theme;
use InvalidArgumentException;
use Spatie\OpeningHours\OpeningHours;

/**
 * Everything one hand-curated industry template is: a look, a business
 * profile, a set of pages, and the questions to ask before applying it.
 *
 * Templates are PHP, not rows and not AI output, and that is the product
 * decision this class encodes. The closed design system is the moat; a
 * template is that system pointed at one trade, so it is a designed artifact —
 * versioned, diffable, and testable against the same
 * {@see \App\Ai\SiteDraftValidator} the AI path goes through.
 *
 * {@see $pages} is therefore in the validator's INPUT shape, not its output:
 * flat `variant`/`tone`/`spacing` siblings of `type`/`data`, an unprefixed
 * `image_query` inside `data`, and the same closed slug menu. A template that
 * drifts from what the model is allowed to produce is a template that renders
 * through a path nothing else uses — `SiteTemplateTest` runs every one of them through
 * the validator and fails on a single dropped block.
 */
final readonly class TemplateDefinition
{
    /**
     * @param  string  $scheme  the slug of a scheme in `$theme`; the whole look,
     *                          used as it is — a template picks a scheme and
     *                          nothing finer
     * @param  string  $category  the Business `category`, which also seeds the
     *                            per-item photo searches
     * @param  list<array{type: string, data: array<string, mixed>}>  $chrome  header/footer block entries
     * @param  non-empty-list<array<string, mixed>>  $pages  SiteDraftValidator INPUT shape
     * @param  list<PhotoQuery>  $photoQueries
     * @param  list<TemplateField>  $extraFields
     * @param  Theme  $theme  the theme the provisioned tenant renders through;
     *                        every template is on the transitional default
     *                        until a vertical gets a theme of its own
     */
    public function __construct(
        public string $scheme,
        public string $brandPrimary,
        public string $brandSecondary,
        public string $brandAccent,
        public string $category,
        public array $chrome,
        public array $pages,
        public array $photoQueries,
        public DemoProfile $demoProfile,
        public array $extraFields = [],
        public Theme $theme = Theme::Default,
    ) {
        //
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
