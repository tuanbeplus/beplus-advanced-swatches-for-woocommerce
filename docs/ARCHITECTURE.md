# Architecture

## System overview

The plugin uses a small service container and WordPress hooks. `Plugin::boot()` registers services, calls `register()` on each module, registers REST controllers, and adds the block category.

```text
Plugin bootstrap
  -> Core\Plugin + Container
      -> settings, assets, swatch registry/data/renderer
      -> single product, product loop
      -> admin term/attribute/product configuration + read-only overview
      -> styling and blocks
```

## Request flows

### Single variable-product page

1. WooCommerce renders variation form and native attribute selects.
2. `Frontend\SingleProduct` hooks into that markup and renders/docks swatch groups.
3. `SwatchDataProvider` converts product attributes and terms to normalized group/term data.
4. `SwatchRenderer` selects a type renderer and template wrappers.
5. `assets/js/src/swatches.js` updates the native select when a shopper chooses a swatch.
6. WooCommerce's variation script emits events; the plugin syncs selected and disabled visual states across **all** swatch groups: each group's options are resolved against the other groups' current values using WooCommerce's `data-product_variations` payload (combination exists + variation in stock + purchasable), and against the native `<select>` (which WooCommerce prunes when a combination is impossible). Out-of-stock options (`--disabled` + `--out-of-stock`) are decided on the server from variation stock/purchasability; the front end may **add** disabled state but never clears the server state, because WooCommerce's dropdown leaves out-of-stock options enabled (D-015, D-016).
7. `SingleProduct::preserve_gallery_images()` (on `render_block`) merges the product-level image list into every variation's Interactivity API `image_ids`, in the product gallery's original order, so the block Product Gallery never hides product images when a variation is selected while the large image still swaps to the variation image (D-014).

### Product loop

`Frontend\ProductLoop` renders compact swatches at a configured WooCommerce hook. A swatch click selects the option in place and (when the **Swap Image on Click** setting is on) swaps the product-card thumbnail to the option's variation image; it does **not** navigate to the product page. The normal product-card link still opens the product. WooCommerce's own query key for a preselected variation is `attribute_<attribute-slug>`, but the loop no longer builds such a URL.

### Block and shortcode

- Block: `blocks/product-swatches/block.json` + `render.php`; registration is discovered by `Blocks\BlockRegistry`.
- Shortcode: `[beplus_product_swatches product_id="123"]`, registered in `includes/hooks.php`.
- Both use the shared renderer, so do not assume a single-product variation form is present when changing markup or JavaScript. The block and shortcode render a **display-only** preview (D-008).

## Availability and out-of-stock styles

Two independent signals combine on the front end (D-015, D-016, D-024):

| Signal | Source | Class | Meaning |
| --- | --- | --- | --- |
| Server stock state | `SwatchDataProvider::build_variation_index()` + `get_option_availability()` | `--out-of-stock`, `aria-disabled` (server-rendered) | No variation for this option is both in stock and purchasable. Snapshotted once into `data-bpaswc-static-oos` and treated as a floor. |
| Native dropdown | `syncAvailability()` reading the `<option>` list WooCommerce prunes | `--disabled` + `aria-disabled` | The option cannot be combined with the current selections (WooCommerce removed the node). Derived on **every** pass, never snapshotted. |
| Variation payload | `resolveOptionAvailability()` from `data-product_variations` | `--out-of-stock` (client-added, combination only) | A variation exists for the option but nothing buyable is left once the other groups are applied. |

`--disabled` therefore has exactly one source (the dropdown) and `--out-of-stock`
has one floor (the server snapshot). They can no longer disagree, which is why the
old `data-bpaswc-static-disabled` attribute was removed.

Unavailable swatches are still **interactive** (D-019). They keep `pointer-events: auto`, show their tooltip on hover/focus (the tooltip text gains an `– Out of stock` suffix, and is referenced with `aria-describedby`), and on the single-product form the JS sets `tabindex="0"` for every swatch. If the native `<select>` still offers the value — WooCommerce keeps out-of-stock options enabled — a click selects it so WooCommerce itself reports "Out of stock"; combination-unavailable options (node removed by WooCommerce) are not selectable, keep `aria-disabled="true"`, use `cursor: help`, get the client-side reason `– Unavailable with this selection` in their tooltip, and flash that tooltip when clicked. Loop swatches have no form state, so their disabled items stay non-selectable (`aria-disabled="true"`) but are focusable (`tabindex="0"`) and hoverable so the tooltip is reachable on touch and keyboard. A combination-unavailable option carries `--disabled` only and is dimmed without a strike-through; the cross line is reserved for `--out-of-stock`. When the tooltip setting is off, the server renders the tooltip as `bpaswc-tooltip--sr` (visually hidden) so the reason still reaches assistive tech. `autoSelectFirst()` still skips `--disabled`, and `syncSelection()` reflects whatever value the native select actually holds — including an explicitly chosen out-of-stock option.

The **Out of stock** setting (`out_of_stock_style`) has four values, all applied to `.bpaswc-swatch-item--out-of-stock` via `StylingModule::get_css()`:

| Value | Visual | CSS |
| --- | --- | --- |
| `cross` (default) | dimmed + strike-through line | `_states.scss` draws the `::before` cross |
| `blur` (legacy name) | **dimmed only** — no blur, no cross | suppression of `::before`; opacity from `--bpaswc-oos-opacity` |
| `hide` | removed from view | `display: none` |
| `none` | normal appearance | `opacity: 1`, no cross |

Do **not** reintroduce `filter: blur()` — it was removed at the user's request (D-015). `blur` is kept only as the stored key for backward compatibility.

## Source layout

| Path | Responsibility |
| --- | --- |
| `src/Core/` | bootstrap, container, assets, hook names |
| `src/Settings/` | settings page (tabs: General, Single Product, Product Loop, Styling, Tools, Documentation), defaults, sanitation, settings export/import UI. `SettingsRegistry` owns the page shell (menu, tabs, form, save) while each tab's markup lives in `Settings/Tabs/{General,Single,Loop,Styling,Tools}Tab.php` and `Settings/DocumentsTab.php` |
| `src/Swatches/` | data provider, rendering, tooltip, type registry |
| `src/Swatches/Types/` | button, color, multi-color, image, select renderers |
| `src/Frontend/` | product-page and loop integration |
| `src/Admin/` | taxonomy, term meta, product override UI, read-only Swatch Overview screen |
| `src/REST/` | public swatch data, protected settings routes, product swatch save |
| `src/Styling/` | dynamic CSS variables/custom CSS |
| `templates/` | overrideable PHP markup |
| `blocks/product-swatches/` | block metadata, editor, server render |

## Per-attribute configuration

`Admin\AttributeConfig` adds swatch controls to the WooCommerce global attribute add/edit screens (Products → Attributes):

- **Swatch Type** — stored as `bpaswc_attr_type_<id>` (default = global setting).
- **Swatch Shape** — stored as `bpaswc_attr_shape_<id>` (default = global setting). The resolved shape is emitted as a `bpaswc-swatch-item--<shape>` class; `_swatch-base.scss` gives `round` / `square` / `rounded` their radius. `rounded` reads `--bpaswc-swatch-corner` (the configured border radius in px) so an attribute can pick "rounded" even when the global shape is "round". The shape is resolved **per attribute** (product override → taxonomy option → global setting), which is why the class — not the global `--bpaswc-swatch-radius` var alone — determines the final radius.
- **Swatch Size (Width × Height)** — stored as `bpaswc_attr_size_width_<id>` / `bpaswc_attr_size_height_<id>` (0/absent = inherit that dimension from the global size; any value ≥ 1 is accepted, no upper limit). Each dimension resolves independently: product override (only while its override toggle is on, D-023) → attribute option → global `swatch_width`/`swatch_height`. It applies to the **product page only**: the loop has its own size (below) so a product/attribute size can never blow up a catalogue card.
- **Loop size** — `loop_swatch_width` / `loop_swatch_height` (Settings → Product Loop, default 32 × 32, any value ≥ 1) are emitted as `--bpaswc-loop-swatch-width/height` on `.bpaswc-loop-swatches` by `StylingModule`. `_loop.scss` reads those vars for the item, the button minimum size and the "+N more" badge, so loop sizing never depends on the single-product vars.
- **Multi-Color Layout** — stored as `bpaswc_attr_layout_<id>` (`vertical`, `horizontal`, `diagonal`, `quad`, `dots`). Read via `AttributeConfig::get_multicolor_layout_for_taxonomy()`. This is the pattern *on a chip* — not to be confused with the group layout below.
- **Swatch Layout (group arrangement)** — stored as `bpaswc_attr_group_layout_<id>` (`default` = inherit the global `group_layout` setting; `inline` = the historical flex-wrap row; `grid` = aligned columns). Read via `AttributeConfig::get_group_layout_for_taxonomy()`. When `grid`, **Grid Columns** (`bpaswc_attr_grid_columns_<id>`, 0/absent = inherit the global `grid_columns`, clamped 2–10) decides the column count. Both resolve to the group in `SwatchDataProvider::build_group()` and reach the markup as a `bpaswc-swatch-group--grid` class plus inline `--bpaswc-grid-cols` / `--bpaswc-grid-cols-mobile` (narrow screens cap at 3 columns, because one column would look like the inline row). The setting applies to the **product page and the product loop**: a `select` group on the product page renders one dropdown control, so it is forced back to `inline` there, while the same group in the loop renders as button swatches and can be gridded like any other type. Grid changes the **arrangement only** — tile size keeps coming from the size settings above, so they stay meaningful in both layouts; `max-width: 100%` stops an oversized tile from overlapping the next column (D-026). To reproduce a catalogue-style grid of large square tiles, raise the size setting — grid never scales the tiles itself.
- **Display in the product loop** — stored as `bpaswc_attr_loop_<id>`; values are `yes`/`no` and the default is `yes`. Read via `AttributeConfig::is_loop_visible_for_taxonomy()`.

`SwatchDataProvider::get_product_swatch_data()` skips attributes that are opted out when the render context is `loop`. Single-product rendering is unaffected. The resolution order is:

1. **Per-product override** — the "Display in the product loop" checkbox in the product data → **Swatches** tab (`ProductEditor`, stored in `_bpaswc_swatch_config` under `attributes.<attr>.loop` as `yes`/`no`).
2. **Attribute (taxonomy) setting** — `bpaswc_attr_loop_<id>` from the WooCommerce attribute screen.
3. **Default** — visible.

Custom (non-taxonomy) attributes have no taxonomy step, so their group layout and grid columns come straight from the global settings. The final decision can be overridden with the `beplus_advanced_swatches.attribute_loop_visible` filter (`HookManager::FILTER_ATTR_LOOP_VISIBLE`). All per-attribute options are removed on attribute deletion and by `uninstall.php` (prefix `bpaswc_attr_`).

## Multi-color swatches

`Swatches\Types\MultiColorSwatch` (type slug `multicolor`) renders an item made of 2–5 colors. The ordered color list is stored as term meta `bpaswc_colors` (array of hex strings); the layout is **per attribute** (`bpaswc_attr_layout_<id>` → global `multicolor_layout` → `vertical`). Term meta never stores a layout, so changing the attribute layout instantly restyles every term.

The gradient is generated in PHP by `Swatches\ColorPattern::build()` and emitted as an inline `background-image` on the existing `.bpaswc-swatch-item__color` chip — CSS cannot count list items. Layouts: `vertical` / `horizontal` / `diagonal` (hard-stop `linear-gradient`), `quad` (`conic-gradient` with four slices), `dots` (radial layers over a solid base). One color degrades to a solid fill. Because the markup is identical to a color swatch, selection, availability, out-of-stock styling, loops and display-only previews work without extra JavaScript. `ColorPattern` is shared by the front-end renderer, the admin previews (`TermMeta::render_preview()`), the read-only overview, and the product editor column, so they cannot drift.

Custom product attributes get their colors from the product editor (`_bpaswc_swatch_config → attributes.<attr>.terms.<slug>.colors`, stored as an array after sanitisation) and always use the global layout. `uninstall.php` removes `bpaswc_colors` and the layout options.

## Per-product configuration (Swatches tab)

`Admin\ProductEditor` renders the product data → **Swatches** tab and stores the result in the `_bpaswc_swatch_config` post meta. The stored shape is a single top-level key `attributes`, keyed by attribute name (`color`, `pa_size`, …); each entry holds `type`, `shape`, `size`, `loop` (`yes`/`no`) and a nested `terms` map of per-term overrides (`image_id`, `image_url`, `color`, `colors`):

```text
_bpaswc_swatch_config = [
  'attributes' => [
    'pa_color' => [
      'type' => 'color', 'shape' => 'default', 'size' => 0, 'loop' => 'yes',
      'terms' => [ 'red' => [ 'color' => '#ff0000', ... ], ... ],
    ],
  ],
]
```

`ProductEditor::get_product_config()` is the single reader used by `SwatchDataProvider`. Older builds also wrote top-level `override` / `type` / `shape` / `tooltip` keys; they are **ignored** (the product-wide override UI was removed), so do not read them. A defensive lookup also accepts the attribute key without the `pa_` prefix (see `resolve_type()` / `resolve_shape()` / `resolve_size()`).

Saving happens in two ways, both routed through `ProductEditor::persist_swatch_config()` so they cannot drift:

- **Full product Update** — `save_product_meta()` on `woocommerce_process_product_meta` (nonce + `edit_product` capability).
- **AJAX "Save Swatches" button** — `REST\ProductSwatchController` (`POST beplus-advanced-swatches-for-woocommerce/v1/product-swatches/{id}`). The admin script (`admin/js/src/settings.js`) serializes the panel's `bpaswc_product_attrs[...]` fields into a nested object and posts it with the `X-WP-Nonce` header; the endpoint reuses `persist_swatch_config()`.

The endpoint requires the `edit_product` capability for the target product. Empty payloads delete the config meta, mirroring a normal save with the panel empty.

The panel markup is built by `ProductEditor::get_panel_html()`, which is shared by the initial page render and the **GET** variant of the same REST route. After WooCommerce saves the Attributes tab it fires `woocommerce_attributes_saved`; the admin script listens for it and re-fetches the panel so newly added/removed option values appear without a page reload.

The per-option table shows only the column used by the **resolved** type (`data-bpaswc-effective`): image → Swatch Image, color → Swatch Color, multicolor → Swatch Colors, button **and** select → **Swatch Label** (D-022). The inputs stay in the DOM when hidden, so switching the type back never drops previously saved per-option data. `data-bpaswc-inherited` holds the taxonomy/global type so choosing **Inherit Default** after a manual override restores it.

**Global vs. custom attributes.** The "Override swatch settings for this attribute" checkbox is rendered only for taxonomy attributes, whose primary setup lives on the attribute and term screens; the card stays collapsed until it is ticked (D-023). A custom product attribute has no taxonomy screens, so its card is always open and a hidden `override_terms=1` is submitted. The flag is functional: `SwatchDataProvider::get_attribute_config()` only returns the saved config while it is on, so an unchecked attribute behaves like an unconfigured one (the data stays in the meta, unused) — every reader (type, shape, size, loop, per-option data, labels) goes through that gate.

## Settings export / import (Tools tab)

`SettingsRegistry` renders a **Tools** tab with two cards: export (read-only
JSON of the global option plus copy/download buttons) and import (file picker or
paste, then `POST /beplus-advanced-swatches-for-woocommerce/v1/settings/import`).
`SettingsController::import_settings()` runs the posted payload through
`sanitize_settings()`, which rebuilds every key and defaults anything missing, so
an import is a full replacement. `admin/js/src/settings.js` (`initToolsTab()`)
validates the JSON client-side, asks for confirmation, posts with `X-WP-Nonce`,
and reloads on `?bpaswc_tab=tools` so the other panels show the new values.

Only the global option is included. Attribute options, term meta and
`_bpaswc_swatch_config` are excluded on purpose (see D-020). The panel sits inside
the `options.php` form, so its controls must never carry a `name` attribute.

## Swatch Overview (read-only)

`Admin\SwatchOverview` adds **WooCommerce → Swatch Overview** (`admin.php?page=beplus-advanced-swatches-overview`, capability `manage_woocommerce`). It is a discovery screen only: no form, no inputs, no write path, no REST endpoint. Editing still happens on the term screen or the product → Swatches panel.

The screen deliberately **reuses the settings-page design system** instead of inventing its own chrome: the wrapper carries `bpaswc-settings` + `bpaswc-overview`, so it gets the same banner header (`bpaswc-settings__header`, `__title`, `__subtitle`, `__badge`), card (`__card`, `__card-header`, `__card-title`, `__card-desc`) and spacing. Only the filter bar and the data tables are `bpaswc-overview__*`. Because the settings JS roots itself on `.bpaswc-settings`, it now requires a `.bpaswc-settings__form` descendant, so the settings handlers never bind on the overview page.

It renders two independent tables because the data has two sources:

| Table | Source | Rows | Edit link |
| --- | --- | --- | --- |
| Attribute terms (global) | `wc_get_attribute_taxonomies()` + `get_terms()` + term meta (`bpaswc_color` / `bpaswc_image` / `bpaswc_tooltip`) | one per term with swatch data (toggle shows empty terms) | `get_edit_term_link()` |
| Product-specific | `_bpaswc_swatch_config` (`ProductEditor::get_product_config()`) | one per **configured** product × attribute (setups with 0 configured terms are skipped) | product edit + `#bpaswc_swatches_panel`, new tab |

Details worth keeping:

- The term table filters with a `meta_query` `EXISTS` check (so unconfigured terms are not loaded by default), primes the term-meta cache, and paginates in PHP. The product table loads every product that has `_bpaswc_swatch_config` in one query, drops setups with 0 configured terms, then paginates in PHP so the count matches the rows actually shown.
- Product rows show the resolved type, only the overrides that differ from defaults (shape/size/loop), and `configured / total` term counts. `configured` means the term override actually carries a color, image id, or image URL. Only setups with at least one configured term are listed; the count line still shows completeness (e.g. `1 / 4 configured`).
- Two warning badges help diagnose broken site data: **stale** (term key is not among the product's current variation attribute values) and **missing terms** (term key is not a slug in the taxonomy — e.g. product 1419's removed `blue`/`dark-red`/`yellow` terms).
- Preview markup comes from `TermMeta::render_preview()`, shared with the attribute term-list column so both stay visually identical.
- Every **Edit** link opens in a new tab (`target="_blank" rel="noopener noreferrer"`) so the overview stays open while editing.
- The product edit link relies on `openDeepLinkedProductTab()` in `admin/js/src/settings.js`, which validates `location.hash` and clicks the matching `ul.wc-tabs` link. Without it WooCommerce would land on the General tab.

## Rendering and templates

`SwatchRenderer` assembles wrapper, group, item/type, and tooltip HTML. Theme overrides live under:

```text
your-theme/beplus-advanced-swatches-for-woocommerce/
```

Use existing data keys and escape at output. Template locations can be filtered through `beplus_advanced_swatches_for_woocommerce_template_paths`.

A theme's `swatch-item.php` is the one override that must stay behaviourally identical, because it replaces the whole item markup. `SwatchRenderer::render_item()` therefore passes the resolved `$renderer` into it, and `AbstractSwatchType` exposes the item helpers as **public** so the template can call them instead of re-deriving markup:

| Helper | What the template must not lose |
| --- | --- |
| `build_classes()` | availability classes plus the `--style-<selected_style>` class |
| `build_attributes()` | `role`/`tabindex`/`aria-label`/`aria-pressed`/`aria-disabled`, the loop image-swap payload (`data-image`, `data-image-srcset`, `data-image-large`, `data-image-width/height`) and `aria-describedby` |
| `render_state_layer()` | the MD3 hover/focus/ripple layer |
| `tooltip_link()` + `render_tooltip()` | the informative-tooltip id and the `bpaswc-tooltip--sr` fallback |

The shipped `templates/swatch-item.php` is the reference implementation. Keep it that way (D-025). A third-party swatch type that implements `SwatchTypeInterface` without extending `AbstractSwatchType` has no such helpers, so the template delegates to that type's own `render()`.

The same applies to `swatch-group.php`: a theme that copied it before the grid feature must re-add the `bpaswc-swatch-group--grid` class and the `$layout_style` custom properties, otherwise the group layout setting has no effect there.

## Assets

Edit only source files, then build:

| Source | Output |
| --- | --- |
| `assets/js/src/swatches.js` | `assets/js/swatches.js` + asset manifest |
| `assets/scss/` | `assets/css/swatches.css` |
| `admin/js/src/settings.js` | `admin/js/settings.js` + asset manifest |
| `admin/scss/` | `admin/css/admin.css` |

Compiled files are versioned and must be rebuilt for a release.
