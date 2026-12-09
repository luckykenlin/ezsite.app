<?php

declare(strict_types=1);

namespace App\Actions\Pages;

use App\Site\Blocks\BlockShape;
use App\Site\Blocks\BlockType;
use App\Site\Blocks\BlockVocabulary;
use App\Site\Blocks\LayoutAxis;
use App\Site\Blocks\SectionLayout;
use App\Site\Blocks\SectionSpacing;
use App\Site\Blocks\SectionTone;
use App\Themes\ActiveScheme;

/**
 * The page's blocks as they will RENDER: each one's layout variant, background
 * and spacing settled against the active scheme.
 *
 * The scheme decides at render; a block stores only what someone explicitly
 * chose. So a block's stored `variant` and `appearance` win when present, and
 * everything it left unset is answered here from the scheme's
 * `blockVariantDefaults` / `blockAppearanceDefaults`, then the type's own
 * defaults. Nothing is written back: the result feeds the render loop only,
 * which is what lets a scheme switch re-skin every page and switching back
 * restore it exactly.
 *
 * Backgrounds are resolved over the page's ORDERED sequence, because the
 * rhythm is a property of neighbours, not of a type. Walking the list, a
 * background nobody chose that would repeat the previous section's base/muted
 * band flips to the other, and an unchosen dark band directly after a dark band
 * demotes to muted — so even a scheme that says `base` for everything gets an
 * alternating page instead of a flat stack. A stored tone is never flipped, but
 * it does seed the state the next section compares against. `hero` and
 * `heading` sit outside the rhythm (the hero's variant decides its weight; a
 * heading is a divider, not a band) and do not advance it.
 *
 * Idempotent: a resolved block carries explicit values, which resolve to
 * themselves. The editor relies on that when it renders one block's fragment
 * from an already-resolved page.
 */
final readonly class ResolveBlockStyles
{
    private const array OUTSIDE_RHYTHM = ['hero', 'heading'];

    public function __construct(
        private BlockVocabulary $vocabulary,
        private ActiveScheme $scheme,
    ) {
        //
    }

    /**
     * @param  array<int|string, mixed>  $blocks  stored `{type, data}` entries; anything malformed or of an unknown type passes through untouched
     * @return array<int|string, mixed>
     */
    public function handle(array $blocks): array
    {
        $previousTone = null;

        foreach ($blocks as $index => $block) {
            if (! is_array($block) || ! is_string($block['type'] ?? null) || ! is_array($block['data'] ?? null)) {
                continue;
            }

            $contract = $this->vocabulary->get($block['type']);

            if ($contract instanceof BlockType) {
                $block['data'] = $this->resolveBlock($block['data'], $contract, $previousTone);
                $blocks[$index] = $block;
            }
        }

        return $blocks;
    }

    /**
     * @param  array<array-key, mixed>  $data
     * @return array<array-key, mixed>
     */
    private function resolveBlock(array $data, BlockType $contract, ?string &$previousTone): array
    {
        $stored = $data[BlockShape::VARIANT_KEY] ?? null;
        $variant = $this->scheme->variant($contract, $stored);

        if ($variant !== null && (! is_string($stored) || $stored === '')) {
            $data[BlockShape::VARIANT_KEY] = $variant;
        }

        if (! in_array(LayoutAxis::Tone, $contract->supportedAxes(), true)) {
            return $data;
        }

        $chosen = is_array($data[BlockShape::APPEARANCE_KEY] ?? null) ? $data[BlockShape::APPEARANCE_KEY] : [];
        $tone = $this->tone($chosen[BlockShape::TONE_KEY] ?? null);
        $spacing = $this->spacing($chosen[BlockShape::SPACING_KEY] ?? null)
            ?? $this->spacing($this->scheme->axis($contract->type, BlockShape::SPACING_KEY));
        $inRhythm = ! in_array($contract->type, self::OUTSIDE_RHYTHM, true);

        if (! $tone instanceof SectionTone) {
            // The contract default is what the view renders when nothing is
            // written, so the alternation compares against THAT.
            $tone = $this->tone($this->scheme->axis($contract->type, BlockShape::TONE_KEY))
                ?? SectionTone::from($contract->axisDefault(LayoutAxis::Tone, $variant));

            if ($inRhythm) {
                $tone = $this->alternate($tone, $previousTone);
            }
        }

        if ($inRhythm) {
            $previousTone = $tone->value;
        }

        $appearance = SectionLayout::store([
            BlockShape::TONE_KEY => $tone->value,
            BlockShape::SPACING_KEY => $spacing?->value,
        ]);

        return [...$data, BlockShape::APPEARANCE_KEY => $appearance];
    }

    private function alternate(SectionTone $tone, ?string $previousTone): SectionTone
    {
        if ($tone === SectionTone::Inverted) {
            return $previousTone === SectionTone::Inverted->value ? SectionTone::Muted : $tone;
        }

        if (! in_array($tone, [SectionTone::Base, SectionTone::Muted], true) || $tone->value !== $previousTone) {
            return $tone;
        }

        return $tone === SectionTone::Base ? SectionTone::Muted : SectionTone::Base;
    }

    private function spacing(mixed $value): ?SectionSpacing
    {
        return is_string($value) ? SectionSpacing::tryFrom($value) : null;
    }

    private function tone(mixed $value): ?SectionTone
    {
        return is_string($value) ? SectionTone::tryFrom($value) : null;
    }
}
