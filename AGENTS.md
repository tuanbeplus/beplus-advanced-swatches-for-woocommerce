# AGENTS.md — Working Log & Notes for AI Agents

> Shared working memory for AI coding agents (and humans) on this plugin.
> **Append-only.** Never delete or rewrite past entries — add new dated entries at the bottom of the Task Log.
> Last updated: **2026-11-02** by **deepseek-v4-flash**.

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

---

## 4. Known Issues / Backlog (from review — NOT yet fixed)

Severity is judgement-based. Fix order suggestion: **H1 → H2 → M2/M4 → rest.**

### High
- **H1 — Loop swatch preselect URL uses the wrong query key.** `LoopSwatches.onClick` in `assets/js/src/swatches.js` builds `?<attribute>=<value>` using the raw attribute name (e.g. `pa_color`), but WooCommerce only reads `attribute_<slug>` (see `woocommerce/includes/wc-template-functions.php:3732`). The single-product path compensates (`src/Frontend/SingleProduct.php:79-83`) but the loop path does not. **Fix:** prefix with `attribute_` when building the loop URL.
- **H2 — "Select Dropdown" type is non-functional in block/shortcode contexts.** `src/Swatches/Types/SelectSwatch.php:48-73` renders `<select class="bpaswc-select" data-attribute="…">` with **no `name`** and no JS wiring, while front-end `hideNativeElements()` hides the real WooCommerce `<select>` for every `.bpaswc-swatch-group`. **Fix:** either sync `.bpaswc-select` → native select, or skip hiding for `--select` groups. (Single-product page is unaffected — `SingleProduct.php:62` returns the native dropdown.)

### Medium
- **M1** — *(Fixed on 2026-11-02, see Task Log.)*
- **M2 — `swatch_image` filter can't modify the resolved image.** `src/Swatches/Types/ImageSwatch.php:58` passes an always-empty `$image` to `FILTER_SWATCH_IMAGE`; real value only applies at line 60. Pass the resolved URL as the filter default.
- **M3 — Dead endpoints / localized data.** `src/Frontend/VariationHandler.php` AJAX endpoint (registered at `:34-35,83-94`) is never called; `src/Core/AssetLoader.php:101-104` localizes unused `restUrl`/`nonce`/`ajaxUrl`/`ajaxNonce`.
- **M4 — Color sanitizers can persist `null`.** `src/Settings/SettingsRegistry.php:196-197,234,242` — non-empty invalid hex → `sanitize_hex_color()` returns `null`. Use `?: $defaults[...]`.
- **M5 — Front-end assets load on every request.** `src/Core/AssetLoader.php:35-56` sets `$should_load = true` globally. Consider gating on product/shop/block presence.
- **M6 — Accessibility gaps.** Swatch groups lack `role="group"`/`aria-labelledby` (`templates/swatch-group.php:34-42`); tooltip not linked via `aria-describedby` (`src/Swatches/Tooltip.php:41`).
- **M7 — Per-option term queries.** `src/Swatches/SwatchDataProvider.php:262-271` does `get_term_by()` + multiple `get_term_meta()` per option/attribute.

### Low
- **L1** — `SingleProduct::hide_native_select` (`:166`) can emit a duplicate `style` attribute.
- **L2** — `get_template()` uses `extract()` without `EXTR_SKIP` (`includes/common.php:174`).
- **L3** — `Container::has/get` auto-instantiates any existing class ID (`src/Core/Container.php:49,64-68`).
- **L4** — `blocks/product-swatches/view.js:16` passes a selector to `init()` which ignores arguments.
- **L5** — `readme.txt:5` says `Tested up to: 7.1` (invalid WP version).
- **L6** — Duplicate `get_product_config()` in `SwatchDataProvider.php:142` and `ProductEditor.php:352`.
- **L7** — `VariationHandler::get_variation_matrix` reuses `FILTER_SWATCH_DATA` with a different payload shape (`:75`).
- **L8** — `Plugin::activate/deactivate` flush rewrite rules though none are registered (`src/Core/Plugin.php:211,220`).
- **L9** — `enqueue_admin` loads on any `post.php`/`post-new.php` when screen is null (`AssetLoader.php:135`).
- **L10** — Sass `@import` deprecation warnings (migrate to `@use`).
- **L11** — No `index.php` stubs in code directories.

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
- User has not yet chosen which review items in §4 to implement.
- Outstanding housekeeping: run `npm run build` to restore production assets (dev watcher has left development builds committed as uncommitted changes).
