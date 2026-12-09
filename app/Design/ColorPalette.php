<?php

declare(strict_types=1);

namespace App\Design;

use App\Models\Business;

/**
 * The enumerated color layer of the design-token system: curated OKLCH
 * palettes (light and dark) plus a Brand palette derived at render time from
 * the business's `brand_*` hex columns. Only the enum KEY is ever persisted —
 * these CSS values live in code so they can evolve without data migrations.
 *
 * Every curated palette is light: its ramp steps DOWN in lightness from
 * base-100 to base-300, and the base-100 → base-200 step is at least ~2.5 L
 * points with a touch of chroma — that step IS the `muted` section tone, and
 * a step smaller than that renders as "why is this band dirty white" instead
 * of a deliberate band. Enforced by ColorPaletteTest's structural invariants.
 */
enum ColorPalette: string
{
    case Blush = 'blush';
    case Sage = 'sage';
    case Ivory = 'ivory';
    case Brand = 'brand';

    /**
     * The product's own emerald (the tenant panel's primary), used wherever a
     * surface needs one brand colour and the business has no valid hex of its
     * own — the generated favicon, the transactional-mail accent. One
     * constant, so "unbranded still looks deliberate" is one colour.
     */
    public const string DEFAULT_BRAND = '#059669';

    private const string HEX_PATTERN = '/^#[0-9a-f]{6}$/i';

    /**
     * A six-digit hex or nothing. Public because it doubles as the
     * CSS-injection guard for every path that lets a brand colour in — the
     * Design form, {@see \App\Ai\Tools\SetSiteStyle}'s brand arguments,
     * {@see TokenSelection::normalise()} — and these strings end up inside a
     * `<style>` tag, so one gate beats four copies of the regex.
     */
    public static function validHex(?string $color): ?string
    {
        return is_string($color) && preg_match(self::HEX_PATTERN, $color) === 1
            ? mb_strtolower($color)
            : null;
    }

    /**
     * The two-step every "one brand colour" surface performs: the stored hex
     * when it passes the gate, {@see self::DEFAULT_BRAND} otherwise.
     */
    public static function brandOrDefault(?string $color): string
    {
        return self::validHex($color) ?? self::DEFAULT_BRAND;
    }

    /**
     * The DaisyUI color variables this palette emits, always the full
     * deterministic set. Brand needs the business; every curated palette
     * ignores it.
     *
     * @return array<string, string>
     */
    public function colors(?Business $business = null): array
    {
        return match ($this) {
            // The three boutique palettes behind the nail-luxe theme's schemes.
            // Each one spends its SECONDARY on the ink that sets an italic
            // phrase inside a headline (`.site-accent`) and the ornament above
            // it, so the secondary is a readable mid-tone on the base rather
            // than a pale tint: berry between the plum and the blush, clay
            // against the sage, bronze against the ivory. The blush base is
            // the warm pink of a nail studio's walls, which is the whole
            // reason it is a palette of its own and not Plum's near-white.
            self::Blush => self::palette(
                base100: 'oklch(95.5% 0.014 40)', base200: 'oklch(91.5% 0.022 30)', base300: 'oklch(86.5% 0.03 25)', baseContent: 'oklch(23% 0.03 355)',
                primary: 'oklch(37% 0.12 5)', primaryContent: 'oklch(96% 0.012 40)',
                secondary: 'oklch(48% 0.14 0)', secondaryContent: 'oklch(97% 0.008 40)',
                accent: 'oklch(82% 0.06 15)', accentContent: 'oklch(28% 0.08 5)',
                neutral: 'oklch(27% 0.07 355)', neutralContent: 'oklch(94% 0.015 30)',
            ),
            self::Sage => self::palette(
                base100: 'oklch(97% 0.012 90)', base200: 'oklch(93% 0.02 110)', base300: 'oklch(88% 0.028 120)', baseContent: 'oklch(25% 0.025 150)',
                primary: 'oklch(45% 0.06 150)', primaryContent: 'oklch(97% 0.012 90)',
                secondary: 'oklch(55% 0.09 45)', secondaryContent: 'oklch(98% 0.008 90)',
                accent: 'oklch(84% 0.05 130)', accentContent: 'oklch(28% 0.04 150)',
                neutral: 'oklch(30% 0.035 155)', neutralContent: 'oklch(95% 0.012 90)',
            ),
            self::Ivory => self::palette(
                base100: 'oklch(98% 0.008 85)', base200: 'oklch(94% 0.012 80)', base300: 'oklch(89% 0.015 75)', baseContent: 'oklch(17% 0.005 60)',
                primary: 'oklch(20% 0.006 60)', primaryContent: 'oklch(97% 0.008 85)',
                secondary: 'oklch(50% 0.06 70)', secondaryContent: 'oklch(98% 0.006 85)',
                accent: 'oklch(85% 0.045 80)', accentContent: 'oklch(20% 0.01 60)',
                neutral: 'oklch(16% 0.004 60)', neutralContent: 'oklch(94% 0.01 85)',
            ),
            self::Brand => self::brandPalette($business),
        };
    }

    /**
     * Derives a palette from the business's brand hex colors: the validated
     * hex goes straight into the DaisyUI variable (any CSS color format is
     * accepted there), content colors are picked by WCAG contrast, and the
     * base/neutral ramp stays on fixed neutrals. Falls back to the neutral indigo set when
     * no valid primary exists — the regex is also the CSS-injection guard,
     * since these strings end up inside a <style> tag.
     *
     * @return array<string, string>
     */
    private static function brandPalette(?Business $business): array
    {
        $primary = self::validHex($business?->brand_primary);

        if ($primary === null) {
            return self::palette(
                base100: 'oklch(100% 0 0)', base200: 'oklch(95.5% 0 0)', base300: 'oklch(91% 0 0)', baseContent: 'oklch(21% 0.006 285.885)',
                primary: 'oklch(45% 0.24 277.023)', primaryContent: 'oklch(93% 0.034 272.788)',
                secondary: 'oklch(65% 0.241 354.308)', secondaryContent: 'oklch(94% 0.028 342.258)',
                accent: 'oklch(77% 0.152 181.912)', accentContent: 'oklch(38% 0.063 188.416)',
                neutral: 'oklch(14% 0.005 285.823)', neutralContent: 'oklch(92% 0.004 286.32)',
            );
        }

        $secondary = self::validHex($business?->brand_secondary) ?? $primary;
        $accent = self::validHex($business?->brand_accent) ?? $primary;

        return self::palette(
            base100: 'oklch(100% 0 0)', base200: 'oklch(95.5% 0 0)', base300: 'oklch(91% 0 0)', baseContent: 'oklch(21% 0.006 285.885)',
            primary: $primary, primaryContent: Contrast::contentFor($primary),
            secondary: $secondary, secondaryContent: Contrast::contentFor($secondary),
            accent: $accent, accentContent: Contrast::contentFor($accent),
            neutral: 'oklch(14% 0.005 285.823)', neutralContent: 'oklch(92% 0.004 286.32)',
        );
    }

    /**
     * @return array<string, string>
     */
    private static function palette(
        string $base100, string $base200, string $base300, string $baseContent,
        string $primary, string $primaryContent,
        string $secondary, string $secondaryContent,
        string $accent, string $accentContent,
        string $neutral, string $neutralContent,
    ): array {
        return [
            '--color-base-100' => $base100,
            '--color-base-200' => $base200,
            '--color-base-300' => $base300,
            '--color-base-content' => $baseContent,
            '--color-primary' => $primary,
            '--color-primary-content' => $primaryContent,
            '--color-secondary' => $secondary,
            '--color-secondary-content' => $secondaryContent,
            '--color-accent' => $accent,
            '--color-accent-content' => $accentContent,
            '--color-neutral' => $neutral,
            '--color-neutral-content' => $neutralContent,
        ];
    }
}
