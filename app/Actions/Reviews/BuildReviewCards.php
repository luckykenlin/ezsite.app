<?php

declare(strict_types=1);

namespace App\Actions\Reviews;

use App\Models\Location;
use Illuminate\Support\HtmlString;

/**
 * The "Ask for reviews" page's view model: one card per branch — the Google
 * review URL and the QR to print, or (where the place id is missing) nothing,
 * so the page can say what to do about it.
 *
 * The caller is expected to memoize per request (the page uses a Livewire
 * computed property), so a Livewire re-render does not re-encode every QR.
 *
 * COMPLIANCE: this asks real customers for honest reviews. There is no
 * filtering step and there must never be one — review gating (asking only the
 * happy ones) is banned outright by Yelp and incentivised reviews are banned
 * by Google. The link is the same for everybody who is handed it.
 */
final readonly class BuildReviewCards
{
    public function __construct(
        private BuildReviewDestinationUrl $destination,
        private RenderReviewQr $qr,
    ) {
        //
    }

    /**
     * @return list<array{location: Location, url: string|null, qr: HtmlString|null}>
     */
    public function handle(): array
    {
        return array_values(Location::query()
            ->primaryFirst()
            ->get()
            ->map(function (Location $location): array {
                $url = $this->destination->handle($location);

                return [
                    'location' => $location,
                    'url' => $url,
                    'qr' => $url === null ? null : $this->qr->handle($url),
                ];
            })
            ->all());
    }
}
