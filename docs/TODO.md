# TODO

## Open correctness issues

_None open from the audited set. New findings are added here as they are confirmed._

## Open quality work

- [ ] Add group/tooltip accessibility relationships.
- [ ] Decide whether to remove or use unused variation AJAX route and localized asset data.
- [ ] Reduce per-term lookups in `SwatchDataProvider` for large catalogs.
- [ ] Improve asset enqueue scoping without breaking shortcode/block pages.
- [ ] Install/run PHPCS in a reproducible local/CI environment.
- [ ] Add browser smoke tests for variation interaction.
- [ ] Migrate Sass from deprecated `@import` to `@use`.

## Completed recently

- [x] **2026-11-04 (Group 2):** The Product Swatches block and `[beplus_product_swatches]` shortcode are now a **display-only** preview (`.bpaswc-swatches--display-only` / `data-bpaswc-display-only="1"`): swatch items are non-interactive, the clear link is suppressed, and pointer/hover affordances are removed. See `DECISIONS.md` D-008.
- [x] **2026-11-04 (Group 2):** `loop_lazy_load` is now loop-scoped — `SwatchRenderer::render_group()` forces it off for single-product rendering. See `DECISIONS.md` D-009.
- [x] **2026-11-04 (Group 2):** Removed dead product-wide override handling (`resolve_type()`/`resolve_shape()` branches and the `override`/`type`/`shape`/`tooltip` keys written by `ProductEditor::persist_swatch_config()`).
- [x] **2026-11-04 (Group 2):** A theme's `swatch-item.php` override now keeps the per-attribute inline size custom properties (applied uniformly via `SwatchRenderer::apply_size_style()`, which also merges into an existing `style` attribute).
- [x] **2026-11-04 (Group 2):** L1 — `SingleProduct::hide_native_select()` no longer appends a duplicate `style` attribute.
- [x] **2026-11-04 (Group 2):** L2 — `beplus_advanced_swatches_for_woocommerce_get_template()` uses `extract( $args, EXTR_SKIP )`.
- [x] **2026-11-04 (Group 1):** Made the "Select" swatch type a real, syncable form control: it now renders WooCommerce's canonical `name="attribute_<slug>"` plus `selected`/`disabled` option state, and the front end mirrors it to/from the native `<select>` (change handler, disable mirroring, selection sync — including on `check_variations`/`woocommerce_update_variation_values`). `.bpaswc-select` is excluded from native-select lookups so it is never mistaken for WooCommerce's own control. *(Pure block contexts still have no variation form — the control then only emits `bpaswc:swatch_selected`.)*
- [x] **2026-11-04 (Group 1):** `FILTER_SWATCH_IMAGE` now receives the resolved image URL as its default in `ImageSwatch`, so third parties can modify the real value instead of starting from an empty string.
- [x] **2026-11-04 (Group 1):** `SettingsRegistry::sanitize_settings()` no longer persists `null` for a non-empty but malformed hex color; it falls back to the setting default (`tooltip_bg_color`, `tooltip_text_color`, `selected_border_color`, `selected_ring_color`).
- [x] **2026-11-02:** Fixed visual selection loss on multi-group auto-select by reconciling swatch state from native select values (`syncSelection()`), instead of clearing all selections on WooCommerce `reset_data`.
- [x] **2026-11-03:** Changed loop-swatch clicks from product-page navigation to an in-place selected state and matching variation-thumbnail swap. Keyboard activation is supported.
- [x] **2026-11-03:** Renamed the loop image-swap setting to "Swap Image on Click" and made it opt-in gate the click-triggered thumbnail swap (hover swap removed).
- [x] **2026-11-03:** Added a per-attribute "Display in the product loop" checkbox on the WooCommerce attribute add/edit screens (default: on). Loop rendering now skips attributes opted out; single-product rendering is unchanged.
- [x] **2026-11-03:** Added the same "Display in the product loop" checkbox per attribute in the product edit → Swatches tab (per-product override; defaults to the attribute-level setting, else visible).
- [x] **2026-11-04:** Added AJAX save ("Save Swatches") to the product edit → Swatches tab. A new `REST\ProductSwatchController` reuses `ProductEditor::persist_swatch_config()`; the admin script serializes the panel fields and posts them, so swatch data syncs without clicking Update.
- [x] **2026-11-04:** Synced the Swatches tab with the Attributes tab. `ProductEditor::get_panel_html()` is shared by the page render and a REST GET; the admin script listens for WooCommerce's `woocommerce_attributes_saved` event and re-renders the panel, so attribute value changes appear in the swatch option list without a page reload.

## Tracking rules

- Move an item to **Completed recently** only after verification is recorded in root `AGENTS.md`.
- If an item is intentionally declined, leave a short rationale in `DECISIONS.md` rather than deleting the history.
