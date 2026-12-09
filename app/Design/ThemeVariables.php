<?php

declare(strict_types=1);

namespace App\Design;

use App\Models\Business;
use Illuminate\Support\HtmlString;

/**
 * Compiles a business's design tokens into the runtime CSS-variable
 * overrides the tenant site's <head> emits. Always the full deterministic
 * set — colors, radius, spacing, fonts — so rendering never depends on
 * which keys happen to be stored. Every value comes from an enum constant
 * or a regex-validated hex; nothing user-controlled reaches the style tag
 * unescaped.
 *
 * {@see variablesFor()} compiles an ARBITRARY token set (the business only
 * supplies brand colors) — the plumbing that lets the page editor preview
 * unsaved design drafts without persisting them, and what lets the CENTRAL
 * marketing site dogfood this system with a fixed preset and no business at
 * all. Hence the nullable business: a null one simply contributes no brand
 * overrides, and the palette's own colors stand. Deciding whether there IS a
 * business belongs to the caller — the Fabricator render hook bails out on a
 * null tenant; this class does not need to know why.
 */
final class ThemeVariables
{
    /**
     * Tailwind's root spacing unit and DaisyUI's control sizes, nudged ~12%
     * wider than the framework default so every spacing utility in the block
     * views breathes at once. Every scheme runs this one density, so it is a
     * constant rather than a token; a theme that wants another reintroduces
     * the axis.
     *
     * @var array<string, string>
     */
    private const array SPACING = [
        '--spacing' => '0.28125rem',
        '--size-field' => '0.28125rem',
        '--size-selector' => '0.28125rem',
    ];

    /**
     * @return array<string, string>
     */
    public static function variablesFor(DesignTokens $tokens, ?Business $business = null): array
    {
        return [
            ...$tokens->palette->colors($business),
            ...$tokens->radius->variables(),
            ...self::SPACING,
            ...$tokens->typeStyle->variables(),
            ...$tokens->motion->variables(),
            '--font-sans' => $tokens->fontPair->bodyStack(),
            '--font-heading' => $tokens->fontPair->headingStack(),
            // Not a custom property, but it belongs in the same :root block.
            // Every palette is light, so native controls and scrollbars are too.
            'color-scheme' => 'light',
        ];
    }

    /**
     * `$selector` exists for the editor's canvas, which layers an unsaved draft
     * over the saved theme. Both are `:root` blocks, so which one wins comes
     * down to document order — and the draft LOSES that: it is written by the
     * preview view, while the saved theme is emitted by the layout's HEAD_END
     * hook, which runs later. Doubling the selector (`:root:root`) settles it on
     * specificity instead, which no amount of reordering can quietly undo.
     */
    public static function styleFor(DesignTokens $tokens, ?Business $business = null, string $attribute = 'data-site-theme', string $selector = ':root'): HtmlString
    {
        return new HtmlString(
            '<style '.$attribute.'>'.$selector.'{'.self::inline($tokens, $business).'}</style>',
        );
    }

    /**
     * The same declarations as a `style` ATTRIBUTE body, for an element rather
     * than a document.
     *
     * The design surfaces render a live specimen per scheme — its heading face,
     * its palette's actual colours, a real button at its corner radius — by
     * handing each specimen element the variables of that scheme's token set.
     * A `<style>` block cannot do that: it would need a generated selector per
     * scheme, in a stylesheet, for values that only exist for one render.
     *
     * Deliberately not escaped here. Every value comes from a token enum's own
     * `variables()` or from {@see ColorPalette::colors()}, whose one
     * user-authored path (the Brand palette's hexes) is validated by
     * {@see ColorPalette::validHex()} before it is ever stored. Blade escapes
     * the attribute at the call site regardless.
     */
    public static function inline(DesignTokens $tokens, ?Business $business = null): string
    {
        $declarations = [];

        foreach (self::variablesFor($tokens, $business) as $name => $value) {
            $declarations[] = $name.': '.$value.';';
        }

        return implode(' ', $declarations);
    }
}
