# Decisions

This document records implementation decisions that future maintainers should preserve or intentionally supersede.

## D-001 — Native WooCommerce selects remain authoritative

**Status:** Active  
**Decision:** Swatches are a visual interaction layer over WooCommerce variation `<select>` controls.

**Why:** WooCommerce already owns variation matching, stock state, prices, images, reset behaviour, and add-to-cart validation. Mirroring clicks into the native select maintains compatibility with WooCommerce and themes/extensions that observe its events.

**Consequence:** Swatch state must be reconciled from native select values. Do not maintain an independent selected-value state.

## D-002 — Reconcile selection on WooCommerce variation events

**Status:** Active  
**Decision:** `reset_data` must synchronize visible state from select values rather than clear every selected class.

**Why:** WooCommerce emits `reset_data` while resolving partial selections, not only after an explicit full reset. Clearing every swatch incorrectly removes prior group selections on multi-attribute products.

**Consequence:** Preserve and use `syncSelection()` in `assets/js/src/swatches.js` when modifying event handling.

## D-003 — Swatch type rendering is extensible through a registry

**Status:** Active  
**Decision:** Type renderers implement `SwatchTypeInterface` and are registered by `SwatchTypeRegistry`.

**Why:** Custom types can be added without changing every rendering call site.

**Consequence:** New types need a stable slug, renderer, settings/admin compatibility where applicable, styles, and front-end interaction support.

## D-004 — Templates are theme-overridable

**Status:** Active  
**Decision:** PHP presentation templates are resolved from the theme override directory before the plugin template directory.

**Why:** Merchants need markup customization without editing plugin files.

**Consequence:** Treat template variables and filenames as compatibility surface. Make additions backward-compatible and escape all output.

## D-005 — Compiled assets ship with the plugin

**Status:** Active  
**Decision:** Compiled JS/CSS and WordPress asset manifests are committed and included in releases; authoring source also remains in the repository.

**Why:** Installations should not require Node tooling.

**Consequence:** Do not hand-edit output. Run production build before a release or any commit intended to update generated assets.

## D-006 — Product-loop swatches select a card preview in place

**Status:** Active  
**Decision:** Clicking an enabled swatch in a product card selects it visually and swaps its matching variation thumbnail in place; it does not redirect to the single-product page.

**Why:** Catalog swatches are expected to preview a chosen variation without interrupting browsing. The normal product-card link remains available for opening the product.

**Consequence:** The available per-option variation image is used as the preview. On a product with multiple attribute groups, this is an option-level preview—not a complete variation-resolution engine. The thumbnail swap is gated by the **Swap Image on Click** setting (`loop_image_swap`); when it is off, clicks still select the swatch but do not change the image. Hover-based image swapping was removed.

## D-007 — The "Select" swatch type mirrors WooCommerce's native control

**Status:** Active  
**Decision:** The `select` swatch type renders a real form control using WooCommerce's canonical field name (`attribute_<sanitize_title(attribute)>`) with `selected`/`disabled` option state, and the front end two-way syncs it with the native `<select>` (change handler plus disabled mirroring). The plugin's own `.bpaswc-select` is always excluded from native-select lookups.

**Why:** Before this, the enhanced dropdown had no `name` and no JS, while `hideNativeElements()` hid the real WooCommerce `<select>` for every group — leaving the control dead in shortcode/block contexts.

**Consequence:** Any code that resolves the native select (e.g. `findNativeSelect`, `updateResetVisibility`) must keep excluding `.bpaswc-select`, since it now shares the `attribute_*` name prefix and would otherwise be matched as WooCommerce's own control. In a pure block context there is no `.variations_form`, so the control only emits `bpaswc:swatch_selected` and does not resolve a variation.

## D-008 — Block and shortcode embeds are display-only

**Status:** Active  
**Decision:** The "Product Swatches" block and the `[beplus_product_swatches]` shortcode render a static, display-only preview of swatches. They carry `data-bpaswc-display-only="1"` / `.bpaswc-swatches--display-only`, and their swatch items are non-interactive (no selection, no clear link, no pointer events).

**Why:** An arbitrary post or block template has no WooCommerce variations form, so those swatches can never resolve a variation. Implying otherwise (clickable swatches that change nothing) misleads shoppers.

**Consequence:** `SwatchRenderer::render_swatches()` accepts a `display_only` override; the front end (`isDisplayOnly()`) and CSS enforce the inert behaviour. Do not add variation-selection logic to the block/shortcode without also providing a real variations form. Variation selection belongs on the product page.

## D-009 — `loop_lazy_load` is loop-scoped

**Status:** Active  
**Decision:** The "lazy load" setting only applies to product-loop imagery. `SwatchRenderer::render_group()` forces `loop_lazy_load` off for any non-loop context.

**Why:** The label promises loop-only behaviour, and lazy-loading the main single-product swatch image delays the primary view.

**Consequence:** `ImageSwatch` may keep reading `$settings['loop_lazy_load']`, but callers must not enable it for single-product rendering.

## D-010 — The service container only resolves explicitly registered services

**Status:** Active  
**Decision:** `Container::has()` reports a service only when it is explicitly registered (via `set()`) or already resolved; `Container::get()` throws `InvalidArgumentException` for an unregistered id. The container does not auto-instantiate arbitrary existing class names.

**Why:** The previous `class_exists()` fallback made `has()`/`get()` silently construct any loadable class, which hid registration mistakes and coupled the container to the global autoloader instead of the declared service graph.

**Consequence:** Every core service must be registered in `Plugin::register_core_services()` before it is resolved (filter-added services go through `register_services_from_filter()`). When adding a module, add both its `set()` definition and its entry in the boot list. Use `beplus_advanced_swatches_for_woocommerce_container()->get()` only for registered classes.

## D-011 — No `index.php` silence stubs in code directories

**Status:** Active (declined)  
**Decision:** The plugin does **not** ship `index.php` "Silence is golden." stubs in its code directories.

**Why:** The team's other plugins published on WordPress.org do not ship them either, so it is not a house convention. The stubs only prevent directory listing on a misconfigured server (`Options +Indexes` / `autoindex on`) and do nothing against direct file access; modern hosts already disable directory listing. Every plugin PHP file already exits on `if ( ! defined( 'ABSPATH' ) )`, which is the protection that actually matters.

**Consequence:** A directory-listing warning from a security scanner or plugin-review tool should be accepted as noise, not "fixed" by re-adding stubs.

## D-012 — Front-end assets load only where swatches can render

**Status:** Active  
**Decision:** `AssetLoader::enqueue_frontend()` enqueues the compiled front-end CSS/JS only when the request is a WooCommerce product/shop view (`is_wc_context()`), or when the queried post content (`content_embeds_swatches()`) or the active block-theme template (`block_template_embeds_swatches()`) embeds the `[beplus_product_swatches]` shortcode, the plugin's `beplus-advanced-swatches/product-swatches` block, or any `woocommerce/*` block. Any `woocommerce/*` block counts because the plugin's loop and single-product hooks fire inside WooCommerce-rendered product markup.

**Why:** Loading the CSS/JS on every front-end request (the previous behaviour) penalised sites that never render swatches. Detecting the embed lets us scope the payload without silently breaking pages that do use it.

**Consequence:** The detection is deliberately conservative. Sites that render swatches through a path it cannot see (page builders, custom PHP templates, widgets, a template part included outside the queried content) must opt back in with the `beplus_advanced_swatches_for_woocommerce_load_frontend_assets` filter. When adding a new launch point for swatches, extend one of the `*_embeds_swatches()` helpers (or document the filter requirement) rather than reverting to an unconditional load.

## D-013 — Swatch accessibility semantics

**Status:** Active  
**Decision:** A swatch group is a `role="group"` labelled by its rendered attribute label (`aria-labelledby` → the label's `id`) or, when no label is rendered, by the plain label text (`aria-label`). Each swatch control's `aria-label` is the **term name** (falling back to the slug) — never the tooltip text. A tooltip whose text adds information beyond the accessible name is referenced via `aria-describedby` and exposed to assistive tech (`id` + `role="tooltip"`); a tooltip whose text merely repeats the name is decorative and stays `aria-hidden="true"`.

**Why:** The previous markup used the tooltip text as the `aria-label`, exposed decorative tooltips, and left groups unnamed, so screen-reader users heard duplicated or misleading labels and could not tell a group's purpose.

**Consequence:** `AbstractSwatchType::tooltip_link()` decides whether a tooltip is informative (returns an id) or decorative (returns `''`); `Tooltip::render()` must keep honouring that distinction. When changing tooltip text logic, keep the "informative vs. decorative" test in the one place (`tooltip_link()`), and keep `aria-label` tied to the term name so custom and taxonomy terms both announce correctly. The theme `templates/swatch-item.php` override must mirror the same `aria-label` rule.

## D-014 — The block Product Gallery keeps every product image visible

**Status:** Active  
**Decision:** `Frontend\SingleProduct::preserve_gallery_images()` runs on `render_block` for `woocommerce/product-gallery` and, through `wp_interactivity_config( 'woocommerce' )`, merges the product-level `image_ids` into each variation's `image_ids` using the **product gallery's own order first** and appending only variation images the gallery does not already contain (de-duplicated). The variation's own `image_id` is never changed, so the large image still swaps to the variation image.

**Why:** WooCommerce's block gallery replaces the visible image list with the selected variation's `image_ids`, which are built as "variation featured image + parent gallery" (`ProductGalleryUtils::build_variation_gallery_entry()`). The parent *featured* image is deliberately filtered out of that set, so choosing any variation other than the default one hides the product's first image from both the large image strip and the thumbnails until the default variation is selected again. Classic (FlexSlider) galleries only swap the main image, so they do not have this problem.

**Consequence:** WooCommerce exposes no filter for this data, so the fix edits the Interactivity API config after the block renders but before the footer data is printed. Do not remove the `function_exists( 'wp_interactivity_config' )` guard. If WooCommerce later adds a filter (or changes the `image_ids` shape), replace this workaround with the filter; keep the behaviour "all product images stay in the gallery, in the product's original order, and the selected image still lands on the variation image". Only the block gallery is affected — classic galleries and non-WooCommerce pages are untouched.

## D-015 — Server-rendered swatch availability is authoritative

**Status:** Active  
**Decision:** `SwatchDataProvider` decides per-option availability on the server: an option is marked `disabled` (and rendered with `bpaswc-swatch-item--disabled` / `bpaswc-swatch-item--out-of-stock`) when none of its variations is both in stock and purchasable. The front end (`syncAvailability()` in `assets/js/src/swatches.js`) only **adds** disabled state from WooCommerce's dropdown (`<option disabled>`); it can never clear the server-rendered state. The initial server state is snapshotted once per swatch into `data-bpaswc-static-disabled` / `data-bpaswc-static-oos`.

**Why:** WooCommerce's variation script does **not** disable an `<option>` for a variation that is out of stock — it leaves it selectable. Mirroring the dropdown state alone therefore removed the server-rendered classes on page load, so out-of-stock swatches looked identical to purchasable ones (and `autoSelectFirst()` happily preselected the out-of-stock option, landing the page on "Out of stock"). The dropdown's `disabled` flags only describe combination-level unavailability, which is a different (dynamic) thing.

**Consequence:** Do not "reset" classes from the native select without consulting the snapshot. If a future feature needs to re-enable a swatch after an AJAX stock change, update the snapshot at the same time (and add an explicit refresh path). This is only half of the availability model: cross-attribute (combination) availability is resolved on the client — see **D-016**. The four "Out of stock" styles (`cross`, `blur`, `hide`, `none`) are all driven by the same class: the stylesheet draws the default cross line, and `StylingModule::get_css()` suppresses it for `blur` / `none` (dim-only / normal appearance) and hides the swatch for `hide`. The `blur` key is a legacy name: the blur filter was removed on purpose (D-015) and the style is now dim-only, so do not reintroduce `filter: blur()`.

> **Superseded in part by D-024:** the snapshot is now stock-only
> (`data-bpaswc-static-oos`). `--disabled` is derived from the native dropdown on
> every pass; `data-bpaswc-static-disabled` no longer exists. D-015's "server decides
> out-of-stock" rule stands.

## D-016 — Cross-attribute availability is resolved on the client from the variation payload

**Status:** Active  
**Decision:** `syncAvailability()` in `assets/js/src/swatches.js` resolves each option against **both** sources: the native `<select>` WooCommerce keeps in sync (it *removes* options that cannot combine with the current selection) and the form's `data-product_variations` JSON (`resolveOptionAvailability()`), matching the same rules WooCommerce uses (other attributes constrain, unselected attribute is ignored, empty variation value = "any") while also requiring `is_in_stock`, `is_purchasable` and `variation_is_active`. An option with no matching buyable variation gets `bpaswc-swatch-item--disabled` (dim only); only server-marked out-of-stock options keep `--out-of-stock`.

**Why:** WooCommerce only disables options that have no variation at all for the current combination, and it leaves options enabled when the variation merely has no stock. Mirroring the dropdown alone therefore left two cases visibly wrong: (a) material `Leather` had no `42`/`43` variations and WooCommerce *removed* those `<option>` nodes, and the swatch sync skipped missing options entirely; (b) material `Canvas` did have `42`/`43` but they were out of stock, and WooCommerce kept those options enabled. In both cases the size swatches stayed fully clickable while no purchasable combination existed.

**Consequence:** The payload is read once per form (`$form.data( 'product_variations' )`, falling back to parsing `data-product_variations`). If variations are replaced dynamically without a page reload, the cached payload must be refreshed (or the fallback re-run) or the dimming will be stale. `--out-of-stock` must stay tied to the server snapshot so the "Out of stock" style does not apply to merely-unavailable combinations; do not move it back onto the `!available` condition.

## D-017 — The Swatch Overview is a read-only discovery screen

**Status:** Active  
**Decision:** `Admin\SwatchOverview` adds a **WooCommerce → Swatch Overview** page that lists every configured swatch and links to the screen that edits it. It is strictly read-only: no form, no inputs, no POST/REST write path, no capability beyond `manage_woocommerce`. Global attribute terms and product-specific swatches are shown as **two separate tables**, because they have different sources and different edit destinations (`get_edit_term_link()` vs. the product → Swatches panel). Product-specific rows are one per **configured** product × attribute — not one per term and not one per attribute bucket — so a product with many terms stays readable and setups with zero swatch data are omitted.

**Why:** Finding "every swatch and where it lives" previously required walking WooCommerce → Attributes → each attribute → each term, and product-level (custom attribute) swatches were invisible outside the product editor. A single overview makes configuration gaps obvious — e.g. a type set to Image with 0 configured terms, or term keys that no longer exist in the taxonomy.

**Consequence:** The overview must never grow a save path; if inline editing is ever wanted, add it as a deliberate new decision with a single shared persistence function, not by duplicating `TermMeta::save_term_meta()`. The two-table split is intentional — do not merge them into one list. Warning badges (`stale`, `missing terms`) are diagnostics of site data, not plugin errors. Only configured product setups are listed, so an empty bucket never adds noise. Every Edit link opens in a new tab so the overview is not lost. The screen **reuses the settings design system** (`bpaswc-settings__header` banner + `bpaswc-settings__card`) — do not build a bespoke layout for it. The product edit links depend on `openDeepLinkedProductTab()` (hash → click on `ul.wc-tabs`); removing it silently breaks the "Edit" destination.

## D-018 — Multi-color swatches store a color list and build the pattern in PHP

**Status:** Active  
**Decision:** `multicolor` is a **separate swatch type** (not an extension of `color`). A term stores only an ordered list of 2–5 hex colors (`bpaswc_colors`); the layout is **not** stored per term. The pattern (CSS gradient) is generated in PHP by `Swatches\ColorPattern::build()` and emitted as an inline `background-image` on the existing `.bpaswc-swatch-item__color` chip. Layout resolution is: per-attribute option `bpaswc_attr_layout_<id>` → global `multicolor_layout` setting → `vertical`. Custom (non-taxonomy) product attributes use the global setting only. The layouts are `vertical`, `horizontal`, `diagonal` (hard-stop `linear-gradient`), `quad` (four-slice `conic-gradient`), and `dots` (radial layers over a solid base); a single color degrades to a solid fill.

**Why:** CSS cannot count how many colors a swatch contains, so the gradient must be composed in PHP. Keeping the layout on the attribute (not the term) means restyling an attribute does not require re-saving every term, and one shared `ColorPattern` keeps the front end, admin previews, overview, and product editor from drifting. The markup stays identical to a color swatch, so selection sync, availability, out-of-stock styling, loops, and display-only previews continue to work with **no front-end JavaScript changes**.

**Consequence:** Never store a layout in term meta — it belongs to the attribute. Cap input at 2–5 colors (`ColorPattern::MIN_COLORS` / `MAX_COLORS`) and always sanitise through `ColorPattern::normalize_colors()` (hex validation, dedupe, cap). `uninstall.php` must remove `bpaswc_colors` and the `bpaswc_attr_layout_*` options. The product editor stores `_bpaswc_swatch_config → attributes.<attr>.terms.<slug>.colors` as an **array** after sanitisation; custom attributes have no global UI, so that array is their only color source. Do not duplicate gradient math anywhere — call `ColorPattern`.

## D-019 — Unavailable swatches stay inspectable and mirror WooCommerce's select

**Status:** Active  
**Decision:** A swatch that is unavailable is **not** interaction-dead. It keeps `pointer-events: auto`, shows its tooltip on hover/focus, and is keyboard-focusable on the single-product form. Three behaviours apply:

1. **Tooltip** — the tooltip text gains an `– Out of stock` suffix when the server snapshot marked the option unavailable, so hovering answers "what is this and why can't I buy it". Because the text now differs from the accessible name, the tooltip is exposed via `aria-describedby`.
2. **Click / keyboard** — on the single-product form, if WooCommerce's native `<select>` still offers the value (WooCommerce keeps out-of-stock options enabled), the click selects it. The plugin only drives the native select; WooCommerce then reports "Out of stock" and marks the add-to-cart button unavailable. Options WooCommerce has removed (combinations that do not exist) are **not** selectable: they keep `aria-disabled="true"` and the cursor is `help`, and the click briefly reveals the tooltip instead of doing nothing — a press that looks broken is worse than an explanation.
3. **Loop cards** — no form state exists, so disabled loop swatches never select anything and keep `aria-disabled="true"`, but they are still focusable (`tabindex="0"`) and hoverable so keyboard and touch shoppers can read the tooltip.
4. **Reason** — an option dimmed because of the current combination is resolved in the browser (D-016), so the client appends `– Unavailable with this selection` to its tooltip and references it with `aria-describedby`. Server-rendered out-of-stock tooltips are left untouched so their suffix is not duplicated. When the tooltip setting is off, the server still renders the tooltip as `bpaswc-tooltip--sr` (visually hidden) and the client falls back to the `aria-label`, so the reason never disappears from assistive tech.

`autoSelectFirst()` skips both `--disabled` and `--out-of-stock` — auto-selecting an out-of-stock variation is meaningless, while a manual click still selects it (D-019). `syncSelection()` mirrors whatever value the native select holds, including an explicitly chosen out-of-stock option.

**Why:** Shoppers are curious about a dimmed swatch; a completely inert control hides its name and the reason it cannot be bought. WooCommerce's own dropdown allows selecting out-of-stock options, so blocking them in the swatch layer was stricter than the platform and inconsistent with the hidden native control. Delegating the selection keeps D-015 (server availability is authoritative) and D-016 (combination availability) intact — this only changes *interaction*, not availability.

**Consequence:** Do **not** reintroduce `pointer-events: none` or `display: none` on `.bpaswc-swatch-item--disabled` / `--out-of-stock`, and do not hide their tooltip. `aria-disabled` is server-rendered for unavailable options and cleared by `syncAvailability()` only for values the native select still offers; keep that distinction when touching availability code. The strike-through is now a `linear-gradient` on `::before` (clipped by the item's own `border-radius`) instead of a rotated line, because the item must keep `overflow: visible` for the tooltip. Do not restore `overflow: hidden`. The cross-out line belongs to `--out-of-stock` **only** — a combination-unavailable option carries `--disabled` alone and must stay dim-only, matching D-016; adding the cross to `--disabled` would claim a stock problem that does not exist. Loop swatches must not become selectable (they have no form), only focusable.

## D-020 — Settings export/import covers the global option only

**Status:** Active  
**Decision:** The settings screen has a **Tools** tab that exports and imports
`beplus_advanced_swatches_for_woocommerce_settings` as JSON. Nothing else is
included: attribute-level options (`bpaswc_attr_*`), term meta
(`bpaswc_color`, `bpaswc_image`, `bpaswc_tooltip`, `bpaswc_colors`) and
per-product config (`_bpaswc_swatch_config`) are **not** exported and are never
overwritten by an import.

Export is rendered server-side into a read-only textarea (copy / download happen
in the browser — no request). Import posts to
`POST /beplus-advanced-swatches-for-woocommerce/v1/settings/import`, which is a
separate route from the partial-update route because an import must **replace**
the option: `SettingsRegistry::sanitize_settings()` rebuilds every known key and
falls back to its default for keys the file omits, while unknown keys are
dropped and reported back in `ignored`. The route requires `manage_woocommerce`
and a valid `X-WP-Nonce`.

Every control in the Tools panel is a `type="button"` or has **no `name`**, since
the panel lives inside the `options.php` form; the global Save button is hidden
while the tab is active.

**Why:** Moving a configuration between staging and production (or keeping a
backup before a redesign) previously meant re-entering every field. Global
settings are a single option with a canonical sanitizer, so they can be moved
safely; term/product data are per-entity rows whose IDs do not exist on another
site, so importing them would silently attach swatches to the wrong data.

**Consequence:** Do not extend the file format with term or product data — that
needs its own decision and an explicit ID-mapping strategy. Keep import going
through `sanitize_settings()`; never write the posted array to the option
directly. Do not reuse the partial-update route for import: merging would keep
stale fields the file intentionally omits. `hide` as an out-of-stock style hides
the swatch entirely, which is a deliberate trade-off (see D-019).


## D-021 — Documentation tab is a read-only PHP class outside the settings form

**Context:** A "Documentation" tab was added to the plugin settings page
(WooCommerce → Swatches Settings) to provide inline user and developer docs
without requiring internet access.

**Decision:**
- All content lives in `src/Settings/DocumentsTab::render()` as static PHP/HTML —
  no Markdown parser, no external fetch, no database reads.
- The tab panel is rendered **outside** the `<form action="options.php">` element
  so there are no accidental form fields that could corrupt the settings option.
- The Save Changes button is hidden via JS (`noSaveTabs` array in `initDocsTab`)
  whenever the Documents tab is active, matching the same pattern used by the
  Tools tab.
- A two-level TOC (L1 = sections, L2 = accordion items) is rendered server-side
  and activated client-side by two independent `IntersectionObserver` instances.
  Clicking an L2 link opens its accordion then scrolls to it (220 ms delay to
  let the slide animation complete).
- YouTube video embeds use `youtube-nocookie.com` and are activated by replacing
  the empty string `''` in each `self::youtube( '', '...' )` call with the real
  11-character video ID; until then a styled placeholder is shown.
- Tables that contain long hook/filter names are wrapped in
  `.bpaswc-docs__table-wrap` (horizontally scrollable); the accordion wrapper
  does **not** carry `overflow:hidden` to avoid clipping those wrappers.

**Consequence:** To update or extend documentation, edit `DocumentsTab.php`
only — never hand-edit compiled assets. Adding a new accordion item requires a
matching entry in the `children[]` array of `sections()` to appear in the TOC.

## D-022 — Button / Select option text can be relabelled (product override → term default)

**Context:** Button / Label and Select Dropdown render the attribute option name
(`40`, `White`, …). Stores often want different visible text (`M`, `Bản giới hạn`)
without renaming the taxonomy term — renaming changes the term slug, and
WooCommerce matches variations against `attribute_pa_*` slugs.

**Decision:**
- **Two levels, product wins:**
  1. Per-product override — `_bpaswc_swatch_config → attributes.<attr>.terms.<slug>.label`
     (edited in product data → Swatches; `sanitize_text_field`; empty = fall through).
  2. Term default — `bpaswc_label` term meta, edited on the attribute term screen for
     `button` / `select` attributes (global attributes only; custom attributes have no
     taxonomy screen and use the product override alone).
  3. Otherwise the term/option name.
- **Button / Label** renders the effective label as the item text **and** the accessible
  name (WCAG 2.5.3 label-in-name). `AbstractSwatchType::accessible_name()` only honours
  `label` for the `button` type — color / image / multi-color keep the term name.
- **Select Dropdown** rewrites the native `<option>` text via
  `woocommerce_variation_option_name` (`SingleProduct::filter_variation_option_name`).
  WooCommerce passes the `WP_Term` for taxonomy attributes and **NULL** for custom ones
  (the option text arrives in `$name`) — handle both. Skipped when `$product` is not a
  variable product (e.g. the cart-item filter reuses the same name). `SelectSwatch`
  applies the same label to its own markup (block/shortcode, and the loop, which renders
  select attributes as buttons).
- Option **slugs/values are never touched**, so variation matching, the native
  `<select>` values and availability logic stay intact.
- `SwatchOverview::count_configured_terms()` counts a label as configured data, and
  `uninstall.php` deletes `bpaswc_label`.

**Consequence:** Visible text can change without touching term names. A label saved
while another type was active is kept in the DOM/meta while its column is hidden, so
switching back never loses it.

## D-023 — "Override swatch settings" exists only for global attributes

**Context:** Global (taxonomy) attributes are configured site-wide: type / shape /
layout / loop on **Products → Attributes**, and color / image / colors / label /
tooltip on the **term screens**. A product needs an explicit opt-in before its own
panel replaces that site-wide setup. A **custom product attribute** is stored on the
product itself (`_product_attributes`) — it has no taxonomy, no term meta and no
site-wide screen, so the product panel is its only editor.

**Decision:**
- The checkbox **Override swatch settings for this attribute** is rendered only for
  taxonomy attributes (`$attr_obj->is_taxonomy() === true`). Until it is ticked, the
  card body (controls + per-option table) stays collapsed.
- Custom attributes render a hidden `override_terms=1`, get the
  `bpaswc-override-on` class server-side, and are always open.
- **The flag is functional, not cosmetic:** `SwatchDataProvider::get_attribute_config()`
  returns an attribute's saved config **only** when the flag is on, and every reader
  (`resolve_type()`, `resolve_shape()`, `resolve_size()`, `is_loop_visible()`,
  `find_term_overrides()` → per-option image/color/colors/label) goes through it. An
  unchecked (or flag-less, for a global attribute) config is therefore ignored on the
  front end and on the block/shortcode — the taxonomy type, term data and global
  defaults win — while the saved values stay in the meta untouched.
- The flag is persisted on **Save Swatches** (or a product Update) like every other
  field; unchecking in the browser alone changes nothing until saved.
- **Legacy configs (no `override_terms` key)** — saved before the toggle existed: a
  *custom* attribute keeps working (its card is always open, and the product panel is
  its only editor); a *global* attribute behaves as unchecked, because the panel
  renders it that way and the UI must not disagree with the front end.
- `data-bpaswc-inherited` carries the taxonomy/global type so choosing **Inherit
  Default** after a manual override restores it (the JS previously kept the last
  selection).

**Consequence:** Do not add the toggle to custom attributes, and do not gate their
per-product data on it — asking a custom attribute to "override" itself is meaningless.
Unchecking must never delete data: the meta keeps the values so re-checking restores
them. Any new per-attribute setting must be read through `get_attribute_config()` so it
is disabled consistently.

## D-024 — Swatch state has one source per axis; the server snapshot covers stock only

**Status:** Active  
**Decision:** `--disabled` and `--out-of-stock` are driven by **different**
signals, and neither is snapshotted as a boolean pair:

- `--disabled` + `aria-disabled` come from the native `<select>` alone. An option
  the dropdown still offers is selectable; an option WooCommerce pruned is not.
  `syncAvailability()` recomputes this on every pass, so the dim state, the
  `cursor` and the announced state can never disagree.
- `--out-of-stock` + the strike-through come from the server snapshot
  (`data-bpaswc-static-oos`, captured once by `captureAvailabilitySnapshot()`),
  plus a client-side addition when `resolveOptionAvailability()` finds no buyable
  variation for a combination.
- The old `data-bpaswc-static-disabled` attribute is **removed**. It duplicated the
  dropdown signal and could drift from it (product 1419's ghost `pa_material`
  option looked clickable but announced disabled).

**Why:** Deriving disabled state from a snapshot meant two writers for one class.
Deriving it from the dropdown means the visible affordance and `aria-disabled` are
always produced from the same read, which is what D-019 asks for.

**Consequence:** Do not reintroduce a disabled snapshot, and do not derive
`--out-of-stock` from the dropdown (WooCommerce leaves out-of-stock options
enabled). Stock stays a server/`variation data` decision; selectability stays a
dropdown decision. Out-of-stock styling is still governed by D-015/D-019.

## D-025 — Theme `swatch-item.php` overrides reuse the type renderer's helpers

**Status:** Active  
**Decision:** `AbstractSwatchType::build_classes()`, `build_attributes()`,
`accessible_name()`, `tooltip_text()`, `tooltip_link()`, `render_state_layer()` and
`render_tooltip()` are **public**, and `SwatchRenderer::render_item()` passes its
resolved `$renderer` into a theme's `swatch-item.php` override. The shipped template
calls those helpers instead of re-deriving markup.

**Why:** The template had drifted twice: it was missing the loop image-swap payload
(`data-image`, `data-image-srcset`, `data-image-large`, `data-image-width/height`)
added in the 2026-12-01 fix, and it never emitted `aria-describedby` for an
informative tooltip. A theme override therefore silently broke click-to-swap and
screen-reader tooltips. `apply_size_style()` exists for the same reason (a third
drift, fixed earlier).

**Consequence:** New item markup belongs in the type renderer. A theme override may
restyle or restructure freely but must keep using `build_attributes()` (and the other
helpers) so the payload, ARIA state and availability classes cannot diverge. Do not
demote the helpers to `protected` again without giving the template an equivalent
entry point.

## D-026 — Group layout is a per-attribute choice; grid changes the arrangement, never the tile size

**Status:** Active  
**Decision:** One attribute's swatches are arranged either `inline` (the
historical flex-wrap row) or `grid` (aligned columns). The choice resolves
**attribute option → global `group_layout` setting → `inline`** and applies to the
product page *and* the product loop. Grid **only decides the arrangement**: the
tile size keeps coming from the usual size settings (per product → per attribute →
global, and the loop size inside cards), exactly as in the inline row. The column
count resolves `bpaswc_attr_grid_columns_<id>` → global `grid_columns` → 4,
clamped 2–10, and is emitted per group as inline `--bpaswc-grid-cols` /
`--bpaswc-grid-cols-mobile` (narrow screens cap at 3 columns) rather than being
computed in a media query. Grid tiles get `max-width: 100%` so a tile wider than
its column cannot overlap the neighbouring one.

**Why:** The items container was a single flex-wrap row with no way to line
options up in columns, which is the layout catalogue-style product pages need
(e.g. a "desktop color options" grid). Reusing the existing *Multi-Color Layout*
key was not an option: that setting describes the pattern painted on a single chip,
and overloading it would make one select control mean two different things.

**Revised after the first rollout:** the initial implementation also forced
`width:100%; height:auto; aspect-ratio:1/1` on grid tiles so the column count
decided the tile size. That silently disabled every width/height setting in grid
mode, and the derived height collapsed or exploded in theme/builder contexts
(report: loop swatches disappearing, product-level sizes ignored). Size now always
wins; to reproduce the big-tile catalogue look, raise the size setting.

**Consequence:**
- Grid is opt-in per attribute; `inline` stays the default, so no existing page
  changes appearance until an admin asks for it.
- Width/height settings keep their meaning in both layouts — there is no separate
  "grid tile size".
- A `select` group on the product page renders one dropdown control, so
  `build_group()` forces `group_layout = inline` for it in the `single` context.
  In the loop the same group renders as button swatches and honours the grid.
- The loop `+N more` badge is a grid child and spans the whole row
  (`grid-column: 1 / -1`).
- Do not add a "columns per breakpoint" setting until a real site asks for it:
  the mobile cap is computed in PHP (`min(columns, 3)`) and emitted as a second
  custom property, so it costs no runtime CSS work.
- `AttributeConfig::resolve_attribute_id()` memoises the
  `wc_attribute_taxonomy_id_by_name()` lookup: the two new getters run once per
  group per product, i.e. once per card on a shop page.

