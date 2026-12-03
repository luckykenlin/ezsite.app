<?php

declare(strict_types=1);

namespace App\Design;

/**
 * The typography SYSTEM token: weight, tracking, case, size scale and eyebrow
 * treatment as one coherent package. This is the axis PLAN.md called out as
 * the missing typography differentiator — {@see FontPair} only swaps the
 * FAMILY, so before this token every site set every heading in
 * `700 / -0.025em / sentence case` regardless of look.
 *
 * Packages rather than free axes on purpose (the same argument as a theme
 * scheme, {@see \App\Themes\Scheme}): weight, tracking and case interact — 800 wants tighter
 * tracking, uppercase wants a smaller size — and letting the operator or the
 * AI dial them independently is how a site starts to look wrong.
 *
 * `variables()` fills the `--type-*` contract consumed by the `.site-h*` /
 * `.site-eyebrow` / `.site-intro` classes in resources/themes/{theme}/theme.css. Classic
 * emits exactly those classes' fallback values, so a site that has never
 * chosen a type style renders byte-identically to the pre-token markup —
 * the same zero-regression strategy as {@see \App\Site\Blocks\SectionAppearance}.
 */
enum TypeStyle: string
{
    case Classic = 'classic';
    case Refined = 'refined';
    case Editorial = 'editorial';

    /**
     * The full deterministic `--type-*` set.
     *
     * Weights sit on the stops the self-hosted font files actually ship (see the
     * bunny() calls in vite.config.js) — a browser quietly snaps a missing weight
     * to the nearest loaded one, which softens a style instead of breaking it,
     * but the declared stops should still be real for the common pairs.
     *
     * `--type-display-scale` multiplies ONLY the display sizes, on top of
     * `--type-scale`. It exists because the display-to-heading RATIO is a style
     * decision of its own: a hero headline can be twice the size of a section
     * title or four times it, and before this axis the only way to grow one was
     * to grow the whole page's type with it — which is how "make the headline
     * enormous" turned into 20px body copy.
     *
     * The ceiling on it is set by real copy, not by taste: a tenant's headline
     * is whatever their tagline says, and at 1.4 a nine-word one filled a small
     * laptop window on its own.
     *
     * @return array<string, string>
     */
    public function variables(): array
    {
        [$scale, $displayScale, $displayWeight, $displayTracking, $headingWeight, $headingTracking, $headingCase, $subheadingWeight] = match ($this) {
            self::Classic => ['1', '1', '700', '-0.025em', '700', '-0.025em', 'none', '600'],
            self::Refined => ['1.05', '1', '500', '-0.015em', '600', '-0.01em', 'none', '500'],
            self::Editorial => ['1.08', '1', '700', '-0.03em', '600', '-0.02em', 'none', '600'],
        };

        [$eyebrowSize, $eyebrowWeight, $eyebrowCase, $eyebrowTracking, $introSize] = match ($this) {
            self::Classic => ['0.875rem', '600', 'uppercase', '0.1em', '1.125rem'],
            self::Refined => ['0.8125rem', '500', 'uppercase', '0.16em', '1.125rem'],
            self::Editorial => ['0.9375rem', '500', 'lowercase', '0.08em', '1.25rem'],
        };

        return [
            '--type-scale' => $scale,
            '--type-display-scale' => $displayScale,
            '--type-display-weight' => $displayWeight,
            '--type-display-tracking' => $displayTracking,
            '--type-heading-weight' => $headingWeight,
            '--type-heading-tracking' => $headingTracking,
            '--type-heading-case' => $headingCase,
            '--type-subheading-weight' => $subheadingWeight,
            '--type-eyebrow-size' => $eyebrowSize,
            '--type-eyebrow-weight' => $eyebrowWeight,
            '--type-eyebrow-case' => $eyebrowCase,
            '--type-eyebrow-tracking' => $eyebrowTracking,
            '--type-intro-size' => $introSize,
        ];
    }
}
