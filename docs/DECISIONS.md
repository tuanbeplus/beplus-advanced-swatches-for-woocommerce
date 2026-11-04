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
