<?php

declare(strict_types=1);

namespace App\Actions\Pages;

use App\Ai\SiteDraftValidator;
use App\Site\BindResolver;
use App\Templates\PlaceholderSubstitution;
use App\Themes\CurrentTheme;
use App\Themes\ThemePage;

/**
 * One theme page, made render-ready for THIS tenant: placeholder copy filled
 * from the business profile, sanitized through the same validating door as AI
 * draft output.
 *
 * The whole pipeline lives here rather than split between the picker and its
 * thumbnails so the preview iframe and the created page are byte-for-byte the
 * same blocks — a thumbnail that renders through a different path is a
 * thumbnail that lies. The ordering copies the template pipeline exactly:
 * fill BEFORE validation (a filled value goes through the same sanitization
 * as authored text). The theme page's own `variant`/`tone`/`spacing` are its
 * designer's explicit choices and stay stored; the site's scheme is NOT copied
 * in, because it decides at render ({@see ResolveBlockStyles}).
 *
 * The page is the same vivid copy a template's signup fills, through the same
 * policy ({@see PlaceholderSubstitution::values()}): the tenant's own rows
 * answer the profile tokens, and no fact is ever answered — a rating, a price
 * or a quote the page does not know stays the theme catalog's honest "replace
 * this" prompt, because this runs on a real tenant and an invented fact would
 * be worse than an obvious replace-me.
 */
final readonly class BuildThemePageBlocks
{
    public function __construct(
        private BindResolver $binds,
        private SiteDraftValidator $validator,
        private CurrentTheme $theme,
    ) {
        //
    }

    /**
     * @return array{title: string, metaDescription: string|null, blocks: list<array{type: string, data: array<string, mixed>}>}
     */
    public function handle(ThemePage $page): array
    {
        $values = PlaceholderSubstitution::values($this->theme->definition()->placeholders, $this->profile());

        $blocks = $this->validator->blocks(
            PlaceholderSubstitution::fill($page->blocks, $values),
        );

        $meta = $page->metaDescription;

        return [
            'title' => strtr($page->title, $values),
            'metaDescription' => $meta === null ? null : strtr($meta, $values),
            'blocks' => $blocks,
        ];
    }

    /**
     * The profile answers from the tenant's own records — primary location
     * first for the place-and-reach facts, business fields as the fallback;
     * a token neither row answers is simply absent.
     *
     * @return array<string, string|null>
     */
    private function profile(): array
    {
        $business = $this->binds->business();
        $location = $this->binds->location(null);

        return [
            'business_name' => $business?->name,
            'tagline' => $business?->tagline,
            'city' => $location?->city,
            'phone' => $this->firstFilled([$location?->phone, $business?->contact_phone]),
            'email' => $this->firstFilled([$location?->email, $business?->contact_email]),
        ];
    }

    /**
     * @param  list<string|null>  $candidates
     */
    private function firstFilled(array $candidates): ?string
    {
        foreach ($candidates as $candidate) {
            if (is_string($candidate) && mb_trim($candidate) !== '') {
                return mb_trim($candidate);
            }
        }

        return null;
    }
}
