---
name: Beplus Swatches — Architecture Map
description: Use when you need to find where code lives in beplus-advanced-swatches-for-woocommerce, or where a new feature must be added (rendering, data, settings, REST, admin UI, block, styles, assets). Gives the boot flow, module responsibilities, data flow and the exact files to change.
---

# Architecture map

PSR-4 namespace `BeplusAdvancedSwatchesForWoocommerce\` → `src/`.
Plain functions and the template loader live in `includes/`.
Templates live in `templates/` (overridable from the theme).

## Boot flow

1. `beplus-advanced-swatches-for-woocommerce.php` — plugin header, constants,
   autoloader, `includes/common.php`, `includes/hooks.php`
   (shortcode `[beplus_product_swatches]`).
2. `plugins_loaded` → `beplus_advanced_swatches_for_woocommerce_init()` →
   `beplus_advanced_swatches_for_woocommerce_boot()` → `Core\Plugin::boot()`.
3. `Plugin::register_core_services()` fills the PSR-11 `Core\Container`;
   `boot_registered_modules()` calls `register()` on every
   `Core\AbstractModule` in this order:
   `SettingsRegistry`, `BlockRegistry`, `AssetLoader`, `SwatchTypeRegistry`,
   `SwatchDataProvider`, `SwatchRenderer`, `SingleProduct`, `ProductLoop`,
   `TermMeta`, `AttributeConfig`, `ProductEditor`, `StylingModule`.
4. `rest_api_init` registers `REST\SwatchController`, `REST\SettingsController`,
   `REST\ProductSwatchController` (namespace
   `beplus-advanced-swatches-for-woocommerce/v1`).

Get a service instance with
`beplus_advanced_swatches_for_woocommerce_boot()->get_container()->get( Foo::class )`
(modules take `Container` in their constructor, so no `new`).

## Module responsibilities

| File | Responsibility |
| --- | --- |
| `Core/Plugin.php` | Container bootstrap, module boot order, REST/block registration, activation. |
| `Core/Container.php` | PSR-11 container. `get()` throws for unregistered ids. |
| `Core/AbstractModule.php` | Base class: holds the container, exposes `register()`. |
| `Core/HookManager.php` | **All** public hook names as constants (filters `beplus_advanced_swatches.*`, provider filters). Add new hooks here only. |
| `Core/AssetLoader.php` | Enqueues front/admin assets, localizes `window.bpaswcData` / `bpaswcAdmin`, scopes front-end loading. |
| `Settings/SettingsRegistry.php` | Settings page, option schema, defaults and sanitisation (`SettingsRegistry::get_defaults()`), option key `beplus_advanced_swatches_for_woocommerce_settings`. |
| `Swatches/SwatchDataProvider.php` | Product attributes → normalised groups/terms (type, shape, size, colour/image/tooltip, availability, variation image). Variation index is built here. |
| `Swatches/SwatchRenderer.php` | Renders a group/term to HTML, picks the type renderer, applies templates, size custom properties, and exposes the render filters. |
| `Swatches/SwatchTypeRegistry.php` | Registers built-in types and the `SwatchTypeInterface` filter. |
| `Swatches/Tooltip.php` | Tooltip markup and a11y ids. |
| `Swatches/Types/AbstractSwatchType.php` | Shared class/attribute building (`build_classes()`, `build_attributes()`), accessible name, tooltip linkage. |
| `Swatches/Types/{Color,Image,Button,Select}Swatch.php` | One renderer per swatch type. |
| `Frontend/SingleProduct.php` | Hooks `woocommerce_dropdown_variation_attribute_options_html`, swaps the native select for swatches, hides the native control, and keeps the block Product Gallery complete (`preserve_gallery_images()`). |
| `Frontend/ProductLoop.php` | Renders loop swatches at a configurable WooCommerce hook. |
| `Admin/TermMeta.php` | Swatch colour/image/tooltip fields on attribute terms; shows only the fields used by the resolved type. |
| `Admin/AttributeConfig.php` | Per-attribute swatch type/shape + "Display in the product loop" checkbox on WooCommerce's attribute screens. |
| `Admin/ProductEditor.php` | Product → **Swatches** tab, `_bpaswc_swatch_config` meta (the single source of truth reader is `ProductEditor::get_product_config()`), AJAX save/refresh endpoints. |
| `Styling/StylingModule.php` | Inline CSS from settings (`:root` custom properties + state styles), via `wp_add_inline_style()`. |
| `Blocks/BlockRegistry.php` | Registers `blocks/product-swatches` (display-only preview). |
| `REST/*` | `GET /swatches/{product_id}` (public swatch HTML, `context=single\|loop`), settings get/update, product swatch config GET/POST. |

## Data flow: single product

```
WooCommerce renders variation form + native <select>
  └─ filter woocommerce_dropdown_variation_attribute_options_html
       └─ Frontend\SingleProduct::filter_dropdown_html()
            └─ Swatches\SwatchRenderer::render_swatches()
                 └─ Swatches\SwatchDataProvider::get_product_swatch_data($id, 'single')
                      ├─ product attributes + terms (+ term meta)
                      ├─ resolve_type()/resolve_shape()/resolve_size()
                      └─ build_variation_index() → per-option availability + image
                 └─ SwatchTypeRegistry → Types\*Swatch::render()
                      └─ templates/swatch-wrapper.php, swatch-group.php, swatch-item.php
```

Then `assets/js/src/swatches.js` syncs the visual state to the native selects.

## Where to change what

| Task | Files |
| --- | --- |
| New swatch type | `Swatches/Types/` (implement `SwatchTypeInterface`, extend `AbstractSwatchType`), register in `SwatchTypeRegistry`, add option in `Settings/SettingsRegistry`, SCSS in `assets/scss/`. |
| Change swatch markup | `Swatches/Types/*`, `templates/swatch-*.php`, then rebuild assets if JS/CSS changed. |
| Change per-option data (colour, image, tooltip, availability) | `Swatches/SwatchDataProvider.php` |
| Change variation interaction | `assets/js/src/swatches.js` (+ the `bpaswc-woocommerce-contracts` skill) |
| New setting | `Settings/SettingsRegistry.php` (defaults + sanitize + UI), `Styling/StylingModule.php` if it produces CSS, `Core/AssetLoader.php` if JS needs it |
| New admin field | `Admin/TermMeta.php` (terms), `Admin/AttributeConfig.php` (attribute), `Admin/ProductEditor.php` (product) |
| New REST route | `REST/*` + register in `Plugin::init_rest_controllers()` |
| New hook | Add a constant to `Core/HookManager.php`, then call `apply_filters`/`do_action` |

## Persisted data

| Key | Where | Notes |
| --- | --- | --- |
| `beplus_advanced_swatches_for_woocommerce_settings` | option | Single array; defaults in `SettingsRegistry::get_defaults()`. |
| `_bpaswc_swatch_config` | product meta | `['attributes' => [ attr => ['type','shape','size','loop','terms' => [slug => [...]]] ]]`. Read only through `ProductEditor::get_product_config()`. |
| `bpaswc_color`, `bpaswc_image`, `bpaswc_tooltip` | term meta | Swatch data on taxonomy terms. |
| `bpaswc_attr_type_<id>`, `bpaswc_attr_shape_<id>`, `bpaswc_attr_loop_<id>` | option per attribute | Written by `Admin/AttributeConfig.php`; `uninstall.php` removes the prefix. |

## Template overrides

`templates/` is overridable from
`your-theme/beplus-advanced-swatches-for-woocommerce/` via
`beplus_advanced_swatches_for_woocommerce_locate_theme_template()` /
`..._get_template()` in `includes/common.php`. When you add variables to a
template, update the docblock at the top of the template file.

## Related docs

`docs/ARCHITECTURE.md` (long form), `docs/DECISIONS.md` (why things are the way
they are), `docs/PROJECT_RULES.md` (constraints).
