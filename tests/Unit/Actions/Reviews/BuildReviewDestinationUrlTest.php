<?php

declare(strict_types=1);

use App\Actions\Reviews\BuildReviewDestinationUrl;
use App\Models\Location;

it('points at the branch own review composer', function (): void {
    $location = new Location(['google_place_id' => 'ChIJ needs+encoding']);

    expect(resolve(BuildReviewDestinationUrl::class)->handle($location))
        ->toBe('https://search.google.com/local/writereview?placeid=ChIJ+needs%2Bencoding');
});

it('has no destination without a place id', function (?string $placeId): void {
    $location = new Location(['google_place_id' => $placeId]);

    expect(resolve(BuildReviewDestinationUrl::class)->handle($location))->toBeNull();
})->with([null, '']);
