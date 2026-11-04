# AGENTS.md — Working Log & Notes for AI Agents

> Shared working memory for AI coding agents (and humans) on this plugin.
> **Append-only.** Never delete or rewrite past entries — add new dated entries at the bottom of the Task Log.
> Last updated: **2026-11-04** by **deepseek-v4-flash**.

---

## 0. How to use this file

1. **Read this file first** before making changes — it records environment gotchas, conventions, and what previous agents did.
2. After completing a task, add a new entry under [Task Log](#3-task-log) using the template in §2.
3. If you discover a new environment/tooling trap, add it to [Environment & Tooling Gotchas](#1-environment--tooling-gotchas).
4. If you change a build artifact (compiled CSS/JS), say so explicitly in your entry.
5. Keep entries short and factual: what changed, which files, why, how it was verified.

---

## 1. Environment & Tooling Gotchas

### 1.1 `node_modules/.bin/*` binaries are broken copies (macOS)
- The `.bin` entries are **copied files**, not symlinks, and **lack the execute bit**. Running `npm run dev` / `npm run lint:*` fails with `Permission denied` (exit 126).
- Symptoms & fixes:
  - `webpack: Permission denied` → `chmod +x node_modules/.bin/webpack node_modules/webpack/bin/webpack.js`
  - `eslint: Permission denied` → `chmod +x node_modules/.bin/eslint`
  - `Cannot find module '../package.json'` when running `.bin/eslint` → run it directly instead:
    `node node_modules/eslint/bin/eslint.js "assets/js/src/**/*.js" "admin/js/src/**/*.js"`
  - stylelint (v16, ESM): `node node_modules/stylelint/bin/stylelint.mjs "assets/scss/**/*.scss" "admin/scss/**/*.scss"`
- These permission fixes are **filesystem-only** and not tracked by git (no action needed to repeat them, but be aware new installs may reintroduce the issue).

### 1.2 Build commands
| Command | Purpose |
| --- | --- |
| `npm run dev` | webpack **watch**, **development** mode (unminified + source maps) |
| `npm run build` | webpack **production** mode (minified) |
| `npm run lint:js` / `npm run lint:js:fix` | ESLint |
| `npm run lint:scss` | Stylelint |

### 1.3 ⚠️ Dev build overwrites committed production assets
- Compiled assets (`assets/js/swatches.js`, `assets/css/swatches.css`, `admin/js/settings.js`, `admin/css/admin.css`, plus `*.asset.php`) **are committed**.
- `npm run dev` rewrites them as **development** builds (huge diffs, unminified) and emits `*.map` files (git-ignored).
- **Always run `npm run build` before committing/releasing** so committed assets are the production/minified versions.

### 1.4 Sass deprecation warnings (expected)
- `assets/scss/swatches.scss` uses `@import` → Dart Sass 3.0 deprecation warnings during build. Harmless for now; migrate to `@use` when convenient.

### 1.5 PHP tooling
- `composer` dev deps (`phpcs`, WPCS) are **not installed** (`vendor/` absent) → `composer run lint` (phpcs) is unavailable until `composer install` is run.
- `php -l` (PHP 8.3 CLI here) is available for a quick syntax check on all PHP files.

### 1.6 Runtime / manual testing
- No test suite exists. No browser automation is set up. Front-end behaviour is verified by reading WooCommerce core (`woocommerce/assets/js/frontend/add-to-cart-variation.js`) and static reasoning.

### 1.7 No vision / image inspection via OCR
- **Agents on this setup cannot see images.** Attached images are stripped by the harness before reaching the model; the only reliable statement to make is "I cannot view image content."
- Workaround attempted: **macOS Vision framework OCR** (`swiftc` + `VNRecognizeTextRequest`).
  - `swiftc` exists (`/usr/bin/swiftc`) but **compiling fails** against the current Command Line Tools SDK (module-map / `.swiftinterface` errors). Do not rely on this path without fixing the toolchain.
  - `tesseract` is **not installed**. If OCR is needed: `brew install tesseract`, convert WebP → PNG first (`sips -s format png in.webp --out out.png`), then `tesseract out.png -`.
- Image **metadata** is still available without vision: `file`, `sips -g pixelWidth -g pixelHeight -g format`, `ls -lh`, and `grep` for the path to find where it is used in the codebase.

---

## 2. Task Entry Template

Copy this block for each new entry:

```markdown
### YYYY-MM-DD — <short title>
- **Agent:** <model id>
- **Goal:** <what was asked>
- **Changed:**
  - `path/to/file` — <what changed and why>
  - (state explicitly if compiled assets were regenerated, and in which mode)
- **Verification:** <commands run / result>
- **Notes / follow-ups:** <gotchas, open questions, next steps>
```

---

## 3. Task Log

### 2026-11-02 — Started dev build & fixed missing execute bits
- **Agent:** deepseek-v4-flash
- **Goal:** Run the dev command to start coding.
- **Changed:**
  - `node_modules/.bin/webpack`, `node_modules/webpack/bin/webpack.js` — `chmod +x` (filesystem only).
  - `node_modules/.bin/eslint` — `chmod +x` (filesystem only).
  - Started `npm run dev` (webpack watch) in the background.
- **Verification:** `npm run dev` compiled successfully; assets emitted.
- **Notes / follow-ups:** See §1.1 and §1.3.

### 2026-11-02 — Fix: auto-select did not highlight the first swatch group
- **Agent:** deepseek-v4-flash
- **Goal:** On single-product pages with *Auto-select first* enabled, the first swatch group was left unselected when a product had multiple swatch groups.
- **Root cause:** WooCommerce's `onFindVariation` (bound to `check_variations` in `woocommerce/assets/js/frontend/add-to-cart-variation.js`) fires `reset_data` on **every partial** attribute change, not only on a real reset. The plugin's `reset_data` handler removed `--selected` from **all** swatches, so each group was deselected by the next group's change; only the last group survived.
- **Changed:**
  - `assets/js/src/swatches.js`
    - Added `syncSelection( $groups )` — derives highlight/`aria-pressed` from each group's native `<select>` value (skips disabled items).
    - Rewrote the `reset_data` handler to `syncAvailability()` + `syncSelection()` instead of removing all `--selected` classes.
    - Added a final `syncSelection()` call after `autoSelectFirst()` completes.
  - Build artifacts regenerated by the running `npm run dev` watcher (**development** mode — must run `npm run build` before release).
- **Verification:** webpack rebuild succeeded; `eslint` clean. Not yet verified in a browser.
- **Notes / follow-ups:** This also fixes manual partial selection when *Auto-select first* is disabled. See review items H1/H2 in §4 for related front-end issues.

### 2026-11-02 — Full static review of the plugin
- **Agent:** deepseek-v4-flash
- **Goal:** Comprehensive review; then wait for the user's request.
- **Changed:** No code changes. Findings recorded in §4.
- **Verification:** `php -l` on all PHP (clean); `eslint` (clean); `stylelint` (clean); PHPCS unavailable (no `vendor/`); WooCommerce core cross-referenced for H1/H2.
- **Notes / follow-ups:** No changes made; user has not yet chosen which items to fix.

### 2026-11-02 — Image inspection request (no vision); OCR attempt abandoned
- **Agent:** deepseek-v4-flash
- **Goal:** User asked what `assets/img/swatches-banner.webp` shows. Earlier in the session I had incorrectly claimed I could read images; this entry corrects that.
- **Findings:**
  - **Cannot view image content** — the harness strips attached images for this model ("model has no vision support, so the image was omitted"). The correct response is to say so, not to guess.
  - Identified the file by metadata + code reference instead:
    - `assets/img/swatches-banner.webp` — WebP, 1272 × 334 px, ~36 KB.
    - Referenced once: `src/Settings/SettingsRegistry.php:343`, as the `.bpaswc-settings__header` CSS `background-image` on the plugin settings page → it is the admin page header banner.
  - OCR fallback failed: `tesseract` not installed; `swiftc` present but Vision OCR script would not compile against the installed Command Line Tools SDK.
- **Changed:**
  - `AGENTS.md` — added §1.7 (no-vision/OCR gotcha) and this log entry. **No plugin source or build artifacts were touched.**
- **Verification:** `file`, `sips -g pixelWidth -g pixelHeight -g format`, `ls -lh`, `grep` for the image path; `command -v tesseract` (absent); `swiftc` compile (exit 1). User then said "stop" — no installs performed.
- **Notes / follow-ups:** To actually read images, either switch to a vision-capable model or install `tesseract` (`brew install tesseract`). Temp artifacts live under the opencode temp dir and are disposable.

### 2026-11-03 — Added agent-facing project documentation
- **Agent:** gpt-5.6-terra
- **Goal:** Add the seven Markdown files requested by the user and populate them from the current plugin implementation so future AI builders can orient themselves quickly.
- **Changed:**
  - `docs/AI_CONTEXT.md` — purpose, entry points, runtime contract, current working state, and reading order.
  - `docs/ARCHITECTURE.md` — boot/render/asset architecture and source layout.
  - `docs/CONTRIBUTING.md` — local workflow, verification, and contribution expectations.
  - `docs/DECISIONS.md` — durable architectural decisions (native WooCommerce selects, event synchronization, registry, templates, compiled assets).
  - `docs/PROJECT_RULES.md` — mandatory repository, compatibility, security, and build rules.
  - `docs/ROADMAP.md` — planned correctness, accessibility, test, and tooling work.
  - `docs/TODO.md` — actionable known issues and the recently completed auto-select fix.
- **Verification:** Read plugin bootstrap, hook constants, package/composer scripts, and existing working log. Confirmed all seven files exist under `docs/`.
- **Notes / follow-ups:** These docs complement root `AGENTS.md`; `AGENTS.md` remains the append-only task history. No plugin source or compiled assets changed.

### 2026-11-03 — Fix: loop swatch click now previews variation image in place
- **Agent:** gpt-5.6-terra
- **Goal:** Product-loop swatch clicks were navigating to the single-product URL; user requested that they instead change the product-card image.
- **Changed:**
  - `assets/js/src/swatches.js` — rewrote `LoopSwatches.onClick()` to select the clicked item and persistently swap the card thumbnail from its `data-image`, instead of assigning `window.location.href`.
  - `assets/js/src/swatches.js` — added keyboard activation for loop swatches; image helper preserves the original `src`/`srcset`/`sizes`, removes stale responsive candidates when using a variation thumbnail, and restores the selected image after an optional hover preview ends.
  - `assets/js/swatches.js`, `assets/js/swatches.asset.php`, `assets/css/swatches.css`, `admin/js/settings.js`, `admin/js/settings.asset.php`, `admin/css/admin.css` — regenerated by `npm run build` in production mode (the CSS/admin output was rebuilt as part of the existing webpack entry set).
  - `docs/DECISIONS.md`, `docs/TODO.md` — documented the product-loop preview decision and completion.
- **Verification:** `node node_modules/eslint/bin/eslint.js assets/js/src/swatches.js` passed; `npm run build` completed successfully. Sass emitted its pre-existing `@import` deprecation warnings. No browser/manual WooCommerce test was run.
- **Notes / follow-ups:** A card image changes only when the rendered swatch has variation image data. For multi-attribute products this remains option-level preview behavior, rather than a full selected-combination variation resolver.

### 2026-11-03 — Renamed loop image swap to "on click" and wired it to the click handler
- **Agent:** gpt-5.6-terra
- **Goal:** Rename the product-loop setting "Swap Image on Hover" → "Swap Image on Click" and make the setting actually drive the click-triggered thumbnail swap.
- **Changed:**
  - `src/Settings/SettingsRegistry.php` — updated the setting label and helper text for `loop_image_swap`.
  - `assets/js/src/swatches.js` — removed the hover (`onHover`/`onLeave`) handlers; `LoopSwatches.onClick()` now gates the thumbnail swap on `data.loopImageSwap` (i.e. the "Swap Image on Click" setting), so the image changes only when the setting is enabled.
  - `readme.txt` — updated the feature bullet from "hovering" to "clicking".
  - `assets/js/swatches.js`, `assets/js/swatches.asset.php`, `assets/css/swatches.css`, `admin/js/settings.js`, `admin/js/settings.asset.php`, `admin/css/admin.css` — regenerated by `npm run build` (production).
  - `docs/DECISIONS.md`, `docs/TODO.md` — updated to record the click-based gating and hover removal.
- **Verification:** `node node_modules/eslint/bin/eslint.js assets/js/src/swatches.js` passed; `php -l src/Settings/SettingsRegistry.php` passed; `npm run build` completed (only pre-existing Sass `@import` deprecation warnings).
- **Notes / follow-ups:** The setting key `loop_image_swap` and its JS flag `loopImageSwap` are unchanged for backward compatibility; only the label and behavior semantics changed. `BUILD_PLAN.md` still describes the old hover behavior but is treated as historical planning.

### 2026-11-03 — Per-attribute "Display in the product loop" checkbox
- **Agent:** gpt-5.6-terra
- **Goal:** Add a per-attribute checkbox on the WooCommerce global attribute add/edit screens so an admin can opt an attribute out of the product loop; default is enabled (checked).
- **Changed:**
  - `src/Admin/AttributeConfig.php` — added `OPT_ATTR_LOOP_PREFIX` (`bpaswc_attr_loop_<id>`), a checkbox to both the add and edit attribute forms (default checked), save logic (`yes`/`no`), deletion cleanup, and the static `is_loop_visible_for_taxonomy()` getter (defaults to `true`; custom/non-taxonomy attributes always `true`).
  - `src/Core/HookManager.php` — added `FILTER_ATTR_LOOP_VISIBLE` (`beplus_advanced_swatches.attribute_loop_visible`) and realigned the render-filter constant block.
  - `src/Swatches/SwatchDataProvider.php` — `get_product_swatch_data()` now skips attributes opted out of the loop when `$context === 'loop'`; single-product rendering is unchanged.
  - `docs/ARCHITECTURE.md` — added a "Per-attribute configuration" section documenting the three per-attribute options.
  - `docs/TODO.md` — recorded completion.
- **Verification:** `php -l` passed on all three changed PHP files. No JS/SCSS changed, so no asset rebuild was required.
- **Notes / follow-ups:** Option key `bpaswc_attr_loop_` shares the `bpaswc_attr_` prefix, so `uninstall.php` already removes it. Integrators can override the decision with `HookManager::FILTER_ATTR_LOOP_VISIBLE`. Not yet verified in a browser.

### 2026-11-03 — Product-level "Display in the product loop" checkbox (Swatches tab)
- **Agent:** gpt-5.6-terra
- **Goal:** Add the same "Display in the product loop" checkbox per attribute inside the product edit screen's Swatches tab, so each product can override the global attribute-level setting.
- **Changed:**
  - `src/Admin/ProductEditor.php` — added a `loop` checkbox to each attribute card (`bpaswc_product_attrs[<attr>][loop]`); initial state = product override if saved, else the taxonomy-level setting, else visible. `save_product_meta()` now stores `loop` as `yes`/`no` per attribute in `_bpaswc_swatch_config`.
  - `src/Swatches/SwatchDataProvider.php` — added `is_loop_visible()` helper; loop rendering now resolves visibility as **product override → taxonomy setting → default**, instead of taxonomy-only.
  - `admin/scss/admin.scss` — small style for the checkbox control.
  - `docs/ARCHITECTURE.md`, `docs/TODO.md` — documented the override chain and completion.
- **Verification:** `php -l` passed on both changed PHP files; `stylelint` passed on `admin/scss/admin.scss`; `npm run build` regenerated `admin/css/admin.css` (production). Only the pre-existing Sass `@import` deprecation warnings appeared.
- **Notes / follow-ups:** Because a checkbox cannot express "inherit", the product-level value is always saved explicitly (`yes`/`no`) once the product is saved. To revert to inheriting the attribute setting, the product-level value would need to be cleared. Not yet verified in a browser.

### 2026-11-04 — AJAX save for the product edit Swatches tab
- **Agent:** deepseek-v4-flash
- **Goal:** Let the product edit → **Swatches** tab sync without clicking **Update product**, mirroring the Attributes tab's AJAX save.
- **Changed:**
  - `src/Admin/ProductEditor.php` — extracted the validation/persistence logic into a reusable public `persist_swatch_config( int $product_id, array $raw_attrs ): array`; `save_product_meta()` now delegates to it (nonce + capability checks unchanged) and returns the saved config. Added a `Save Swatches` button + `role="status"` message span (`.bpaswc-product-actions`, `.bpaswc-save-swatches-btn`, `.bpaswc-save-swatches-status`) to the panel.
  - `src/REST/ProductSwatchController.php` — new admin endpoint `POST /beplus-advanced-swatches-for-woocommerce/v1/product-swatches/{product_id}` (permission `edit_product`) that calls `persist_swatch_config()`.
  - `src/Core/Plugin.php` — imported and registered `ProductSwatchController` in `init_rest_controllers()`.
  - `src/Core/AssetLoader.php` — added `saving`, `swatchesSaved`, and `invalidProduct` i18n strings to the `bpaswcAdmin` localize.
  - `admin/js/src/settings.js` — added `collectProductAttrConfig()` (serializes the panel's nested `bpaswc_product_attrs[...]` fields; unchecked checkboxes are omitted) and `saveProductSwatches()` (JSON POST with `X-WP-Nonce`), wired to the new button. Uses `#post_ID` for the product ID and reports success/error inline.
  - `admin/scss/admin.scss` — styles for `.bpaswc-product-actions` and `.bpaswc-save-swatches-status`.
  - `admin/css/admin.css`, `admin/js/settings.js`, `admin/js/settings.asset.php` — regenerated by `npm run build` (**production**).
  - `docs/ARCHITECTURE.md`, `docs/TODO.md` — documented the endpoint and the shared persistence path.
- **Verification:** `php -l` clean on `AssetLoader.php`, `ProductEditor.php`, `ProductSwatchController.php`, `Plugin.php`; `eslint` clean on `admin/js/src/settings.js`; `stylelint` clean on `admin/scss/admin.scss`; `npm run build` succeeded (only pre-existing Sass `@import` deprecation warnings). No browser/manual test run.
- **Notes / follow-ups:** Both save paths share `persist_swatch_config()`, so full-product Update and the AJAX button cannot diverge. Empty payloads still delete the config meta (unchanged behavior). `invalidProduct` only fires on an unsaved (new) product, where there is no ID to POST to. Not yet verified in a browser.

### 2026-11-04 — Sync Swatches tab with the Attributes tab
- **Agent:** deepseek-v4-flash
- **Goal:** Changing an attribute value in the product edit **Attributes** tab and clicking **Save attributes** did not appear in the **Swatches** tab option table until the whole page was reloaded.
- **Root cause:** `ProductEditor::render_product_data_panel()` only runs on page load. WooCommerce saves the Attributes tab over AJAX and refreshes only `#variable_product_options`, then fires `woocommerce_attributes_saved` on `document.body` — nothing re-rendered the swatch panel, so its option rows were stale.
- **Changed:**
  - `src/Admin/ProductEditor.php` — split the panel into a wrapper (`render_product_data_panel()`, keeps `wp_nonce_field` + the outer `#bpaswc_swatches_panel` div) and a reusable `get_panel_html( int $product_id ): string` that returns the inner markup via output buffering. Same HTML on page load.
  - `src/REST/ProductSwatchController.php` — added a `GET` endpoint on the existing `/product-swatches/{product_id}` route returning `{ html }` from `get_panel_html()`; extracted a shared `get_editor()` helper and updated the file docblock.
  - `admin/js/src/settings.js` — added `refreshSwatchesPanel()` (GET + `X-WP-Nonce`, replaces the panel's inner HTML and re-initialises color pickers) and bound it to `woocommerce_attributes_saved`.
  - `admin/js/settings.js`, `admin/js/settings.asset.php` — regenerated by `npm run build` (**production**; no CSS change).
  - `docs/ARCHITECTURE.md`, `docs/TODO.md` — documented the GET refresh and the shared renderer.
- **Verification:** `php -l` clean on `ProductEditor.php` and `ProductSwatchController.php`; `eslint` clean on `admin/js/src/settings.js`; `npm run build` succeeded (only pre-existing Sass `@import` deprecation warnings). No browser/manual test run.
- **Notes / follow-ups:** The refresh replaces the panel's inner HTML, so any *unsaved* swatch edits (image/color not yet saved) are discarded when attributes are saved. The nonce field lives outside the panel div, so it survives the inner-HTML swap. Not yet verified in a browser.

### 2026-11-04 — Fix: AJAX-saved swatch config was stored under the wrong attribute key
- **Agent:** deepseek-v4-flash
- **Goal:** After configuring swatch data and clicking **Save Swatches**, reloading the product reset the panel to defaults.
- **Diagnosis:** Verified in the Local database (`wp_postmeta`, site `beplus-plugins.local`). Product 1399/1419 (custom attr `edition`, taxonomy `pa_material`/`pa_size`) had correct keys, but product 1450 (custom attr `color`) stored a single attribute literally keyed `terms` with empty terms. Rendering the panel confirmed the real field names were `bpaswc_product_attrs[color][...]`.
- **Root cause:** `collectProductAttrConfig()` in `admin/js/src/settings.js` parsed the attribute name (`match[1]`) but never used it — the nested payload was built starting from the *second* bracket group, so every attribute collapsed into top-level keys `type`/`shape`/`size`/`loop`/`terms`. PHP then stored the trailing `terms` group as an attribute named `terms`; the real `color`/`pa_size` keys were absent, so the panel reloaded as defaults. The full **Update** path was unaffected (PHP parses the bracketed field names correctly), which is why products saved via Update looked fine.
- **Changed:**
  - `admin/js/src/settings.js` — `collectProductAttrConfig()` now seeds the payload at `payload[ match[1] ]`, so attributes nest under their real name.
  - `admin/js/settings.js`, `admin/js/settings.asset.php` — regenerated by `npm run build` (**production**; no CSS change).
- **Verification:** `eslint` clean on `admin/js/src/settings.js`; `npm run build` succeeded. Reproduced the parser against the real field names in Node — before the fix all attributes collapsed under `terms`/`type`; after the fix the payload is `{ color: { …, terms: { … } }, pa_size: { … } }`. DB inspection confirmed the corrupt row (product 1450).
- **Notes / follow-ups:** Product 1450's stored config is unrecoverable (the bug discarded the term data), so it must be configured and saved again; the next save overwrites the bogus `terms` key entirely. Consider a defensive guard in `persist_swatch_config()` that ignores attribute keys not present on the product — not added here. Not yet verified in a browser.

### 2026-11-04 — Group 1 fixes (correctness bugs): H2, M2, M4 + H1/doc cleanup
- **Agent:** deepseek-v4-flash
- **Goal:** Fix the priority-ordered **Group 1** correctness issues (audited backlog). Grouping agreed with the user: G1 = H2 (select type), M2 (image filter), M4 (null color), plus the new finding about custom-attribute labels; later groups in later chats.
- **Changed:**
  - `src/Swatches/Types/SelectSwatch.php` — the enhanced `<select>` is now a real form control: renders WooCommerce's canonical `name="attribute_<sanitize_title(attribute)>"` (also used in `data-attribute`), supports `selected` and emits `disabled="disabled"` for unavailable terms. (H2)
  - `assets/js/src/swatches.js` —
    - `findNativeSelect()` and `updateResetVisibility()` now exclude `.bpaswc-select`, so the plugin's own dropdown (which now shares the `attribute_*` name prefix) is never mistaken for WooCommerce's native control. (H2)
    - Added `onSelectChange()` and bound it to `change.bpaswc` on `.bpaswc-select`; it pushes the chosen value into the native select (or only emits the selection event in a pure block context). (H2)
    - `syncSelection()` mirrors the native value onto `.bpaswc-select`; `syncAvailability()` mirrors WooCommerce's per-option `disabled` state onto `.bpaswc-select option`. (H2)
    - `syncSelection()` is now also called from the shared `woocommerce_update_variation_values` / `check_variations` / `show_variation` handler, so the enhanced dropdown (and highlights) reflect WooCommerce defaults on load, not only on `reset_data`.
  - `src/Swatches/Types/ImageSwatch.php` — the already-resolved `image_url` is now passed as the default to `FILTER_SWATCH_IMAGE` (and the post-filter fallback removed), so filters can actually modify the resolved URL. (M2)
  - `src/Settings/SettingsRegistry.php` — `sanitize_settings()` now uses `sanitize_hex_color( ... ) ?: $default` for `tooltip_bg_color`, `tooltip_text_color`, `selected_border_color`, `selected_ring_color`, so a non-empty malformed hex no longer persists `null`. (M4)
  - `assets/js/swatches.js`, `assets/js/swatches.asset.php` — regenerated by `npm run build` (**production**; version `b4de26f38d64dcf78336`). No CSS/SCSS change was needed.
  - `AGENTS.md` §4 — marked H2/M2/M4 fixed; marked **H1 obsolete** (loop clicks no longer build/navigate a URL since 2026-11-03, so the "wrong query key" bug cannot occur). `docs/TODO.md` — moved the three items to Completed; `docs/DECISIONS.md` — added D-007 (the select swatch type is a syncable form control).
- **Nothing fixed for the "custom attribute shows slug" finding (#1):** empirically disproven. Direct DB inspection (`wp_postmeta`) of products 1399 (`edition`) and 1450 (`color`) shows custom (non-taxonomy) variation values are stored as raw text (`"Dark Red"`, `"Green Camo"`, `"Orange"`), and `WC_Product::get_variation_attributes()` returns unprefixed keys (`edition`, `color`) with those raw values — so `SwatchDataProvider`'s `$name = $option` already returns the human-readable label. No change required.
- **Verification:** `eslint` clean on `assets/js/src/swatches.js`; `php -l` clean on the three changed PHP files; `npm run build` succeeded (only the pre-existing Sass `@import` deprecation warnings). Verified `assets/js/swatches.js` is minified and contains the new `.bpaswc-select` sync code; confirmed only the expected files changed (`git status`: 3 PHP, 1 JS source, 2 compiled assets, `AGENTS.md`, `docs/TODO.md`, `docs/DECISIONS.md`). **No browser/manual test run.**
- **Notes / follow-ups:** Temp DB diagnostics used for the #1 investigation live in `/private/var/folders/zr/g58wv63j6vxgrztj02_gd2000000gn/T/opencode/` and are disposable. In a pure block context there is no `.variations_form`, so selecting still cannot resolve an actual variation — that is deferred to **Group 2** (user chose "limit the block to display-only"). Group 2 also covers `loop_lazy_load`, dead product-level overrides, the theme `swatch-item.php` inline size, L1 (duplicate `style`), and L2 (`EXTR_SKIP`).

### 2026-11-04 — Group 2 fixes (behaviour): block display-only, loop lazy-load, dead overrides, theme size, L1, L2
- **Agent:** deepseek-v4-flash
- **Goal:** Fix the second priority group: a set of behaviour/accuracy bugs found in the audit. Per the user's decision, the Product Swatches block/shortcode are limited to a **display-only** preview.
- **Changed:**
  - `src/Swatches/SwatchRenderer.php`
    - `render_swatches()` now reads a `display_only` override and forwards it to the wrapper (class `bpaswc-swatches--display-only` + `data-bpaswc-display-only="1"`), and stores it in `$settings['display_only']`. The wrapper fallback HTML honours it too. The per-attribute "Clear" link is suppressed in display-only mode.
    - `render_group()` forces `loop_lazy_load` off for every non-loop context (settings are a local copy), so the single-product swatch image is never lazy-loaded.
    - `render_item()` now applies the per-attribute inline size custom properties via a new `apply_size_style()` helper **uniformly**, so a theme's `swatch-item.php` override keeps the size (previously only the built-in renderer branch did). The helper also merges into an existing `style` attribute instead of duplicating it.
  - `assets/js/src/swatches.js` — added `isDisplayOnly()` and made display-only instances inert: interactive semantics are stripped at init (`role`/`aria-pressed` removed, `tabindex="-1"`), and `onClick`/`onKeydown`/`onSelectChange`/`autoSelectFirst` skip display-only groups.
  - `assets/scss/_swatch-base.scss` — new `.bpaswc-swatches--display-only` rule (default cursor, `pointer-events: none`, state layer/clear link hidden).
  - `blocks/product-swatches/render.php`, `includes/hooks.php` — the block and the `[beplus_product_swatches]` shortcode now pass `display_only => true`.
  - `templates/swatch-wrapper.php` — added the `$display_only` class/attribute.
  - `src/Admin/ProductEditor.php` — `persist_swatch_config()` no longer writes the dead product-wide override keys (`override`/`type`/`shape`/`tooltip`); only `attributes` is stored.
  - `src/Swatches/SwatchDataProvider.php` — removed the dead "product-wide override" branches from `resolve_type()` and `resolve_shape()` (they could never fire: no UI wrote a non-default top-level `type`/`shape`).
  - `src/Frontend/SingleProduct.php` — `hide_native_select()` merges `display:none !important;` into an existing `style` attribute instead of appending a second one. (L1)
  - `includes/common.php` — `extract( $args, EXTR_SKIP )`. (L2)
  - `readme.txt`, `blocks/product-swatches/block.json`, `blocks/product-swatches/index.js` — documented the block/shortcode as a display-only preview.
  - `assets/js/swatches.js`, `assets/js/swatches.asset.php`, `assets/css/swatches.css` — regenerated by `npm run build` (**production**; JS version `9d6ae0c516d4e522cb2c`).
  - `AGENTS.md` §4 — marked L1/L2 fixed; `docs/TODO.md` — Group 2 items recorded as completed; `docs/DECISIONS.md` — added D-008 (display-only embeds) and D-009 (lazy-load is loop-scoped).
- **Verification:** `php -l` clean on all 8 changed PHP files; `eslint` clean on `assets/js/src/swatches.js`; `stylelint` clean on `assets/scss/**/*.scss`; `node --check` clean on the block scripts; `npm run build` succeeded (only the pre-existing Sass `@import` deprecation warnings). Unit-tested the new regexes in a throwaway PHP script: `apply_size_style()` adds the custom properties to the default renderer output, to a leading-whitespace theme template, and merges into an existing `style`; `hide_native_select()` merge correct; no-op when size style is empty. `git status` shows only the expected files. **No browser/manual test run.**
- **Notes / follow-ups:** Removed top-level `override`/`type`/`shape`/`tooltip` keys are still present in already-saved product meta; they are now simply ignored (harmless). Display-only swatches are visual-only (no selection, no tooltip/clear). Groups 3–4 (cleanup/perf/a11y/tooling) remain for later chats.

### 2026-11-04 — Group 3 fixes (cleanup / housekeeping): M3, L3, L5-closed, L6, L7, L8, L9, L11, uninstall hardening
- **Agent:** deepseek-v4-flash
- **Goal:** Fix the third priority group: dead code, redundant/inaccurate implementation, and uninstall robustness.
- **Changed:**
  - **M3 + L7 — removed the dead `VariationHandler`.** `src/Frontend/VariationHandler.php` was deleted in full. Its admin-AJAX endpoint (`wp_ajax_bpaswc_get_variation_availability`) was never called by any JS, and its `get_variation_matrix()` reused the public `beplus_advanced_swatches.swatch_data` filter with a different payload shape. Updated `src/Core/Plugin.php` (dropped the `use` import, the container definition, and the module-list entry). `src/Core/AssetLoader::get_frontend_data()` no longer localizes the unused `restUrl`/`ajaxUrl`/`nonce`/`ajaxNonce` front-end keys (the front-end script never read them; admin keys are separate).
  - **L3 — `Container` is now PSR-11-compliant.** `src/Core/Container.php`: `has()` no longer treats any existing class name as a service, and `get()` no longer auto-instantiates an unregistered `class_exists()` id (it throws `InvalidArgumentException`). All module classes are explicitly registered in `Plugin`, so the module boot loop is unaffected (verified the only `->has()` caller is `Plugin::boot_registered_modules()`).
  - **L6 — single `get_product_config()` reader.** `ProductEditor::get_product_config()` is now `public static` (the source of truth for `_bpaswc_swatch_config`); `SwatchDataProvider::get_product_config()` delegates to it. The internal `ProductEditor::get_panel_html()` call now uses `self::`.
  - **L8 — dropped the pointless `flush_rewrite_rules()`.** `src/Core/Plugin.php::activate()` no longer flushes (no rewrite rules are registered) and the empty `Plugin::deactivate()` was removed; `beplus-advanced-swatches-for-woocommerce.php` no longer declares `register_deactivation_hook()` / `beplus_advanced_swatches_for_woocommerce_deactivate()`.
  - **L9 — admin assets no longer load on every post screen.** `src/Core/AssetLoader::enqueue_admin()` now requires `$screen` to exist before matching `post_type === 'product'` (was `! $screen || ...`, which loaded on any `post.php`/`post-new.php` where `get_current_screen()` was unavailable).
  - **Uninstall hardening.** `uninstall.php` deletes swatch term meta with direct `$wpdb->delete( $wpdb->termmeta, ... )` per key (`bpaswc_color`/`bpaswc_image`/`bpaswc_tooltip`), instead of iterating `wc_get_attribute_taxonomies()` / `wc_attribute_taxonomy_name()` — so cleanup works even when WooCommerce is inactive at delete time and covers terms from since-removed taxonomies.
  - **L11 — added `index.php` stubs** (`<?php` + `// Silence is golden.`) to every plugin code directory that lacked one (root, `blocks/*`, `includes/`, `admin/**`, `assets/**`, `src/**`, `templates/**`; `docs/` skipped, `languages/` already had one).
  - **Verification-only / no change:** **L5** (`readme.txt:5` "Tested up to: 7.1") is **not a bug** — the installed WordPress in this environment is 7.1.4, so the value is valid. Closed.
- **Verification:** `php -l` clean on every PHP file in the plugin (excluding `node_modules/`); `eslint` clean on `assets/js/src/**` + `admin/js/src/**`; `stylelint` clean on `assets/scss/**` + `admin/scss/**`. No JS/SCSS source changed, so no `npm run build` was needed (compiled assets and their versions are unchanged). `grep` confirms no remaining references to `VariationHandler`, `flush_rewrite_rules`, `register_deactivation_hook`, `->deactivate()`, or the `beplus_advanced_swatches_for_woocommerce_deactivate` function. `git status` shows exactly the expected files. **No browser/manual test run.**
- **Notes / follow-ups:** `Plugin::deactivate()` was public API; it was only ever wired to the (now removed) deactivation hook, so nothing else calls it. Deactivating the plugin now performs no action, which is correct because it registers no rewrite rules. Group 4 (perf/a11y/tooling: M5 asset scoping, M7 term-query caching, M6 a11y, L10 Sass `@use`, L4 block `init()` arg) remains.

### 2026-11-04 — Reverted the L11 `index.php` stubs (declined)
- **Agent:** deepseek-v4-flash
- **Goal:** The user questioned the value of L11 and asked to remove the 27 `index.php` silence stubs added earlier in Group 3.
- **Changed:**
  - Deleted all 27 untracked `index.php` stubs (root + `blocks/*`, `includes/`, `admin/**`, `assets/**`, `src/**`, `templates/**`). The pre-existing, tracked `languages/index.php` was left untouched.
  - `AGENTS.md` §4 — L11 changed from "Fixed" to **Declined** with rationale; `docs/TODO.md` — removed the L11 completed entry; `docs/DECISIONS.md` — added D-011 recording the decision.
- **Rationale (user's):** The team's other plugins published on WordPress.org do not ship `index.php` stubs, so it is not a house convention. The stubs only prevent directory listing on misconfigured servers and do not stop direct access to the real files; every PHP file already guards with `if ( ! defined( 'ABSPATH' ) ) exit;`.
- **Verification:** `git status` shows no untracked files remain; only `languages/index.php` exists in the tree. No source/build assets were affected. No `npm run build` needed.
- **Notes / follow-ups:** L11 is closed as declined. Group 3's substantive fixes (M3/L7, L3, L5-closed, L6, L8, L9, uninstall hardening) are unaffected.

### 2026-11-04 — Group 4 fixes (perf / a11y / tooling): M5, M7, M6, L10, L4
- **Agent:** deepseek-v4-flash
- **Goal:** Fix the fourth and final priority group: front-end asset scoping (M5), per-option term-query cost (M7), swatch accessibility (M6), the Sass `@import` deprecation (L10), and the block `init()` argument (L4).
- **Changed:**
  - **M5 — asset scoping.** `src/Core/AssetLoader.php` — `enqueue_frontend()` no longer loads unconditionally. It loads when `is_wc_context()` (WooCommerce product/shop view) **or** the queried post content embeds the shortcode / our block / any `woocommerce/*` block (`content_embeds_swatches()`), **or** the active block-theme template does (`block_template_embeds_swatches()`, via `$GLOBALS['_wp_current_template_content']`). New helpers: `is_wc_context()`, `content_embeds_swatches()`, `block_template_embeds_swatches()`, `markup_embeds_swatches()`, `blocks_render_swatches()` (recurses into inner blocks; treats any `woocommerce/*` block as swatch-relevant because loop/single-product hooks fire inside them). Escape hatch: the existing `beplus_advanced_swatches_for_woocommerce_load_frontend_assets` filter.
  - **M6 — accessibility.** `src/Swatches/Types/AbstractSwatchType.php` — added a static `$tooltip_sequence` counter, `accessible_name()` (term name, falling back to slug), `tooltip_link()` (returns a tooltip element id only when the tooltip text differs from the accessible name; otherwise the tooltip is decorative), a `$describedby` parameter on `build_attributes()` (renders `aria-describedby`), and an `$id` parameter on `render_tooltip()`. `aria-label` is now the term **name**, not the tooltip text. `src/Swatches/Tooltip.php` — `render()` accepts an `$id`: a referenced tooltip keeps `id`/`role="tooltip"` and is exposed to assistive tech; an unreferenced one stays `aria-hidden="true"`. `ColorSwatch`/`ButtonSwatch`/`ImageSwatch` pass the resolved `$tooltip_id` through. `SelectSwatch` uses the group label as the control's `aria-label` (falling back to the generic placeholder). `src/Swatches/SwatchRenderer.php` — added `private static $group_sequence`; the rendered attribute label now gets an `id` and `render_group()` passes `label_id` + `group_label` to the template. `templates/swatch-group.php` — the group is now `role="group"` with `aria-labelledby` (label id) or `aria-label` (plain label text). `templates/swatch-item.php` — `aria-label` is the term name (was the tooltip).
  - **M7 — term-query priming/memoisation.** `src/Swatches/SwatchDataProvider.php` — added `$term_cache` (keyed `taxonomy|slug`) and `$primed_term_sets`; `prime_terms()` warms the term + termmeta object caches for a whole group's option set with one `get_terms( ..., 'update_term_meta_cache' => true )` (deduped per distinct taxonomy+slug-set); `build_term()` reads through the new `resolve_term()` helper, which memoises term id/name/color/image/tooltip/image URL per slug. Removes the per-option `get_term_by()` + several `get_term_meta()` calls on loop pages.
  - **L10 — Sass `@use`.** Every `assets/scss/*.scss` partial migrated from `@import` to `@use`; each partial that reads shared tokens/mixins adds `@use 'variables' as *;` and/or `@use 'mixins' as *;`, and `assets/scss/swatches.scss` `@use`s its parts. The build now emits **zero** deprecation warnings, and the compiled `assets/css/swatches.css` is byte-identical (`compared for emit`), proving the migration is behaviour-preserving.
  - **L4 — block `init()` argument.** `blocks/product-swatches/view.js` — `initBlockSwatches()` calls `window.bpaswcSwatches.init()` with no argument (the handler is idempotent and binds document-level delegated events; the passed selector was ignored). Updated the file docblock.
  - `assets/css/swatches.css`, `assets/js/swatches.js`, `assets/js/swatches.asset.php`, `admin/css/admin.css`, `admin/js/settings.js`, `admin/js/settings.asset.php` — regenerated by `npm run build` (**production**); all six were "compared for emit" (byte-identical), so no compiled asset content changed.
  - `AGENTS.md` §4 — marked M5/M6/M7/L10/L4 fixed; `docs/TODO.md` — moved them to Completed and cleared the "Open quality work" list; `docs/DECISIONS.md` — added D-012 (front-end asset scoping) and D-013 (swatch accessibility semantics).
- **Verification:** `php -l` clean on all 11 changed PHP files; `eslint` clean on `assets/js/src/**` + `admin/js/src/**`; `stylelint` clean on `assets/scss/**` + `admin/scss/**`; `node --check blocks/product-swatches/view.js` clean; `npm run build` (production) succeeded with **0** deprecation/`@import` warnings and byte-identical output. Ran a throwaway reflection-based PHP unit test (removed afterwards): 17/17 assertions passed across `accessible_name()` (name/slug/empty), `tooltip_link()` (disabled/absent/name-equal/unique-text/unique-id) and `build_attributes()` (aria-label=name, `aria-pressed`, `aria-describedby` present only when set, `aria-disabled`+`tabindex="-1"`), plus `Tooltip::render()` (referenced → `id` + no `aria-hidden`; decorative → `aria-hidden` + no `id`; disabled → empty). **No browser/manual test run.**
- **Notes / follow-ups:** The M5 detection is intentionally conservative (any `woocommerce/*` block opts a page in); sites using page builders/custom templates can force loading with the filter. `templates/swatch-item.php` still calls `beplus_advanced_swatches_for_woocommerce_get_template( 'tooltip.php' )`, but no `templates/tooltip.php` exists (silent no-op) — pre-existing and out of scope. Group 4 was the last audited group; all four groups are now fixed in the working tree.

### 2026-11-04 — Term screen now shows only fields used by the attribute's resolved swatch type
- **Agent:** deepseek-v4-flash
- **Goal:** The attribute **term** add/edit screen always rendered Swatch Color, Swatch Image, and Custom Tooltip fields for every `pa_*` taxonomy, regardless of the attribute's configured type. Example: the `Size` attribute (`pa_size`, attribute id 2) is configured as **Button / Label** yet still showed color and image controls. Fix so the fields match the type, for all types.
- **Changed:**
  - `src/Admin/TermMeta.php` —
    - Added `get_field_visibility( string $taxonomy ): array` — resolves the attribute's effective type via the existing `get_taxonomy_swatch_type()` (which falls back to the global `swatch_default_type`) and returns `type`, `label`, and booleans `color` / `image` / `tooltip`. Mapping: **color** → color + tooltip; **image** → image + tooltip; **button** → tooltip only; **select** → no swatch fields (tooltips only render on color/image/button swatches).
    - Added `get_type_note()` — a one-line explanatory note (“Swatch type: <label>. Only the fields used by this type are shown.”) so admins understand why a field is missing.
    - `render_add_form_fields()` and `render_edit_form_fields()` now compute `$fields` and wrap the color/image/tooltip markup in `if ( $fields[...] )`; each form also renders the type note first (a `form-field` div on add, a table row on edit).
  - Hidden fields are **not rendered**, so `save_term_meta()` leaves their stored meta untouched (it only writes keys present in `$_POST`); switching an attribute's type back later restores the previously saved value. No data migration needed.
- **Verification:** `php -l src/Admin/TermMeta.php` clean. Bootstrapped real WordPress + WooCommerce (`wp-load.php` with the Local MySQL socket) and invoked `get_field_visibility()` via reflection against the live DB:
  - `pa_size` (id 2, `bpaswc_attr_type_2 = button`) → color=false, image=false, tooltip=true ✅
  - `pa_color` (id 14, `color`) → color=true, image=false, tooltip=true ✅
  - `pa_material` (id 15, `image`) → color=false, image=true, tooltip=true ✅
  Rendered `render_edit_form_fields()` for a real `pa_size` term and confirmed the HTML no longer contains `name="bpaswc_color"` / `name="bpaswc_image"`, still contains `name="bpaswc_tooltip"`, and includes the type note. Throwaway test script was deleted.
- **Notes / follow-ups:** No JS/SCSS change → no `npm run build` required. The term **list table** column (`render_term_column()`) already used the resolved type and needed no change. `select` attributes now show only the type note (plus the Name/Slug/Description core fields); this is intentional, because select dropdowns render no swatches. Per-product type overrides in the product editor are unaffected — this change only affects the taxonomy term screens.

---

## 4. Known Issues / Backlog (from review)

Severity is judgement-based. Items marked ✅ were fixed; the remaining ones are open.

### High
- ~~**H1 — Loop swatch preselect URL uses the wrong query key.**~~ ✅ **Obsolete / not a bug.** Loop clicks no longer build or navigate to a URL (changed on 2026-11-03 to an in-place thumbnail swap; see Task Log). Grep of `assets/js/src/swatches.js` for `window.location` / `location.href` / `data-product-url` finds nothing. No code fix needed — do not "restore" the old navigation.
- ~~**H2 — "Select Dropdown" type is non-functional in block/shortcode contexts.**~~ ✅ **Fixed 2026-11-04.** `SelectSwatch` now renders WooCommerce's canonical `name="attribute_<slug>"` with `selected`/`disabled` option state; the front end syncs `.bpaswc-select` ↔ native `<select>` (change handler, disable mirroring, selection sync) and excludes `.bpaswc-select` from native-select lookups. See Task Log (Group 1) and `docs/DECISIONS.md` D-007.

### Medium
- **M1** — *(Fixed on 2026-11-02, see Task Log.)*
- ~~**M2 — `swatch_image` filter can't modify the resolved image.**~~ ✅ **Fixed 2026-11-04.** `ImageSwatch::render()` now passes the resolved image URL as the `FILTER_SWATCH_IMAGE` default and drops the post-filter fallback.
- ~~**M3 — Dead endpoints / localized data.**~~ ✅ **Fixed 2026-11-04.** `VariationHandler` (its never-called admin-AJAX endpoint and `get_variation_matrix()`) was deleted; the front-end payload built by `AssetLoader::get_frontend_data()` no longer localizes the unused `restUrl`/`nonce`/`ajaxUrl`/`ajaxNonce` keys.
- ~~**M4 — Color sanitizers can persist `null`.**~~ ✅ **Fixed 2026-11-04.** `SettingsRegistry::sanitize_settings()` uses `sanitize_hex_color( ... ) ?: $default` for `tooltip_bg_color`, `tooltip_text_color`, `selected_border_color`, and `selected_ring_color`.
- ~~**M5 — Front-end assets load on every request.**~~ ✅ **Fixed 2026-11-04.** `AssetLoader::enqueue_frontend()` now loads only for WooCommerce product/shop views (`is_wc_context()`), or when the queried post content / the active block-theme template embeds the shortcode, our block, or any `woocommerce/*` block (`content_embeds_swatches()` / `block_template_embeds_swatches()` → `blocks_render_swatches()`). Sites rendering swatches elsewhere can force loading via the `beplus_advanced_swatches_for_woocommerce_load_frontend_assets` filter. See `docs/DECISIONS.md` D-012.
- ~~**M6 — Accessibility gaps.**~~ ✅ **Fixed 2026-11-04.** Swatch groups now carry `role="group"` with `aria-labelledby` (the rendered label's `id`) or `aria-label`; each swatch's `aria-label` is the term **name** (was the tooltip text), and a tooltip that adds information beyond the name is linked via `aria-describedby` (a decorative tooltip stays `aria-hidden="true"`). See `docs/DECISIONS.md` D-013.
- ~~**M7 — Per-option term queries.**~~ ✅ **Fixed 2026-11-04.** `SwatchDataProvider` primes the term + termmeta object caches for a group's option set in one `get_terms()` (`prime_terms()`, deduped per distinct taxonomy+slug-set) and memoises resolved terms per `taxonomy|slug` (`resolve_term()`), so loop pages no longer issue a `get_term_by()` + several `get_term_meta()` calls per option.

### Low
- ~~**L1** — `SingleProduct::hide_native_select` (`:166`) can emit a duplicate `style` attribute.~~ ✅ **Fixed 2026-11-04.** The hide style is now merged into an existing `style` attribute instead of appended.
- ~~**L2** — `get_template()` uses `extract()` without `EXTR_SKIP` (`includes/common.php:174`).~~ ✅ **Fixed 2026-11-04.** Now `extract( $args, EXTR_SKIP )`.
- ~~**L3** — `Container::has/get` auto-instantiates any existing class ID (`src/Core/Container.php:49,64-68`).~~ ✅ **Fixed 2026-11-04.** `has()` only reports registered/resolved services; `get()` throws for an unregistered id (PSR-11 compliant).
- ~~**L4** — `blocks/product-swatches/view.js:16` passes a selector to `init()` which ignores arguments.~~ ✅ **Fixed 2026-11-04.** `initBlockSwatches()` now calls `window.bpaswcSwatches.init()` with no argument (the handler is idempotent and binds document-level delegated events).
- ~~**L5** — `readme.txt:5` says `Tested up to: 7.1` (invalid WP version).~~ ✅ **Not a bug 2026-11-04.** The installed WordPress is 7.1.4, so the header is valid.
- ~~**L6** — Duplicate `get_product_config()` in `SwatchDataProvider.php:142` and `ProductEditor.php:352`.~~ ✅ **Fixed 2026-11-04.** `ProductEditor::get_product_config()` is `static` and the single reader; `SwatchDataProvider` delegates to it.
- ~~**L7** — `VariationHandler::get_variation_matrix` reuses `FILTER_SWATCH_DATA` with a different payload shape (`:75`).~~ ✅ **Fixed 2026-11-04.** `VariationHandler` was deleted (see M3).
- ~~**L8** — `Plugin::activate/deactivate` flush rewrite rules though none are registered (`src/Core/Plugin.php:211,220`).~~ ✅ **Fixed 2026-11-04.** No rewrite rules are registered, so the flushes (and the empty `deactivate()` plus its hook) were removed.
- ~~**L9** — `enqueue_admin` loads on any `post.php`/`post-new.php` when screen is null (`AssetLoader.php:135`).~~ ✅ **Fixed 2026-11-04.** The product-page check now requires `$screen` and `$screen->post_type === 'product'`.
- ~~**L10** — Sass `@import` deprecation warnings (migrate to `@use`).~~ ✅ **Fixed 2026-11-04.** Every `assets/scss/*` partial now uses `@use` (with `@use 'variables' as *` / `@use 'mixins' as *` where needed) and `swatches.scss` `@use`s its parts; the build emits no deprecation warnings and the compiled CSS is byte-identical.
- ~~**L11** — No `index.php` stubs in code directories.~~ ⛔ **Declined 2026-11-04.** Stubs were briefly added then **reverted** at the user's request: their in-house plugins published on WordPress.org do not ship `index.php` stubs, and the protection is marginal (it only prevents directory listing on misconfigured servers; it does not stop direct file access, and every PHP file already exits on `! defined( 'ABSPATH' )`). See `docs/DECISIONS.md` D-011.

---

## 5. Conventions & Repo Layout (quick reference)

- PSR-4 namespace `BeplusAdvancedSwatchesForWoocommerce\` → `src/`.
- **Never hand-edit compiled files.** Edit sources, then build:
  - Front-end JS: `assets/js/src/swatches.js` → `assets/js/swatches.js`
  - Admin JS: `admin/js/src/settings.js` → `admin/js/settings.js`
  - Front-end SCSS: `assets/scss/*` → `assets/css/swatches.css`
  - Admin SCSS: `admin/scss/*` → `admin/css/admin.css`
- Hooks are named as constants on `src/Core/HookManager.php`.
- Requirements: PHP ≥ 7.4, WordPress ≥ 6.5, WooCommerce active.
- Templates are overridable from `your-theme/beplus-advanced-swatches-for-woocommerce/`.

## 6. Open Requests (awaiting user)
- **Groups 1–4 fixed** (all four audited groups are complete in the working tree; G1/G2 committed in `c270f73`, G3+G4 uncommitted pending review/commit).
  - Group 1 (correctness): H2, M2, M4 — H1 closed as obsolete; custom-attribute-label finding disproven.
  - Group 2 (behaviour): block/shortcode **display-only**, `loop_lazy_load` scoped to loops, dead product-wide overrides removed, theme `swatch-item.php` inline size, L1, L2.
  - Group 3 (cleanup/housekeeping): M3 + L7, L3, L5 (closed — not a bug), L6, L8, L9, uninstall hardening. L11 declined — see `docs/DECISIONS.md` D-011.
  - Group 4 (perf/a11y/tooling): M5 (asset scoping), M7 (term-query priming/memoisation), M6 (a11y `role="group"`/`aria-label`/`aria-describedby`), L10 (Sass `@use`), L4 (block `init()` arg). See `docs/DECISIONS.md` D-012/D-013.
- **No audited items remain open.** Next step is the user's call: review/commit the working tree (G3+G4) or start new work.
- Committed production assets are current (G1/G2 built and committed in `c270f73`). G3 made no JS/SCSS source changes; G4 only changed SCSS (`@use`) and produced byte-identical compiled CSS, so no compiled-asset output changed. `npm run build` (production) was run and succeeds with zero warnings.
