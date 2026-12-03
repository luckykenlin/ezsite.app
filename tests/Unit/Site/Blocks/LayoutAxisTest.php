<?php

declare(strict_types=1);

use App\Site\Blocks\BlockShape;
use App\Site\Blocks\LayoutAxis;
use App\Site\Blocks\SectionSpacing;
use App\Site\Blocks\SectionTone;

/*
 * enumClass() is seven near-identical match arms, which is the shape a
 * copy-paste error survives: two axes pointing at ONE value enum would make the
 * inspector offer align's options under "Columns" and SetBlockAppearance accept
 * them there. Distinctness is the property that catches that.
 *
 * Deliberately not `expect($axis->values())->toBe($enum::values())` — that is a
 * tautology, because LayoutAxis::values() IS `$this->enumClass()::values()`.
 */
it('gives every axis its own value enum', function (): void {
    $enums = array_map(
        static fn (LayoutAxis $axis): string => $axis->enumClass(),
        LayoutAxis::cases(),
    );

    expect(array_unique($enums))->toHaveSameSize($enums);
});

/*
 * The axis VALUES are the storage keys inside data.appearance, so the two
 * pre-existing key constants must stay equal to their axis — a drift here
 * would silently split tone into two different keys.
 */
it('agrees with the BlockShape key constants on the storage key names', function (): void {
    expect(LayoutAxis::Tone->value)->toBe(BlockShape::TONE_KEY)
        ->and(LayoutAxis::Spacing->value)->toBe(BlockShape::SPACING_KEY);
});

it('resolves stored values through tryFrom and refuses everything else', function (): void {
    expect(LayoutAxis::Tone->resolve('inverted'))->toBe(SectionTone::Inverted)
        ->and(LayoutAxis::Spacing->resolve('tall'))->toBe(SectionSpacing::Tall)
        ->and(LayoutAxis::Tone->resolve('five'))->toBeNull()
        ->and(LayoutAxis::Spacing->resolve(['tall']))->toBeNull()
        ->and(LayoutAxis::Tone->resolve(null))->toBeNull()
        ->and(LayoutAxis::Tone->label())->toBe('Background')
        ->and(LayoutAxis::Spacing->label())->toBe('Vertical space')
        ->and(LayoutAxis::Spacing->values())->toBe(['flush', 'tight', 'normal', 'airy', 'tall'])
        ->and(LayoutAxis::Tone->options())->toHaveKey('inverted');
});

it('refuses to edit, offer or resolve a structural axis', function (LayoutAxis $axis): void {
    expect(fn (): mixed => $axis->resolve('wide'))
        ->toThrow(LogicException::class, 'belongs to the theme')
        ->and(fn (): string => $axis->label())->toThrow(LogicException::class);
})->with([LayoutAxis::Width, LayoutAxis::Align, LayoutAxis::Columns, LayoutAxis::ItemStyle, LayoutAxis::ImageShape]);

it('stores exactly tone and spacing; the other five axes belong to the theme', function (): void {
    expect(LayoutAxis::stored())->toBe([LayoutAxis::Tone, LayoutAxis::Spacing]);
});
