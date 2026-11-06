# AGENTS.md — Working Log & Notes for AI Agents

> Shared working memory for AI coding agents (and humans) on this plugin.
> **Append-only.** Never delete or rewrite past entries — add new dated entries at the bottom of the Task Log.
> Last updated: **2026-11-06** by **deepseek-v4.1-flash**.

---

## 0. How to use this file

1. **Read this file first** before making changes — it records environment gotchas, conventions, and what previous agents did.
2. After completing a task, add a new entry under [Task Log](#3-task-log) using the template in §2.
3. If you discover a new environment/tooling trap, add it to [Environment & Tooling Gotchas](#1-environment--tooling-gotchas).
4. If you change a build artifact (compiled CSS/JS), say so explicitly in your entry.
5. Keep entries short and factual: what changed, which files, why, how it was verified.
6. **During active development, keep `npm run dev` (webpack watch) running; do not run `npm run build` per change.** `build` is for releases only — run it when the user explicitly asks, right before committing. Likewise, do not `git commit` or `git push` unless asked. Leave changes in the working tree for review; the user triggers build/commit/push themselves (e.g. from Cursor). Note: the dev watcher rewrites the committed compiled assets with **development** builds (unminified + `.map`), so a production `npm run build` is required before the changes are committed/released.
7. **Task-scoped instructions live in `.agents/skills/<id>/SKILL.md`** and follow the open Agent Skills standard (YAML frontmatter + `SKILL.md`). The same files are reachable from OpenCode through the symlink `.opencode/skills → ../.agents/skills`, and Cursor/Warp scan `.agents/skills/` natively, so there is a single copy. Load the matching one with the `skill` tool: `bpaswc-workflow` (rules before starting/finishing any task), `bpaswc-architecture` (where code lives), `bpaswc-assets-build` (build/lint/compiled assets), `bpaswc-verify` (DB, Chrome/CDP, honest reporting), `bpaswc-woocommerce-contracts` (variation interaction, availability, gallery, display-only, loop). This file stays authoritative — if a skill disagrees, fix the skill.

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

### 1.4 Sass modules (`@use`, not `@import`)
- Every partial under `assets/scss/` uses `@use`; the `@import` migration finished on 2026-11-04 (task-log L10) and the build emits **no** deprecation warnings.
- Do not reintroduce `@import`. A partial that needs shared tokens starts with `@use 'variables' as *;` and/or `@use 'mixins' as *;`; `swatches.scss` `@use`s its parts.
- Theme values reach CSS as `--bpaswc-*` custom properties emitted by `StylingModule`, so a settings change needs no rebuild.

### 1.5 PHP tooling
- `composer` dev deps (`phpcs`, WPCS) are **not installed** (`vendor/` absent) → `composer run lint` (phpcs) is unavailable until `composer install` is run.
- `php -l` (PHP 8.3 CLI here) is available for a quick syntax check on all PHP files.

### 1.6 Runtime / manual testing
- There is **no automated test suite** (no PHPUnit, no JS unit tests, no CI).
- **Browser verification is available and expected** for front-end behaviour: Chrome headless + CDP against the local site. The full recipe (launch Chrome, Node/CDP probe, what to dump, honest reporting) is the `bpaswc-verify` skill — use it instead of reasoning from source when a claim matters.
- Cheapest triage first: `curl` the product page and inspect the rendered classes. Class missing in the HTML ⇒ PHP bug (`SwatchDataProvider` / `SwatchRenderer` / `StylingModule`). Class present in HTML but gone in the browser ⇒ `assets/js/src/swatches.js`.
- No vision: see §1.7.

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

### 2026-11-04 — Fix: block Product Gallery hid the first product image when selecting a later variation
- **Agent:** deepseek-v4-flash
- **Goal:** User report (single-product page): "clicking later swatch items hides the first image; clicking the first swatch shows it again."
- **Reproduced (not guessed):** Drove local Chrome headless over CDP against `http://beplus-plugins.local/product/custom-edition-ps5-controller/` and inspected the gallery DOM. Active theme `twentytwentyfour` renders the **block** Product Gallery (`wp-block-woocommerce-product-gallery`), so the classic FlexSlider path is unused. Initial state: 7 images visible (`imageData: [1442,1445,1444,1443,1446,1447,1448]`). After clicking the Dark Red / Black / Green Camo swatches, image **1442** (the product featured image, which is also the White variation image) got `hidden` + `display:none` on both `.wc-block-product-gallery-large-image__wrapper` and `.wc-block-product-gallery-thumbnails__thumbnail`. Clicking White again restored it. The plugin's own JS/CSS/SCSS contains no gallery code — the click only syncs the native `<select>`, exactly like WooCommerce's own dropdown.
- **Root cause (WooCommerce core, no filter):** `ProductGalleryUtils::build_variation_gallery_entry()` builds each variation's `image_ids` as "variation featured image + parent gallery **extras**", where the extras are `array_diff( $parent_gallery_ids, [ $parent_featured_id ] )` — the parent featured image is intentionally dropped. The block gallery's Interactivity store (`setImageData`) then adopts those ids and its `toggleImageVisibility` directive hides every gallery element whose `data-image-id` is not in the list. So `1442` disappears until the default (White) variation is selected again.
- **Changed:**
  - `src/Frontend/SingleProduct.php` — added `preserve_gallery_images( string $block_content, array $block )`, hooked to `render_block` (registered only when single-product swatches are enabled). For `woocommerce/product-gallery` it reads `wp_interactivity_config( 'woocommerce' )` and merges the product-level `image_ids` into every variation's `image_ids` (variation image first, then any missing product image, de-duplicated, `0` placeholders skipped), then writes the config back. The variation `image_id` is untouched, so the large image still swaps to the selected variation's image; every product image stays in the thumbnails.
  - `docs/ARCHITECTURE.md` — added step 7 to the single-product request flow; `docs/DECISIONS.md` — added **D-014**; `docs/TODO.md` — recorded completion.
- **Verification:** `php -l src/Frontend/SingleProduct.php` clean. Re-ran the CDP probe after the fix: the embedded config now shows e.g. `1407 image_ids=[1444,1445,1443,1446,1447,1448,1442]` and `1433 image_ids=[1442,1445,1444,1443,1446,1447,1448]`. Clicking Dark Red → Black → Green Camo → White kept **0 hidden large images and 0 hidden thumbnails (7 visible)** at every step, with `firstVisibleLarge` = the variation image (1444 / 1445 / 1446 / 1442). No browser-automation screenshot comparison was needed; DOM state is authoritative.
- **Notes / follow-ups:** No JS/SCSS changed, so no asset rebuild was needed and the dev watcher produced no new compiled output. The fix only touches the **block** gallery: classic FlexSlider galleries never hide thumbnails, and pages without the block config are untouched. WooCommerce provides no filter for this data, so the workaround edits the Interactivity API config after the block renders (still mutable until the footer data is printed); if WooCommerce later adds a filter, switch to it (see D-014).

### 2026-11-05 — Follow-up: keep the gallery's original order (featured image first)
- **Agent:** deepseek-v4-flash
- **Goal:** User feedback on the gallery fix above: the first image no longer disappears, but it was appended to the **end** of the gallery. It must stay in its original first position.
- **Cause:** The first version merged as `array_merge( $variation_image_ids, $product_image_ids )` — i.e. the variation image first, product-only images appended — so the featured image (1442) moved to the end of the thumbnail order.
- **Changed:** `src/Frontend/SingleProduct.php` — `preserve_gallery_images()` now merges as `array_merge( $product_image_ids, $variation_image_ids )`, so the product gallery keeps its original order and only variation images that are not already in the gallery are appended. The docblock was updated to explain that the large image still swaps because the block gallery scrolls to the variation's own `image_id` (tracked separately), not because of list order. `docs/DECISIONS.md` (D-014), `docs/ARCHITECTURE.md`, `docs/TODO.md` updated to the new wording.
- **Verification:** `php -l src/Frontend/SingleProduct.php` clean. CDP/Chrome check on product 1399: after clicking Dark Red / Black / Green Camo / Brown the thumbnail and large-image order stayed `[1442,1445,1444,1443,1446,1447,1448]` (1442 first, as originally rendered), **0** hidden large images / **0** hidden thumbnails, the active thumbnail matched `current-image` (1444 / 1445 / 1446 / 1448), and the large image in view at the container centre was the selected variation image. Same result on product 1450 (order `[495,1487,1469,1467]` preserved, active/in-view = selected).
- **Notes / follow-ups:** Product 1419 could not be re-tested end-to-end because its data is currently inconsistent: `pa_material` taxonomy terms are now Leather/Suede/Canvas (`term_id` 172-174) while `data-product_variations` still uses `blue`/`dark-red`/`yellow`, so WooCommerce renders an empty material dropdown and no variation can be found. That is a site-data mismatch (terms replaced after the variations were saved), not a plugin regression — the earlier run of the same page (before the terms changed) auto-selected and swapped correctly. No JS/SCSS changed → no build.

### 2026-11-05 — Fix: out-of-stock swatches showed no visual difference on the front end
- **Agent:** deepseek-v4-flash
- **Goal:** User report: variations with "Manage stock" enabled and quantity 0 (White and Green Camo of product 1399) looked identical to purchasable swatches on the single-product page.
- **Diagnosis (measured, not guessed):** The server side was already correct — `SwatchDataProvider::build_variation_index()` marks the option `in_stock=false` and `get_option_availability()` sets `disabled=true`, so `curl` of the page showed `bpaswc-swatch-item--disabled bpaswc-swatch-item--out-of-stock` + `aria-disabled="true"` + `tabindex="-1"` on White/Green Camo. A Chrome headless/CDP DOM dump showed **both classes missing** after JS ran, because `syncAvailability()` rebuilt availability purely from `<option disabled>` — and WooCommerce's variation script does **not** disable out-of-stock options. Side effect: `autoSelectFirst()` then preselected the out-of-stock White variation and the page landed on "Out of stock".
- **Changed:**
  - `assets/js/src/swatches.js` — added `captureAvailabilitySnapshot()` (stores the server-rendered state once per swatch as `data-bpaswc-static-disabled` / `data-bpaswc-static-oos`); `syncAvailability()` now computes `disabled = static_disabled || !dropdown_available` and `out-of-stock = static_oos || !dropdown_available`, so the native select can only **add** disabled state and never clears what the server rendered. The JS docblock explains the WooCommerce behaviour that caused the bug.
  - `src/Styling/StylingModule.php` — `get_css()` now supports all four "Out of stock" styles: `cross` (stylesheet default), `blur` (`filter:blur(2px)` **and** `::before{content:none}` so the cross line no longer sits on top of the blur), `hide` (`display:none`), `none` (`opacity:1` + `::before{content:none}` — previously the cross line and dimming were still applied).
  - `assets/scss/_states.scss` — removed the dead `.bpaswc-swatches--blur .bpaswc-swatch-item--out-of-stock::before` rule (that wrapper class is never rendered; the suppression is now emitted by `StylingModule`). Replaced with an explanatory comment.
  - `assets/js/swatches.js`, `assets/js/swatches.asset.php`, `assets/css/swatches.css` — regenerated by the running `npm run dev` watcher (**development** mode; `npm run build` still required before commit/release).
  - `docs/DECISIONS.md` (D-015), `docs/ARCHITECTURE.md` (single-product flow step 6), `docs/TODO.md` — documented the "server availability is authoritative" rule.
- **Verification:** `eslint` clean (`assets/js/src/swatches.js`), `stylelint` clean (`assets/scss/_states.scss`), `php -l` clean (`StylingModule.php`). Chrome headless + CDP against `product/custom-edition-ps5-controller` (site setting `out_of_stock_style=blur`, opacity 0.4): White and Green Camo now have `--disabled` + `--out-of-stock`, `aria-disabled="true"`, `tabindex="-1"`, computed `filter:blur(2px)`, `opacity:0.4`, `pointer-events:none`, and `::before` content `none` (no double cross); clicking White does nothing; auto-select now picks **Dark Red** (first in-stock) and the page shows "58 in stock". The shop page shows the same two swatches blurred/dimmed. Temporarily flipping the setting confirmed the other styles: `cross` → computed `::before` content `""` with the grey strike-through line; `none` → `opacity:1`, no blur, no cross line. The setting was restored to `blur` afterwards (`set-oos-style.php show` → `blur`). Also unit-tested `StylingModule::get_css()` with a `pre_option_` override: `cross` emits no OOS rule, `blur`/`none` emit the `::before{content:none}` suppression, `hide` emits `display:none`.
- **Notes / follow-ups:** Only swatches present in the dropdown's option list get the snapshot; groups without a native select (loop cards, block/shortcode previews) keep the server markup untouched, which is why the loop already looked right server-side. The snapshot is captured lazily on the first `syncAvailability()` pass, so injected markup (e.g. loop AJAX) still snapshots its own server state. If a future feature re-enables stock without a page reload, the snapshot must be updated explicitly. **No browser automation for the `hide` style** (it is a plain `display:none`); not verified inside the block/shortcode preview, which is display-only anyway.

### 2026-11-05 — Removed the blur from out-of-stock swatches (dim-only)
- **Agent:** deepseek-v4-flash
- **Goal:** User feedback: "remove `filter: blur` from the disabled styles, it doesn't look good."
- **Changed:**
  - `src/Styling/StylingModule.php` — the `blur` case in `get_css()` no longer emits `filter:blur(2px)`; it now only emits `.bpaswc-swatch-item--out-of-stock::before{content:none;}` so the swatch is dimmed (via the existing `--bpaswc-oos-opacity` custom property) without the blur or the cross line. The `blur` settings **key is kept** (no data migration needed) and a comment records that it is a legacy name for the dim-only style.
  - `src/Settings/SettingsRegistry.php` — the option label changed from "Blur & dim opacity" to "Dim opacity only" (same `blur` value).
  - `assets/scss/_states.scss` — comments now describe the cross line as suppressed for the "dim" / "none" styles (no blur mention). Comment-only change.
  - `readme.txt` — feature bullet now says "dimmed, crossed out, or hidden" instead of "dimmed, blurred, or crossed out".
  - `docs/DECISIONS.md` (D-015), `docs/TODO.md` — documented that the blur filter was intentionally removed and must not be reintroduced.
- **Verification:** `php -l` clean on both changed PHP files; `eslint`/`stylelint` clean (no JS change; SCSS change is comments only). Chrome headless + CDP on `product/custom-edition-ps5-controller` (site setting still `blur`): White and Green Camo now compute to `filter: none`, `opacity: 0.4`, `::before` content `none`, `pointer-events: none`, `aria-disabled="true"`, `tabindex="-1"`; purchasable swatches stay `filter: none`, `opacity: 1`. Auto-select still picks Dark Red ("58 in stock"). The shop page shows the same two swatches dimmed only.
- **Notes / follow-ups:** No compiled JS changed; the dev watcher rewrote `assets/css/swatches.css` because the SCSS source changed (comments only). `npm run build` is still required before committing/releasing. The `blur` value is now semantically "dim only" — if the option is ever renamed, add a migration that maps `blur` → the new key.

### 2026-11-05 — Cross-group swatch availability (dim options that cannot combine)
- **Agent:** deepseek-v4-flash
- **Goal:** User report: for a sneaker product, choosing a material should dim the sizes that do not exist (or are out of stock) for that material — e.g. material `Canvas` has no purchasable `42`/`43` — but the size swatches stayed fully active.
- **Diagnosis (reproduced on product 1489 "Everyday Court Sneakers"):** `Leather` only has variations for sizes `40`/`41`. Clicking `Leather` made WooCommerce **remove** the `42`/`43` `<option>` nodes from the size `<select>` (`new_attr_select.find('option:gt(0):not(.attached)').remove()` in `add-to-cart-variation.js`), and the old `syncAvailability()` skipped any swatch whose value was absent from the select — so those swatches never changed. The complementary case (combination exists but is out of stock) was equally broken: WooCommerce keeps such `<option>`s **enabled** (it only disables options with no active variation), so the dropdown state alone can never express "no stock for this combination".
- **Changed:**
  - `assets/js/src/swatches.js` —
    - Added `getVariationData( $form )` (reads `$form.data('product_variations')`, with a `data-product_variations` JSON fallback), `getChosenAttributes( $form )` and `resolveOptionAvailability( variations, attribute, chosen )`. The resolver follows WooCommerce's matching rules (other attributes constrain the match, an unselected attribute is ignored, an empty variation value means "any") and additionally requires `is_in_stock`, `is_purchasable` and `variation_is_active`.
    - Rewrote `syncAvailability()` to combine the payload result with the dropdown's own state (a value with no `<option>` is unavailable, covering WooCommerce's option removal), and to mirror the result onto both the swatches and the enhanced `.bpaswc-select` options. `--disabled` is applied for combination-unavailable options; `--out-of-stock` remains driven only by the server snapshot from `captureAvailabilitySnapshot()`.
  - `assets/js/swatches.js`, `assets/js/swatches.asset.php` — regenerated by the running `npm run dev` watcher (**development** mode; `npm run build` still required before commit/release).
  - `docs/DECISIONS.md` (D-016), `docs/ARCHITECTURE.md` (single-product flow step 6), `docs/TODO.md` — documented the two-source availability model.
- **Verification:** `eslint` clean on `assets/js/src/swatches.js`. Chrome headless + CDP on `product/everyday-court-sneakers`:
  - Click `Leather` → size swatches `42`/`43` get `--disabled` (and the native size select only offers `40`/`41`); click `Canvas` or `Suede` → `42`/`43` become active again.
  - Reverse direction: with `Canvas` selected, clicking size `42` or `43` disables the `Leather` swatch; clicking `40`/`41` re-enables it.
  - Stock case: temporarily set variations 1549/1550 (`Canvas` + `42`/`43`) to `outofstock`, reloaded, and clicking `Canvas` dimmed `42`/`43` while the native options stayed enabled; stock status was restored to `instock` afterwards (`toggle-stock.php show` → `instock`).
  - No false positives on product 1450 (`color` × `pa_size`, full 4×4 matrix): selecting any colour left every size active and vice versa.
  - Product 1399 unchanged: `White`/`Green Camo` still disabled + out-of-stock, auto-select still lands on `Dark Red` ("58 in stock"). Shop loop unchanged (2 of 17 swatches dimmed).
- **Notes / follow-ups:** Combination-unavailable options are dimmed only (no cross/blur/hide) by design — the "Out of stock" style stays reserved for genuinely out-of-stock options, per the user's "mờ đi" request. The payload is cached per form via jQuery `data()`; if a future feature swaps variations without reloading the page, that cache must be refreshed. Product 1419 remains untestable (its `pa_material` variations still reference removed `blue`/`dark-red`/`yellow` terms) — site data issue, not a regression.

### 2026-11-06 — Added project skill files for future AI agents
- **Agent:** deepseek-v4.1-flash
- **Goal:** Make later AI models read and follow this project's rules automatically, instead of re-deriving them each session.
- **Changed:**
  - `.opencode/skills/bpaswc-workflow/SKILL.md` — **new.** Mandatory workflow: read `AGENTS.md` first, inspect `git status` and never revert the user's edits, edit sources only, never build/commit/push unless asked, keep the dev watcher running, append the task log, sync `docs/`, report honestly in Vietnamese.
  - `.opencode/skills/bpaswc-architecture/SKILL.md` — **new.** Boot flow, module responsibility table, single-product data flow, "where to change what" table, persisted meta/option keys, template overrides.
  - `.opencode/skills/bpaswc-assets-build/SKILL.md` — **new.** Source→compiled map, `npm run dev` vs `npm run build` (production only on request), the broken `node_modules/.bin` workaround, PHPCS unavailability, `@use` SCSS convention, localize arrays, `.distignore` packaging, pre-handoff checklist.
  - `.opencode/skills/bpaswc-verify/SKILL.md` — **new.** Local MySQL socket discovery, `wp-load.php` bootstrap scripts, `curl` static-HTML triage (server vs JS bug), the Chrome headless + CDP probe recipe, what DOM/CSS to dump, test products table, and the no-vision/honest-reporting rules.
  - `.opencode/skills/bpaswc-woocommerce-contracts/SKILL.md` — **new.** Native `<select>` contract, the WooCommerce event table (incl. the `reset_data` partial-selection trap), the three-source availability model (server snapshot → dropdown → `data-product_variations`), the out-of-stock style matrix, selection/auto-select/clear rules, display-only previews, loop behaviour, the block gallery workaround, and a pre-change checklist.
  - `AGENTS.md` — added §0 item 7 pointing at the skills (this file stays authoritative).
  - `docs/AI_CONTEXT.md` — added a "Project skills" table (id → when to load) and a "Build timing (single rule)" section.
  - `docs/CONTRIBUTING.md`, `docs/PROJECT_RULES.md` — reconciled contradictory build wording: they previously said to run `npm run build` after every JS/SCSS change; they now defer to `AGENTS.md` (watcher during development, production build only on request before commit/release).
  - `.distignore` — added `.opencode` so the skills directory is not shipped in the plugin zip.
- **Verification:** Read back each new `SKILL.md` and confirmed the YAML frontmatter (`name` + `description`) is valid and that all four/five skills were advertised by OpenCode as available to the `skill` tool (ids = directory names). Paths and commands inside the skills were checked against the repo (module list, `HookManager` constants, `webpack.config.js` entries, `package.json` scripts, `.distignore`, the `syncAvailability`/`isDisplayOnly`/`captureAvailabilitySnapshot` functions, and the Local socket path). **No PHP/JS/SCSS source was changed, so no lint or build was required and no compiled asset changed.**
- **Notes / follow-ups:** Skills are intentionally concise and cross-referenced rather than duplicating `AGENTS.md`; if the two disagree, `AGENTS.md` wins and the skill should be corrected. `.opencode/` is not git-ignored, so it can be committed with the next change set — but nothing was committed here. Re-run the skill list after adding a new skill to confirm discovery.

### 2026-11-06 — Moved skills to the portable `.agents/skills/` (Cursor + Warp + OpenCode)
- **Agent:** deepseek-v4.1-flash
- **Goal:** User works in Warp, OpenCode and Cursor (rarely Antigravity, never Claude Code). Ask: does `.opencode/` work for those other tools? It does not — so make one copy of the skills that all of them can read.
- **Research (docs, not guesses):**
  - Warp — project skills are discovered from `.agents/skills/` (recommended), `.warp/skills/`, `.claude/skills/`, `.codex/skills/`, `.cursor/skills/`, `.github/skills/`; project **rules** are `AGENTS.md` (with `WARP.md` still supported, `WARP.md` winning when both exist; filename must be uppercase). Source: `docs.warp.dev/agents/capabilities/skills.md`, `rules.md`.
  - Cursor — Agent Skills are discovered from `.agents/skills/`, `.cursor/skills/` (plus the `~/.agents` / `~/.cursor` user-level equivalents), and `AGENTS.md` is read at the root **and in nested subdirectories** as a simpler alternative to `.cursor/rules`. Source: `cursor.com/docs/skills.md`, `cursor.com/docs/context/rules`.
  - OpenCode — only `.opencode/skills/<id>/SKILL.md`.
- **Changed:**
  - `mv .opencode/skills .agents/skills` — the five skills now live in the open-standard path. Content unchanged.
  - `.opencode/skills` — replaced the directory with a **relative symlink** to `../.agents/skills`, so OpenCode keeps discovering the identical files and there is only one copy to edit.
  - `AGENTS.md` §0 item 7 and `docs/AI_CONTEXT.md` "Project skills" — describe the new location, the symlink and which tools read it natively.
  - `.distignore` — now excludes both `.opencode` and `.agents`.
- **Verification:** `find .agents -name SKILL.md` lists all five; `head` through the symlinked path reads the real file; the OpenCode `skill` tool loaded `bpaswc-workflow` from
  `.../.opencode/skills/bpaswc-workflow` after the move (reported base directory was the symlinked path), proving OpenCode follows the symlink. Not verifiable from here: Cursor/Warp scanning the new path (their own docs state `.agents/skills/` is supported, but no UI run was performed). No PHP/JS/SCSS changed → no lint, no build, no compiled asset change.
- **Notes / follow-ups:** No `.cursor/rules/*.mdc` and no `WARP.md` were added — both tools already read the root `AGENTS.md`, and the skills are picked up from `.agents/skills/`, so extra rule files would only create a second place to keep in sync. Antigravity was **not** verified (docs uncertain); if it turns out to ignore both `AGENTS.md` and `.agents/skills/`, add its own rules file then. Windows checkouts would need symlink support enabled (`mklink` / developer mode) or a copy of the skills into `.opencode/skills`.

### 2026-11-06 — Documentation review + "update all" fixes (docs only)
- **Agent:** deepseek-v4.1-flash
- **Goal:** Review every agent-facing Markdown file (`AGENTS.md`, `docs/*`, the five skills, `BUILD_PLAN.md`) for wrong / missing / redundant content, then apply **all** proposed fixes (groups A–D).
- **Diagnosis (what was actually wrong):**
  - `AGENTS.md` header still said 2026-11-05 / deepseek-v4-flash; §1.4 claimed the Sass `@import` migration was still pending; §1.6 claimed "no browser automation is set up"; §6 claimed G3+G4 were uncommitted and that production assets were current.
  - `docs/ROADMAP.md` was entirely stale: every "near term" item was already fixed/obsolete and `index.php` stubs (L11) were listed as work while actually **declined**.
  - `docs/ARCHITECTURE.md` drew a non-existent "variation helper" in the boot tree and described `_bpaswc_swatch_config` as if `type`/`shape`/`size`/`loop` were top-level keys.
  - `docs/DECISIONS.md` D-010 referenced a non-existent `Plugin::register_services()`; D-015 did not cross-reference the newer D-016.
  - Skills: architecture listed `GET /swatch/{product}` (real route is `GET /swatches/{product_id}`); verify's DB snippet used `getenv("SOCK")` without exporting the variable; contracts claimed a wrong relative path parenthetical.
  - `docs/TODO.md` had no note that product 1419 is broken **site data**, and "Completed recently" was not in date order.
  - `BUILD_PLAN.md` (1626 lines) was still presented as an AI spec while pointing at a non-existent guide and describing removed hover behaviour.
- **Changed (docs only — no PHP/JS/SCSS, no compiled assets):**
  - `AGENTS.md` — header date/agent; §1.4 rewritten as the Sass-modules rule; §1.6 rewritten (no automated tests, but Chrome/CDP verification is expected, plus `curl` triage and a pointer to `bpaswc-verify`); §4 collapsed into a compact closed-item table; §5 gained skills / `docs/` / verification pointers; §6 rewritten to the real state (all audited items closed, dirty tree warning, dev-build warning, "next step is the user's call").
  - `docs/ROADMAP.md` — fully rewritten: current shipped state, six next candidates, an "explicitly rejected" list, and a release checklist.
  - `docs/ARCHITECTURE.md` — removed "variation helper"; documented the real `_bpaswc_swatch_config` shape (`attributes.<attr>.{type,shape,size,loop,terms}`) and the ignored legacy keys; added an "Availability and out-of-stock styles" section with the two-signal table and the `cross`/`blur`(dim)/`hide`/`none` matrix.
  - `docs/DECISIONS.md` — D-010 now names `register_core_services()` / `register_services_from_filter()`; D-015 now links to D-016.
  - `docs/TODO.md` — added "Known site-data issues (NOT plugin bugs)" (product 1419 removed terms, product 1450 corrupt meta); "Completed recently" reordered newest-first and grouped by audit pass, with an explicit note on why groups stay together.
  - `docs/AI_CONTEXT.md` — "Important current state" refreshed (no open audited issues, load-bearing JS functions, display-only/loop contracts, dirty-tree and build warnings, verify-don't-assume rule); project-skills text now names `.agents/skills/`.
  - `docs/PROJECT_RULES.md` + `docs/CONTRIBUTING.md` — de-duplicated: PROJECT_RULES is now normative constraints (with an "explicitly rejected" table), CONTRIBUTING is the workflow/commands/checks doc; each links to the other instead of repeating.
  - `BUILD_PLAN.md` — added a prominent **HISTORICAL DOCUMENT — DO NOT FOLLOW** banner listing its known staleness (missing guide, hover, pre-gallery/OOS/display-only) and pointing at the authoritative sources.
  - `.agents/skills/bpaswc-architecture` — corrected the REST route to `GET /swatches/{product_id}`.
  - `.agents/skills/bpaswc-verify` — DB snippet now `export SOCK=...` so `getenv("SOCK")` works.
  - `.agents/skills/bpaswc-woocommerce-contracts` — removed the wrong "resolve from the plugin dir: ../../woocommerce/..." parenthetical.
- **Verification:** `grep` confirms no remaining `register_services()`, "variation helper", `GET /swatch/`, "No browser automation set up", `c270f73`, "G3+G4 uncommitted" or `BEPLUS_PLUGIN_REVIEW` references in `docs/`, `AGENTS.md` or `.agents/skills/`. Decision cross-references re-checked against the actual `D-0xx` headings (M2 no longer points at D-006). No source or compiled asset changed, so no lint or build was run; the OpenCode `skill` tool still discovers all five skills through the `.opencode/skills` symlink.
- **Notes / follow-ups:** `AGENTS.md` §4 stays as a table on purpose: new *open* findings must go to `docs/TODO.md` and the Task Log, not back into §4. The dev watcher was **not** running during this pass and the compiled assets in the tree are development builds — run `npm run build` before any commit. `.agents/` and `.opencode/` are still untracked; nothing was committed.

### 2026-11-06 — Read-only "Swatch Overview" admin screen
- **Agent:** deepseek-v4.1-flash
- **Goal:** Give admins one place to see every configured swatch — global attribute terms *and* product-specific swatches (including custom attributes like `edition`, which have no global UI) — with a link to the real editing screen for each. Explicitly **read-only**: no forms, no inputs, no write path.
- **Changed:**
  - `src/Admin/SwatchOverview.php` — **new module.** Submenu **WooCommerce → Swatch Overview** (`admin.php?page=beplus-advanced-swatches-overview`, capability `manage_woocommerce`). Renders two tables: (1) attribute-term swatches from `wc_get_attribute_taxonomies()` + `get_terms()` + term meta, with a "show terms without swatch data" toggle, attribute filter, search and pagination; (2) product-specific rows, one per **product × attribute**, from `_bpaswc_swatch_config`. Rows show a preview, resolved type, only the non-default overrides, `configured / total` term counts, preview chips, and `stale` (term not in the product's current variation values) / `missing terms` (term not a taxonomy slug) warning badges. Every row links to `get_edit_term_link()` or the product editor with `#bpaswc_swatches_panel`. No nonce/`$_POST`/REST anywhere.
  - `src/Admin/TermMeta.php` — extracted `public static render_preview( $type, $name, $color, $image_id ): string`; `render_term_column()` now delegates to it, so the term list column and the overview always render the same preview.
  - `src/Core/Plugin.php` — `use` import, container `set()` and `boot_registered_modules()` entry for `SwatchOverview`.
  - `src/Core/AssetLoader.php` — `enqueue_admin()` also loads the admin bundle on `woocommerce_page_<slug>` (the overview screen); other screens unaffected.
  - `admin/js/src/settings.js` — added `openDeepLinkedProductTab()`: validates `location.hash` with `/^#[A-Za-z0-9_-]+$/` and clicks the matching `ul.wc-tabs a[href=...]`, so a `#bpaswc_swatches_panel` link opens the Swatches tab instead of General.
  - `admin/scss/admin.scss` — `.bpaswc-overview` block (filters, tables, muted text, warn badges, chips, thumbs/dots).
  - `admin/css/admin.css`, `admin/js/settings.js` — regenerated by the running `npm run dev` watcher (**development** mode; `npm run build` still required before commit/release).
  - `docs/ARCHITECTURE.md` — new "Swatch Overview (read-only)" section (two-source table, filters/pagination, badge semantics, shared preview, deep-link JS), plus boot-tree and source-layout mentions.
  - `docs/DECISIONS.md` — added **D-017** (read-only discovery screen; two tables; product rows are product × attribute; must never grow a save path).
  - `docs/TODO.md`, `docs/AI_CONTEXT.md` — completed entry + primary-entry-point row.
- **Verification:** `php -l` clean on all four changed PHP files; ESLint clean on `admin/js/src/settings.js`; Stylelint clean on `admin/scss/admin.scss`. PHP harness against the live Local DB: table 1 = **8** term rows (the 5 color + 3 image terms with meta — matches DB), table 2 = **7** product×attribute rows; product 1399 `edition` shows `0 / 7 configured`, 1450 `color` shows `Orange Navy Olive Beige` + `4 / 4 configured`, 1489 rows show `Hidden in loop` / `Type only`, and 1419 `pa_material` correctly shows the **`3 missing terms`** badge (its term keys `blue`/`dark-red`/`yellow` are no longer in the taxonomy, so `missing = 3` and `stale = 0` — cross-checked against `get_variation_attributes()`). Admin harness: menu item registered with the right cap, and the admin CSS/JS enqueue on the overview hook but **not** on `edit.php`. Chrome headless loading the real compiled `admin/js/settings.js`: `#bpaswc_swatches_panel` → `clicked:#bpaswc_swatches_panel`; no hash and a bad hash → `not-clicked` (validation works).
- **Notes / follow-ups:** `npm run dev` is running in the background; compiled admin assets are **development** builds, so run `npm run build` before committing/releasing. Nothing was built in production, committed or pushed. Authenticated `wp-admin` login via generated cookies still fails (`reauth=1`), so the page was verified with PHP render/enqueue harnesses plus a standalone Chrome page for the tab-click JS, not a logged-in browser. The two tables are deliberately separate (different sources, different edit targets) — see D-017.

### 2026-11-06 — Swatch Overview polish: settings menu rename, new-tab edits, configured-only product rows
- **Agent:** deepseek-v4.1-flash
- **Goal:** Three user requests: (1) rename the WooCommerce submenu **Advanced Swatches** → **Swatches Settings**; (2) every Edit link on **Swatch Overview** must open in a new tab; (3) the **Product-specific swatches** table must list only setups that are actually configured.
- **Changed:**
  - `src/Settings/SettingsRegistry.php` — `add_settings_page()` now passes **Swatches Settings** for both the page title and the submenu label; the on-page `<h1>` also reads **Swatches Settings** so the screen name matches the menu.
  - `src/Admin/SwatchOverview.php` —
    - Product table now skips any attribute bucket with `configured === 0`, so rows represent only real swatch setups. The dead "0 configured" badge branch was removed; the `N / M configured` line still shows completeness.
    - The product query is now `posts_per_page => -1` + `no_found_rows` and paginates in PHP (`array_slice`), so the summary count and `max_pages` describe the **filtered rows** rather than products. `$total` is now `count( $rows )`.
    - Both Edit links (term table and product table) gained `target="_blank" rel="noopener noreferrer"`.
    - The summary label changed to `%1$d attribute-term swatches and %2$d configured product-specific swatches.` because the second number now counts rows, not products.
  - `docs/ARCHITECTURE.md`, `docs/DECISIONS.md` (D-017), `docs/TODO.md` — reworded to "configured product × attribute", documented the PHP-side pagination and the new-tab Edit links.
  - **No compiled asset changed** (PHP-only edits; the admin JS/SCSS were untouched) → no rebuild needed.
- **Verification:** `php -l` clean on both changed PHP files; ESLint + Stylelint clean. Menu harness against the live DB: `Swatches Settings -> beplus-advanced-swatches-for-woocommerce` and `Swatch Overview -> beplus-advanced-swatches-overview`. Overview harness: table 1 still **8** term rows; table 2 dropped from **7** rows to **1** (only `Men Knitted Polo Sweater #1450 · Color · 4 / 4 configured`), because 1399 `edition`, 1489 ×2, 1450 `pa_size` and 1419 ×2 all have 0 configured terms. `grep -c 'target="_blank" rel="noopener noreferrer"'` → **2** (one per Edit link). Product 1419's stale/missing diagnostics are unaffected for setups that do have data.
- **Notes / follow-ups:** Loading all products with `_bpaswc_swatch_config` is acceptable for an admin diagnostics screen (4 today) and keeps the filtered count honest; revisit with a cached aggregate if it ever grows to thousands. No production build, commit or push.

### 2026-11-06 — Swatch Overview now uses the settings-page layout
- **Agent:** deepseek-v4.1-flash
- **Goal:** User feedback: the Swatch Overview did not follow the settings page's layout/UI.
- **Changed:**
  - `src/Admin/SwatchOverview.php` — `render_page()` restructured to reuse the settings design system: wrapper is `wrap bpaswc-settings bpaswc-overview`; the page now has the same **banner header** (`bpaswc-settings__header` with `swatches-banner.webp`, `__title` "Swatch Overview", `__subtitle` "Every configured swatch in one place.", `__badge` showing `N term swatches · N product swatches`), and each table sits in a `bpaswc-settings__card` with `__card-header` / `__card-title` / `__card-desc`. The old `wp-heading-inline`, `__intro`, `__summary` and `__heading` markup is gone.
  - `admin/scss/admin.scss` — `.bpaswc-overview` block rewritten: filters are now a toolbar strip (`$bpaswc-admin-bg`, 6px radius, taller inputs), tables lose the extra shadow inside cards and share the settings border token, badges/chips use the same radii. Removed the dead `__intro`/`__summary`/`__heading` rules.
  - `admin/js/src/settings.js` — the settings root selector is now `$( '.bpaswc-settings' ).has( '.bpaswc-settings__form' )`, so the settings tab/panel handlers do not bind on the overview page (which shares the class for layout only).
  - `admin/css/admin.css`, `admin/js/settings.js` — regenerated by the running `npm run dev` watcher (**development** mode; production build still required before commit/release).
  - `docs/ARCHITECTURE.md`, `docs/DECISIONS.md` (D-017) — documented the shared design system and the form-guarded settings root.
- **Verification:** `php -l` clean; ESLint + Stylelint clean; watcher rebuilt the CSS/JS (compiled CSS now has `.bpaswc-overview__filters` and **no** `bpaswc-overview__intro`). Layout harness: wrapper/header/banner/title/subtitle/badge/cards all present, 1 header + 2 cards, no `wp-heading-inline`. Chrome headless over the rendered fragment + real `admin.css` computed: header `bg #6d4bc6`, white text, `min-height 180px`, `padding 28px 32px`, 8px radius, banner image applied; title white 22px; badge translucent white with 999px radius; card white, 8px radius; filter bar flex, `#f6f7f7`, 6px radius. Term table still 8 rows, product table still 1 configured row.
- **Notes / follow-ups:** The card padding measured 16px in headless because the viewport was ≤782px (the responsive rule); desktop uses 20px 24px. No production build, commit or push.

### 2026-11-06 — New Multi-Color swatch type
- **Agent:** deepseek-v4.1-flash
- **Goal:** Add a `multicolor` swatch type that holds 2–5 colors with a selectable stripe/pattern layout, as a separate type (not an extension of `color`). Layout configured per attribute with a global default.
- **Changed:**
  - `src/Swatches/ColorPattern.php` — **new.** `layouts()` (vertical/horizontal/diagonal/quad/dots), `MIN_COLORS`/`MAX_COLORS`/`DEFAULT_LAYOUT`, `normalize_colors()` (hex validation, dedupe, cap; accepts array or comma/space string), `normalize_layout()`, `build()` (hard-stop `linear-gradient`, four-slice `conic-gradient` for quad, radial layers for dots). Shared by every surface so the gradient cannot drift.
  - `src/Swatches/Types/MultiColorSwatch.php` — **new.** Type slug `multicolor`, label "Multi-Color Swatch"; emits the gradient inline on `.bpaswc-swatch-item__color`. One color (or just a legacy `color`) degrades to a solid fill.
  - `src/Swatches/SwatchTypeRegistry.php` — registered `MultiColorSwatch`.
  - `src/Swatches/SwatchDataProvider.php` — `resolve_term()` now returns `colors`; `build_term()` accepts the resolved layout and exposes `colors` + `colors_layout`; term overrides honour `colors`; new `resolve_multicolor_layout()` (taxonomy option → global setting → vertical, custom attributes use the global); type whitelists include `multicolor`.
  - `src/Admin/TermMeta.php` — `META_COLORS = 'bpaswc_colors'`; color repeater (2–5 rows, `<template>` for new rows) on add/edit term forms; save through `ColorPattern::normalize_colors()`; `render_preview()` gains a multicolor branch; `get_field_visibility()` shows the repeater only for the multicolor type and keeps tooltips for it.
  - `src/Admin/AttributeConfig.php` — `OPT_ATTR_LAYOUT_PREFIX = 'bpaswc_attr_layout_'`, layout select on add/edit attribute forms, save/delete, and `get_multicolor_layout_for_taxonomy()`.
  - `src/Settings/SettingsRegistry.php` — default `multicolor_layout`, sanitisation (invalid ⇒ default), global multi-color layout select in the General appearance card, `multicolor` added to the default-type options/whitelist.
  - `src/Admin/ProductEditor.php` — `multicolor` in type options/whitelists, `Swatch Colors` column + gradient preview, resolve per-attribute layout, persist `colors` as a sanitised array.
  - `templates/swatch-item.php` — multicolor branch mirroring the renderer.
  - `assets/scss/_swatch-color.scss` — shared rules apply to `--multicolor` as well as `--color`.
  - `admin/js/src/settings.js` — add/remove color rows with min/max enforcement, re-init colour pickers, reset rows after the AJAX "add tag" flow.
  - `admin/scss/admin.scss` — column visibility keyed on the effective type (only the matching column shows), repeater and `.bpaswc-multicolor-cell` / preview styles.
  - `src/Admin/SwatchOverview.php` — `multicolor` in types/labels, `bpaswc_colors` in the meta query, colors + layout in rows, gradient dot in chips, configured-term counting includes colors.
  - `uninstall.php` — removes `bpaswc_colors`.
  - `docs/ARCHITECTURE.md` — multi-color section, per-attribute layout, `colors` in the product config shape, source-layout row. `docs/DECISIONS.md` — **D-018**. `docs/TODO.md` — completed entry.
  - Compiled assets (`assets/css/swatches.css`, `admin/css/admin.css`, `admin/js/settings.js`) regenerated by the running `npm run dev` watcher (**development** mode; `npm run build` still required before commit/release). No compiled JS changed for the front end.
- **Verification:** `php -l` clean on all 11 changed PHP files; ESLint + Stylelint clean. Dev watcher emitted the new CSS/JS (grep confirms `--multicolor`, `bpaswc-col--multicolor`, `bpaswc-remove-color`). Throwaway PHP harnesses against the live Local DB (all pass, site data restored afterwards): pattern output for all 5 layouts + fallbacks; renderer markup; `render_preview()`; defaults/sanitiser; attribute option → `resolve_term` → provider end-to-end (temporarily set `pa_size`); product-config persistence (backup/restore 1450); admin term form, settings card and product panel markup; real product page (gradient + 3 colors in HTML); loop context. **No browser/DOM run** — not verified visually.
- **Notes / follow-ups:** Nothing committed or built in production. The dev watcher is running. Per **D-018**, never store the layout in term meta (it belongs to the attribute), and always go through `ColorPattern` for gradient math.

### 2026-11-06 — Fix: per-attribute Swatch Shape had no visual effect
- **Agent:** deepseek-v4.1-flash
- **Goal:** User report (product with a multicolor attribute): the attribute was set to shape **Round** in Products → Attributes, but the front end rendered rounded squares.
- **Root cause (measured):** `AbstractSwatchType::build_classes()` has always emitted a `bpaswc-swatch-item--<shape>` class, but **no stylesheet rule targeted those classes** (the `bpaswc-shape-style` mixin existed and was unused). The radius therefore came only from `--bpaswc-swatch-radius`, which `StylingModule` derives from the **global** shape. With global shape `rounded` (4px) and the attribute overridden to `round`, the classes were `--multicolor --round` but the computed radius stayed `4px`. This affected every type (color/image/button too), not just multicolor.
- **Changed:**
  - `assets/scss/_swatch-base.scss` — added `.bpaswc-swatch-item--round` / `--square` / `--rounded` rules (after the base item block so they win on equal specificity) using `bpaswc-shape-style`.
  - `assets/scss/_mixins.scss` — the `rounded` branch now reads `var(--bpaswc-swatch-corner, 5px)` instead of the global `$bpaswc-radius`, so "rounded" uses the configured border radius even when the global shape is "round".
  - `src/Styling/StylingModule.php` — emits the new `--bpaswc-swatch-corner` custom property (`swatch_border_radius` px).
  - `docs/ARCHITECTURE.md` — documented the shape-class/`--bpaswc-swatch-corner` mechanism in the per-attribute configuration section.
  - `assets/css/swatches.css` — regenerated by the running `npm run dev` watcher (**development** build; `npm run build` still required before commit/release). No JS/PHP admin build changed.
- **Verification:** Stylelint clean. Chrome headless + CDP on `product/air-jordan-1-low-g-spiked/` (atomic DB values: attribute `pa_colour-shown` id 16 = `round`, global `swatch_shape` = `rounded`, `swatch_border_radius` = 4): the four multicolor items now compute `border-radius: 50%` at 36×36, while the same page's `pa_size` button swatches (attribute shape `rounded`) compute `4px`. `--bpaswc-swatch-corner` reads `4px` from the inline style. No visual/browser screenshot was needed — computed CSS is authoritative.
- **Notes / follow-ups:** Attribute shape is resolved product override → attribute option → global setting; the class is the source of truth for the final radius, so do not add a second shape mechanism. The tenant's global shape remains `rounded`; nothing was changed in site data.

### 2026-11-06 — Unavailable swatches stay inspectable and selectable like WooCommerce's dropdown
- **Agent:** deepseek-v4.1-flash
- **Goal:** User request: disabled/out-of-stock swatches were completely inert, so a curious shopper could not see what the option was or that it exists ("hiện tại nó ko có nhưng sau này có thì sao"). Wanted hover tooltip and click. User chose "select like the native dropdown" over "tooltip only" / "add a setting".
- **Root cause (of the inertness):** `@include bpaswc-disabled` set `pointer-events: none` + `cursor: not-allowed`, the disabled block set `.bpaswc-tooltip { display: none }` and `overflow: hidden`, the server rendered `tabindex="-1"`, and both `SingleSwatches` handlers were bound to `:not(.bpaswc-swatch-item--disabled)`. `syncSelection()` also skipped disabled items, so even a native-select value could not be highlighted.
- **Changed:**
  - `assets/scss/_mixins.scss` — `bpaswc-disabled` now only dims + sets `cursor: pointer` (no `pointer-events`).
  - `assets/scss/_states.scss` — removed `overflow: hidden` and the tooltip `display: none`; the strike-through is now a `linear-gradient` on `::before` (`inset: 0; border-radius: inherit`) so the item can keep `overflow: visible` for its tooltip; added `.bpaswc-swatch-item--disabled[aria-disabled='true'] { cursor: help; }` for options that genuinely cannot be selected.
  - `src/Swatches/Types/AbstractSwatchType.php` — new `tooltip_text()` appends `– Out of stock` when the term is disabled and is used by both `tooltip_link()` (so the tooltip is referenced with `aria-describedby`) and `render_tooltip()`.
  - `assets/js/src/swatches.js` — click/keydown selectors no longer exclude `--disabled`; `onClick()` short-circuits for disabled swatches only when there is no native select (loop/block) or the select no longer offers the value (combination unavailable); `syncAvailability()` sets `tabindex="0"` and clears `aria-disabled` for values the dropdown still offers (keeps it for the rest), and no longer force-unselects disabled items; `syncSelection()` no longer skips disabled items.
  - `assets/css/swatches.css`, `assets/js/swatches.js`, `*.asset.php` — regenerated by `npm run dev` (**development** build; production build still required before commit/release).
  - `docs/DECISIONS.md` — **D-019**; `docs/ARCHITECTURE.md` — availability table + interaction paragraph; `docs/TODO.md` — completed entry; `.agents/skills/bpaswc-woocommerce-contracts/SKILL.md` — selection/disabled rules updated.
- **Verification:** `php -l` clean; ESLint + Stylelint clean. Chrome headless + CDP:
  - Product 1399 (custom attribute `edition`; White + Green Camo out of stock): disabled swatches have `tabindex=0`, `pointer-events: auto`, `cursor: pointer`, `aria-disabled` cleared, tooltip `White – Out of stock` referenced via `aria-describedby`; hover shows the tooltip (visibility `visible`, opacity `1`) and leaving hides it; click (and keyboard Enter after `focus()`) sets the native select to `White`, highlights the swatch, WooCommerce shows "Out of stock" and the add-to-cart button gets `disabled wc-variation-is-unavailable`; reload still auto-selects **Dark Red**.
  - Product 1489 (`pa_material` × `pa_size`): with Leather selected, sizes 42/43 get `--disabled`, `aria-disabled="true"`, `cursor: help`; hovering 42 shows its tooltip; clicking it leaves the size select at `40` and does not highlight.
  - Shop loop (product 1560): disabled loop swatch has `tabindex="-1"`, `aria-disabled="true"`, `pointer-events: auto`, tooltip `White / Black – Out of stock` visible on hover, and clicking does not select it. Strike-through `::before` still renders (`linear-gradient`).
- **Notes / follow-ups:** Site setting is currently `out_of_stock_style = cross`, so the cross is visible; the `blur`/`none` suppression still targets `::before` and is unaffected. The dev watcher was killed mid-task and restarted; it is running. Nothing committed or built in production.

### 2026-11-06 — Finished D-019: reason, click feedback, loop focus, a11y fallback
- **Agent:** deepseek-v4.1-flash
- **Goal:** The previous session stopped mid-task. Finish D-019 so unavailable swatches are consistently inspectable: the reason must be correct, a click must not be silent, loop cards must be reachable on touch, and assistive tech must keep the reason even when the visible tooltip is off. Then production build, commit, push, restart the dev watcher.
- **Changed:**
  - `assets/scss/_states.scss` — the cross-out line moved out of the shared `--disabled` / `--out-of-stock` block into `.bpaswc-swatch-item--out-of-stock` only. A combination-unavailable option carries `--disabled` alone and is now dim-only, matching D-016 (it previously drew a strike-through while genuinely out-of-stock options did not when the style was `blur`/`none`). Removed an empty `//` line (stylelint `scss/comment-no-empty`).
  - `assets/js/src/swatches.js` — new `findTooltip()`, `tooltipBaseText()`, `swatchBaseLabel()`, `setTooltipReason()`, `flashTooltip()` and a `dynamicTooltipSequence`. `syncAvailability()` now sets the tooltip reason to `– Unavailable with this selection` for client-resolved combinations (server out-of-stock markup is left untouched so its suffix is not duplicated), creating a tooltip id + `aria-describedby` when needed and falling back to the `aria-label` when the swatch has no tooltip element. `onClick()` flashes the tooltip instead of silently returning when the value is not in the native select. Loop disabled swatches are given `tabindex="0"` at init (still non-selectable, still `aria-disabled="true"`).
  - `assets/scss/_tooltip.scss` — `@use 'mixins' as *`, `.bpaswc-swatch-item--hint .bpaswc-tooltip` (momentary reveal) and `.bpaswc-swatch-item .bpaswc-tooltip.bpaswc-tooltip--sr` (visually hidden but still an `aria-describedby` target).
  - `src/Swatches/Types/AbstractSwatchType.php` — `tooltip_link()` is no longer gated on `tooltip_enabled`; it now returns an id whenever the tooltip text carries information beyond the accessible name, so the reason survives with visible tooltips switched off.
  - `src/Swatches/Tooltip.php` — `render()` picks the presentation instead of refusing: with the setting off it still renders when referenced, adding `bpaswc-tooltip--sr`; an unreferenced tooltip is still skipped.
  - `src/Core/AssetLoader.php` — added the `unavailable` i18n string.
  - `docs/DECISIONS.md` (D-019 rewritten for the four behaviours + consequence), `docs/ARCHITECTURE.md` (availability paragraph), `docs/TODO.md` (D-019 entry), `.agents/skills/bpaswc-woocommerce-contracts/SKILL.md` (selection/cross-line rules).
  - Compiled assets via `npm run build` (**production**) — see Notes.
- **Verification:** `php -l` clean on the three changed PHP files; ESLint and Stylelint clean. Chrome headless + CDP:
  - Product 1489 — select `Leather`: sizes 42/43 get `--disabled` only, `opacity 0.4`, `cursor: help`, `tabindex="0"`, `aria-disabled="true"`, `::before` content `none` (no cross), tooltip `42 – Unavailable with this selection` with `aria-describedby="bpaswc-tooltip-dyn-1"` and `aria-hidden` removed; clicking 42 leaves the size select at `40`, adds no `--selected` and flashes `--hint`.
  - Product 1399 — White / Green Camo keep `--disabled --out-of-stock`, `opacity 0.4`, cross line present (`::before` content `""`), `tabindex="0"`, `aria-disabled` cleared, `aria-describedby="bpaswc-tooltip-1"`, tooltip `White – Out of stock`; clicking White sets the native select to `White`, highlights it, availability reads **Out of stock** and the add-to-cart button gains `disabled wc-variation-is-unavailable`.
  - Shop loop — disabled loop swatches now have `tabindex="0"` + `aria-disabled="true"` + `pointer-events: auto` and their tooltip `White / Black – Out of stock`; they still never select.
  - PHP harness on `Tooltip::render()` / `tooltip_link()`: visible+referenced → normal; hidden+referenced → `bpaswc-tooltip--sr`; hidden+unreferenced → empty; `tooltip_link()` with tooltips off returns an id only when the text differs from the name.
- **Notes / follow-ups:** The dev watcher was killed before the production build. `BUILD_PLAN.md` (already deleted in the tree) stays deleted. Product 1419 remains untestable (site-data mismatch, unchanged). Nothing here changes availability, only interaction and explanation.

---

## 4. Known Issues / Backlog (from review)

**All audited items are closed.** The 2026-11-04 static review produced H1–H2, M1–M7 and L1–L11; every one is fixed, closed as not-a-bug, or declined. The full evidence for each item lives in the Task Log (§3) — look up the date, not a summary here.

| Item | Outcome | Details |
| --- | --- | --- |
| H1 — loop preselect URL | ✅ Closed as obsolete | Loop clicks no longer navigate or build a URL (2026-11-03) — do not "restore" navigation. |
| H2 — select type broken in block/shortcode | ✅ Fixed | `SelectSwatch` is a real `attribute_<slug>` control synced with the native select. D-007 |
| M1 | ✅ Fixed | 2026-11-02 task-log entry. |
| M2 — image filter could not modify URL | ✅ Fixed | `FILTER_SWATCH_IMAGE` receives the resolved URL as its default. |
| M3 / L7 — dead `VariationHandler` + endpoints | ✅ Fixed | Class, AJAX action and unused localized keys deleted. |
| M4 — colour sanitizers persisted `null` | ✅ Fixed | `sanitize_hex_color( ... ) ?: $default`. |
| M5 — assets loaded everywhere | ✅ Fixed | `AssetLoader` scopes loading; filter escape hatch. D-012 |
| M6 — accessibility gaps | ✅ Fixed | `role="group"`, `aria-labelledby`, term-name `aria-label`, `aria-describedby` tooltips. D-013 |
| M7 — per-option term queries | ✅ Fixed | `prime_terms()` + `resolve_term()` memoisation. |
| L1 — duplicate `style` attribute | ✅ Fixed | Merged into the existing attribute. |
| L2 — `extract()` without `EXTR_SKIP` | ✅ Fixed | |
| L3 — container auto-instantiation | ✅ Fixed | PSR-11 compliant. D-010 |
| L4 — block `init()` argument | ✅ Fixed | Called with no argument. |
| L5 — `Tested up to: 7.1` | ✅ Not a bug | Installed WordPress is 7.1.4. |
| L6 — duplicate `get_product_config()` | ✅ Fixed | `ProductEditor::get_product_config()` is the single reader. |
| L8 — pointless rewrite-rule flush | ✅ Fixed | Removed with the deactivation hook. |
| L9 — admin assets on every post screen | ✅ Fixed | Requires `$screen->post_type === 'product'`. |
| L10 — Sass `@import` | ✅ Fixed | Migrated to `@use`; see §1.4. |
| L11 — `index.php` stubs | ⛔ Declined | Do not re-add. D-011 |

Behaviour rules that were found later (gallery, out-of-stock, cross-attribute availability) are **not** backlog items — they are active contracts in `docs/DECISIONS.md` (D-014/D-015/D-016) and the `bpaswc-woocommerce-contracts` skill.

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
- **Skills live in `.agents/skills/<id>/SKILL.md`** (open Agent Skills standard). OpenCode reads them through the symlink `.opencode/skills → ../.agents/skills`; Cursor and Warp read `.agents/skills/` directly. Edit only `.agents/skills/` — never a copy. See §0 item 7 for which skill to load.
- `docs/` holds the durable docs (`AI_CONTEXT.md`, `ARCHITECTURE.md`, `DECISIONS.md`, `TODO.md`, `ROADMAP.md`, `PROJECT_RULES.md`, `CONTRIBUTING.md`). `BUILD_PLAN.md` is **historical** — see its banner.
- Verification environment (Local DB socket, `wp-load.php` bootstrap, Chrome/CDP probe) is documented in the `bpaswc-verify` skill, not here.

## 6. Open Requests (awaiting user)

_Updated 2026-11-06._

- **No audited issues remain open.** Groups 1–4 are fixed and were committed/pushed in `45ea95d`; the later gallery, out-of-stock and cross-attribute availability fixes are committed as well.
- **Working tree may be dirty.** Check `git status --short` every session. It commonly contains the user's own edits (e.g. inline `style` attributes in `TermMeta.php` / `SettingsRegistry.php`) — never revert them.
- **Compiled assets track the last build, not the last source edit.** If `assets/js/swatches.js` looks large/unminified with `*.map` files next to it, it is a **development** build from the watcher: run `npm run build` (production) before any commit or release. Do not run it otherwise.
- **Next step is always the user's call.** Do not start a new work item, run a production build, or commit/push without an explicit request.
