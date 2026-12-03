<?php

declare(strict_types=1);

use App\Design\ColorPalette;
use App\Design\DesignTokens;
use App\Design\FontPair;
use App\Design\RadiusScale;
use App\Design\SpacingDensity;
use App\Themes\Definitions\NailLuxe;
use App\Themes\Scheme;
use App\Themes\Theme;
use App\Themes\ThemeDefinition;

/*
 * The nail-luxe theme's schemes, by slug — and test themes that add the
 * brand-palette scheme nail-luxe lacks, or a scheme with no opinions.
 *
 * In tests/Helpers rather than at the top of one test file (Pest boots this
 * directory for every run): the scheme used to be an enum case any test could
 * name, and some thirty files reach for one — spelling the theme lookup out in
 * each would be thirty places to change when the lookup does.
 */

/**
 * Throws rather than returning null, so a test that names a slug the fallback
 * theme does not offer fails at the lookup instead of three assertions later
 * on a null property read.
 */
function themeScheme(string $slug): Scheme
{
    return Theme::FALLBACK->definition()->scheme($slug)
        ?? throw new InvalidArgumentException(sprintf('The fallback theme has no "%s" scheme.', $slug));
}

/**
 * The fallback theme plus one scheme on the Brand palette, `house-colours`.
 * The fallback theme has none, and the brand-hex rules (SetSiteStyle's refusal,
 * a brand tweak riding on a staged scheme) are about exactly that palette.
 */
function brandSchemeTheme(): ThemeDefinition
{
    $base = Theme::FALLBACK->definition();

    return new ThemeDefinition(
        label: 'Brand-aware',
        blocks: $base->blocks,
        stylesheet: $base->stylesheet,
        schemes: [
            NailLuxe::BLUSH_PLUM => themeScheme(NailLuxe::BLUSH_PLUM),
            'house-colours' => new Scheme(
                slug: 'house-colours',
                label: 'House colours',
                description: 'Your own colours.',
                tokens: new DesignTokens(ColorPalette::Brand, FontPair::QuietSerif, RadiusScale::Md, SpacingDensity::Normal),
                blockVariantDefaults: [],
                blockAppearanceDefaults: [],
            ),
        ],
    );
}

/**
 * The fallback theme with one scheme that has no per-block opinions, `bare`.
 * A site with no scheme follows the theme's default scheme, which does have
 * opinions; a test that pins what a block's own contract renders, with no
 * scheme saying otherwise, needs a scheme that says nothing.
 */
function bareSchemeTheme(): ThemeDefinition
{
    $base = Theme::FALLBACK->definition();

    return new ThemeDefinition(
        label: 'Bare',
        blocks: $base->blocks,
        stylesheet: $base->stylesheet,
        schemes: [
            'bare' => new Scheme(
                slug: 'bare',
                label: 'Bare',
                description: 'No opinions.',
                tokens: themeScheme(NailLuxe::BLUSH_PLUM)->tokens,
                blockVariantDefaults: [],
                blockAppearanceDefaults: [],
            ),
        ],
    );
}
