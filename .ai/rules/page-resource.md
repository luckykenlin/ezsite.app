---
paths:
  - 'app/Filament/Tenant/Resources/PageResource.php'
  - 'app/Filament/Tenant/Resources/PageResource/**'
  - 'resources/js/page-editor/**'
  - 'resources/js/page-canvas/**'
  - 'resources/css/page-*.css'
  - 'resources/views/filament/tenant/pages/page-*.blade.php'
---

# Page Resource

## Page editor layout (deliberate exceptions)

Tenant resources follow Filament's `<Plural>/{XResource.php, Pages/, Schemas/,
Tables/}` layout — `Leads/`, `Locations/`. **`PageResource` does
not**, and that is intentional: the new layout would nest it at
`Resources/Pages/Pages/`, where "Pages" means two different things. It keeps
the flat `Resources/PageResource.php` + `Resources/PageResource/` form. Don't
"fix" it for consistency.

Two more conventions inside that directory:

- `PageResource/Actions/` holds the editor's modal builders (`static
  make(PageEditor $editor): Action`). Anything that is a Filament modal
  belongs there, NOT on `PageEditor` — the page class is the block/undo/preview
  state machine and should stay that. The pattern is not editor-specific: any
  resource may keep actions in its own `Actions/` directory as
  `static make(): Action` classes. It is a threshold, not
  a blanket rule — see `.ai/rules/filament.md` for when to extract; plenty of
  one-liner row actions still sit inline on purpose.
- The editor's browser code lives in `resources/js/page-editor/*.ts` and
  `resources/css/{page-editor,page-canvas,page-editor-canvas}.css`, never inline
  in Blade — inline `<script>`/`x-data`/`<style>` bodies escape
  `npm run test:lint` and `tsc --noEmit`. Enforced by *"the builder views keep
  their styles in stylesheets, not inline"* in `tests/Arch/ConventionsTest.php`.
  The two page sheets load **panel-wide** (like the Alpine modules, and for the
  reason documented on that render hook), so every selector in them must stay
  `.pe-`/`.pc-` prefixed; the same arch test checks that.
- `protocol.ts` is the single definition of the editor↔canvas contract: the
  message types, the keyboard-shortcut table (`matchShortcut()` — both windows
  listen for keydown, so it must not be duplicated), and the chrome key prefix,
  which mirrors `App\Enums\ChromeSlot`.
- `resources/js/page-editor/canvas-glue.ts` runs INSIDE the preview iframe;
  `resources/js/page-canvas/canvas.ts` is the separate pan/zoom page map. They
  were both named `canvas.ts` once — do not reintroduce that.

## The editBlock drawer is chrome around the page-bound blockForm — never an action schema
EditBlockAction is a click-through slideOver (`->modalClickThrough()`) whose `->modalContent()` renders the PAGE-bound `blockForm`; state stays at `data.block.*`. Moving the fields into the action's own `->schema()` would relocate state to `mountedActions.*.data` and silently break four paths that read `data.block`: `updated()`'s per-keystroke canvas patch, `BuildEditorPreviewDraft`'s uncommitted-draft merge, the inline canvas editor's `$wire.set('data.block.*')`, and `RestoresEditorDraft`. Commits stay lazy via `commitSelectedBlock()` — the drawer has no submit on purpose.

## A toggle's active state is Alpine state, never an attribute bound to $wire
Keep the state of an operator toggle in an Alpine property and send the server its copy as a deferred write, the way `setChatMode()` in `resources/js/page-editor/chat-rail.ts` does. An attribute bound to a `$wire` property races Livewire's morphs: the Edit/Ask toggle used to show both segments active now and then.
