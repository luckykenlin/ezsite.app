<?php

declare(strict_types=1);

namespace App\Themes;

/**
 * One theme's complete design contract: which block types it draws, how each
 * may be laid out, and the stylesheet that paints them.
 *
 * A readonly value rather than methods on the {@see Theme} enum so that a
 * definition can be built, inspected and compared without the enum in the
 * picture — tests build reduced themes that way, and a future theme registry
 * loaded from disk could produce one too.
 *
 * `$blocks` is keyed by block type and is the theme's whole vocabulary: a type
 * absent from the map is not offered in this theme's block library, is not in
 * the AI's vocabulary and cannot be added to a page. There is no inheritance
 * from a shared base list on purpose — a theme that wants a type says so.
 *
 * `$schemes` is the theme's menu of curated looks ({@see Scheme}), keyed by
 * slug in display order; the first is what a site on this theme gets when it has no
 * stored slug or a stored slug no longer resolves. A theme with no schemes is not a theme —
 * every design surface lists them — and `ThemeTest` requires at least one.
 *
 * `$pages` is the theme's set of designed starting pages ({@see ThemePage}),
 * keyed by key in the "Add a page" picker's display order. The subset with a
 * `draftSlug` is also the closed menu of supporting pages the AI site draft may
 * produce ({@see draftSlugs()}) — a theme decides both, because both are pages
 * built from its own blocks and variants.
 *
 * `$chrome` is the header and footer a site on this theme opens with, in the
 * same input shape as a page's blocks. A theme owns its chrome for the reason it
 * owns its pages: the structure and the copy are one design, and a template is
 * only the fill data pointed at it.
 *
 * `$placeholders` is the theme's catalog of FACT tokens: every `{token}` in its
 * pages and chrome other than the five profile tokens, each mapped to the honest
 * "replace this" text an owner sees until they write their own. Declared once,
 * here, so a page names a fact by token and never carries an invented one; a
 * demo template overrides them with its own demo values.
 */
final readonly class ThemeDefinition
{
    /**
     * @param  array<string, ThemeBlock>  $blocks  keyed by block type
     * @param  string  $stylesheet  the Vite entry that paints this theme,
     *                              relative to the project root
     * @param  non-empty-array<string, Scheme>  $schemes  keyed by slug, in
     *                                                    display order; the
     *                                                    first is the default
     * @param  array<string, ThemePage>  $pages  keyed by key, in display order
     * @param  list<array{type: string, data: array<string, mixed>}>  $chrome  header and footer block entries
     * @param  array<string, string>  $placeholders  `token => owner fallback`, tokens without braces
     */
    public function __construct(
        public string $label,
        public array $blocks,
        public string $stylesheet,
        public array $schemes,
        public array $pages = [],
        public array $chrome = [],
        public array $placeholders = [],
    ) {
        //
    }

    /**
     * @return list<string>
     */
    public function types(): array
    {
        return array_keys($this->blocks);
    }

    public function supports(string $type): bool
    {
        return array_key_exists($type, $this->blocks);
    }

    public function block(string $type): ?ThemeBlock
    {
        return $this->blocks[$type] ?? null;
    }

    public function scheme(string $slug): ?Scheme
    {
        return $this->schemes[$slug] ?? null;
    }

    public function page(string $key): ?ThemePage
    {
        return $this->pages[$key] ?? null;
    }

    /**
     * The pages the AI site draft may produce beyond the home page, in display
     * order: every page that declares a `draftSlug`. The one definition of that
     * filter — the slug menu ({@see draftSlugs()}) and the prompt's described
     * menu both read it, so they cannot disagree about which pages are on it.
     *
     * @return list<ThemePage>
     */
    public function draftPages(): array
    {
        return array_values(array_filter(
            $this->pages,
            static fn (ThemePage $page): bool => $page->draftSlug !== null,
        ));
    }

    /**
     * The slugs of {@see draftPages()}. A closed menu rather than
     * model-invented paths, so slugs are collision-free and linkable before
     * anything exists.
     *
     * @return list<string>
     */
    public function draftSlugs(): array
    {
        return array_map(static fn (ThemePage $page): string => (string) $page->draftSlug, $this->draftPages());
    }

    /**
     * The scheme a site follows — the ONE answer to "which scheme is current",
     * and so the one place a slug becomes a look: the staged selection's, else
     * the business's saved slug, else the theme's default.
     *
     * A selection ({@see \App\Design\TokenSelection::normalise()}) carries only
     * a slug and brand hexes, never axes, so every reader that needs to DRAW
     * it — the canvas preview, the panel's own specimen backdrop, the chat
     * turn's seeded style, the page render itself ({@see ActiveScheme}) — resolves
     * the slug here. The tokens are `->tokens` on the answer, never stored: a
     * business keeps a slug, and a section's layout and its colours can never
     * come from two different schemes.
     *
     * Always a scheme. A brand-only selection means "the look you have, with
     * these colours", and a saved slug that is null (no look chosen yet) or that
     * this theme does not offer (a retired scheme, another theme's) lands on the
     * default scheme, the look a new site on this theme opens with.
     *
     * @param  array<array-key, mixed>  $selection
     */
    public function schemeFor(array $selection, ?string $saved): Scheme
    {
        $slug = $selection['scheme'] ?? null;

        return (is_string($slug) ? $this->scheme($slug) : null)
            ?? ($saved === null ? null : $this->scheme($saved))
            ?? $this->defaultScheme();
    }

    /**
     * The first declared scheme: the fallback for a stored slug this theme does
     * not know, and the look a new site on this theme opens with.
     */
    public function defaultScheme(): Scheme
    {
        return array_first($this->schemes);
    }
}
