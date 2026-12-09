<?php

declare(strict_types=1);

namespace App\Site\Blocks;

/**
 * How wide a section's content column runs — the first parametric layout axis
 * (see {@see SectionLayout} for how axes resolve and reach the views).
 *
 * Three steps, not six: the block views between them hard-coded six `max-w-*`
 * tiers, but the neighbouring pairs (2xl/3xl, 4xl/5xl, 6xl/7xl) differ by
 * 4rem — a distinction nobody articulates in a chat message. Each case snaps
 * to the wider member of its pair, so adopting the axis widens a handful of
 * sections slightly rather than inventing new widths.
 *
 * The intro paragraph's own `max-w-2xl` measure is not a container width and
 * deliberately stays inside {@see SectionAlign::introClasses()}.
 */
enum SectionWidth: string
{
    case Narrow = 'narrow';

    case Normal = 'normal';

    case Wide = 'wide';

    /**
     * The max-width class for the section's inner container. Composed by
     * {@see SectionLayout::container()} with the shared `mx-auto px-6`.
     */
    public function classes(): string
    {
        return match ($this) {
            self::Narrow => 'max-w-3xl',
            self::Normal => 'max-w-5xl',
            self::Wide => 'max-w-7xl',
        };
    }
}
