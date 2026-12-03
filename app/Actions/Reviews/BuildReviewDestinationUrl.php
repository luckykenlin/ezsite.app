<?php

declare(strict_types=1);

namespace App\Actions\Reviews;

use App\Models\Location;

/**
 * Where a customer lands when they scan the counter QR: Google's review
 * composer for that branch.
 *
 * The QR encodes this URL directly. A tracked short link on the tenant's own
 * domain would show the owner whether a card was ever scanned, but it needs a
 * table, a redirect route and a click stamp for a number Google never confirms
 * as a review anyway, so it was dropped.
 */
final readonly class BuildReviewDestinationUrl
{
    /**
     * Google's own write-a-review entry point. Not an API — a public URL that opens
     * the review composer against a place, which is why this needs no approval.
     */
    private const string GOOGLE_WRITE_REVIEW = 'https://search.google.com/local/writereview?placeid=%s';

    /**
     * The composer URL for a branch, or null when it has no place id yet.
     *
     * Refuses rather than guessing: a "review us" button pointing at a search
     * results page is worse than no button, because the customer has to find
     * the business themselves and most give up.
     */
    public function handle(Location $location): ?string
    {
        $placeId = $location->google_place_id;

        return blank($placeId) ? null : sprintf(self::GOOGLE_WRITE_REVIEW, urlencode((string) $placeId));
    }
}
