# AGENTS.md — Working Log & Notes for AI Agents

> Shared working memory for AI coding agents (and humans) on this plugin.
> Last updated: **2026-12-03** by **deepseek-v4.1-flash**.

**Why this file is short:** `AGENTS.md` is injected into every AI request, so it
holds only the rules, environment gotchas and current state. The rolling summary
in §3 is the task history — there is no separate task log file.

---

## 0. How to use this file

1. **Read this file first** before making changes — it records environment
   gotchas, conventions, and the current state.
2. Read `docs/AI_CONTEXT.md`, `docs/ARCHITECTURE.md`, `docs/DECISIONS.md` or
   `docs/TODO.md` when the task touches them.
3. After completing a task, update the rolling summary in §3 (add the newest
   line at the top, drop the oldest line when it gets too long).
4. If you discover a new environment/tooling trap, add it to
   [Environment & Tooling Gotchas](#1-environment--tooling-gotchas).
5. If you change a build artifact (compiled CSS/JS), say so explicitly in your entry.
6. Keep entries short and factual: what changed, which files, why, how it was
   verified. Durable rules belong in `docs/DECISIONS.md`; open work belongs in
   `docs/TODO.md` — do not duplicate them in the log.
7. **During active development, keep `npm run dev` (webpack watch) running; do not run `npm run build` per change.** `build` is for releases only — run it when the user explicitly asks, right before committing. Likewise, do not `git commit` or `git push` unless asked. Leave changes in the working tree for review; the user triggers build/commit/push themselves (e.g. from Cursor). Note: the dev watcher rewrites the committed compiled assets with **development** builds (unminified + `.map`), so a production `npm run build` is required before the changes are committed/released.
8. **Task-scoped instructions live in `.agents/skills/<id>/SKILL.md`** and follow the open Agent Skills standard (YAML frontmatter + `SKILL.md`). The same files are reachable from OpenCode through the symlink `.opencode/skills → ../.agents/skills`, and Cursor/Warp scan `.agents/skills/` natively, so there is a single copy. Load the matching one with the `skill` tool: `bpaswc-workflow` (rules before starting/finishing any task), `bpaswc-architecture` (where code lives), `bpaswc-assets-build` (build/lint/compiled assets), `bpaswc-verify` (DB, Chrome/CDP, honest reporting), `bpaswc-woocommerce-contracts` (variation interaction, availability, gallery, display-only, loop). Load **at most one or two per task** — they are context, not free. This file stays authoritative — if a skill disagrees, fix the skill.

9. **Context discipline — output is permanent.** Everything a tool prints stays in
   the conversation and is re-sent on every later turn. Never print a whole file,
   HTML page, JSON dump or `git diff`; print assertions/`grep -c`/counts, filter in
   the page or with `jq`/`python`, and read only the line range you need. Prefer one
   `skill` per task. Start a new session for a new task instead of extending a long
   one — a fresh session costs a fraction of a stale history.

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
- Every partial under `assets/scss/` uses `@use`; the `@import` migration finished on 2026-11-04 (L10) and the build emits **no** deprecation warnings.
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

## 2. Task Entry Format

Add a one-line summary to the **top** of §3 after completing a task:

```
- **YYYY-MM-DD — <short title>.** <what changed, which files, how verified>.
```

If the outcome is a durable rule, add it to `docs/DECISIONS.md` instead of
repeating the reasoning here.

---

## 3. Recent changes (rolling summary)

Newest first.

- **2026-12-03 — Group layout: grid arrangement with per-attribute column count (revised after rollout).** Until now one attribute's swatches were always a single flex-wrap row (`_swatch-base.scss` `__items`), with no way to line options up in columns. New setting pair: `group_layout` (`inline` | `grid`, default `inline`) and `grid_columns` (2–10, default 4), resolved **attribute option → global setting → default** via `AttributeConfig::get_group_layout_for_taxonomy()` / `get_grid_columns_for_taxonomy()` (new options `bpaswc_attr_group_layout_<id>` / `bpaswc_attr_grid_columns_<id>`, cleaned up by the existing `bpaswc_attr_%` uninstall sweep). Deliberately a separate key from the Multi-Color Layout option, which describes the pattern painted on one chip (D-026). `SwatchDataProvider::build_group()` resolves both into the group; `SwatchRenderer::render_group()` emits a `bpaswc-swatch-group--grid` class plus inline `--bpaswc-grid-cols` and `--bpaswc-grid-cols-mobile` (`min(columns, 3)` computed in PHP so the stylesheet never calls `min()` inside `repeat()`); `templates/swatch-group.php` prints both. Applies to the product page **and** the loop; a `select` group is forced back to `inline` on the product page (it renders one dropdown there) but can be gridded in the loop where it renders as button swatches. Admin: two new fields on the attribute add/edit screens (hidden for the Select type via `initAttributeConfig()`) and two controls in Settings → General; `sanitize_settings()` clamps columns to 2–10 and falls back on an unknown slug. **Rollout revision:** the first cut also forced `width:100%; height:auto; aspect-ratio:1/1` on grid tiles so the column count decided the tile size — that silently disabled every width/height setting in grid mode (clearest on product-level attributes such as 1450 `color` / 1399 `edition`, whose size lives in `_bpaswc_swatch_config`) and the derived height broke in theme/builder contexts (reported as loop swatches disappearing). Grid now changes the **arrangement only**: the tile keeps its configured size exactly as in the inline row, and grid tiles carry just `max-width: 100%` so an oversized tile cannot overlap the next column; the loop-specific tile overrides were removed again. Verified after the revision with WP-bootstrapped probes (attribute → global resolution, select+single forced inline, sanitize clamping) and CDP on the live theme with grid/4 + size 60/40 forced: single-product and loop tiles measured exactly at the configured size at 1280/768 (4 columns) and 375 (3 columns), no horizontal overflow, click → `--selected` + `aria-pressed` + tooltip still working in both contexts. Site data restored afterwards (layout inline, columns 4, `enable_loop` false, sizes back to the pre-change 42/42 and loop 40/40 read from a pre-change HTML capture, per-attribute overrides deleted, `bpaswc_attr_type_2` put back to `button` after a select-type test had replaced it). `AttributeConfig::resolve_attribute_id()` memoises the `wc_attribute_taxonomy_id_by_name()` lookup that the two new getters run once per group per product. Admin: `npm run dev` watcher compiled the SCSS/JS; **assets in the tree are dev builds — run `npm run build` before committing**. ESLint, Stylelint and `php -l` clean on every touched file.

- **2026-12-02 — `swatch-item.php` override brought back in line with the type renderer; docs reality pass (no JS/SCSS change).** A theme `swatch-item.php` silently lost the loop image-swap payload and the `aria-describedby` tooltip link: the template still emitted the pre-2026-12-01 attribute set (no `data-image*`, no `--style-*` class, no state layer) while `AbstractSwatchType::build_attributes()` had moved on. Fixed by making `build_classes()`, `build_attributes()`, `accessible_name()`, `tooltip_text()`, `tooltip_link()`, `render_state_layer()` and `render_tooltip()` **public**, passing the resolved `$renderer` into the template from `SwatchRenderer::render_item()`, and rewriting `templates/swatch-item.php` to call those helpers instead of re-deriving markup (D-025). Verified with a WP-bootstrapped probe rendering all four types through both paths — attributes, classes, state layer, tooltip and chip markers match exactly — plus an end-to-end `render_swatches()` fingerprint for products 1399/1489/1450 in `single` and `loop` (identical counts, only whitespace-length differs), and a negative control: dropping the old template into the theme reproduced `data-image=0` and killed click-to-swap, restoring the new one restored it (`red` → `khaki`, srcset/width/height kept, box 260→260). Docs: `ARCHITECTURE.md` availability table rewritten for the D-024 state model (server snapshot is stock-only, `--disabled` comes from the dropdown), new D-024/D-025 in `DECISIONS.md`, `D-015` marked partly superseded, `TODO.md` and the `bpaswc-woocommerce-contracts` skill updated. `TASK_LOG.md` was deleted on purpose — every remaining reference now points at this §3 summary (`AI_CONTEXT.md`, `PROJECT_RULES.md`, `CONTRIBUTING.md`, `ROADMAP.md`, `bpaswc-workflow`, `bpaswc-assets-build`). `readme.txt`: install path corrected to **WooCommerce → Swatches Settings**, the false "hover variation image preview" changelog line replaced with click-to-swap, and the changelog/key-features list now covers Multi-Color, Swatch Overview, export/import and the shortcode. `php -l` clean on every touched PHP, ESLint and Stylelint clean. **Compiled assets unchanged by this task** — the working tree already held the dev-watch builds from the 2026-12-01 session; a production `npm run build` is still required before committing.

- **2026-12-01 11:20 — Round 3 re-verified on Boss's order; no further code change.** `npm run build` re-run: every asset "compared for emit", identical to the 10:51 build. Measured again on the live site (Chrome headless, real mouse): `/shop/` Jordan card 660→660 px at 1280 and 471→471 px at 375 after clicking "White / Black / Khaki", `currentSrc` `AIRJORDAN1LOWGSPK-kh-768x960.avif` / `-kh-240x300.avif`, srcset kept, row below top unchanged (977 / 747), CLS delta 0, swap 16 ms; PS5 loads with "Dark Red" selected, no `--out-of-stock` on the selected item, availability "58 in stock", clicking "Green Camo" still selects (aria-pressed true). Tooltip `scrollWidth == clientWidth` at 360/375/390 and hover/focus bubble stays inside (right edge 352/367/377). Loop out-of-stock still blocked (hint only) per D-019.

- **2026-12-01 — Loop image swap repaired, PS5 auto-select, tooltip overflow (front-end lane, round 3).** Three separate causes, three separate edits. (1) **Loop image (`/shop/`)**: `swapImage()` was assigning the `woocommerce_thumbnail` and calling `.removeAttr('srcset sizes')`, so every card collapsed to a 400×400 crop — Jordan card 660 → 568 px at 1280 and 471 → 431 px at 375, with the row below shifting −92 px. The variation index now publishes `image_srcset` / `image_large` / attachment `image_width`+`image_height` (same attachment, no extra query), `AbstractSwatchType::build_attributes()` exposes them as `data-image-srcset` / `data-image-large` / `data-image-width|height`, and the swap keeps the original `width`/`height` attributes and `sizes` while installing the full candidate set. Measured: card height identical before/after (660→660 / 477→477 / 690→690), 4–5 srcset candidates retained, CLS 0, swap 1.9–5.8 ms. (2) **PS5 auto-select**: `autoSelectFirst()` picked the first non-`--disabled` swatch; after the D-019 split put out-of-stock on its own axis, that was `White` (out of stock) on load. It now skips `--out-of-stock` too. Manual clicks are untouched — clicking `White` still selects it and shows "Out of stock" (D-019 preserved). (3) **Tooltip overflow at 375 px**: the bubble is `position: absolute` but `visibility: hidden` alone keeps it in the scroll box, and a centred bubble on an edge swatch reached x=393 on a 375 px viewport (`documentElement.scrollWidth` 393 vs 375). Hidden now also `scale(0)`, and a new `positionTooltip()` writes `--bpaswc-tip-shift` per swatch so a visible bubble is nudged inside the viewport (tail stays aimed at the swatch). Measured: `scrollWidth == clientWidth` at 375 and 1280, every hovered tooltip right edge ≤ 367 on a 375 px screen. `npm run build` run — JS 11,218 B md5 `7f37798ab3e6858e93ae13797c8624dc`, CSS 15,227 B md5 `af1c78bbfc469961560a19770c475d78` (both 2026-12-01 10:48–10:51 +07). ESLint clean, stylelint clean, `php -l` clean on all touched files. Note: card0 (Jordan) and card3 (Polo) report "no src change" in automation because their first non-selected swatch maps to the product's own default image — clicking a different swatch does swap (verified with `white-black-khaki` → `AIRJORDAN1LOWGSPK-kh-819x1024.avif`, `Navy` → `polo-charcoal-navy-model.jpg`).

- **2026-12-01 — Swatch state model unified (front-end lane).** `assets/js/src/swatches.js`: `--disabled` is now derived from the native `<select>` alone (`selectable`), so the dim state, `cursor`, and `aria-disabled` can no longer disagree (1419 ghost option was clickable-looking but announced disabled). Out-of-stock is a separate axis: `--out-of-stock` (cross line) comes from the server snapshot plus a new `stock` map in `resolveOptionAvailability()`, and an option the dropdown still offers stays selectable — D-019 unchanged. Clicking a non-offered swatch now flashes the tooltip instead of silently doing nothing; `data-bpaswc-static-disabled` snapshot removed (dead). Production build run at Cook's request → `assets/js/swatches.js` (and admin/CSS bundles) rebuilt minified. Verified with Chrome headless + CDP: 1489 leather → sizes 42/43 `--disabled` + `aria-disabled=true`, select stays 40, tooltip `42 – Unavailable with this selection`; PS5 `Green Camo` selectable, select updates, notice "Out of stock"; 1419 has no ghost group; 1450 full matrix has no false disabled.

- **2026-12-01 — Swatch audit fixes (backend lane).** (1) `SwatchDataProvider::build_group` now drops options of a taxonomy attribute whose `resolve_term()` returns `term_id === 0` (ghost options WooCommerce never offers in the native `<select>`, e.g. product 1419 `pa_material` → click was silently dead, D-019); a group left with no terms returns `null` so the empty select is not left without its swatch group. Custom attributes (no taxonomy) keep every option. (2) `build_variation_index` primes post+postmeta with `_prime_post_caches( $child_ids, true, true )` before the loop: 5 products 220 → 61 queries, full 5-product payload 283 → 124. (3) `REST SwatchController::get_product_swatches` returns 404 for trashed/draft/unpublished products instead of `200 []` (shape is now always the object). (4) Removed the dead per-product `tooltip` read in `build_term` (never persisted, never shipped). PHP only — no compiled asset changed. Verified with WordPress-bootstrapped probes + HTTP against the Local site.
- **2026-11-30 — Fix: assets không load trên Elementor page (root cause loop lỗi).** `content_embeds_swatches()` không detect page builder; thêm `page_builder_embeds_products()` đọc `_elementor_data` meta, regex match `widgetType: woocommerce-products/archive-products/...`; cũng cover Beaver Builder. Verified bằng PHP + WP bootstrap: post 1708 match đúng.
- **2026-11-30 — Fix: image swatch bị stretch trong Elementor loop.** Elementor global `img` reset override lên `img.bpaswc-swatch-item__image`; thêm double-class selector `.bpaswc-swatch-item--image.bpaswc-swatch-item--image img` + `max-width/height:100%` để tăng specificity không dùng `!important`. Dev build.
- **2026-11-30 — Fix: Swap Image on Click không hoạt động trên block themes.** `swapImage()` chỉ có selector classic theme; thêm `.wc-block-grid__product-image img`, `.wc-block-components-product-image img`, `.wp-block-woocommerce-product-image img`. Dev build.
- **2026-11-30 — Plugin Check fixes.** `index.asset.php` thêm ABSPATH guard (1 ERROR); `readme.txt` short description rút về 137 ký tự; bỏ `load_plugin_textdomain()` deprecated; `AGENTS.md` vào `.distignore`.
- **2026-11-30 — Loop: toggle Show Attribute Label.** `loop_show_label` (default `false`) ở Loop tab; `SwatchRenderer` override `show_attribute_label` cho context `loop`; single/block không đổi.
- **2026-11-17 — Attributes screen labels at 600.** `admin.scss` targets
  `body.product_page_product_attributes` (body class WP derives from the hook) so
  `.form-table th` / `.form-wrap label` stop at WP's 400; no core overrides.
- **2026-11-17 — Size is W × H everywhere, no px limit.** Attribute/product size now stores
  `size_width` + `size_height` (`bpaswc_attr_size_width/height_<id>`, legacy `size` still
  read); global + loop accept any value ≥ 1; the label is **Swatch Size**; the attribute
  screen loads the admin script so **Multi-Color Layout only shows for the multicolor type**.
- **2026-11-16 — Swatch size per attribute + loop size (W × H).** Attribute screen gets a
  two-input **Swatch Size** (order per dimension: product → attribute → global) and the loop
  gets `loop_swatch_width/height` (Settings → Product Loop, default 32 × 32) emitted as
  `--bpaswc-loop-swatch-*`. Attribute/product sizes apply to the product page only.
- **2026-11-13 — The override toggle now gates the data (not just the UI).** Unchecking it
  makes `SwatchDataProvider::get_attribute_config()` return nothing, so type/shape/size/loop
  and per-option image/color/colors/label are ignored (taxonomy + term data win); the stored
  values are kept. Save Swatches is required for it to take effect.
- **2026-11-12 — Product Swatches tab: per-type columns + Button/Select labels + toggle scope.**
  Each type shows only its own column; **Button / Label and Select Dropdown** get an editable
  **Swatch Label** (`terms.<slug>.label` product override → `bpaswc_label` term default → name,
  D-022); Select also rewrites the native `<option>` via `woocommerce_variation_option_name`.
  The "Override swatch settings" toggle now exists **only for global attributes**; custom
  attributes are always open (D-023). The option-name slug description was removed.
  "Inherit Default" restores the resolved type (`data-bpaswc-inherited`).
- **2026-11-11 — Swatches-tab audit (64 assertions, real DB).** Render, persist
  (REST + Update), sanitisation, empty state and JS payload all verified. Fixed the
  image tip staying hidden after an AJAX panel refresh (`$has_image_type` server-side).
- **2026-11-11 — SettingsRegistry split by tab.** Tab markup moved to
  `src/Settings/Tabs/{General,Single,Loop,Styling,Tools}Tab.php`; registry is now
  page shell only (1108→447 lines). `docs/` added to `.distignore`.
- **2026-11-11 — Override toggle: card collapses entirely.** For every swatch type the
  card body (`__controls` + terms table) is hidden until the "Override swatch settings
  for this attribute" checkbox in the title is checked. State persisted as
  `override_terms` in the product config.
- **2026-11-11 — Overview edit link: removed `#bpaswc_swatches_panel` hash.**
- **2026-11-11 — Fix: multicolor preview not updating + Save missing colors.**
  `setPath()` handles empty key `[]` as array push; `updateMulticolorPreview()` on change.
- **2026-11-11 — Image tip notice: show only when image type selected in product panel.**
- **2026-11-11 — Fix: color picker input misaligned — flex→block on color-row.**
  `display:block; white-space:nowrap` matches term screen; Remove as `inline-block`.
- **2026-11-11 — Fix: wp-picker-holder in flow pushes rows down in product panel.**
  `position:relative` on `.wp-picker-container`; `position:absolute; top:100%` on holder.
- **2026-11-11 — Fix: box-sizing wildcard breaking WP color picker in panel.**
  Reset `.wp-picker-container *` back to `content-box` after the `* { border-box }` rule.
- **2026-11-11 — Fix: color picker clipped by bpaswc-attr-card overflow:hidden.**
  Removed `overflow:hidden` from card; border-radius via `:first/:last-child`;
  global `wp-picker-holder { z-index:9999 }` in panel; `overflow:visible` on `td`.
- **2026-11-11 — Fix: color picker broken layout in product multicolor repeater.**
  `display:block` on cell/repeater; `position:relative` on each row to anchor picker.
- **2026-11-11 — Fix: multicolor preview not reset when all rows removed.**
- **2026-11-11 — Fix: cannot remove color row in ProductEditor.** `data-min="0"` on
  product panel repeater; JS fallback `||2` → explicit undefined check.
- **2026-11-11 — ProductEditor multicolor: 0 default rows** (user adds manually).
- **2026-11-11 — Fix multicolor picker in ProductEditor.** Replaced text input with
  color picker repeater; fixed JS `syncColorRepeaterState` / add-color to work in
  both term screen and product panel (no `.bpaswc-term-field` dependency).
- **2026-11-10 — Docs TOC L2: active regardless of accordion open/closed state.**
  Removed `aria-expanded` filter from `updateToc()`; L2 highlights on scroll always.
- **2026-11-10 — Docs TOC: spy-lock fixes click vs scroll conflict.** `lockSpy(ms)`
  pauses `updateToc()` during programmatic scroll so click-active isn't overridden.
- **2026-11-10 — Docs TOC scroll-spy rewrite.** Replaced `rootMargin` trick with
  position-based approach: `Map<Element,top>` + `updateToc()` picks element with
  `top <= 30% viewport`; rAF scroll listener for smooth mid-scroll updates.
- **2026-11-10 — Docs TOC: scrollable, wider, compact.** `max-height:calc(100vh-80px)`
  + `overflow-y:auto` on list; 4px webkit scrollbar; column 224→256px.
- **2026-11-10 — Docs TOC: L2 always open, no active dot.** `__toc-children`
  always `display:block`; removed `is-expanded` JS toggle; removed L2 dot bullet.
- **2026-11-10 — Lint fix (docs tab scss).** 3 stylelint errors fixed in
  `admin.scss`; D-021 added to `docs/DECISIONS.md`.
- **2026-11-10 — Docs tab: 2-level TOC.** Each L1 section now has L2 children
  (accordion items) in the TOC; click L2 opens accordion + scrolls; dual
  IntersectionObserver scroll-spy tracks L1 sections and L2 acc buttons.
- **2026-11-10 — Docs tab: spacing/font polish + table scroll fix.** Increased
  font sizes & spacing throughout; added `__table-wrap` scroll container; fixed
  `overflow:hidden` on accordion clipping wide tables; FAQ headings → questions.
- **2026-11-09 — Documentation tab (D-021).** New `DocumentsTab` class renders a
  full English docs page (7 sections, accordion, TOC scroll-spy, YouTube embed
  helper) as a read-only Settings tab. Save button hidden on this tab. YouTube
  placeholders shown until real video IDs are set in `DocumentsTab.php`.
- **2026-11-06 — Settings Tools tab (D-020).** Export/import the **global** settings
  as JSON from a new Tools tab; import replaces the option through
  `sanitize_settings()` via `POST /settings/import`. Attribute, term and product
  swatch data are excluded on purpose.
- **2026-11-06 — Unavailable swatches stay inspectable (D-019).** Dimmed /
  out-of-stock swatches keep `pointer-events`, show a tooltip with the reason
  (`– Out of stock` from the server, `– Unavailable with this selection` from the
  client for combinations), stay focusable including loop cards, are selectable
  when the native `<select>` still offers the value, and flash the tooltip when a
  combination cannot be selected. The reason reaches assistive tech even with
  visible tooltips off (`bpaswc-tooltip--sr`). The cross line is `--out-of-stock`
  only.
- **2026-11-06 — Multi-Color swatch type (D-018).** `multicolor` stores 2–5 hex
  colors; the layout is per attribute → global → vertical and the gradient is
  built in PHP by `Swatches\ColorPattern`.
- **2026-11-06 — Read-only Swatch Overview (D-017).** WooCommerce → Swatch
  Overview lists configured term swatches and product × attribute setups with
  previews and data-quality badges; no write path.
- **2026-11-06 — Earlier same-day work:** per-attribute shape classes now apply
  on the front end, block Product Gallery keeps every product image (D-014),
  term screens show only the fields used by the resolved type, docs and skills
  were refreshed, `BUILD_PLAN.md` removed.

---

## 4. Known Issues / Backlog (from review)

**All audited items are closed.** The 2026-11-04 static review produced H1–H2, M1–M7 and L1–L11; every one is fixed, closed as not-a-bug, or declined.

| Item | Outcome | Details |
| --- | --- | --- |
| H1 — loop preselect URL | ✅ Closed as obsolete | Loop clicks no longer navigate or build a URL (2026-11-03) — do not "restore" navigation. |
| H2 — select type broken in block/shortcode | ✅ Fixed | `SelectSwatch` is a real `attribute_<slug>` control synced with the native select. D-007 |
| M1 | ✅ Fixed | Closed in the 2026-11-02 summary line in §3. |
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
- **Skills live in `.agents/skills/<id>/SKILL.md`** (open Agent Skills standard). OpenCode reads them through the symlink `.opencode/skills → ../.agents/skills`; Cursor and Warp read `.agents/skills/` directly. Edit only `.agents/skills/` — never a copy. See §0 item 8 for which skill to load.
- `docs/` holds the durable docs (`AI_CONTEXT.md`, `ARCHITECTURE.md`, `DECISIONS.md`, `TODO.md`, `ROADMAP.md`, `PROJECT_RULES.md`, `CONTRIBUTING.md`).
- Verification environment (Local DB socket, `wp-load.php` bootstrap, Chrome/CDP probe) is documented in the `bpaswc-verify` skill, not here.

---

## 6. Open Requests (awaiting user)

_Updated 2026-11-06._

- **No audited issues remain open.** Groups 1–4 are fixed and were committed/pushed in `45ea95d`; the later gallery, out-of-stock and cross-attribute availability fixes are committed as well.
- **Working tree may be dirty.** Check `git status --short` every session. It commonly contains the user's own edits (e.g. inline `style` attributes in `TermMeta.php` / `SettingsRegistry.php`) — never revert them.
- **Compiled assets track the last build, not the last source edit.** If `assets/js/swatches.js` looks large/unminified with `*.map` files next to it, it is a **development** build from the watcher: run `npm run build` (production) before any commit or release. Do not run it otherwise.
- **Next step is always the user's call.** Do not start a new work item, run a production build, or commit/push without an explicit request.
