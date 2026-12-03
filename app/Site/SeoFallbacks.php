<?php

declare(strict_types=1);

namespace App\Site;

use App\Models\Business;
use Illuminate\Support\Str;

/**
 * The tenant-wide fallback chains behind every public page's <head>.
 *
 * {@see \App\Actions\BuildPageSeoData} reads them; they live apart from it so
 * a second public surface can share the same chains rather than copy them.
 */
final readonly class SeoFallbacks
{
    public function __construct(private MediaResolver $mediaResolver)
    {
        //
    }

    /**
     * `{page title} - {business name}`, or the bare title on a tenant with no
     * business row yet. The suffix is applied here, per tenant, which is why
     * every caller sets `enableTitleSuffix: false` — config/seo.php is a
     * central singleton and holds no tenant value.
     */
    public function title(string $title, ?Business $business): string
    {
        return $business instanceof Business
            ? sprintf('%s - %s', $title, $business->name)
            : $title;
    }

    /**
     * The surface's own line first — it was written to describe exactly that
     * document — then the tenant's stock description, so a share preview is
     * never blank.
     */
    public function description(?string $own, ?Business $business): ?string
    {
        $description = $own;

        if ($description === null && $business instanceof Business) {
            $description = $business->tagline ?? $business->description;
        }

        return $description === null ? null : Str::limit($description, 160);
    }

    /**
     * The share image: the surface's own picks in order, then the tenant's
     * logo (which already resolves media-then-legacy-upload).
     */
    public function image(?Business $business, ?int ...$mediaIds): ?string
    {
        foreach ($mediaIds as $mediaId) {
            $url = $this->mediaResolver->url($mediaId);

            if ($url !== null) {
                return $url;
            }
        }

        return $business?->logoUrl();
    }
}
