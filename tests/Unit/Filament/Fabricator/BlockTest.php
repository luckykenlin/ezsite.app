<?php

declare(strict_types=1);

use App\Filament\Fabricator\PageBlocks\Contact;
use App\Filament\Fabricator\PageBlocks\Features;
use App\Filament\Fabricator\PageBlocks\Header;
use App\Filament\Fabricator\PageBlocks\Heading;
use App\Filament\Fabricator\PageBlocks\Hero;
use App\Models\Location;
use App\Models\Tenant;
use App\Site\Blocks\BlockShape;
use App\Themes\CurrentTheme;
use App\Themes\Definitions\DefaultTheme;
use App\Themes\ThemeBlock;
use App\Themes\ThemeDefinition;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Select;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Livewire\Component as LivewireComponent;

/**
 * Filament component getters resolve through their schema container, so give the
 * built block a minimal standalone host before introspecting its children.
 */
function containerizedBlockComponents(Block $block): array
{
    $livewire = new class extends LivewireComponent implements HasSchemas
    {
        use InteractsWithSchemas;
    };

    return $block->container(Schema::make($livewire))->getChildComponents();
}

it('auto-injects a location picker ahead of the content fields on Location-bound blocks', function (): void {
    $tenant = Tenant::factory()->create();
    $this->runInTenant($tenant, fn (): Location => Location::factory()->create([
        'tenant_id' => $tenant->id,
        'label' => 'Main spot',
        'is_primary' => true,
    ]));

    $components = containerizedBlockComponents(Contact::getBlockSchema());

    // Contact is variant-less since the layout axes absorbed split/stacked,
    // so the bind select leads the schema.
    /** @var Select $bindSelect */
    $bindSelect = $components[0];

    expect($bindSelect)->toBeInstanceOf(Select::class)
        ->and($bindSelect->getName())->toBe(BlockShape::BIND_KEY.'.location_id')
        ->and($bindSelect->isRequired())->toBeFalse()
        ->and(array_values($bindSelect->getOptions()))->toBe(['Main spot'])
        ->and(array_map(fn (Field $field): string => $field->getName(), array_slice($components, 1)))
        // Appearance goes after the content, not before it: an operator opens a
        // block to write words, and empty selects should not stand between
        // them and the headline.
        ->toBe(['heading', 'intro', 'show_hours', 'show_form', 'success_message', 'appearance.tone', 'appearance.spacing']);

    // The auto-injected select is explicitly live WITHOUT a debounce, so
    // switching location refreshes the canvas immediately.
    expect($bindSelect->isLive())->toBeTrue()
        ->and($bindSelect->isLiveDebounced())->toBeFalse();
});

it('does not inject a location picker on Business-bound blocks', function (): void {
    $fieldNames = array_map(
        fn (Field $field): string => $field->getName(),
        containerizedBlockComponents(Header::getBlockSchema()),
    );

    // Chrome gets no appearance selects either, and for a reason of its own: a
    // header is the frame around every page, not a section in one page's
    // rhythm, so its view deliberately stays outside the section shell. Offering
    // the selects would offer a control that does nothing.
    expect($fieldNames)->toBe([BlockShape::VARIANT_KEY, 'nav_links', 'cta_label', 'cta_url']);
});

it("auto-injects an optional variant selector ahead of a variant block's content fields", function (): void {
    $schema = Hero::getBlockSchema();
    $components = containerizedBlockComponents($schema);

    /** @var Select $variantSelect */
    $variantSelect = $components[0];

    expect($schema->getName())->toBe('hero')
        ->and($variantSelect)->toBeInstanceOf(Select::class)
        ->and($variantSelect->getName())->toBe(BlockShape::VARIANT_KEY)
        // Literals rather than reading Hero's own $variants back, which would
        // restate the wiring under test and so pass however it is wired.
        ->and($variantSelect->getOptions())->toBe([
            'centered-minimal' => 'Centered, minimal',
            'left-text-right-image' => 'Left text, right image',
            'full-bleed-overlay' => 'Full-bleed image with overlay',
            'full-viewport-quiet' => 'Full viewport, type only — a quiet, unhurried opening',
        ])
        // Optional with no default: an unset layout is the site scheme's to
        // decide at render, so opening a block must not pin one.
        ->and($variantSelect->getDefaultState())->toBeNull()
        ->and($variantSelect->isRequired())->toBeFalse()
        ->and(array_map(fn (Field $field): string => $field->getName(), array_slice($components, 1)))
        ->toBe([
            'eyebrow', 'heading', 'subheading', 'cta_label', 'cta_url', 'image_id', 'image_url',
            'appearance.tone', 'appearance.spacing',
        ]);
});

/*
 * The appearance selects nest into `data.appearance.{tone,spacing}` and are
 * OPTIONAL, which is the whole zero-regression contract: unset means "whatever
 * this layout was designed to do", i.e. exactly the value each view hard-coded
 * before the shell existed. Live without a debounce for the same reason as the
 * variant select — a background change is a high-contrast edit to sit and wait
 * half a second for.
 */
it('auto-injects optional, immediately-live appearance selects after the content fields', function (): void {
    $components = containerizedBlockComponents(Heading::getBlockSchema());

    /** @var Select $tone */
    $tone = $components[2];
    /** @var Select $spacing */
    $spacing = $components[3];

    // The options themselves are pinned to literals in the axis-roster test
    // below; asserting them here as `toBe(SectionTone::options())` would only
    // restate the production expression.
    expect($tone->getName())->toBe(BlockShape::APPEARANCE_KEY.'.'.BlockShape::TONE_KEY)
        ->and($tone->isRequired())->toBeFalse()
        ->and($tone->getDefaultState())->toBeNull()
        ->and($tone->isLive())->toBeTrue()
        ->and($tone->isLiveDebounced())->toBeFalse()
        ->and($spacing->getName())->toBe(BlockShape::APPEARANCE_KEY.'.'.BlockShape::SPACING_KEY)
        ->and($spacing->isRequired())->toBeFalse()
        ->and($spacing->getDefaultState())->toBeNull()
        ->and($spacing->isLive())->toBeTrue()
        ->and($spacing->isLiveDebounced())->toBeFalse();
});

it("offers the current theme's variants in the selector, and none when the theme draws a single view", function (): void {
    app()->instance(CurrentTheme::class, new CurrentTheme(new ThemeDefinition(
        label: 'Reduced',
        blocks: [
            'hero' => new ThemeBlock(variants: ['poster' => 'Poster', 'quiet' => 'Quiet']),
            'features' => new ThemeBlock,
        ],
        stylesheet: 'resources/themes/default/theme.css',
        schemes: [DefaultTheme::WARM_CRAFT => defaultScheme(DefaultTheme::WARM_CRAFT)],
    )));

    /** @var Select $variantSelect */
    $variantSelect = containerizedBlockComponents(Hero::getBlockSchema())[0];

    expect($variantSelect->getName())->toBe(BlockShape::VARIANT_KEY)
        ->and($variantSelect->getOptions())->toBe(['poster' => 'Poster', 'quiet' => 'Quiet'])
        // Features has three layouts in the default theme; this theme draws it
        // one way, so the selector is not composed at all.
        ->and(array_map(fn (Field $field): string => $field->getName(), containerizedBlockComponents(Features::getBlockSchema())))
        ->not->toContain(BlockShape::VARIANT_KEY);
});

it('composes a no-variant block from its content fields only, without a variant selector', function (): void {
    $schema = Heading::getBlockSchema();
    $fieldNames = array_map(fn (Field $field): string => $field->getName(), containerizedBlockComponents($schema));

    expect($schema->getName())->toBe('heading')
        ->and($fieldNames)->toBe(['content', 'level', 'appearance.tone', 'appearance.spacing']);
});

it('injects a background and a vertical-space select only, options straight off the axis enum', function (): void {
    $components = containerizedBlockComponents(Features::getBlockSchema());

    $selects = [];

    foreach ($components as $component) {
        if ($component instanceof Select && str_starts_with($component->getName(), BlockShape::APPEARANCE_KEY.'.')) {
            $selects[mb_substr($component->getName(), mb_strlen(BlockShape::APPEARANCE_KEY) + 1)] = $component;
        }
    }

    // features declares the full roster of axes, but only tone and spacing are
    // the block's to choose: structure belongs to the theme's layout variant.
    expect(array_keys($selects))->toBe(['tone', 'spacing']);

    foreach ($selects as $select) {
        expect($select->isRequired())->toBeFalse()
            ->and($select->getDefaultState())->toBeNull()
            // The clearing-to-reset contract: an empty select must dehydrate
            // to nothing, or every save writes null axes and manufactures
            // revisions.
            ->and($select->isDehydrated())->toBeFalse()
            ->and($select->isLive())->toBeTrue()
            ->and($select->isLiveDebounced())->toBeFalse();
    }

    // One axis pinned to literals. `toBe($axis->enumClass()::options())` is
    // what appearanceFields() itself calls, so it would hold however the
    // options were wired — including wired wrong.
    expect($selects['spacing']->getLabel())->toBe('Vertical space')
        ->and($selects['tone']->getLabel())->toBe('Background')
        ->and(array_keys($selects['spacing']->getOptions()))->toBe(['flush', 'tight', 'normal', 'airy', 'tall']);
});
