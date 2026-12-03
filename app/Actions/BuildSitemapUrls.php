<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\PageStatus;
use App\Models\Page;
use App\Site\PublicUrl;

/**
 * Every URL the current tenant's sitemap should list: published, indexable
 * pages, RLS-scoped, so each tenant domain gets its own list with no filtering
 * here.
 */
final readonly class BuildSitemapUrls
{
    /**
     * @return list<array{loc: string, lastmod: string|null}>
     */
    public function handle(): array
    {
        return array_values(Page::query()
            ->where('status', PageStatus::Published)
            ->where('is_indexable', true)
            ->orderBy('id')
            ->get()
            ->map(fn (Page $page): array => [
                'loc' => PublicUrl::to($page),
                'lastmod' => $page->updated_at->toAtomString(),
            ])
            ->all());
    }
}
