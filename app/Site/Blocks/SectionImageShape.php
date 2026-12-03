<?php

declare(strict_types=1);

namespace App\Site\Blocks;

/**
 * The crop an item image (or avatar) renders in — a parametric layout axis
 * (see {@see SectionLayout}).
 *
 * Aspect ratios only, plus the one shape that is genuinely a shape: `circle`.
 * Corner rounding is deliberately NOT here — `rounded-box`/`rounded-selector`
 * are the {@see \App\Design\RadiusScale} token's delivery vehicles and belong
 * to the site style, not to a section. Views keep `w-full object-cover` (and
 * `rounded-box` where they had it) as their own literals next to this axis's
 * output.
 */
enum SectionImageShape: string
{
    case Wide = 'wide';

    case Standard = 'standard';

    case Square = 'square';

    case Portrait = 'portrait';

    case Circle = 'circle';

    public function classes(): string
    {
        return match ($this) {
            self::Wide => 'aspect-video',
            self::Standard => 'aspect-[4/3]',
            self::Square => 'aspect-square',
            self::Portrait => 'aspect-[4/5]',
            self::Circle => 'aspect-square rounded-full',
        };
    }
}
