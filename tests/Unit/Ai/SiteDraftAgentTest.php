<?php

declare(strict_types=1);

use App\Ai\Agents\SiteDraftAgent;
use App\Site\Blocks\BlockVocabulary;
use App\Themes\Theme;
use Illuminate\JsonSchema\JsonSchemaTypeFactory;

it("constrains the structured output to the theme's schemes and non-chrome vocabulary types", function (): void {
    $schema = new SiteDraftAgent(resolve(BlockVocabulary::class), Theme::NailLuxe->definition())->schema(new JsonSchemaTypeFactory);

    $serialized = json_decode(json_encode(array_map(
        fn ($type): array => $type->toArray(),
        $schema,
    )), associative: true);

    expect($serialized['scheme']['enum'])->toContain('blush-plum', 'cream-sage')
        ->and($serialized['scheme']['enum'])->toHaveSameSize(Theme::NailLuxe->definition()->schemes)
        // The home page plus the theme's draft-slug menu — a closed set, so
        // slugs are collision-free and the navigation can be stamped.
        ->and($serialized['pages']['maxItems'])->toBe(5)
        ->and($serialized['pages']['items']['properties']['slug']['enum'])
        ->toBe(['/', '/services', '/artists', '/work', '/contact']);

    $blockItems = $serialized['pages']['items']['properties']['blocks']['items']['properties'];

    expect($blockItems['type']['enum'])->toContain('hero', 'offerings', 'testimonials', 'gallery', 'cta', 'contact', 'heading')
        ->and($blockItems['type']['enum'])->not->toContain('header')
        ->and($blockItems['type']['enum'])->not->toContain('footer');

    // The layout keys the draft agent now owns: variants are the union of every
    // PAGE type's layouts — chrome layouts must never enter the enum — and
    // tone/spacing mirror the appearance enums exactly.
    expect($blockItems['variant']['enum'])->toContain('arch', 'editorial', 'price-list', 'mosaic')
        ->and($blockItems['variant']['enum'])->not->toContain('columns')
        ->and($blockItems['variant']['enum'])->not->toContain('studio')
        ->and($blockItems['variant']['enum'])->not->toContain('card')
        // Literals, not `toBe(SectionTone::values())` — the schema builder calls
        // exactly that, so restating it would hold however the enum were wired.
        ->and($blockItems['tone']['enum'])->toBe(['base', 'muted', 'accent', 'inverted', 'plain'])
        ->and($blockItems['spacing']['enum'])->toBe(['flush', 'tight', 'normal', 'airy', 'tall'])
        // Structure is the theme's: the model is not offered it.
        ->and(array_keys($blockItems))->toBe(['type', 'variant', 'tone', 'spacing', 'data']);

    // The copy is free to evolve, but two clauses are load-bearing: the block
    // views escape everything (so markup would render as text), and the draft is
    // persisted verbatim (so an invented fact reaches the live site). The third
    // pins the new layout authority.
    expect(new SiteDraftAgent(resolve(BlockVocabulary::class), Theme::NailLuxe->definition())->instructions())
        ->toContain('never output HTML')
        ->toContain('never invent facts')
        ->toContain('layout');
});
