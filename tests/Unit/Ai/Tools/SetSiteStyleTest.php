<?php

declare(strict_types=1);

use App\Ai\PageDraft;
use App\Ai\SiteStyleDraft;
use App\Ai\Tools\SetSiteStyle;
use App\Design\DesignTokens;
use App\Templates\SiteTemplate;
use App\Themes\CurrentTheme;
use App\Themes\Definitions\DefaultTheme;
use App\Themes\Theme;
use Illuminate\JsonSchema\JsonSchemaTypeFactory;
use Laravel\Ai\Tools\Request;

function styleDraft(): SiteStyleDraft
{
    return new SiteStyleDraft(DesignTokens::default());
}

function styleTool(SiteStyleDraft $style, PageDraft $draft): SetSiteStyle
{
    return new SetSiteStyle($style, $draft, resolve(CurrentTheme::class));
}

function styleableDraft(): PageDraft
{
    return new PageDraft([
        ['key' => 'k1', 'type' => 'hero', 'data' => ['variant' => 'centered-minimal', 'heading' => 'Hi']],
        ['key' => 'k2', 'type' => 'features', 'data' => ['variant' => 'grid']],
    ]);
}

it('stages a scheme chosen by name', function (): void {
    $style = styleDraft();

    $result = styleTool($style, styleableDraft())->handle(new Request(['scheme' => 'warm-craft']));

    expect($style->current()->scheme)->toBe(DefaultTheme::WARM_CRAFT)
        ->and($style->toArray())->toBe(['scheme' => DefaultTheme::WARM_CRAFT])
        // The model has to relay both facts, so the tool result states them.
        ->and($result)->toContain('affects every page')
        ->and($result)->toContain('staged on the canvas only');
});

/*
 * The one-call restyle. Without align_layouts an eight-block page needs nine
 * tool calls against MaxSteps(12) and a 90-second budget enforced between stream
 * events — the difference between a broad restyle finishing and timing out. It
 * hands every block back to the scheme, which decides both layout and background
 * at render; nothing of the scheme is copied into the blocks.
 */
it('hands the page back to the scheme when asked to align layouts', function (): void {
    $draft = new PageDraft([
        ['key' => 'k1', 'type' => 'hero', 'data' => ['variant' => 'centered-minimal', 'heading' => 'Hi']],
        ['key' => 'k2', 'type' => 'features', 'data' => ['variant' => 'grid', 'appearance' => ['tone' => 'accent']]],
    ]);

    $result = styleTool(styleDraft(), $draft)->handle(new Request([
        'scheme' => 'bold-editorial',
        'align_layouts' => true,
    ]));

    // Both halves of the earlier choices go; copy is never collateral damage.
    expect($draft->blocks()[0]['data'])->toBe(['heading' => 'Hi'])
        ->and($draft->blocks()[1]['data'])->toBeEmpty()
        ->and($result)->toContain('section layouts and backgrounds were aligned');
});

it('leaves layouts alone unless alignment was asked for', function (): void {
    $draft = styleableDraft();

    styleTool(styleDraft(), $draft)->handle(new Request(['scheme' => 'bold-editorial']));

    expect($draft->blocks())->toBe(styleableDraft()->blocks());
});

/*
 * An enumerated selection has no partial form. Dropping a bad value silently
 * would leave the model believing it succeeded — so its next call builds on a
 * false premise and its prose reports a change that never happened.
 */
it('rejects an unknown scheme and lists the real ones, changing nothing', function (): void {
    $style = styleDraft();

    $result = styleTool($style, styleableDraft())->handle(new Request(['scheme' => 'apple']));

    expect($style->touched())->toBeFalse()
        ->and($result)->toContain("There is no 'apple' style")
        ->and($result)->toContain('professional-minimal');
});

it('reports doing nothing when given nothing', function (): void {
    $style = styleDraft();

    $result = styleTool($style, styleableDraft())->handle(new Request([]));

    expect($style->touched())->toBeFalse()
        ->and($result)->toContain('No style was given');
});

/*
 * The exact-colour lever — the one place the assistant may hold a hex, and
 * everything stays staged behind Apply. It only paints a look built on the
 * Brand palette, so a hex aimed anywhere else is refused rather than staged:
 * staging it was a silent no-op the model still reported as done.
 */
it('refuses brand hexes on a look that does not use brand colours, naming none when the theme has none', function (): void {
    $style = styleDraft();

    $result = styleTool($style, styleableDraft())->handle(new Request(['brand_primary' => '#1a2b3c']));

    expect($style->touched())->toBeFalse()
        ->and($result)->toContain('Nothing changed: this style does not use brand colours')
        ->and($result)->toContain('None of the styles in this theme uses brand colours');
});

it('stages a brand hex on a brand-palette look without changing the look', function (): void {
    // DimSumHouse: WarmCraft's marker on the Brand palette — the template
    // override a staged scheme would have wiped.
    $saved = SiteTemplate::DimSumHouse->definition()->tokens();
    $style = new SiteStyleDraft($saved);

    $result = styleTool($style, styleableDraft())->handle(new Request(['brand_primary' => '#1A2B3C']));

    expect($style->current())->toBe($saved)
        // Lower-cased by the validity gate, like the businesses columns store
        // it — and no scheme: the look stays the one on disk.
        ->and($style->toArray())->toBe(['brand_primary' => '#1a2b3c'])
        ->and($result)->toContain('brand primary #1a2b3c')
        ->and($result)->toContain('staged on the canvas only');
});

/*
 * The scheme given in the SAME call decides, not the look in force: hexes
 * with a brand-palette scheme land, hexes with any other are refused whole —
 * and the refusal names the schemes that would take them.
 */
it('judges brand hexes against the scheme picked in the same call', function (): void {
    app()->instance(CurrentTheme::class, new CurrentTheme(brandSchemeTheme()));

    $style = styleDraft();
    $result = styleTool($style, styleableDraft())->handle(new Request([
        'scheme' => 'house-colours',
        'brand_primary' => '#1a2b3c',
    ]));

    expect($style->toArray())->toBe(['scheme' => 'house-colours', 'brand_primary' => '#1a2b3c'])
        ->and($result)->toContain('with brand primary #1a2b3c');

    $refused = styleDraft();
    $result = styleTool($refused, styleableDraft())->handle(new Request([
        'scheme' => DefaultTheme::WARM_CRAFT,
        'brand_primary' => '#1a2b3c',
    ]));

    expect($refused->touched())->toBeFalse()
        ->and($result)->toContain('The styles that do are: house-colours.');
});

it('rejects the whole call when a hex is not a colour', function (): void {
    $style = styleDraft();

    $result = styleTool($style, styleableDraft())->handle(new Request([
        'scheme' => 'warm-craft',
        'brand_primary' => 'deep blue',
    ]));

    // All-or-nothing: the colour IS the request, so applying the scheme half
    // would report success on the half that failed.
    expect($style->touched())->toBeFalse()
        ->and($result)->toContain("'deep blue' is not a colour this builder can use")
        ->and($result)->toContain('six-digit hex');
});

it('publishes the scheme vocabulary and the blast radius in its schema', function (): void {
    $tool = styleTool(styleDraft(), styleableDraft());

    $serialized = json_decode(json_encode(array_map(
        fn ($type): array => $type->toArray(),
        $tool->schema(new JsonSchemaTypeFactory),
    )), associative: true);

    expect($serialized['scheme']['enum'])->toHaveSameSize(Theme::Default->definition()->schemes)
        // The adjectives are the grounding — without them in the schema the
        // model is choosing among six opaque slugs.
        ->and($serialized['scheme']['description'])->toContain('premium')
        ->and($serialized['align_layouts']['type'])->toBe('boolean')
        // A scheme and the brand hexes are the whole surface: no per-axis field
        // for the model to reach for.
        ->and(array_keys($serialized))->toBe(['scheme', 'align_layouts', 'brand_primary', 'brand_secondary', 'brand_accent'])
        // The hex fields carry their narrow licence, and where they show, in
        // the schema itself.
        ->and($serialized['brand_primary']['description'])->toContain('ONLY when the operator')
        ->and($serialized['brand_primary']['description'])->toContain('on any other style they are refused and nothing changes')
        // The load-bearing clauses: this reaches pages the operator is not
        // looking at, they have to be told, and there is nothing to fine-tune.
        ->and($tool->description())->toContain('affects every page')
        ->and($tool->description())->toContain('the operator has to apply it separately')
        ->and($tool->description())->toContain('no individual settings');
});
