---
paths:
  - 'resources/themes/*/blocks/**'
---

# Theme Block Views

## Type and layout through site-* classes, not utilities
Type through the shared `.site-*` classes and take widths, columns, tone and spacing from the resolved layout axes (structural axes are the theme's, resolved at render from the active scheme, then the variant, then the type — `SectionLayout::resolve()` ignores any stored value for them); never paste a typography or layout utility literal into a block view. Add a new design dimension as a token enum plus a CSS variable so the tenant's tokens can reach it.

## Chrome is the .site-* layer, not DaisyUI's components
Never emit DaisyUI component classes (`btn`, `card`, `card-body`, `navbar`, `footer`, `link`, `badge`, `table`, `input`) from a block view. The plugin is kept only for its `--color-*` / `--radius-*` variables and native form-control styling; the silhouette is ours, in the theme's `resources/themes/{theme}/theme.css` — `.site-btn`, `.site-card`, `.site-nav`, `.site-footer-*`, `.site-field`, `.site-hours`, `.site-menu-*`. That is what stopped every generated site being legible at a glance as the same site. Button and card chrome are chosen by SectionTone/SectionItemStyle, never by the view; the arch test bans the axis-owned strings.
