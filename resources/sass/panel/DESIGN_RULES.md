# Avandora Panel — Design Rules

The panel's look follows one design language, built on the Avandora brand:

- **Shape** — flat and calm. Page and cards share one surface colour and are separated by 1px hairlines,
  never by elevation; only floating layers (menus, dialogs, toasts, the FAB, the drawer) cast a shadow.
  Controls have 8px corners, containers 12px. Hover and active states are a light tint of the brand colour
  with brand-coloured text, and the active item carries a short bar on its start edge.
- **Colour** — the *Avandora leaf* palette, taken from the logo's three leaves: an emerald primary, a sprout
  green secondary and a lime highlight. The light theme sits on white and neutral greys; the dark theme on
  deep teal surfaces from the full logo.
- **Structure** — the original panel layout is kept: top bar, icon rail with a slide-out section drawer,
  breadcrumb, filter column + table for lists, side widgets + main card for forms, floating action button.

## 1. The logic boundary

A redesign changes how the panel looks, never what it does.

| Allowed | Not allowed |
| --- | --- |
| SCSS under `resources/sass/panel/` | Anything under `app/`, `routes/`, `config/`, `database/`, `lang/` |
| Markup structure and classes in Blade views | Removing or renaming a Blade echo/directive (`{{ }}`, `@if`, `@error`, `route()`…) |
| `<template>` classes and `<style>` blocks in `.vue` files | Any change to a `.vue` `<script>` block |
| New wrapper elements, new presentational classes | Changing `id`, `name`, `value`, `action`, `method`, `href`, `data-*`, inline `on*` handlers, Vue props |
| Icons, spacing, order of purely visual elements | Removing a class that JavaScript selects (see `logic:guard` hook list) |
| | Editing `resources/js/**/*.js` or inline `<script>` in views |

Some CSS is behaviour, not decoration. These rules must keep working:

| Selector | Contract |
| --- | --- |
| `#panel.sided #sidebar-panel` | Drawer is hidden until `navbar.js` adds `.sided` |
| `#panel-navbar > ul li ul` | Section menus stay hidden in the rail; the drawer shows a clone |
| `#bulk-from` | `max-height: 0`; `list-checkboxs.js` sets `max-height` inline |
| `.table-list td input` | Hidden; the `label` next to it is the checkbox |
| `#step-tabs > div` / `.active` | Only the active product step is displayed |
| `#setting-sections section` | Hidden; `setting-section-controller.js` shows one |
| `#iframe-modal` | `display: none`; `fast-edit.js` shows it |
| `#attaching-form` | Fixed, `bottom: -50vh`; `fast-attachment.js` sets `bottom` inline |
| `#panel-preloader` | Fixed overlay with `overflow: hidden`; the loader animates `height` to 0 |
| `#upload-image-select`, `#avatar-input` | Hidden inputs opened by script |
| `[data-bs-theme] .theme-switch` | Shows the sun in dark, the moon in light |
| `--panel-primary`, `--panel-secondary` | Read by the dashboard charts at load; must resolve to a 6-digit hex |
| `@media (max-width: 620px)` table rules | Pair with `responsive-control.js`, which injects `span.th` labels |

### Verifying the boundary

```bash
php artisan logic:guard snapshot   # once, on code you trust
php artisan logic:guard check      # after every design change
```

`snapshot` freezes a copy of the SQLite database and the clock, renders every safe panel page twice
and stores a fingerprint of its behaviour (forms, fields, buttons, links, ids, `data-*`, inline handlers,
Vue props, scripts, JS-hook class counts, copy). `check` re-renders against the same frozen data and also
diffs the working tree against `master`: protected paths, plain JavaScript, Vue `<script>` blocks and every
Blade echo/directive. Errors mean logic changed; warnings are additions worth a look. Reports land in
`storage/logic-guard/report.md`.


## 2. Tokens

Only semantic tokens are used in component styles. Primitive ramps live in `tokens/_palette.scss` and are
read by `foundation/_root.scss` alone. Dark is the default theme; `[data-bs-theme='light']` is a full peer.
Which one a user sees is their own `darkmode` setting.

### Colour

| Token | Light | Dark | Use |
| --- | --- | --- | --- |
| `--color-background`, `--color-surface`, `--color-rail` | `#ffffff` | `#0f1f1e` | Page, cards, top bar and rail (one plane) |
| `--color-surface-raised` | `#ffffff` | `#142a29` | Menus, dialogs, toasts, attachment sheet |
| `--color-input` | `#ffffff` | `#0f1f1e` | Inside text fields and selects |
| `--color-field` | `#f7f7f7` | `#18302e` | Filled areas: search field, metric tiles, addons, read-only fields |
| `--color-zebra` | `#f2f2f2` | `#152b29` | Odd table rows |
| `--color-hover`, `--color-primary-subtle` | `#ebf8f1` | leaf 16% on surface | Hover and active tint, icon boxes |
| `--color-primary-soft` | `#d4f1e3` | leaf 24% on surface | List banner, selected row, stronger hover |
| `--color-text` | `#272729` | `#eaf4f1` | Body copy |
| `--color-text-muted` | `#6b6c71` | `#a3bdb8` | Labels, secondary copy |
| `--color-text-disabled` | `#9e9e9e` | `#6f8a85` | Placeholders, disabled |
| `--color-border` | `#e0e0e0` | `#2a4542` | Hairlines between regions |
| `--color-border-strong` | `#8f8f8f` | `#5f807b` | Control edges (≥ 3:1) |
| `--color-primary` | `#098259` | `#098259` | Primary fill, white text (4.8:1) |
| `--color-primary-hover` | `#046c4e` | `#07704d` | |
| `--color-primary-text` | `#046c4e` | `#31c48d` | Emerald as text or icon on surfaces |
| `--color-primary-edge` | `#098259` | `#31c48d` | Focus edges, progress, active steps |
| `--color-highlight` | `#098259` | `#d8f26a` | Active marker, banner bar |
| `--color-brand` | `#0e9f6e` | `#0e9f6e` | The logo's emerald, for large marks only |
| `--color-secondary` | `#8bdb5e` | `#8bdb5e` | Sprout green, dark text on top |
| `--color-success-*` | `#2e7d32` on `#e8f5e9` | `#81c784` | Completed, answered |
| `--color-warning-*` | `#8a6100` on `#fff8e1` | `#ffd54f` | Pending |
| `--color-caution-*` | `#c2410c` on `#fff3e0` | `#ffb74d` | Canceled |
| `--color-danger-*` | `#c62828` on `#ffebee` | `#f48a82` | Closed, failed, destructive; fill `#d32f2f` |
| `--color-info-*` | `#1565c0` on `#e3f2fd` | `#64b5f6` | Paid, tickets, info alerts |
| `--color-tooltip` | `#272729` | `#eaf4f1` | Tooltip fill; text is the opposite end |
| `--color-chart-1…4` | emerald, deep teal, amber, blue | leaf, lime, amber, blue | Chart series (`--panel-primary/-secondary` = 1, 2) |

Rules: text on `--color-primary` is white. Emerald text on surfaces always uses `--color-primary-text`.
Status is never shown by colour alone: dots keep their tooltip, named statuses render as a labelled pill,
alerts keep their text. Every text pair meets 4.5:1 and every control edge 3:1 in both themes.

### Scales

| Scale | Steps |
| --- | --- |
| Spacing | `3xs` 2 · `2xs` 4 · `xs` 8 · `sm` 12 · `md` 16 · `lg` 20 · `xl` 24 · `2xl` 32 · `3xl` 48 px; 20px is the section rhythm |
| Radius | `sm` 4 (checkbox, tooltip) · `md` 8 (controls, buttons, menu items) · `lg` 12 (cards, tables, banners, menus, dialogs) · `2xl` 24 (login card) · `full` |
| Control height | `xs` 32 (icon buttons, pagination) · `sm` 40 (buttons) · `md` 48 (fields, search) · `lg` 56 (FAB, steps, drawer rows) |
| Type | Vazirmatn; body `sm` 14px; `xs` 12 for chips and errors; `md` 16 dialog titles; `lg` 18 card titles; `2xl` 20–24 section titles and list banners; `3xl` 24–36 big figures |
| Weight | 400 copy · 500 labels, buttons and table cells · 700 titles and figures |
| Shadow | none on surfaces; `--shadow-md` (0 4px 12px) on menus, toasts and the FAB; `--shadow-lg` on dialogs and the drawer |
| Motion | 120 / 200 / 300 ms, `cubic-bezier(0.4, 0, 0.2, 1)`; collapses under `prefers-reduced-motion` |
| Z-index | `sticky` 100 · `drawer` 900 · `dropdown` 1000 · `modal` 1200 · `toast` 1300 · `tooltip` 1400 |

Vazirmatn ships Persian-first vertical metrics (ascent 1.025em, descent 0.537em), which sit Latin capitals
0.11em above the centre of their line box and make every centred icon look low. LTR pages therefore use
`Vazirmatn UI` (`foundation/_fonts.scss`): the same files with `ascent-override: 112.25%` and
`descent-override: 43.95%`, which keep the line height and put the box centre on the cap-height centre, the way
Roboto-style UI fonts do. RTL pages keep plain Vazirmatn, whose metrics suit Persian.

Breakpoints match Bootstrap's grid (`sm` 576, `md` 768, `lg` 992, `xl` 1200, `2xl` 1400) because the views use it.

### Brand mark

`public/panel/images/avandora-mark.svg` is the three-leaf mark (a trimmed copy of `resources/images/avand-logo.svg`).
Styles reach it through `--brand-mark`: the top bar, the preloader and the list banner watermark.
The login page shows it as an image.
The default shop logo (`public/upload/images/logo.svg`) is a copy of the same mark, so a fresh install shows one logo
everywhere until the shop uploads its own. The image placeholder (`public/assets/upload/logo.svg`) is the mark on a
mint tile, with enough margin to survive `object-fit: cover` in cards.

### Brand assets

Small pieces built from the leaf mark, in `public/panel/images/brand/`. Their colours are fixed brand values with
soft opacity, so each one reads on light and dark surfaces alike.

| File | Token | Use |
| --- | --- | --- |
| `leaf-disc.svg` | `--brand-disc` | The mark in a tinted circle with an orbit and two seeds; stands in for every `0` of an error code |
| `empty.svg` | `--brand-empty` | A leaf sprouting from an empty list card; shown above "There is nothing to show!" in empty tables |
| `pattern.svg` | `--brand-pattern` | 120px tile of faint leaves for quiet backgrounds (error pages) |

### Error pages

`resources/views/errors/` holds `layout.blade.php` and one view per status (401, 402, 403, 404, 419, 429, 500, 503),
plus `4xx` and `5xx` for any other code. The layout carries its own inline styles and reads nothing from the
database, the session or the compiled CSS, so it still renders when those are the reason for the error. It shows the
shop's name and uploaded logo, follows the visitor's light or dark preference and the locale's direction, uses
Vazirmatn when the build is present, and links back to the dashboard for panel URLs or to the home page elsewhere.

### Icons

Views and controllers keep printing Remix classes (`ri-edit-2-line`…). The panel draws each class it uses with a
glyph from **Hugeicons Free** (stroke rounded, 1.5px, MIT): `tokens/_icons.scss` holds the glyphs (`$glyphs`) and
the class map (`$remix-map`), `foundation/_icons.scss` turns every mapped class into a `currentColor` mask.
Icons follow the text colour and size like a font glyph. The icon pickers (`#remix-icon-picker`) still show Remix,
because they choose storefront icons. Remove actions (`.delete-confirm .ri-close-line`) draw a bin.

To give a new Remix class a Hugeicons glyph, paste the glyph's SVG body from hugeicons.com into `$glyphs` and add
the class to `$remix-map`. In styles, `@include ds.icon('name')` draws a glyph on a pseudo-element.

## 3. Components

Existing Bootstrap classes are restyled in place, so markup keeps working and every page inherits the system.

| Markup | Look |
| --- | --- |
| `.btn-primary` | Emerald fill, white text, 40px, 8px corners |
| `.btn-secondary`, `.btn-outline-secondary/-light/-dark`, `.btn-dark` | Outlined: transparent with a hairline edge; tint and emerald text on hover |
| `.btn-light` | Neutral tonal |
| `.btn-outline-primary`, `.btn-info` | Emerald tonal |
| `.btn-success`, `.btn-outline-success`, `.btn-warning` | Status tonal with an edge in the status colour |
| `.btn-danger` | Destructive fill |
| `.btn-outline-danger` | Danger tonal |
| `.btn-link` | Ghost |
| `.circle-btn` | Round emerald button; `.action-btn` pins it as the page FAB beside the rail and, from `lg`, becomes a labelled pill |

- **Fields** (`.form-control`, `.form-select`, `select.form-control`): outlined, 48px, 8px corners, strong edge;
  focus = emerald edge plus a 3px tint ring; `.is-invalid` = danger edge and a 12px message with an alert icon;
  read-only = filled with a dashed edge. Labels sit above controls, 14px / 500.
- **Input groups**: addons share the field height and edge, filled; they turn emerald with the field's focus.
- **Checkbox / switch**: native input restyled; checked = emerald fill.
- **Cards** (`.card`, `.item-list`, `.general-form`): flat surface, 1px hairline, 12px corners. Titles are an
  icon box (40px tinted square, 12px corners) and an 18px bold title over a hairline.
- **Tables** (`.table-list`): surface head with muted labels; striped rows drawn as pills (12px ends, no cell
  borders); hover tint; checked rows tinted; the ID label is a pill chip that turns emerald when checked.
  Row actions are quiet 32px icon buttons coloured by meaning (emerald edit, red remove, green approve).
- **Status** (`.model-status.status-*`): numeric statuses (0/1) are an 8px dot with a halo; named statuses
  (`PENDING`, `PAID`, `COMPLETED`…) are a pill with a dot and the status text from `data-bs-title`.
- **Menus**: raised surface, 12px corners, 8px padding, 40px items with 8px corners and a tint on hover.
- **Dialogs**: 12px corners, 16px padding, 16px bold title; below `md` they rise from the bottom as a sheet.
- **Tooltips**: dark chip in the light theme, light chip in the dark theme, 4px corners, 12px text.
- **Tabs**: muted labels, emerald underline with a rounded top. **Pagination**: 32px squares, emerald active.
- **Alerts and badges**: tonal fills with an edge in the same colour; badges are pills.
- **Toasts**: raised snackbar with a 4px status edge.

## 4. Layout

The original structure is kept; each region was restyled, not replaced.

- **Top bar** — sticky, 60px, the surface colour with a hairline below. The leaf mark sits in its own cell above
  the rail column, then the shop name; the theme switch is a round tonal button, the account menu a pill.
- **Rail** — 80px (64px under `md`), sticky. Every item is a 68px tile with a 24px icon and a visible label
  (taken from the item's tooltip text). The shop-front link sits first, divided from the sections. The section
  whose drawer is open is tinted and carries the start-edge marker.
- **Drawer** — 290px overlay beside the rail, opened by a rail tile. A 60px title row, then 56px rows flush with
  the start edge and rounded on the end side; hover adds the tint and the marker.
- **Content** — up to 1600px wide, 20px padding, extra bottom space so the FAB never covers content.
- **Breadcrumb** — plain trail with chevrons (mirrored in RTL); the current page is bold with an emerald icon.
- **List page** — the header card opens with a tinted banner (start-edge bar, large emerald title, trash button,
  a faint leaf mark), then the *Total* and *From – To* chips and a filled search field; bulk actions follow in
  their own card; the table card fills the rest.
- **Form page** — tips and side widgets on the start column; the main `general-form` card with a title bar;
  its save row is a sticky bar pinned to the bottom of the viewport while the form scrolls.
- **Product steps** — circles on a 2px track; the active step is filled with a tint halo.
- **Settings** — section rows like the drawer's, the active one tinted with the marker.
- **Login** — a flat 360px card with 24px corners, the leaf mark and a 24px title over the particle background,
  which is shifted from red to the brand green.
- **FAB** — bottom start, beside the rail; labelled ("Add another one", "Show list", "Save all settings")
  from `lg`, icon-only below.

## 5. Writing styles

- Use tokens: `var(--color-*)`, `var(--spacing-*)`, `var(--radius-*)`, `var(--font-size-*)`,
  `var(--control-height-*)`, `var(--shadow-*)`. No raw hex outside `tokens/_palette.scss`, apart from the
  select chevron images, which cannot read `currentColor`.
- Use logical properties (`inline-size`, `margin-inline-start`, `inset-inline-end`) — the panel runs RTL and LTR.
- Every interactive element keeps a visible `:focus-visible` ring.
- Prefer restyling an existing class over adding markup; add markup only when a layout needs a wrapper.
- Give each block a short `/* Section */` comment so every part of a file is easy to find; no line-by-line
  narration and no commented-out code.

## 6. File map

```
resources/sass/app.scss                entry
resources/sass/panel/tokens/           palette, scales, breakpoints, mixins, icon glyphs (no CSS output)
resources/sass/panel/foundation/       fonts, root (theme tokens + Bootstrap bridge), base (elements), icons
resources/sass/panel/components/       button, field, card, table, overlays
resources/sass/panel/layout/           shell (top bar, rail, drawer, main), breadcrumb, page containers
resources/sass/panel/pages/            auth, dashboard, workflow (steps, settings, reports, SEO)
public/panel/images/avandora-mark.svg  brand mark
public/panel/images/brand/            leaf disc, empty state, pattern
resources/views/errors/                error pages
```
