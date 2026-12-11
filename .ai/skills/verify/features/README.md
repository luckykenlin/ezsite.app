# ezsite.app verification map

One file per user-facing feature: how a user reaches it, how to drive it, and what end state proves it. Read the
matching file before driving a feature, after the [verify skill](../SKILL.md)'s Launch and Doctor.

## Baseline

- Every feature assumes `node .ai/skills/verify/tools/doctor.mjs` printed no FAIL on this checkout.
- Every drive builds its own tenant, business and pages with factories. The test database is empty at the start
  and nothing is shared between drives.
- The theme is `nail-luxe`, the only one. A business made by the factory has a `logo_path` with no file behind
  it, so the header shows a broken image: that is the fixture, not a bug.
- The factories give a business and a location a random `timezone`, so the top bar reads `Open now` on one drive
  and `Closed` on the next. Pass `'timezone' => 'UTC'` and travel to a fixed time before asserting on it.

## Proof and skip reporting

- What counts as proof is the verify skill's. Each screenshot is named `verify-<feature>-<step>` and is in the
  folder `drive.sh` prints on its last line.
- An entry point that was not driven is reported as not driven, never as covered by another one.

## Feature entry contract

Each feature file opens with a title and one paragraph on the user-visible behaviour, then has four sections in
this order: `Sub-features`, `How to get to it (user POV)`, `Driving it with drive.sh`, `Gotchas`.

## Features

- [Public site: a visitor opens a tenant's home page](./public-site.md). Driven through this skill on 2026-12-10.
- [Lead form: a visitor sends an enquiry](./lead-form.md). Driven through this skill on 2026-12-10.
- [Page editor: an owner edits a block](./page-editor.md). Taken from `tests/Browser/PageEditorCanvasTest.php`,
  not yet driven through this skill.
