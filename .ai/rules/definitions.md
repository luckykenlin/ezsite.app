---
paths:
  - 'app/Templates/Definitions/**'
---

# Definitions

## A template is thin fill data; the theme owns the pages
A `Definitions\*` template class names a theme, one of its schemes, the theme-page KEYS it includes (`pageKeys`, first is home), the demo business (`DemoProfile` for the five profile tokens, `demoFacts` for the theme's fact tokens), photo queries and the signup `extraFields` — and lists no blocks. Page structure, copy, header/footer and the fact-token catalog live in the theme (`app/Themes/Definitions/{Theme}/Pages/*`, `Chrome`, `Placeholders`). A string that asserts a fact about a business (a rating, a figure, a price, a policy, a quote, a name, an offer) is a `{token}` in the theme page, with an honest "Replace…" prompt in the theme's catalog and the demo's invented value in `demoFacts` — that is the only place invented facts may live. `SiteTemplateTest` fails if `demoFacts` and the tokens the template's pages use are not the same set, and `ProvisionSiteFromTemplateTest` fails if a demo fact reaches an owner's draft. Never type vivid copy into a template: add or reword it in the theme page, add a token + prompt if it states a fact, then give the demo its value.

## New template touches five registries and two artifacts
A new Definitions class is not live until: (0) its theme has the pages it names; (1) SiteTemplate gets the case AND the definition() match arm; (2) lang/en + lang/zh marketing.php get label/description/exactly-3 highlights/per-field labels (flattened key parity is arch-tested); (3) the footer lists `SiteTemplate::cases()`, so the case appears there on its own; (4) `php artisan demo:seed {slug}` builds the demo tenant; (5) `CENTRAL_URL=https://ezsite.test node --use-system-ca scripts/capture-template-screenshots.mjs {slug}` produces the committed -800.webp/-780.webp/-1440.jpg trio (CentralSiteTest asserts they exist) — seed BEFORE capturing, and eyeball every capture. Also: never use a plausible industry slug (sushi-bar…) as the "unknown template" fixture in tests — two tests broke the day it became real; use tattoo-parlor.

## Brand hexes are inert on every current scheme
TemplateDefinition's brandPrimary/Secondary/Accent do NOT tint the public site: a template names a scheme and nothing finer (there are no token overrides), the scheme's ColorPalette wins, and the hexes only reach --color-primary/--color-accent on a scheme built on `ColorPalette::Brand`, which no scheme is today. They are stored for mail identity, favicon and AI only. Check the emitted `color-primary:` in the demo HTML before trusting a screenshot.
