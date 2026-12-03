<?php

declare(strict_types=1);

namespace App\Themes;

use App\Models\Business;
use App\Site\BindResolver;
use App\Site\Blocks\BlockType;

/**
 * The scheme the page being rendered right now follows — the one question
 * every render-time seam asks about a site's look, answered in one place.
 *
 * The scheme decides at render; a block stores only what someone explicitly
 * chose. Colours, fonts and type come from the scheme's tokens (the HEAD_END
 * hook and the editor preview both compile them); a section's layout variant
 * comes from its `blockVariantDefaults` ({@see variant()}); its tone and
 * spacing from `blockAppearanceDefaults` (resolved over the page by
 * {@see \App\Actions\Pages\ResolveBlockStyles}); and its structure — width,
 * alignment, columns, item style, image shape — from the same map
 * ({@see axis()}), never stored on a block. All follow the same source: the saved business's `scheme`
 * slug, or, while the editor previews an unsaved site-style draft, the
 * draft's slug ({@see stage()}, called once by the preview controller with the
 * very selection it compiles the draft tokens from).
 *
 * Request-scoped, like {@see BindResolver}, whose memoized business it reads.
 * The answer itself is not cached: a lookup is an array read, and a cached
 * scheme would follow a queue worker from one tenant into the next.
 */
final class ActiveScheme
{
    /** @var array<array-key, mixed> */
    private array $draft = [];

    public function __construct(
        private readonly BindResolver $binds,
        private readonly CurrentTheme $theme,
    ) {
        //
    }

    /**
     * Preview an unsaved site-style selection for the rest of this request.
     *
     * @param  array<array-key, mixed>  $selection
     */
    public function stage(array $selection): void
    {
        $this->draft = $selection;
    }

    /**
     * Null only outside a tenant or without a Business profile — the page then
     * renders from the theme's own defaults alone. A business whose slug is
     * unset or no longer offered follows the theme's default scheme
     * ({@see ThemeDefinition::schemeFor()}).
     */
    public function current(): ?Scheme
    {
        $business = tenant() === null ? null : $this->binds->business();

        return $business instanceof Business
            ? $this->theme->definition()->schemeFor($this->draft, $business->scheme)
            : null;
    }

    /**
     * The scheme's default for one axis of one block type, or null when the
     * scheme has no opinion and the theme's variant or the type's own default
     * stands.
     */
    public function axis(string $type, string $axis): ?string
    {
        $value = $this->current()?->blockAppearanceDefaults[$type][$axis] ?? null;

        return is_string($value) ? $value : null;
    }

    /**
     * The layout variant a block renders with: the one it stores when someone
     * chose it, else the scheme's default for the type, else the type's own
     * first variant. Null for a type with a single fixed view, and for a stored
     * variant the type does not offer (which the render loop refuses to draw).
     */
    public function variant(BlockType $contract, mixed $stored): ?string
    {
        if (is_string($stored) && $stored !== '') {
            return $contract->resolveVariant($stored);
        }

        $declared = $this->current()?->blockVariantDefaults[$contract->type] ?? null;

        return in_array($declared, $contract->variants, true) ? $declared : $contract->resolveVariant(null);
    }
}
