# Architecture

## System overview

The plugin uses a small service container and WordPress hooks. `Plugin::boot()` registers services, calls `register()` on each module, registers REST controllers, and adds the block category.

```text
Plugin bootstrap
  -> Core\Plugin + Container
      -> settings, assets, swatch registry/data/renderer
      -> single product, product loop, variation helper
      -> admin term/attribute/product configuration
      -> styling and blocks
```

## Request flows

### Single variable-product page

1. WooCommerce renders variation form and native attribute selects.
2. `Frontend\SingleProduct` hooks into that markup and renders/docks swatch groups.
3. `SwatchDataProvider` converts product attributes and terms to normalized group/term data.
4. `SwatchRenderer` selects a type renderer and template wrappers.
5. `assets/js/src/swatches.js` updates the native select when a shopper chooses a swatch.
6. WooCommerce's variation script emits events; the plugin syncs selected and disabled visual states.

### Product loop

`Frontend\ProductLoop` renders compact swatches at a configured WooCommerce hook. A swatch click selects the option in place and (when the **Swap Image on Click** setting is on) swaps the product-card thumbnail to the option's variation image; it does **not** navigate to the product page. The normal product-card link still opens the product. WooCommerce's own query key for a preselected variation is `attribute_<attribute-slug>`, but the loop no longer builds such a URL.

### Block and shortcode

- Block: `blocks/product-swatches/block.json` + `render.php`; registration is discovered by `Blocks\BlockRegistry`.
- Shortcode: `[beplus_product_swatches product_id="123"]`, registered in `includes/hooks.php`.
- Both use the shared renderer, so do not assume a single-product variation form is present when changing markup or JavaScript. The block and shortcode render a **display-only** preview (D-008).

## Source layout

| Path | Responsibility |
| --- | --- |
| `src/Core/` | bootstrap, container, assets, hook names |
| `src/Settings/` | settings page, defaults, sanitation |
| `src/Swatches/` | data provider, rendering, tooltip, type registry |
| `src/Swatches/Types/` | button, color, image, select renderers |
| `src/Frontend/` | product-page and loop integration |
| `src/Admin/` | taxonomy, term meta, product override UI |
| `src/REST/` | public swatch data, protected settings routes, product swatch save |
| `src/Styling/` | dynamic CSS variables/custom CSS |
| `templates/` | overrideable PHP markup |
| `blocks/product-swatches/` | block metadata, editor, server render |

## Per-attribute configuration

`Admin\AttributeConfig` adds swatch controls to the WooCommerce global attribute add/edit screens (Products → Attributes):

- **Swatch Type** — stored as `bpaswc_attr_type_<id>` (default = global setting).
- **Swatch Shape** — stored as `bpaswc_attr_shape_<id>` (default = global setting).
- **Display in the product loop** — stored as `bpaswc_attr_loop_<id>`; values are `yes`/`no` and the default is `yes`. Read via `AttributeConfig::is_loop_visible_for_taxonomy()`.

`SwatchDataProvider::get_product_swatch_data()` skips attributes that are opted out when the render context is `loop`. Single-product rendering is unaffected. The resolution order is:

1. **Per-product override** — the "Display in the product loop" checkbox in the product data → **Swatches** tab (`ProductEditor`, stored in `_bpaswc_swatch_config` under `attributes.<attr>.loop` as `yes`/`no`).
2. **Attribute (taxonomy) setting** — `bpaswc_attr_loop_<id>` from the WooCommerce attribute screen.
3. **Default** — visible.

Custom (non-taxonomy) attributes have no taxonomy step. The final decision can be overridden with the `beplus_advanced_swatches.attribute_loop_visible` filter (`HookManager::FILTER_ATTR_LOOP_VISIBLE`). All three per-attribute options are removed on attribute deletion and by `uninstall.php` (prefix `bpaswc_attr_`).

## Per-product configuration (Swatches tab)

`Admin\ProductEditor` renders the product data → **Swatches** tab and stores the result in the `_bpaswc_swatch_config` post meta (`type`, `shape`, `size`, `loop`, and per-term `image_id`/`image_url`/`color`).

Saving happens in two ways, both routed through `ProductEditor::persist_swatch_config()` so they cannot drift:

- **Full product Update** — `save_product_meta()` on `woocommerce_process_product_meta` (nonce + `edit_product` capability).
- **AJAX "Save Swatches" button** — `REST\ProductSwatchController` (`POST beplus-advanced-swatches-for-woocommerce/v1/product-swatches/{id}`). The admin script (`admin/js/src/settings.js`) serializes the panel's `bpaswc_product_attrs[...]` fields into a nested object and posts it with the `X-WP-Nonce` header; the endpoint reuses `persist_swatch_config()`.

The endpoint requires the `edit_product` capability for the target product. Empty payloads delete the config meta, mirroring a normal save with the panel empty.

The panel markup is built by `ProductEditor::get_panel_html()`, which is shared by the initial page render and the **GET** variant of the same REST route. After WooCommerce saves the Attributes tab it fires `woocommerce_attributes_saved`; the admin script listens for it and re-fetches the panel so newly added/removed option values appear without a page reload.

## Rendering and templates

`SwatchRenderer` assembles wrapper, group, item/type, and tooltip HTML. Theme overrides live under:

```text
your-theme/beplus-advanced-swatches-for-woocommerce/
```

Use existing data keys and escape at output. Template locations can be filtered through `beplus_advanced_swatches_for_woocommerce_template_paths`.

## Assets

Edit only source files, then build:

| Source | Output |
| --- | --- |
| `assets/js/src/swatches.js` | `assets/js/swatches.js` + asset manifest |
| `assets/scss/` | `assets/css/swatches.css` |
| `admin/js/src/settings.js` | `admin/js/settings.js` + asset manifest |
| `admin/scss/` | `admin/css/admin.css` |

Compiled files are versioned and must be rebuilt for a release.
