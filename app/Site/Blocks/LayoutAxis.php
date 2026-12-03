<?php

declare(strict_types=1);

namespace App\Site\Blocks;

use LogicException;

/**
 * The registry of every layout axis a section renders with.
 *
 * Two kinds, and the split is the point. Tone and spacing are per-block
 * choices: stored in `data.appearance`, editable in the panel, settable by the
 * AI ({@see self::stored()}). The other five — width, align, columns, item
 * style, image shape — are STRUCTURE, and the theme owns structure: they are
 * never stored, never offered to an editor or a model, and resolve at render
 * from the active scheme's entry, then the theme's per-variant overrides, then
 * the block type's defaults ({@see SectionLayout::resolve()},
 * {@see BlockType::axisDefault()}).
 *
 * Each case's VALUE is also the axis's key — in `data.appearance` for the
 * stored two, in {@see BlockType::$axes} for all of them. Declaration order is
 * load-bearing: {@see SectionLayout::store()} emits keys in this order so
 * repeated edits never reorder the stored JSON and manufacture a revision
 * (`pages.blocks` is `json`, and {@see \App\Actions\Pages\RecordPageRevision}
 * compares with `===`).
 */
enum LayoutAxis: string
{
    case Tone = 'tone';

    case Spacing = 'spacing';

    case Width = 'width';

    case Align = 'align';

    case Columns = 'columns';

    case ItemStyle = 'item_style';

    case ImageShape = 'image_shape';

    /**
     * The axes a block may carry in `data.appearance` — the only ones an
     * editor or the AI can change. The rest are theme constants.
     *
     * @return list<self>
     */
    public static function stored(): array
    {
        return [self::Tone, self::Spacing];
    }

    /**
     * The value enum behind this axis.
     *
     * @return class-string<SectionAlign|SectionColumns|SectionImageShape|SectionItemStyle|SectionSpacing|SectionTone|SectionWidth>
     */
    public function enumClass(): string
    {
        return match ($this) {
            self::Tone => SectionTone::class,
            self::Spacing => SectionSpacing::class,
            self::Width => SectionWidth::class,
            self::Align => SectionAlign::class,
            self::Columns => SectionColumns::class,
            self::ItemStyle => SectionItemStyle::class,
            self::ImageShape => SectionImageShape::class,
        };
    }

    /**
     * The value enum of a stored axis. Asking a structural axis is a bug, not
     * tenant data: nothing may edit, offer or store one, so it throws rather
     * than answering with an enum that nothing downstream can use.
     *
     * @return class-string<SectionSpacing|SectionTone>
     */
    public function storedEnum(): string
    {
        return match ($this) {
            self::Tone => SectionTone::class,
            self::Spacing => SectionSpacing::class,
            default => throw new LogicException(sprintf('The %s axis belongs to the theme, not to a block.', $this->value)),
        };
    }

    /**
     * The axis's own Select label — its VALUES' labels live on the value enum.
     */
    public function label(): string
    {
        return $this->storedEnum() === SectionTone::class ? 'Background' : 'Vertical space';
    }

    /**
     * The stored value's case for this axis, or null — the tryFrom half of
     * the safety boundary, spelled once.
     */
    public function resolve(mixed $value): SectionSpacing|SectionTone|null
    {
        return is_string($value) ? $this->storedEnum()::tryFrom($value) : null;
    }

    /**
     * @return array<string, string>
     */
    public function options(): array
    {
        return $this->storedEnum()::options();
    }

    /**
     * @return list<string>
     */
    public function values(): array
    {
        return $this->storedEnum()::values();
    }
}
