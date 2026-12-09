<?php

declare(strict_types=1);

use App\Filament\Tenant\Pages\AskForReviews;
use App\Models\Business;
use App\Models\Location;
use Livewire\Livewire;

/**
 * A branch on the signed-in tenant, with or without a Google place id.
 */
function reviewBranch(?string $placeId, string $label = 'Downtown'): Location
{
    $business = Business::query()->firstOr(fn (): Business => Business::factory()->create([
        'tenant_id' => test()->tenant->id,
    ]));

    return Location::factory()->create([
        'tenant_id' => test()->tenant->id,
        'business_id' => $business->id,
        'is_primary' => true,
        'label' => $label,
        'google_place_id' => $placeId,
    ]);
}

it('hands the operator a printable link and QR per branch', function (): void {
    reviewBranch('ChIJplace');

    Livewire::test(AskForReviews::class)
        ->assertOk()
        ->assertSee('Downtown')
        // An SVG payload, because this gets printed and has to survive being
        // blown up to fill an A5 card. Matched on the QR's own module markup rather
        // than on `<svg`, which the panel's icons emit everywhere.
        ->assertSeeHtml('class="qr-')
        // The QR points straight at Google, with nothing in between to track it.
        ->assertSee('https://search.google.com/local/writereview?placeid=ChIJplace');
});

it('says what is missing instead of showing a link that goes nowhere', function (): void {
    // A "review us" button pointing at a search results page is worse than no button.
    reviewBranch(null);

    // Asserted on the copy, not on the absence of `<svg` — the panel's own chrome is
    // full of inline heroicons.
    Livewire::test(AskForReviews::class)
        ->assertOk()
        ->assertSee('no Google place ID yet')
        ->assertSee('Add it on the branch')
        ->assertDontSeeHtml('class="qr-');
});

it('states the rules where the operator is about to print the card', function (): void {
    // Not boilerplate: review gating is banned outright by Yelp and incentivised
    // reviews by Google, and an operator who does either can lose the profile this
    // feature exists to help. Where they are about to act is the only place it reads.
    reviewBranch('ChIJplace');

    Livewire::test(AskForReviews::class)
        ->assertOk()
        ->assertSee('Ask every customer')
        ->assertSee('Never offer a discount or a freebie for a review');
});
