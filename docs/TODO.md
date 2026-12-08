# TODO

## Open correctness issues

_None open from the audited set. New findings are added here only after they are
reproduced (DB / HTML / DOM), not from reading the code alone._

## Open quality work

- [ ] Install/run PHPCS in a reproducible local/CI environment (`vendor/` is absent,
      so WordPress Coding Standards never run today).
- [ ] Add automated coverage: PHPUnit for `SwatchDataProvider` and a Playwright/CDP
      smoke test for a variable product (select → price/image/stock, reset,
      auto-select, cross-attribute dimming). Manual verification recipe:
      `bpaswc-verify` skill.

## Known site-data issues (NOT plugin bugs)

Do not try to "fix" these in the plugin — they are broken test data in the local site.

- **Product 1419** (`red-everyday-wide-leg-jeans`): its `pa_material` variations still
  reference the removed terms `blue` / `dark-red` / `yellow`. WooCommerce renders an
  empty material dropdown and no variation can resolve, so the page is expected to be
  unusable. The taxonomy now contains Leather / Suede / Canvas (term ids 172–174).
  Re-save the product's variations against the current terms to repair it; do not
  treat the empty dropdown as a swatch regression.
- Product **1450** (`men-knitted-polo-sweater`) had a corrupt `_bpaswc_swatch_config`
  (all attributes collapsed under a bogus `terms` key) caused by the pre-2026-11-04
  admin serialiser bug. The fix is in place; the product just needs to be configured
  and saved again.

## Completed recently

Order is **newest first**. Items from the same audit pass (e.g. "Group 4") stay
together even when their dates interleave with unrelated fixes, so the four review
groups remain readable as a set.

### 2026-11-06

- [x] **Settings export/import (Tools tab).** The settings screen has a new **Tools**
      tab: export the global option as JSON (copy or download, rendered server-side) and
      import it back via `POST /settings/import`. Import replaces the option through
      `sanitize_settings()`, so omitted keys fall back to defaults and unknown keys are
      reported as ignored. Only global settings are included — attribute options, term
      meta and `_bpaswc_swatch_config` are untouched. See `DECISIONS.md` D-020.
- [x] **Unavailable swatches stay interactive (D-019).** Dimmed/out-of-stock swatches no
      longer use `pointer-events: none`; their tooltip shows on hover/focus and the text
      gains an `– Out of stock` suffix (referenced by `aria-describedby`). On the single
      product form a click selects the option when WooCommerce still offers it (native
      dropdown parity) so WooCommerce reports "Out of stock". Combination-unavailable
      options stay non-selectable (`aria-disabled`, `cursor: help`), say so in their
      tooltip (`– Unavailable with this selection`, added client-side), and flash that
      tooltip when clicked instead of behaving like a dead control. They are dim-only —
      the cross line stays reserved for real out-of-stock. Loop cards are not selectable
      but are focusable so the tooltip works on touch/keyboard. With tooltips switched
      off the reason is still announced (`bpaswc-tooltip--sr` / `aria-label`).
      `autoSelectFirst()` still skips disabled. Verified with CDP.
- [x] **Per-attribute Swatch Shape now applies on the front end.** The resolved shape class
      (`bpaswc-swatch-item--round|square|rounded`) had no CSS rules, so only the global
      shape was ever visible. Added the rules, made `rounded` read the new
      `--bpaswc-swatch-corner` variable, and documented it in `ARCHITECTURE.md`. Verified
      with CDP (attribute `round` → `border-radius: 50%`, `rounded` → `4px`).
- [x] **Multi-Color swatch type** (`multicolor`). A separate type storing an ordered
      2–5 color list (term meta `bpaswc_colors`; product config
      `attributes.<attr>.terms.<slug>.colors`). Per-attribute layout
      (`bpaswc_attr_layout_<id>`) → global `multicolor_layout` → `vertical`; layouts are
      vertical / horizontal / diagonal stripes, four-quadrant, and dots. The gradient is
      built in PHP by `Swatches\ColorPattern` and emitted inline, so no front-end JS was
      needed. Admin: term color repeater, attribute layout select, global layout setting,
      product-editor colors column, overview previews. See `DECISIONS.md` **D-018** and
      `ARCHITECTURE.md` "Multi-color swatches". Compiled assets are dev builds.
- [x] **Read-only Swatch Overview screen** (WooCommerce → Swatch Overview,
      `admin.php?page=beplus-advanced-swatches-overview`, cap `manage_woocommerce`).
      One place to see every configured swatch: global attribute-term swatches from
      term meta, and product-specific swatches from `_bpaswc_swatch_config` (including
      custom attributes such as `edition`, which never had a global UI). Two tables —
      terms and configured product × attribute setups — with preview, type, overrides,
      `configured/total` counts, and `stale` / `missing terms` data-quality badges. Only
      setups with at least one configured term are listed. Every row links to the real
      editing screen and opens in a new tab. No forms, no inputs, no write path.
      `TermMeta::render_preview()`
      is now shared with the term-list column; `openDeepLinkedProductTab()` in
      `admin/js/src/settings.js` makes the `#bpaswc_swatches_panel` link open the
      product's Swatches tab instead of General. See `DECISIONS.md` D-017.

### 2026-11-05

- [x] **Cross-group availability.** Picking a swatch now dims options in the *other*
      attribute groups that cannot be bought with it (e.g. `Leather` has no `42`/`43`;
      `Canvas` + `42`/`43` is out of stock). `syncAvailability()` resolves options from
      `data-product_variations` (combination + stock + purchasable) in addition to
      WooCommerce's dropdown, which leaves out-of-stock options enabled and *removes*
      impossible ones. Combination-unavailable options get `--disabled` (dim) only;
      `--out-of-stock` stays tied to the server snapshot. See `DECISIONS.md` D-016.
- [x] **Removed `filter: blur()` from out-of-stock styling** at the user's request.
      The `blur` key is kept for backward compatibility but is now **dim-only**
      (`::before` cross line suppressed, no filter); the settings label reads
      "Dim opacity only". See `DECISIONS.md` D-015.
- [x] **Out-of-stock swatches showed no visual difference** (product 1399: White /
      Green Camo). The server rendered `--disabled` + `--out-of-stock`, but the
      front-end `syncAvailability()` rebuilt state from WooCommerce's `<select>`,
      which does **not** disable out-of-stock options, so the classes were stripped
      and `autoSelectFirst()` picked the out-of-stock option. Server stock state is now
      snapshotted (`data-bpaswc-static-oos`) and treated as a floor; selectability
      (`--disabled`) is derived from the dropdown on every pass. Also completed the
      style matrix. See `DECISIONS.md` D-015 and D-024 (which supersedes the old
      `data-bpaswc-static-disabled` pair).

### 2026-11-04 (gallery + term screen)

- [x] **Block Product Gallery hid the first product image** when a non-default
      variation was selected. `Frontend\SingleProduct::preserve_gallery_images()`
      merges the product-level image list into every variation list, in the gallery's
      original order (featured image first), while the large image still scrolls to
      the variation image. See `DECISIONS.md` D-014.
- [x] **Term screen shows only the fields used by the resolved swatch type**: color →
      Swatch Color + tooltip; image → Swatch Image + tooltip; button → tooltip only;
      select → no swatch fields. Hidden fields keep their saved term meta (only posted
      keys are written).

### 2026-11-04 (Group 4 — perf / a11y / tooling)

- [x] Front-end assets are scoped: `AssetLoader::enqueue_frontend()` loads only on
      WooCommerce product/shop views or when the queried content / active block-theme
      template embeds the shortcode, our block, or a `woocommerce/*` block. The
      `beplus_advanced_swatches_for_woocommerce_load_frontend_assets` filter is the
      escape hatch (M5). See `DECISIONS.md` D-012.
- [x] Accessibility: groups are `role="group"` with `aria-labelledby`/`aria-label`;
      each swatch's `aria-label` is the term name, and informative tooltips are linked
      via `aria-describedby` (decorative ones stay `aria-hidden`) (M6).
      See `DECISIONS.md` D-013.
- [x] `SwatchDataProvider` primes term + termmeta caches per group with one
      `get_terms()` and memoises resolved terms per `taxonomy|slug`, removing the
      per-option `get_term_by()` + `get_term_meta()` calls on loop pages (M7).
- [x] Migrated all `assets/scss/*` from deprecated `@import` to `@use`; the build emits
      no deprecation warnings and the compiled CSS is byte-identical (L10).
- [x] `blocks/product-swatches/view.js` calls `init()` with no argument (the selector
      was ignored) (L4).

### 2026-11-04 (Group 3 — cleanup / housekeeping)

- [x] Removed the dead `VariationHandler` (never-called admin-AJAX endpoint +
      `get_variation_matrix()`) and stopped localizing the unused front-end
      `restUrl`/`ajaxUrl`/`nonce`/`ajaxNonce` keys (M3 + L7).
- [x] `Container` is PSR-11-compliant: `has()` only reports registered/resolved
      services and `get()` throws for an unregistered id, no `class_exists`
      auto-instantiation (L3). See `DECISIONS.md` D-010.
- [x] `ProductEditor::get_product_config()` is the single `static` reader of
      `_bpaswc_swatch_config`; `SwatchDataProvider` delegates to it (L6).
- [x] Dropped the pointless `flush_rewrite_rules()` and the empty deactivation
      hook/method — the plugin registers no rewrite rules (L8).
- [x] `AssetLoader::enqueue_admin()` no longer loads on every `post.php` /
      `post-new.php` when `get_current_screen()` is unavailable (L9).
- [x] Uninstall deletes `bpaswc_color` / `bpaswc_image` / `bpaswc_tooltip` term meta
      with direct `$wpdb->delete()`, so cleanup does not depend on WooCommerce being
      active (uninstall hardening).
- [x] L5 closed as **not a bug** — `readme.txt` "Tested up to: 7.1" matches the
      installed WordPress 7.1.4. L11 (`index.php` stubs) **declined** —
      see `DECISIONS.md` D-011.

### 2026-11-04 (Group 2 — behaviour)

- [x] The Product Swatches block and `[beplus_product_swatches]` shortcode are a
      **display-only** preview (`.bpaswc-swatches--display-only` /
      `data-bpaswc-display-only="1"`): items are non-interactive, the clear link is
      suppressed, and pointer/hover affordances are removed. See `DECISIONS.md` D-008.
- [x] `loop_lazy_load` is loop-scoped — `SwatchRenderer::render_group()` forces it off
      for single-product rendering. See `DECISIONS.md` D-009.
- [x] Removed dead product-wide override handling (`resolve_type()`/`resolve_shape()`
      branches and the `override`/`type`/`shape`/`tooltip` keys written by
      `ProductEditor::persist_swatch_config()`).
- [x] A theme's `swatch-item.php` override keeps the per-attribute inline size custom
      properties (applied uniformly via `SwatchRenderer::apply_size_style()`, which
      also merges into an existing `style` attribute).
- [x] L1 — `SingleProduct::hide_native_select()` no longer appends a duplicate `style`
      attribute. L2 — `beplus_advanced_swatches_for_woocommerce_get_template()` uses
      `extract( $args, EXTR_SKIP )`.

### 2026-11-04 (Group 1 — correctness)

- [x] "Select" swatch type is a real, syncable form control: it renders WooCommerce's
      canonical `name="attribute_<slug>"` plus `selected`/`disabled` option state, and
      the front end mirrors it to/from the native `<select>` (change handler, disable
      mirroring, selection sync — including on
      `check_variations`/`woocommerce_update_variation_values`). `.bpaswc-select` is
      excluded from native-select lookups. *(Pure block contexts have no variation
      form — the control then only emits `bpaswc:swatch_selected`.)*
- [x] `FILTER_SWATCH_IMAGE` receives the resolved image URL as its default in
      `ImageSwatch`, so third parties can modify the real value.
- [x] `SettingsRegistry::sanitize_settings()` no longer persists `null` for a
      non-empty but malformed hex color; it falls back to the setting default
      (`tooltip_bg_color`, `tooltip_text_color`, `selected_border_color`,
      `selected_ring_color`).

### 2026-11-04 (admin)

- [x] Added AJAX save ("Save Swatches") to the product edit → Swatches tab. A new
      `REST\ProductSwatchController` reuses `ProductEditor::persist_swatch_config()`;
      the admin script serializes the panel fields and posts them, so swatch data
      syncs without clicking Update.
- [x] Synced the Swatches tab with the Attributes tab. `ProductEditor::get_panel_html()`
      is shared by the page render and a REST GET; the admin script listens for
      WooCommerce's `woocommerce_attributes_saved` event and re-renders the panel, so
      attribute value changes appear in the swatch option list without a reload.

### 2026-11-03

- [x] Changed loop-swatch clicks from product-page navigation to an in-place selected
      state and matching variation-thumbnail swap. Keyboard activation is supported.
- [x] Renamed the loop image-swap setting to "Swap Image on Click" and made it gate
      the click-triggered thumbnail swap (hover swap removed).
- [x] Added a per-attribute "Display in the product loop" checkbox on the WooCommerce
      attribute add/edit screens (default: on). Loop rendering skips attributes opted
      out; single-product rendering is unchanged.
- [x] Added the same checkbox per attribute in the product edit → Swatches tab
      (per-product override; defaults to the attribute-level setting, else visible).

### 2026-11-02

- [x] Fixed visual selection loss on multi-group auto-select by reconciling swatch
      state from native select values (`syncSelection()`), instead of clearing all
      selections on WooCommerce `reset_data`.

## Tracking rules

- Move an item here only after verification is recorded in root `AGENTS.md`.
- If an item is intentionally declined, leave a short rationale in `DECISIONS.md`
  rather than deleting the history.
