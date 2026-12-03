---
paths:
  - app/Themes/Definitions/**
---

# Design

## Theme and scheme own structure, resolved at render; a block owns tone and spacing
A scheme's `blockAppearanceDefaults` entry may name tone, spacing AND the structural axes (width, align, columns, item_style, image_shape): the scheme is part of the theme, so it may set a look's structure per block type. Structure is resolved at render, in `SectionLayout::resolve()`, as scheme entry (via `App\Themes\ActiveScheme`, the one place that finds the current scheme — the saved business's slug, or the staged draft's while the editor previews) → `ThemeBlock::$variantAxes` → the block type's `$axes`. It is never read from a block's stored data, never written by `StampSchemeDefaults` (which stamps tone and spacing only), never editable in the panel and never offered to the AI. A block owns content, variant, tone and spacing. Write each entry's tone and spacing in `LayoutAxis` order (`StampSchemeDefaultsTest` compares with `toBe()`). `ThemeTest` fails an entry that names an axis its type does not declare or a value its enum does not know.
