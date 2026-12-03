<?php

declare(strict_types=1);

use App\Design\ColorPalette;
use App\Design\DesignTokens;
use App\Design\FontPair;
use App\Design\RadiusScale;
use App\Design\SpacingDensity;
use App\Design\ThemeVariables;
use App\Themes\Definitions\DefaultTheme;

it("compiles a scheme's tokens into the variable set and renders one scoped style tag", function (): void {
    $tokens = defaultScheme(DefaultTheme::WARM_CRAFT)->tokens;

    $variables = ThemeVariables::variablesFor($tokens);

    expect($variables['--color-primary'])->toBe('oklch(55% 0.12 40)') // WarmSand
        ->and($variables['--radius-box'])->toBe('1rem') // Lg
        ->and($variables['--spacing'])->toBe('0.28125rem') // Spacious
        ->and($variables['--font-heading'])->toContain('Newsreader') // WarmEditorial
        ->and($variables['--font-sans'])->toContain('Figtree')
        ->and(ThemeVariables::styleFor($tokens)->toHtml())->toStartWith('<style data-site-theme>:root{')
        ->toEndWith('}</style>')
        ->toContain('--color-primary: oklch(55% 0.12 40);');
});

it('compiles the neutral token set, including the type style contract', function (): void {
    $defaults = ThemeVariables::variablesFor(new DesignTokens(ColorPalette::Default, FontPair::NeoGrotesque, RadiusScale::Md, SpacingDensity::Normal));

    expect($defaults['--color-primary'])->toBe('oklch(45% 0.24 277.023)')
        ->and($defaults['--radius-box'])->toBe('0.5rem')
        ->and($defaults['--spacing'])->toBe('0.25rem')
        ->and($defaults['--font-heading'])->toContain('Schibsted Grotesk')
        // The TypeStyle contract rides in the same set (Classic here).
        ->and($defaults['--type-scale'])->toBe('1')
        ->and($defaults['--type-heading-weight'])->toBe('700');
});

it('renders the same declarations as an attribute body, for one element instead of a document', function (): void {
    $tokens = defaultScheme(DefaultTheme::WARM_CRAFT)->tokens;

    $inline = ThemeVariables::inline($tokens);

    // The last assertion is the one that matters: it pins the document form to
    // this body, so re-forking the declaration loop into styleFor() fails here.
    expect($inline)->toContain('--color-primary: oklch(55% 0.12 40);')
        ->not->toContain('<style')
        ->not->toContain(':root')
        ->and(ThemeVariables::styleFor($tokens)->toHtml())->toContain($inline);
});

it('tells the browser the palette scheme, so native UI follows a dark site', function (): void {
    $light = new DesignTokens(ColorPalette::Default, FontPair::NeoGrotesque, RadiusScale::Md, SpacingDensity::Normal);
    $midnight = new DesignTokens(ColorPalette::Midnight, FontPair::NeoGrotesque, RadiusScale::Md, SpacingDensity::Normal);

    expect(ThemeVariables::variablesFor($light)['color-scheme'])->toBe('light')
        ->and(ThemeVariables::variablesFor($midnight)['color-scheme'])->toBe('dark')
        ->and(ThemeVariables::styleFor($midnight)->toHtml())
        ->toContain('color-scheme: dark;');
});
