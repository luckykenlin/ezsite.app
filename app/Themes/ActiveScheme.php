<?php

declare(strict_types=1);

namespace App\Themes;

use App\Models\Business;
use App\Site\BindResolver;

/**
 * The scheme the page being rendered right now follows — the one question
 * every render-time seam asks about a site's look, answered in one place.
 *
 * Colours, fonts and type come from the scheme's tokens (the HEAD_END hook and
 * the editor preview both compile them); structure — a section's width,
 * alignment, columns, item style, image shape — comes from the same scheme's
 * `blockAppearanceDefaults`, read here at render and never stored on a block.
 * Both therefore follow the same source: the saved business's `design_tokens`
 * scheme slug, or, while the editor previews an unsaved site-style draft, the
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
     * Null outside a tenant, on a look no scheme vouches for, or on a slug the
     * tenant's current theme no longer offers — the page then renders from the
     * theme's own defaults alone.
     */
    public function current(): ?Scheme
    {
        $business = tenant() === null ? null : $this->binds->business();

        return $business instanceof Business
            ? $this->theme->definition()->schemeFor($this->draft, $business->design_tokens)
            : null;
    }

    /**
     * The scheme's structural default for one axis of one block type, or null
     * when the scheme has no opinion and the theme's variant or the type's own
     * default stands.
     */
    public function axis(string $type, string $axis): ?string
    {
        $value = $this->current()?->blockAppearanceDefaults[$type][$axis] ?? null;

        return is_string($value) ? $value : null;
    }
}
