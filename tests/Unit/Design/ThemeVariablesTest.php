<?php

declare(strict_types=1);

use App\Design\ColorPalette;
use App\Design\DesignTokens;
use App\Design\FontPair;
use App\Design\RadiusScale;
use App\Design\ThemeVariables;
use App\Themes\Definitions\NailLuxe;

it("compiles a scheme's tokens into the variable set and renders one scoped style tag", function (): void {
    $tokens = themeScheme(NailLuxe::BLUSH_PLUM)->tokens;

    $variables = ThemeVariables::variablesFor($tokens);

    expect($variables['--color-primary'])->toBe('oklch(37% 0.12 5)') // the scheme's palette
        ->and($variables['--radius-box'])->toBe('1rem') // Lg
        ->and($variables['--spacing'])->toBe('0.28125rem') // Spacious
        ->and($variables['--font-heading'])->toContain('Instrument Serif')
        ->and($variables['--font-sans'])->toContain('Instrument Sans')
        ->and(ThemeVariables::styleFor($tokens)->toHtml())->toStartWith('<style data-site-theme>:root{')
        ->toEndWith('}</style>')
        ->toContain('--color-primary: oklch(37% 0.12 5);');
});

it('compiles the brand palette with no business to the neutral token set, including the type style contract', function (): void {
    $defaults = ThemeVariables::variablesFor(new DesignTokens(ColorPalette::Brand, FontPair::QuietSerif, RadiusScale::Lg));

    expect($defaults['--color-primary'])->toBe('oklch(45% 0.24 277.023)')
        ->and($defaults['--radius-box'])->toBe('1rem')
        ->and($defaults['--font-heading'])->toContain('Instrument Serif')
        // The TypeStyle contract rides in the same set (Classic here).
        ->and($defaults['--type-scale'])->toBe('1')
        ->and($defaults['--type-heading-weight'])->toBe('700');
});

it('renders the same declarations as an attribute body, for one element instead of a document', function (): void {
    $tokens = themeScheme(NailLuxe::BLUSH_PLUM)->tokens;

    $inline = ThemeVariables::inline($tokens);

    // The last assertion is the one that matters: it pins the document form to
    // this body, so re-forking the declaration loop into styleFor() fails here.
    expect($inline)->toContain('--color-primary: oklch(37% 0.12 5);')
        ->not->toContain('<style')
        ->not->toContain(':root')
        ->and(ThemeVariables::styleFor($tokens)->toHtml())->toContain($inline);
});

it('tells the browser every palette is light, so native UI follows the page', function (): void {
    $tokens = themeScheme(NailLuxe::BLUSH_PLUM)->tokens;

    expect(ThemeVariables::variablesFor($tokens)['color-scheme'])->toBe('light')
        ->and(ThemeVariables::styleFor($tokens)->toHtml())->toContain('color-scheme: light;');
});
