<?php

declare(strict_types=1);

use App\Actions\ApplyScheme;
use App\Models\Page;
use App\Models\Tenant;
use App\Themes\Definitions\DefaultTheme;

/**
 * The point of letting the scheme decide at render: a scheme switch changes one
 * column on the business and re-skins every page, and switching back restores
 * the original exactly — which it could not while the scheme's look was copied
 * into each block.
 */
it('re-skins every page on a scheme switch and restores it on the way back, without rewriting a page', function (): void {
    $tenant = Tenant::factory()->withDomain('acme')->create();
    $business = $this->createTenantBusiness($tenant, ['logo_path' => null, 'design_tokens' => defaultScheme(DefaultTheme::CALM_COASTAL)->tokens], 0);
    $this->createTenantPage($tenant, [
        ['type' => 'features', 'data' => ['heading' => 'Why us']],
        ['type' => 'gallery', 'data' => ['heading' => 'Our work']],
    ]);
    $this->createTenantPage($tenant, [['type' => 'gallery', 'data' => ['heading' => 'More work']]], '/work');

    $render = function (string $slug): string {
        // One test is many requests on one container, where production has one
        // container per request: drop what a request memoizes (the business).
        app()->forgetScopedInstances();

        $html = (string) $this->get(sprintf('http://acme.%s%s', $this->centralDomain(), $slug))->assertOk()->getContent();

        // The csrf token and nonces are per request, and the font preloads are
        // emitted by the first render of a process only.
        return (string) preg_replace(['/(name="csrf-token" content=")[^"]+|(nonce=")[^"]+/', '/<link rel="preload"[^>]*>\s*/'], ['$1$2X', ''], $html);
    };
    $pages = fn (): array => $this->runInTenant($tenant, fn (): array => Page::query()->orderBy('id')->get(['id', 'blocks', 'updated_at'])->toArray());
    $switchTo = fn (string $scheme) => $this->runInTenant($tenant, fn () => resolve(ApplyScheme::class)->handle($business->refresh(), defaultScheme($scheme)));

    $storedBefore = $pages();
    $original = [$render('/'), $render('/work')];

    $switchTo(DefaultTheme::BOLD_EDITORIAL);
    $restyled = [$render('/'), $render('/work')];

    $switchTo(DefaultTheme::CALM_COASTAL);

    // Coastal is airy and never dark; editorial is tight and puts galleries on black.
    expect($original[0])->toContain('py-24 md:py-32')->not->toContain('py-16 md:py-20')
        ->and($restyled[0])->toContain('py-16 md:py-20')
        ->and($restyled[1])->toContain('bg-neutral text-neutral-content')
        ->and($original[1])->not->toContain('bg-neutral text-neutral-content')
        ->and([$render('/'), $render('/work')])->toBe($original)
        ->and($pages())->toBe($storedBefore);
});
