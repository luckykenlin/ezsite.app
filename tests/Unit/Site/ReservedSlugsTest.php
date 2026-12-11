<?php

declare(strict_types=1);

use App\Site\ReservedSlugs;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Stancl\Tenancy\Middleware\ScopeSessions;

test('the reserved list covers every root route a page could hide behind', function (): void {
    expect(ReservedSlugs::all())->toBe(['sitemap.xml', 'robots.txt', 'admin']);
});

test('the list tracks every root path the tenant routes actually claim', function (): void {
    // The hand-maintained list's failure mode: somebody adds an explicit
    // tenant GET route above the fallback and forgets the reservation, and the
    // next operator page with that slug silently vanishes behind it. Derive
    // the claimed roots from the router so that PR fails here instead.
    // Tenant routes are picked out by ScopeSessions, which every route served
    // on a tenant domain carries: routes/tenant.php, the tenant panel and the
    // Livewire update route. The central panel, on its own domain, does not.
    $claimedRoots = collect(resolve(Router::class)->getRoutes()->getRoutes())
        ->filter(fn (Route $route): bool => in_array(ScopeSessions::class, $route->gatherMiddleware(), true))
        ->reject(fn (Route $route): bool => $route->isFallback)
        ->filter(fn (Route $route): bool => in_array('GET', $route->methods(), true))
        ->map(fn (Route $route): string => explode('/', $route->uri())[0])
        // The `_`-prefixed internals are unreachable by any generated slug —
        // Str::slug() strips the underscore — and rejected by the typed-slug
        // rule along with everything on the list.
        ->reject(fn (string $root): bool => str_starts_with($root, '_') || $root === '/')
        ->unique()
        ->sort()
        ->values()
        ->all();

    expect(collect(ReservedSlugs::all())->sort()->values()->all())->toBe($claimedRoots);
});

test('a root slug that a route already owns is reserved', function (string $slug, bool $reserved): void {
    expect(ReservedSlugs::isReserved($slug))->toBe($reserved);
})->with([
    'the sitemap' => ['sitemap.xml', true],
    'the tenant panel' => ['admin', true],
    'with slashes around it' => ['/sitemap.xml/', true],
    'in capitals' => ['Robots.txt', true],
    'an ordinary page' => ['about', false],
    'something merely similar' => ['sitemap-and-more', false],
]);

test('a child page may use the name, because no route claims that path', function (): void {
    // A child of /services slugged `robots.txt` resolves to /services/robots.txt,
    // which nothing else answers.
    expect(ReservedSlugs::isReserved('robots.txt', parentId: 7))->toBeFalse()
        ->and(ReservedSlugs::avoid('robots.txt', parentId: 7))->toBe('robots.txt');
});

test('a generated slug steps around a reserved one visibly', function (): void {
    // Ugly and obvious beats a page nobody can reach.
    expect(ReservedSlugs::avoid('robots.txt'))->toBe('robots.txt-page')
        ->and(ReservedSlugs::avoid('about'))->toBe('about');
});

test('the list reads as a sentence for the operator who tripped over it', function (): void {
    expect(ReservedSlugs::describe())->toBe('sitemap.xml, robots.txt and admin');
});
