# Page editor: an owner edits a block

An owner opens a page in the tenant panel's editor, selects a block in the canvas, changes its content in the
drawer, and saves. The canvas shows the change as it is typed and the saved page carries it.

## Sub-features

- `editor-open` loads the editor with the canvas preview of the page.
- `editor-edit` changes a block through the drawer and patches the canvas.
- `editor-save` stores the page's blocks.

## How to get to it (user POV)

- Sign in to the tenant panel, open Pages, choose a page.

## Driving it with drive.sh

Not yet driven through this skill. The starting state below is the one `tests/Browser/SiteStylesRailTest.php`
builds, and the interactions are in `tests/Browser/PageEditorCanvasTest.php`.

Preconditions:

- Doctor prints no FAIL.
- A tenant, a signed-in member, a business and a page:
  `$this->actingAs(\App\Models\User::factory()->memberOf($tenant)->create())`, then `createTenantBusiness()` and
  `createTenantPage()`, then `tenancy()->initialize($tenant)`.

- **Open the editor.** Visit `$this->tenantUrl($tenant, \App\Filament\Tenant\Resources\PageResource::getUrl('edit', ['record' => $page], isAbsolute: false, panel: 'tenant'))`.
- **Read back.** After a save, read the page's `blocks` inside `runInTenant()`.

## Gotchas

- Assert on the parent window. The canvas changes its own DOM before any message is sent, so reading a value back
  out of the iframe passes even when the editor never received the edit. Assert the drawer's field value, the
  Save button going dirty, or a notification.
- The preview iframe is addressed by `route()`, so a URL not built with `tenantUrl()` makes it cross-origin and
  every origin check in `protocol.ts` fails.
