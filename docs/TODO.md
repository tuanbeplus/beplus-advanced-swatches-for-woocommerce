# TODO

## Open correctness issues

- [ ] **Select type in block/shortcode:** `src/Swatches/Types/SelectSwatch.php` creates a visible select that has no JavaScript/native-select synchronization in non-single contexts. Make it usable before hiding the corresponding WooCommerce control.
- [ ] **Image filter input:** resolve the fallback image URL before applying `FILTER_SWATCH_IMAGE` in `src/Swatches/Types/ImageSwatch.php`.
- [ ] **Invalid color fallback:** use sanitized color or setting default in `SettingsRegistry::sanitize_settings()`; do not persist `null` for invalid hex input.

## Open quality work

- [ ] Add group/tooltip accessibility relationships.
- [ ] Decide whether to remove or use unused variation AJAX route and localized asset data.
- [ ] Reduce per-term lookups in `SwatchDataProvider` for large catalogs.
- [ ] Improve asset enqueue scoping without breaking shortcode/block pages.
- [ ] Install/run PHPCS in a reproducible local/CI environment.
- [ ] Add browser smoke tests for variation interaction.
- [ ] Migrate Sass from deprecated `@import` to `@use`.

## Completed recently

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
