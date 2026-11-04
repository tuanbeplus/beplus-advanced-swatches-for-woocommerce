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

**Consequence:** Every service must be registered in `Plugin::register_services()` before it is resolved. When adding a module, add both its `set()` definition and its entry in the module list. Use `beplus_advanced_swatches_for_woocommerce_container()->get()` only for registered classes.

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
