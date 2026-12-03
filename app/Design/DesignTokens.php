<?php

declare(strict_types=1);

namespace App\Design;

/**
 * One scheme's design tokens — enum keys only, never derived CSS values (those
 * live in the enums so they can evolve without data migrations).
 *
 * The eight axes are the INTERNAL representation of a look, not a form and not
 * stored data: a site's look is a theme {@see \App\Themes\Scheme} (which owns
 * one of these) plus the business's brand hexes, and a business stores only the
 * scheme's slug. Only a scheme definition constructs one. There is
 * deliberately no `with()` — nothing may change one axis independently of the
 * scheme it came from, which is what kept the old free-axis editors producing
 * combinations nobody designed.
 */
final readonly class DesignTokens
{
    public function __construct(
        public ColorPalette $palette,
        public FontPair $fontPair,
        public RadiusScale $radius,
        public SpacingDensity $density,
        public TypeStyle $typeStyle = TypeStyle::Classic,
        public SectionDivider $divider = SectionDivider::None,
        public AccentStyle $accent = AccentStyle::Flat,
        public MotionStyle $motion = MotionStyle::Still,
    ) {
        //
    }
}
