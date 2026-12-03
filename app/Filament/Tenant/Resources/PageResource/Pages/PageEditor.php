<?php

declare(strict_types=1);

namespace App\Filament\Tenant\Resources\PageResource\Pages;

use App\Actions\Pages\AddPageBlock;
use App\Actions\Pages\BuildEditorPreviewDraft;
use App\Actions\Pages\CachePageEditorPreview;
use App\Actions\Pages\DuplicatePageBlock;
use App\Actions\Pages\KeyEditorBlocks;
use App\Actions\Pages\MovePageBlock;
use App\Actions\Pages\PublishPage;
use App\Actions\Pages\RecordPageRevision;
use App\Actions\Pages\RemovePageBlock;
use App\Actions\Pages\ReorderPageBlocks;
use App\Actions\Pages\SavePageEditorDraft;
use App\Actions\Pages\UpdatePageBlock;
use App\Actions\SaveSiteChrome;
use App\Enums\BindType;
use App\Enums\ChromeSlot;
use App\Enums\DesignDraftSource;
use App\Filament\Fabricator\BlockRegistry;
use App\Filament\Fabricator\PageBlocks\Block;
use App\Filament\Tenant\Resources\PageResource;
use App\Filament\Tenant\Resources\PageResource\Actions\DiscardDraftAction;
use App\Filament\Tenant\Resources\PageResource\Actions\DuplicatePageAction;
use App\Filament\Tenant\Resources\PageResource\Actions\EditBlockAction;
use App\Filament\Tenant\Resources\PageResource\Actions\PageHistoryAction;
use App\Filament\Tenant\Resources\PageResource\Actions\PageSettingsAction;
use App\Filament\Tenant\Resources\PageResource\Actions\PublishPageAction;
use App\Filament\Tenant\Resources\PageResource\Actions\SharePreviewAction;
use App\Filament\Tenant\Resources\PageResource\Concerns\HasBlockHistory;
use App\Filament\Tenant\Resources\PageResource\Concerns\HasSiteChromeDraft;
use App\Filament\Tenant\Resources\PageResource\Concerns\HostsEditorModals;
use App\Filament\Tenant\Resources\PageResource\Concerns\HostsStyleRail;
use App\Filament\Tenant\Resources\PageResource\Concerns\InteractsWithPageChat;
use App\Filament\Tenant\Resources\PageResource\Concerns\ManagesPageVersions;
use App\Filament\Tenant\Resources\PageResource\Concerns\RestoresEditorDraft;
use App\Models\Page as PageModel;
use App\Models\User;
use App\Site\Blocks\BlockData;
use App\Site\Blocks\BlockIntent;
use App\Site\Blocks\BlockShape;
use App\Site\Blocks\BlockType;
use App\Site\Blocks\BlockVocabulary;
use App\Themes\ActiveScheme;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Z3d0X\FilamentFabricator\Facades\FilamentFabricator;
use Z3d0X\FilamentFabricator\Services\PageRoutesService;

/**
 * The visual page editor, replacing the stock form-only EditPage. A
 * collapsible AI chat rail, a full-bleed iframe canvas rendering the DRAFT
 * state through the real tenant layout chain (see
 * {@see CachePageEditorPreview}), and an on-demand Site Styles rail
 * ({@see HostsStyleRail}). The block library
 * ({@see BlockVocabulary::pageTypes()}) lives in a modal, opened by the chat
 * composer's "+" or by a canvas insert line.
 *
 * The canvas IS the editing surface: click selects, double-click edits text
 * in place, and the block's full schema opens in the editBlock slide-over
 * ({@see EditBlockAction}) from the toolbar's Edit button. An earlier drawer
 * design was rejected because it reflowed the canvas and broke
 * double-click-to-edit; this one is a click-through fixed-position overlay —
 * no dimming, no focus trap, no reflow — so that objection no longer applies,
 * and it freed the third column for Site Styles alone.
 *
 * State model: `$blocks` holds every block in persisted shape plus a
 * transient uuid `key` (stripped on save). The selected block's live edits
 * exist only in `$data['block']` (raw Filament state) until they are
 * committed — on selection change and on save — through the form's
 * validation + dehydration. The canvas preview substitutes the raw draft for
 * the selected block, so it refreshes as the user types without committing.
 *
 * Mutations are delegated to the pure `App\Actions\Pages\*` actions, which is
 * also what lets the AI chat ({@see sendChatMessage()}) share one
 * implementation with the human verbs: its tools call the same actions and its
 * result lands through {@see applyBlocks()}, so an assistant edit is undoable,
 * previewed, and unsaved until the operator says so.
 *
 * @property-read Schema $blockForm
 */
final class PageEditor extends Page
{
    use HasBlockHistory;
    use HasSiteChromeDraft;
    use HostsEditorModals;
    use HostsStyleRail;
    use InteractsWithPageChat;
    use InteractsWithRecord;
    use ManagesPageVersions;
    use RestoresEditorDraft;

    /**
     * The block library's `<x-filament::modal>` id. A constant rather than a
     * literal because the blade and this class both name it, and a typo would
     * silently produce a modal nothing can open.
     */
    public const string BLOCK_LIBRARY_MODAL = 'page-editor-block-library';

    /**
     * The shortcut row on the empty-page overlay, in top-of-page order. Filtered
     * against the registry at call time, so a removed type drops out silently
     * instead of becoming a button that throws.
     *
     * @var list<string>
     */
    private const array QUICK_START_TYPES = ['hero', 'offerings', 'cta'];

    /**
     * The whole page draft.
     *
     * `#[Locked]` because every mutation here is a method call — `addBlock()`,
     * `removeBlock()`, `reorderBlocks()`, `applyTurn()` — each of which validates,
     * snapshots and sanitises. Public and writable, the browser could POST an
     * arbitrary block list and then call `save()`, landing content in
     * `pages.blocks` that no block schema and no
     * {@see \App\Ai\BlockDataSanitizer} ever saw. RLS keeps that inside one
     * tenant; it does not make it harmless.
     *
     * @var list<array{key: string, type: string, data: array<string, mixed>}>
     */
    #[Locked]
    public array $blocks = [];

    public ?string $selectedBlockKey = null;

    /**
     * Raw Filament inspector state. Deliberately NOT locked — this is the field
     * binding path, and Livewire has to write it on every keystroke.
     *
     * @var array<string, mixed>
     */
    public array $data = [];

    /**
     * Server-minted, per mount. Locked because it is the capability that lets
     * the preview route read this session's draft.
     */
    #[Locked]
    public string $previewToken = '';

    #[Locked]
    public int $previewVersion = 0;

    public bool $isDirty = false;

    /**
     * Where the next added block should land, armed by a canvas insert line;
     * null appends to the end. The library's buttons are rendered once and
     * cannot carry a per-open position, so it is held here instead.
     */
    public ?int $pendingInsertPosition = null;

    /**
     * The "sample content is editable" hint fires once per editing session,
     * on the first added block.
     */
    public bool $sampleHintShown = false;

    protected static string $resource = PageResource::class;

    protected string $view = 'filament.tenant.pages.page-editor';

    protected static ?string $breadcrumb = 'Edit';

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);

        abort_unless(PageResource::canEdit($this->record), 403);

        $this->previewToken = Str::random(40);
        $this->blocks = $this->hydratedBlocks();
        $this->chrome = $this->hydratedChrome();

        // An earlier session's unsaved work wins over the stored page — that is
        // the whole point. It carries its own selection and inspector state, so
        // the fresh-page path below is skipped entirely.
        if (! $this->restoreEditorDraft()) {
            $first = $this->blocks[0]['key'] ?? null;

            if ($first !== null) {
                $this->selectedBlockKey = $first;
                $this->fillBlockForm();
            }
        }

        // The rail opens by default (user preference — the canvas cedes the
        // width): showSiteStyles() carries the no-Business guard, so a tenant
        // without design tokens still mounts full-bleed.
        $this->showSiteStyles();

        $this->loadHistoryDepths();
        $this->pushPreview();
    }

    public function getTitle(): string
    {
        return $this->pageRecord()->title;
    }

    public function getMaxContentWidth(): Width
    {
        return Width::Full;
    }

    public function blockForm(Schema $schema): Schema
    {
        $section = $this->selectedBlockSection();

        return $schema
            ->statePath('data')
            ->components($section instanceof Section ? [$section] : []);
    }

    /**
     * The shortcut row on the empty-page overlay: the few types most pages open
     * with, in the order they usually get added.
     *
     * Intersected with {@see BlockVocabulary::pageTypes()} rather than trusted:
     * these used to be literals in the blade, so renaming or removing a block
     * turned the button into an `InvalidArgumentException` thrown out of a
     * Livewire call. A type that no longer exists now simply drops out of the row.
     *
     * @return array<string, array{label: string, icon: string|null}>
     */
    public function quickStartBlocks(): array
    {
        $library = $this->blockLibrary();
        $quickStart = [];

        // Driven by QUICK_START_TYPES rather than array_intersect_key, which
        // would return them in registry order instead of top-of-page order.
        foreach (self::QUICK_START_TYPES as $type) {
            if (array_key_exists($type, $library)) {
                $quickStart[$type] = $library[$type];
            }
        }

        return $quickStart;
    }

    /**
     * The block library for the left pane: type => label + icon, from the
     * page-level contracts only.
     *
     * Site chrome is excluded ({@see BlockVocabulary::pageTypes()}): a header
     * belongs around the page, not inside one, and it is edited through the
     * canvas's `chrome:*` pseudo blocks.
     *
     * @return array<string, array{label: string, icon: string|null}>
     */
    public function blockLibrary(): array
    {
        return array_map(
            static fn (BlockType $contract): array => [
                'label' => Str::headline($contract->type),
                'icon' => $contract->icon,
            ],
            resolve(BlockVocabulary::class)->pageTypes(),
        );
    }

    /**
     * The library grouped the way an operator shops for a section — by what it
     * is FOR ({@see BlockIntent}), in the enum's top-of-page-first order. Each
     * entry carries the AI description too: it was written to separate
     * look-alike types ("testimonials" vs "credentials"), which is exactly the
     * question a human browser has.
     *
     * A type with no intent would be dropped here, which is why
     * BlockRegistryTest's "gives every page block a library intent, and chrome
     * none" exists — the failure mode is a block that silently cannot be
     * added, not an error anyone sees.
     *
     * @return array<string, array{label: string, types: array<string, array{label: string, icon: string|null, description: string}>}>
     */
    public function blockLibraryGroups(): array
    {
        $contracts = resolve(BlockVocabulary::class)->pageTypes();
        $groups = [];

        foreach (BlockIntent::cases() as $intent) {
            $types = [];

            foreach ($contracts as $type => $contract) {
                if ($contract->intent === $intent) {
                    $types[$type] = [
                        'label' => Str::headline($type),
                        'icon' => $contract->icon,
                        'description' => $contract->description,
                    ];
                }
            }

            if ($types !== []) {
                $groups[$intent->value] = ['label' => $intent->label(), 'types' => $types];
            }
        }

        return $groups;
    }

    /**
     * The selected block's bind target, if any — drives the drawer's
     * "this data comes from your Business profile" hint.
     */
    public function selectedBlockBindType(): ?BindType
    {
        $selected = $this->selectedBlock();

        if ($selected === null) {
            return null;
        }

        return resolve(BlockVocabulary::class)->get($selected['type'])?->bind;
    }

    public function selectBlock(string $key): void
    {
        if ($key === $this->selectedBlockKey) {
            return;
        }

        $before = [$this->blocks, $this->chrome];

        if (! $this->commitSelectedBlock()) {
            return;
        }

        $this->selectedBlockKey = $key;

        // Selecting an empty chrome slot starts a fresh draft entry.
        $slot = $this->chromeSlot($key);

        if ($slot instanceof ChromeSlot) {
            $this->chrome[$slot->value] ??= $this->defaultChromeEntry($slot);
        }

        $this->fillBlockForm();

        // Selecting a block only reloads the canvas when committing the
        // previous draft actually changed something — clicking around an
        // unedited page must not flicker.
        if ($before !== [$this->blocks, $this->chrome]) {
            $this->pushPreview();
        }

        $this->dispatch('page-editor:select-canvas-block', key: $key, scroll: true);
    }

    public function addBlock(string $type): void
    {
        $this->addBlockAt($type, $this->pendingInsertPosition);
    }

    /**
     * Insert a block at an explicit position (null appends) — the insertion
     * primitive {@see addBlock()} delegates to, carrying whatever position a
     * canvas insert line armed via {@see openBlockLibrary()}.
     *
     * There is no drag-a-library-entry-onto-the-canvas caller, despite what this
     * docblock used to claim: `protocol.ts` defines no such message.
     */
    public function addBlockAt(string $type, ?int $position): void
    {
        if (! $this->commitSelectedBlock()) {
            return;
        }

        $this->snapshot();

        ['blocks' => $this->blocks, 'key' => $key] = resolve(AddPageBlock::class)
            ->handle($this->blocks, $type, $position);

        $this->pendingInsertPosition = null;
        $this->selectedBlockKey = $key;
        $this->fillBlockForm();
        $this->markDirty();
        $this->dispatch('page-editor:select-canvas-block', key: $key, scroll: true);
        $this->dispatch('close-modal', id: self::BLOCK_LIBRARY_MODAL);

        if (! $this->sampleHintShown) {
            $this->sampleHintShown = true;

            Notification::make()
                ->title('Sample content added')
                ->body("Double-click text on the canvas to edit it in place — double-click anything else for the block's settings.")
                ->info()
                ->send();
        }
    }

    /**
     * Clear the selection (Esc / clicking blank canvas). Commits the current
     * draft first; an invalid draft keeps the selection so the errors stay
     * visible.
     */
    public function deselectBlock(): void
    {
        if ($this->selectedBlockKey === null) {
            return;
        }

        $before = [$this->blocks, $this->chrome];

        if (! $this->commitSelectedBlock()) {
            return;
        }

        $this->selectedBlockKey = null;
        $this->fillBlockForm();

        // The drawer edits the selection, so with nothing selected it has
        // nothing to show — a blank-canvas click takes it down too.
        if ($this->getMountedAction()?->getName() === 'editBlock') {
            $this->unmountAction();
        }

        if ($before !== [$this->blocks, $this->chrome]) {
            $this->pushPreview();
        }

        $this->dispatch('page-editor:select-canvas-block', key: null, scroll: false);
    }

    /**
     * Follow a chrome nav link clicked on the canvas: resolve the href
     * against this site's pages and switch the editor to the one it points
     * at (Squarespace behavior). Safe without a prompt — the draft is
     * persisted on every change ({@see RestoresEditorDraft}), so following a
     * link never costs work. The leave-guard bypass lives on the CALLER
     * (editor.ts raises `navigatingAway` before this roundtrip): a flag
     * dispatched from here would race the redirect's own livewire:navigate
     * event and lose.
     *
     * Anything that is not a page on this site — an external URL, a mailto:,
     * the sitemap — answers with a notification instead of a dead click.
     */
    public function openLinkedPage(string $href): void
    {
        $parts = parse_url($href);

        $scheme = is_array($parts) ? ($parts['scheme'] ?? null) : null;
        $host = is_array($parts) ? ($parts['host'] ?? null) : null;

        $internal = is_array($parts)
            && ($scheme === null || in_array($scheme, ['http', 'https'], true))
            && ($host === null || $host === request()->getHost());

        $page = $internal
            ? resolve(PageRoutesService::class)->getPageFromUri($parts['path'] ?? '/')
            : null;

        if (! $page instanceof PageModel) {
            Notification::make()
                ->title(__("That link doesn't open a page on this site"))
                ->body(__('It will work as a normal link on the published site.'))
                ->info()
                ->send();

            return;
        }

        if ($page->is($this->pageRecord())) {
            return;
        }

        // SPA-style: the editor's assets are registered panel-wide precisely
        // so they survive wire:navigate (see FilamentServiceProvider), so the
        // switch swaps the page without a full reload or a flash.
        $this->redirect(PageResource::getUrl('edit', ['record' => $page]), navigate: true);
    }

    /**
     * Open the block library.
     *
     * A position arms the insertion point, so a block picked from the modal
     * lands where the canvas "+" was clicked. No position CLEARS any armed one
     * — the chat composer's "+" must append, not drop the block somewhere the
     * operator armed minutes ago and forgot about.
     */
    public function openBlockLibrary(?int $position = null): void
    {
        $this->pendingInsertPosition = $position;

        $this->dispatch('open-modal', id: self::BLOCK_LIBRARY_MODAL);
    }

    public function duplicateBlock(string $key): void
    {
        if ($this->chromeSlot($key) instanceof ChromeSlot || ! $this->commitSelectedBlock()) {
            return;
        }

        $this->snapshot();

        ['blocks' => $this->blocks, 'key' => $copy] = resolve(DuplicatePageBlock::class)->handle($this->blocks, $key);

        $this->selectedBlockKey = $copy;
        $this->fillBlockForm();
        $this->markDirty();
        $this->dispatch('page-editor:select-canvas-block', key: $copy, scroll: true);
    }

    public function removeBlock(string $key): void
    {
        if ($this->chromeSlot($key) instanceof ChromeSlot) {
            return;
        }

        $removingSelected = $key === $this->selectedBlockKey;

        if (! $removingSelected && ! $this->commitSelectedBlock()) {
            return;
        }

        $this->snapshot();

        // An unknown key removes nothing, so the neighbor search below simply
        // starts from the first block.
        $index = $this->blockIndexOrNull($key) ?? 0;
        $this->blocks = resolve(RemovePageBlock::class)->handle($this->blocks, $key);

        if ($removingSelected) {
            $neighbor = $this->blocks[min($index, count($this->blocks) - 1)]['key'] ?? null;
            $this->selectedBlockKey = $neighbor;
            $this->fillBlockForm();
            $this->dispatch('page-editor:select-canvas-block', key: $neighbor, scroll: false);
        }

        $this->markDirty();
    }

    /**
     * Switch the block to its NEXT layout variant, wrapping — the "try another
     * layout" chip. Wix's Switch Layouts, minus the AI: variants re-render the
     * same content, so restructuring never re-enters it, and cycling is
     * deterministic — no reason to spend a model turn (or its latency) on it.
     *
     * Undoable like every structural verb; refuses chrome (no variants worth
     * cycling site-wide from here) and single-variant types (a no-op chip
     * would read as broken).
     */
    public function cycleBlockVariant(string $key): void
    {
        if ($this->chromeSlot($key) instanceof ChromeSlot || ! $this->commitSelectedBlock()) {
            return;
        }

        $index = $this->blockIndexOrNull($key);

        if ($index === null) {
            return;
        }

        $block = $this->blocks[$index];
        $contract = resolve(BlockVocabulary::class)->get($block['type']);

        if (! $contract instanceof BlockType || count($contract->variants) < 2) {
            return;
        }

        // The layout the block shows now — its own choice, else the site
        // scheme's — so "next" steps from what the operator sees. An
        // unrecognised stored variant resolves to null; -1 wraps it to the
        // first declared variant, which doubles as the repair path.
        $current = resolve(ActiveScheme::class)->variant($contract, $block['data'][BlockShape::VARIANT_KEY] ?? null);
        $position = $current === null ? -1 : (int) array_search($current, $contract->variants, true);

        $this->snapshot();

        $data = $block['data'];
        $data[BlockShape::VARIANT_KEY] = $contract->variants[($position + 1) % count($contract->variants)];

        $this->blocks = resolve(UpdatePageBlock::class)->handle($this->blocks, $key, $data);

        if ($key === $this->selectedBlockKey) {
            $this->fillBlockForm();
        }

        $this->markDirty();
    }

    /**
     * Whether the selection is a page block with layouts to cycle — gates the
     * "try another layout" chip, so it never renders as a button that does
     * nothing.
     */
    public function selectedBlockHasVariants(): bool
    {
        if ($this->chromeSlot($this->selectedBlockKey) instanceof ChromeSlot) {
            return false;
        }

        $selected = $this->selectedBlock();

        if ($selected === null) {
            return false;
        }

        $contract = resolve(BlockVocabulary::class)->get($selected['type']);

        return $contract instanceof BlockType && count($contract->variants) > 1;
    }

    public function moveBlock(string $key, int $offset): void
    {
        if ($this->chromeSlot($key) instanceof ChromeSlot || ! $this->commitSelectedBlock()) {
            return;
        }

        $this->snapshot();

        $this->blocks = resolve(MovePageBlock::class)->handle($this->blocks, $key, $offset);

        $this->markDirty();
    }

    /**
     * Apply a drag-and-drop reorder in one round trip (payload = the sortable
     * list's key order).
     *
     * @param  list<string>  $orderedKeys
     */
    public function reorderBlocks(array $orderedKeys): void
    {
        if (! $this->commitSelectedBlock()) {
            return;
        }

        $this->snapshot();

        $this->blocks = resolve(ReorderPageBlocks::class)->handle($this->blocks, $orderedKeys);

        $this->markDirty();
    }

    /**
     * Replace the whole draft in one call. Entries must already carry keys (i.e.
     * come from this editor's state fed through the `App\Actions\Pages` actions).
     *
     * Kept for the human structural verbs and for restoring a revision; the chat
     * path goes through {@see applyTurn()}, which also carries a staged style.
     *
     * @param  array<array{key: string, type: string, data: array<string, mixed>}>  $blocks
     */
    public function applyBlocks(array $blocks): void
    {
        $this->snapshot();
        $this->replaceBlocks($blocks);
    }

    /**
     * Land one chat turn: its block edits, its staged site style, or both.
     *
     * ONE {@see snapshot()} for the whole turn, which is what keeps "a chat turn
     * is one Undo" true now that a turn can move two kinds of state. Two apply
     * calls would cost two Undos for one answer, and snapshotting only the blocks
     * would leave the canvas painted in a style the operator had just undone — a
     * state that never existed.
     *
     * The style is STAGED, never written: `previewDesign()` re-renders the canvas
     * and nothing else, and `SaveDesignSelection` behind the chat rail's "Apply to
     * site" stays the only path to the `businesses` row. Tokens reach every page
     * including published ones, so that separation is the whole safety story.
     *
     * Chrome rides under the SAME snapshot since it joined the undo shape
     * ({@see HasBlockHistory::currentSnapshot()}): the snapshot above captures
     * the pre-turn chrome, so undoing the turn takes the header edit back with
     * the copy — one answer, one Undo, all three kinds of state.
     *
     * @param  array<array{key: string, type: string, data: array<string, mixed>}>|null  $blocks
     * @param  array<string, string|null>|null  $design
     * @param  array<string, array{type: string, data: array<string, mixed>}>|null  $chrome
     */
    public function applyTurn(?array $blocks, ?array $design, ?array $chrome = null): void
    {
        $this->snapshot();

        // Chrome BEFORE blocks: replaceBlocks() ends in markDirty(), whose
        // preview push reads $this->chrome — applied after, a turn that moved
        // both would paint the new copy under the old header.
        $chromeChanged = $chrome !== null && $this->applyChromeDraft($chrome);

        if ($blocks !== null) {
            $this->replaceBlocks($blocks);
        } elseif ($chromeChanged) {
            // A chrome-only turn still has to enable Save and repaint the
            // canvas: chromeDirty alone drives neither, and a menu edit the
            // operator can neither see nor save reads as the assistant lying.
            $this->markDirty();
        }

        // Staging under the chat source is also what raises the rail's "Apply to
        // site" gate — {@see InteractsWithPageChat::chatDesignAwaitingApply()}
        // reads it, so there is no second flag to keep in step.
        if ($design !== null) {
            $this->previewDesign($design, source: DesignDraftSource::Chat);
        }
    }

    public function save(): void
    {
        if (! $this->persistBlocks()) {
            return;
        }

        $notification = Notification::make()
            ->title('Page saved')
            ->success();

        if (! $this->pageRecord()->isDraft()) {
            $notification->actions([
                Action::make('viewLive')
                    ->label('View live')
                    ->button()
                    ->url($this->pageRecord()->getUrl(), shouldOpenInNewTab: true),
            ]);
        }

        $notification->send();
    }

    /**
     * Publish or unpublish from inside the editor, saving the current draft
     * first — "publish what you see". Aborts (errors visible) when the draft
     * fails validation.
     */
    public function togglePublish(): void
    {
        if (! $this->persistBlocks()) {
            return;
        }

        $page = $this->pageRecord();
        $publishing = $page->isDraft();

        resolve(PublishPage::class)->handle($page, $publishing);

        $notification = Notification::make()
            ->title($publishing ? 'Page published' : 'Page unpublished')
            ->success();

        if ($publishing) {
            $notification->actions([
                Action::make('viewLive')
                    ->label('View live')
                    ->button()
                    ->url($page->getUrl(), shouldOpenInNewTab: true),
            ]);
        }

        $notification->send();
    }

    public function updated(string $property): void
    {
        if (! str_starts_with($property, 'data.block')) {
            return;
        }

        $becameDirty = $this->noteFieldEdit();

        // Typing must not re-render the whole editor component — the canvas
        // patches itself from the fragment route. The one exception is the
        // first edit, which flips the Save button to its dirty state.
        if (! $becameDirty) {
            $this->skipRender();
        }
    }

    public function previewUrl(): string
    {
        return route('page-editor.preview', [
            'token' => $this->previewToken,
            'v' => $this->previewVersion,
        ]);
    }

    /**
     * Whether the current selection maps to a registered block type whose
     * schema the settings drawer can render (a stored-but-unregistered type
     * shows an explanation instead).
     */
    public function hasEditableSelection(): bool
    {
        return $this->selectedBlockSection() instanceof Section;
    }

    /**
     * The selected block in editor shape, if any — used by the settings
     * drawer for its heading and empty states.
     *
     * @return array{key: string, type: string, data: array<string, mixed>}|null
     */
    public function selectedBlock(): ?array
    {
        $slot = $this->chromeSlot($this->selectedBlockKey);

        if ($slot instanceof ChromeSlot) {
            $entry = $this->chrome[$slot->value] ?? ['type' => $slot->value, 'data' => []];

            return ['key' => (string) $this->selectedBlockKey, 'type' => $entry['type'], 'data' => $entry['data']];
        }

        $index = $this->blockIndexOrNull($this->selectedBlockKey);

        return $index === null ? null : $this->blocks[$index];
    }

    public function pageRecord(): PageModel
    {
        /** @var PageModel $record */
        $record = $this->getRecord();

        return $record;
    }

    /**
     * The block settings drawer, mounted by the canvas toolbar's Edit button
     * (via editor.ts) for whichever block is selected. No arguments: the
     * drawer always renders the CURRENT selection, so switching blocks while
     * it is open simply refills it.
     */
    public function editBlockAction(): Action
    {
        return EditBlockAction::make($this);
    }

    /**
     * The remove confirmation, as a mountable Filament action rather than a
     * native `window.confirm()`: it matches the rest of the panel's chrome,
     * and while it is mounted `mountedActions` gates the canvas keyboard verbs
     * — so a held Delete key cannot stack removals behind the dialog. The key
     * travels in the action ARGUMENTS (per mount), since the button lives on
     * the canvas and addresses whichever block asked.
     */
    public function removeBlockAction(): Action
    {
        return Action::make('removeBlock')
            ->requiresConfirmation()
            ->modalHeading(__('Remove this block?'))
            ->modalDescription(__('You can bring it back with Undo.'))
            ->action(function (array $arguments): void {
                $key = $arguments['key'] ?? null;

                if (is_string($key) && $key !== '') {
                    $this->removeBlock($key);
                }
            });
    }

    /**
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('undo')
                ->label('Undo')
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->iconButton()
                ->color('gray')
                ->disabled(fn (): bool => $this->undoDepth === 0)
                ->action(fn () => $this->undo()),

            Action::make('redo')
                ->label('Redo')
                ->icon(Heroicon::OutlinedArrowUturnRight)
                ->iconButton()
                ->color('gray')
                ->disabled(fn (): bool => $this->redoDepth === 0)
                ->action(fn () => $this->redo()),

            Action::make('visit')
                ->label('Visit page')
                ->color('gray')
                // Fabricator resolves the full parent-chain path (a naive
                // '/'.$slug 404s for child pages) and caches it per page.
                ->url(fn (): string => $this->pageRecord()->getUrl())
                ->openUrlInNewTab()
                ->visible(fn (): bool => ! $this->pageRecord()->isDraft()),

            SharePreviewAction::make($this),

            PageSettingsAction::make($this),

            PageHistoryAction::make($this),

            DiscardDraftAction::make($this),

            DuplicatePageAction::make($this),

            PublishPageAction::make($this),

            Action::make('save')
                ->label(fn (): string => $this->isDirty ? 'Save changes' : 'Saved')
                ->disabled(fn (): bool => ! $this->isDirty)
                ->action(fn () => $this->save()),
        ];
    }

    /**
     * One inspector field moved: the page is dirty and the canvas owes that
     * block a repaint. Returns whether this was the edit that turned the draft
     * dirty, which is the one that also needs a full render.
     *
     * Shared by the two ways a field changes — {@see updated()} for anything
     * the browser wrote, and the inspector section's `afterStateUpdated` for a
     * field that wrote its own state from an action.
     */
    private function noteFieldEdit(): bool
    {
        $becameDirty = ! $this->isDirty;

        $this->isDirty = true;
        $this->pushPreview(patch: true);

        return $becameDirty;
    }

    /**
     * @param  array<array{key: string, type: string, data: array<string, mixed>}>  $blocks
     */
    private function replaceBlocks(array $blocks): void
    {
        $this->blocks = array_values($blocks);

        if ($this->blockIndexOrNull($this->selectedBlockKey) === null) {
            $this->selectedBlockKey = null;
        }

        // The applied draft is authoritative — refill the inspector from it.
        $this->fillBlockForm();
        $this->markDirty();
    }

    /**
     * The stored blocks with a transient uuid key each. Structurally broken
     * entries (non-array, missing type) are normalized to an empty-typed
     * block: they render as a placeholder on the canvas and stay deletable,
     * exactly like the live site skips them.
     *
     * @return list<array{key: string, type: string, data: array<string, mixed>}>
     */
    private function hydratedBlocks(): array
    {
        return resolve(KeyEditorBlocks::class)->handle($this->pageRecord()->blocks ?? []);
    }

    private function selectedBlockSection(): ?Section
    {
        $selected = $this->selectedBlock();

        if ($selected === null) {
            return null;
        }

        $class = FilamentFabricator::getPageBlockFromName($selected['type']);

        if (! is_string($class) || ! is_subclass_of($class, Block::class)) {
            return null;
        }

        // The block's composed schema is built detached; parent it to a
        // throwaway schema on this component so getChildComponents() can
        // resolve (the Section re-parents the fields when it renders).
        $blockSchema = $class::getBlockSchema()->container(Schema::make($this));

        // Headingless: the inspector's own header already names the block type,
        // and a Section title would repeat it directly underneath.
        return Section::make()
            ->schema($blockSchema->getChildComponents())
            ->statePath('block')
            ->live(debounce: 500)
            // The canvas repaint for the edits Livewire never reports.
            //
            // {@see updated()} only fires for state the BROWSER wrote — typing,
            // a select. A field that changes its own state from one of its
            // actions (the Curator image picker, which writes the chosen media
            // inside `setMediaItems`) never goes near a Livewire property
            // update, so choosing an image left the canvas showing the page
            // without it until some unrelated edit happened to push a preview.
            //
            // Filament calls this hook only on the BUBBLING path — a field
            // updated by the browser is called with `shouldBubbleToParents:
            // false` — so the two routes cover each other without ever pushing
            // the same edit twice.
            ->afterStateUpdated(fn (): bool => $this->noteFieldEdit());
    }

    private function fillBlockForm(): void
    {
        unset($this->cachedSchemas['blockForm']);

        $selected = $this->selectedBlock();

        $this->blockForm->fill([
            'block' => $selected === null ? [] : BlockRegistry::normalizeData($selected),
        ]);
    }

    /**
     * Validate + dehydrate the block form into the blocks list. Returns false
     * (with the validation errors left visible on the form) when the draft is
     * invalid, so callers abort their state change.
     */
    private function commitSelectedBlock(): bool
    {
        $slot = $this->chromeSlot($this->selectedBlockKey);
        $index = $this->blockIndexOrNull($this->selectedBlockKey);

        if ((! $slot instanceof ChromeSlot && $index === null) || ! $this->selectedBlockSection() instanceof Section) {
            return true;
        }

        try {
            $state = $this->blockForm->getState();
        } catch (ValidationException) {
            Notification::make()
                ->title('Fix the highlighted fields first')
                ->warning()
                ->send();

            return false;
        }

        $committed = $state['block'] ?? [];
        // Null-valued fields are dropped: the persisted shape stays minimal
        // (an untouched field never appears in the JSON), and committing an
        // unedited block compares identical to its stored form — which is
        // what lets selectBlock() skip the canvas reload.
        $committed = is_array($committed) ? BlockData::committed($committed) : [];

        if ($slot instanceof ChromeSlot) {
            $entry = $this->chrome[$slot->value] ?? ['type' => $slot->value, 'data' => []];

            if ($entry['data'] !== $committed) {
                $this->chrome[$slot->value] = ['type' => $entry['type'], 'data' => $committed];
                $this->chromeDirty = true;
            }

            return true;
        }

        $this->blocks[(int) $index]['data'] = $committed;

        return true;
    }

    /**
     * Validate-commit the draft and write the key-stripped blocks to the
     * page. Shared by Save and Publish; false (errors left visible) when the
     * draft is invalid.
     */
    private function persistBlocks(): bool
    {
        if (! $this->commitSelectedBlock()) {
            return false;
        }

        $persisted = array_map(
            static fn (array $block): array => ['type' => $block['type'], 'data' => $block['data']],
            $this->blocks,
        );

        // Snapshot BEFORE the write, so the action can still see the state it is
        // replacing and seed it as the first version of a page that has none.
        // This update is destructive; the revision is the only route back from it.
        $user = auth()->user();

        resolve(RecordPageRevision::class)->handle(
            $this->pageRecord(),
            $persisted,
            $user instanceof User ? $user : null,
        );

        $this->pageRecord()->update(['blocks' => $persisted]);

        // The chrome draft persists only when it was actually edited — an
        // untouched default header never materializes into site settings.
        if ($this->chromeDirty) {
            resolve(SaveSiteChrome::class)->handle(
                $this->chromeEntriesToSave(ChromeSlot::Header),
                $this->chromeEntriesToSave(ChromeSlot::Footer),
            );

            $this->chromeDirty = false;
        }

        $this->isDirty = false;
        $this->chatEditAwaitingSave = false;
        $this->draftRestored = false;

        // Saved state and draft state are mutually exclusive by definition: what
        // was unsaved is now in `pages.blocks`.
        resolve(SavePageEditorDraft::class)->handle($this->pageRecord(), null);

        return true;
    }

    private function markDirty(): void
    {
        $this->isDirty = true;
        $this->pushPreview();
    }

    /**
     * Re-publish the draft (with the selected block's uncommitted raw state
     * substituted in) under the session token and tell the canvas to update.
     * With `patch` (field edits), only the selected block's HTML is swapped
     * in the iframe (falling back to a full reload on fetch failure);
     * structural or theme changes always reload the whole document.
     */
    private function pushPreview(bool $patch = false): void
    {
        $draft = $this->data['block'] ?? null;

        ['blocks' => $blocks, 'chrome' => $chrome] = resolve(BuildEditorPreviewDraft::class)->handle(
            $this->blocks,
            $this->chrome,
            is_array($draft) ? $draft : null,
            $this->blockIndexOrNull($this->selectedBlockKey),
            $this->chromeSlot($this->selectedBlockKey),
            $this->hasBusinessProfile(),
        );

        resolve(CachePageEditorPreview::class)->handle($this->pageRecord(), $blocks, $this->previewToken, $chrome, $this->designDraft);

        // The single place the draft is persisted, because this method's call set
        // already IS the set of moments it changes: mount, markDirty() (every
        // structural verb, and restoreSnapshot()), selectBlock/deselectBlock when
        // the commit changed something, updated() per debounced keystroke, and
        // previewDesign(). Eight separate call sites would drift apart.
        $this->persistEditorDraft();

        $this->previewVersion++;

        if ($patch && $this->selectedBlockKey !== null) {
            $this->dispatch(
                'page-editor:patch-canvas',
                url: $this->previewUrl().'&block='.urlencode($this->selectedBlockKey),
                fallbackUrl: $this->previewUrl(),
                key: $this->selectedBlockKey,
            );

            return;
        }

        $this->dispatch('page-editor:refresh-canvas', url: $this->previewUrl());
    }

    private function blockIndexOrNull(?string $key): ?int
    {
        if ($key === null) {
            return null;
        }

        $index = array_search($key, array_column($this->blocks, 'key'), true);

        return $index === false ? null : (int) $index;
    }
}
