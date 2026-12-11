<?php

declare(strict_types=1);

use App\Actions\SaveDesignSelection;
use App\Models\Business;
use App\Models\Tenant;
use App\Tenancy\RunInTenant;
use App\Themes\Definitions\NailLuxe;

/**
 * @return array{Tenant, Business}
 */
function designSelectionBusiness(): array
{
    $tenant = Tenant::factory()->create();
    $business = resolve(RunInTenant::class)->handle(
        $tenant,
        fn (): Business => Business::factory()->themed(NailLuxe::BLUSH_PLUM)->create(['tenant_id' => $tenant->id]),
    );

    // Unpinned, as the tenant panel holds it: a model loaded here would keep the
    // central connection, and writing it inside runInTenant would bypass RLS.
    return [$tenant, Business::query()->findOrFail($business->getKey())->setConnection(null)];
}

/*
 * The single-write-path property, extended to the brand hexes: the Design page
 * and the chat rail both pass their selection through here, so this is where a
 * staged brand colour becomes a businesses-row colour.
 */
it('persists valid brand hexes and keeps the rest of the row for absent or junk ones', function (): void {
    [$tenant, $business] = designSelectionBusiness();

    $accentBefore = $business->brand_accent;

    $this->runInTenant($tenant, function () use ($business): void {
        $business->update(['brand_primary' => '#111111', 'brand_secondary' => '#222222']);

        resolve(SaveDesignSelection::class)->handle($business, [
            'scheme' => NailLuxe::BLUSH_PLUM,
            'brand_primary' => '#1A2B3C',
            // Junk is ignored, not written: this string would land inside a
            // <style> tag on the public site.
            'brand_secondary' => 'red; } body { display: none',
        ]);
    });

    $stored = Business::query()->findOrFail($business->getKey());

    expect($stored->brand_primary)->toBe('#1a2b3c')
        ->and($stored->brand_secondary)->toBe('#222222')
        // Never named in the selection at all — untouched.
        ->and($stored->brand_accent)->toBe($accentBefore);
});

it("saves a scheme the current theme offers as the site's scheme slug", function (): void {
    [$tenant, $business] = designSelectionBusiness();

    $this->runInTenant($tenant, fn (): Business => resolve(SaveDesignSelection::class)
        ->handle($business, ['scheme' => NailLuxe::IVORY_NOIR]));

    expect(Business::query()->findOrFail($business->getKey())->scheme)->toBe(NailLuxe::IVORY_NOIR);
});

/*
 * A slug the current theme does not offer — another theme's, a retired one,
 * one the browser invented — is not a scheme here. Ignored rather than stored
 * or substituted, and the brand hexes in the same selection still land.
 */
it('ignores a scheme the current theme does not offer, saving the brand hexes regardless', function (): void {
    [$tenant, $business] = designSelectionBusiness();

    $this->runInTenant($tenant, fn (): Business => resolve(SaveDesignSelection::class)
        ->handle($business, ['scheme' => 'no-such-scheme', 'brand_primary' => '#1a2b3c']));

    $stored = Business::query()->findOrFail($business->getKey());

    expect($stored->scheme)->toBe(NailLuxe::BLUSH_PLUM)
        ->and($stored->brand_primary)->toBe('#1a2b3c');
});

it('leaves the scheme untouched when the selection names no scheme', function (): void {
    [$tenant, $business] = designSelectionBusiness();

    $before = $business->scheme;

    $returned = $this->runInTenant($tenant, fn (): Business => resolve(SaveDesignSelection::class)
        ->handle($business, ['scheme' => null, 'palette' => 'ocean']));

    expect($returned->is($business))->toBeTrue()
        // The stray axis in the selection is not a write path: nothing may
        // change one axis independently of a scheme.
        ->and(Business::query()->findOrFail($business->getKey())->scheme)->toBe($before);
});

/*
 * What a brand edit hands over: hexes and no scheme. The saved slug must not
 * move; the hexes land on their own columns.
 */
it('leaves the scheme as it was when the selection is brand hexes only', function (): void {
    [$tenant, $business] = designSelectionBusiness();

    $this->runInTenant($tenant, fn (): Business => resolve(SaveDesignSelection::class)
        ->handle($business, ['scheme' => null, 'brand_primary' => '#1a2b3c']));

    $stored = Business::query()->findOrFail($business->getKey());

    expect($stored->scheme)->toBe(NailLuxe::BLUSH_PLUM)
        ->and($stored->brand_primary)->toBe('#1a2b3c');
});
