# The browser suite (`tests/Browser`)

A real Chromium over the compiled bundle, for the editor's TypeScript. Small on
purpose — it covers only what PHP structurally cannot reach (the iframe
postMessage round trips, native drag-and-drop, Alpine surviving a Livewire
morph, the canvas's localStorage layout). Never re-assert there what
`PageEditorTest` already asserts server-side.

Two tiers sit below it: `tsc`/eslint, and vitest (`npm run test:unit`) for the
pure functions — `protocol.ts`'s shortcut table and origin check,
`page-canvas/view-state.ts`'s storage fallbacks. Anything testable without a
document belongs in vitest, not here. There is deliberately no jsdom: a DOM-less
`environment: 'node'` plus a hand-written stub is what keeps the two tiers from
blurring.

**The one rule that matters when writing these: assert on the PARENT window.**
The canvas mutates its own DOM optimistically — dragover reorders blocks before
any message is sent, and typing into a `contenteditable` changes the text
whether or not the edit is committed. Reading either back out of the iframe
passes even when the bridge is severed. Assert something only the editor could
know: the inspector's field value, the Save button going dirty, a notification.
Both bridge tests were verified by cutting the `post()` call and watching them
go red.

Always include `->assertNoJavaScriptErrors()` in a browser test — a page that
renders but throws is the failure mode these tests exist to catch. The generic
`visit([...])` smoke-test form (`$pages->assertNoJavaScriptErrors()
->assertNoConsoleLogs()`) is available if a batch of public pages ever needs a
cheap sweep, but the current suite is targeted, not a smoke suite.

Harness facts, each of which cost something to find:

- **`pest()->extend(...)->in('Browser')` lives in the root `tests/Pest.php`**,
  next to the Feature/Unit binding, sharing one `$prepareDatabase` closure. A
  nested `tests/Browser/Pest.php` does not bind (same rule as everywhere else
  here).
- **The plugin's HTTP server is in-process** — it builds a Symfony request and
  hands it to this very application instance, so the browser shares the test's
  database, config and container. `actingAs()` therefore works.
- **Four things the Feature/Unit binding does are omitted**: `withoutVite()`
  (these tests need the real `public/build/manifest.json` — `npm run build`
  first), `freezeTime()`/`Sleep::fake()` (they hang polling and SSE), and the
  stray request/process guards (Playwright is a real process on a socket).
  Sessions move to the `database` driver, because the browser holds a cookie.
- **Tenant subdomains work through `*.localhost`**: Chromium resolves it to
  loopback itself, and the server reads the Host header. `VisitsTenantPages`
  builds those URLs — and then pins **two** origins, because the plugin rebuilds
  every request from the server's own `127.0.0.1` address:
  - `URL::forceRootUrl()` for `url()`/`route()`, without which the preview
    iframe lands on a different origin than the editor and fails every check in
    `protocol.ts`.
  - `URL::useAssetOrigin()` for `asset()`, which does **not** follow the root:
    `LaravelHttpServer::bootstrap()` sets an asset origin of its own and
    `asset()` prefers it. Leave it and `@vite` emits the builder's entries
    cross-origin — harmless for Filament's classic `<script>` tags, fatal for
    `type="module"`, which is fetched under CORS and silently dropped. Nothing
    registers `pageCanvas`/`pageEditor`, every `x-data` on the page throws
    "not defined", and the canvas renders every card stacked at one point.
- **A browser suite that HANGS means an element is covered, not slow.** The
  actionability wait behind `hover()`/`drag()` never times out here, so pest
  sits in `stream_select()` at 0% CPU forever and CI never fails, it just stops.
  Two things tell you where you are: `pg_stat_activity` on `ezsite_testing`
  shows a single RLS `GRANT` (one `beforeEach` ran, so it is the first test) and
  nothing but Filament's notifications poll after it. Progress output is no help
  — pest writes it only as each test finishes, so a hung run prints nothing;
  `fwrite(STDERR, ...)` between steps in a scratch test is how you bisect it.
- **`composer test:browser` wraps pest in `ulimit -n 1024`.** amphp's event loop
  uses `stream_select()`, which cannot see a file descriptor numbered above
  1023; macOS's soft limit is in the millions, so PHP hands out high numbers and
  the server dies on its first request. Linux CI's default is already 1024.
- **A full-page screenshot does not load `loading="lazy"` images below the
  fold**, so galleries and team cards come out as empty bands. Scroll to the
  bottom before capturing, and do not fix a missing image seen only in a
  screenshot.
