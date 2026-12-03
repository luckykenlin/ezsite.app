<?php

declare(strict_types=1);

namespace App\Themes;

use App\Design\DesignTokens;

/**
 * One curated look inside a theme: a token bundle plus the per-block opinions
 * that make it read as a different website rather than the same website in a
 * different hue.
 *
 * This used to be a global enum in `App\Design`, and the relocation is the whole
 * decision: a scheme bundles layout VARIANTS, and variants belong to the theme
 * that draws them ({@see ThemeBlock}), so a scheme that named `menu-card` for a
 * theme with no such view was always one theme away from falling over. Keyed
 * data on {@see ThemeDefinition} rather than an enum per theme, because a
 * theme's schemes are enumerated through the theme (the design panel lists
 * `definition()->schemes`), never statically. The slug is what a business stores
 * (`businesses.scheme`); the tokens live only here and are read through the
 * scheme at render.
 *
 * Pure data. The behaviour that reads it — resolving a page's blocks at
 * render, saving a selection, grounding the assistant — lives on
 * {@see ActiveScheme}, the actions and the tools. A scheme is never copied
 * into a block: it decides at render, and a block stores only explicit choices.
 */
final readonly class Scheme
{
    /**
     * @param  DesignTokens  $tokens  the eight-axis bundle
     * @param  array<string, string>  $blockVariantDefaults  `type => variant`,
     *                                                       one entry for every
     *                                                       variant-bearing
     *                                                       block the theme
     *                                                       offers
     * @param  array<string, array<string, string>>  $blockAppearanceDefaults  `type => [axis => value]`,
     *                                                                         deliberately partial; read at
     *                                                                         render for every axis, never
     *                                                                         copied into a block
     *                                                                         ({@see ActiveScheme})
     * @param  list<string>  $synonyms  the adjectives an operator reaches for
     *                                  ("premium", "warm") — disjoint across a
     *                                  theme's schemes
     * @param  list<string>  $vibes  industry nouns the draft agent matches the
     *                               business category against
     */
    public function __construct(
        public string $slug,
        public string $label,
        public string $description,
        public DesignTokens $tokens,
        public array $blockVariantDefaults,
        public array $blockAppearanceDefaults,
        public array $synonyms = [],
        public array $vibes = [],
    ) {
        //
    }

    /**
     * This scheme in one line for the chat assistant, which needs to know where
     * the site currently stands before it can act on "make it warmer".
     * The one wording, so the prompt and the tool's reply cannot describe the
     * same scheme differently.
     */
    public function describe(): string
    {
        return $this->slug.' ('.$this->label.')';
    }
}
