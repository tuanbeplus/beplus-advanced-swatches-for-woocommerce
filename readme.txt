=== Beplus Advanced Swatches for WooCommerce ===
Contributors: beplusthemes
Tags: woocommerce, swatches, color swatches, variation swatches, product attributes
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Text Domain: beplus-advanced-swatches-for-woocommerce
Domain Path: /languages

Transform WooCommerce product variation dropdowns into beautiful visual swatches — color, image, button, or enhanced select — on single products and shop loops.

== Description ==

**Beplus Advanced Swatches for WooCommerce** replaces the default WooCommerce variation dropdown selectors with rich, visually appealing swatches so shoppers can see exactly what they are choosing. It is built on a clean, extensible architecture with SCSS-powered styling, a jQuery front end, and a full set of developer hooks.

The plugin keeps WooCommerce's native variation form fully intact behind the scenes, so pricing, stock status, image swapping, and add-to-cart validation continue to work exactly as expected.

= Key Features =

* **5 swatch types** — Color, Multi-Color, Image, Button/Label, and Enhanced Select
* **Per-attribute configuration** — choose the swatch type, shape, and multi-color layout for each global product attribute
* **Configurable dimensions** — set swatch width and height in pixels
* **3 shapes** — Round, Square, and Rounded Corner
* **Single product integration** — replaces the variation dropdown with inline swatches
* **Product loop integration** — display swatches on shop/category archives with a configurable position
* **Tooltips** — optional hover/focus tooltips with custom background and text colors
* **Out-of-stock styling** — visually mark unavailable variations (dimmed, crossed out, or hidden)
* **Auto-select first available** — optionally preselect the first in-stock variation
* **Variation image preview** — swap the loop thumbnail when clicking a swatch with a variation image
* **Clear selection link** — let shoppers reset a chosen attribute
* **Gutenberg block** — a "Product Swatches" block for use in any block template (renders a static, display-only preview)
* **Template override system** — copy templates into your theme to customize markup
* **20+ action and filter hooks** for deep customization
* **Clean, performant CSS** — compiled from SCSS with minification on release

= For Developers =

The plugin is built around a service container with PSR-4 autoloading. All hooks are declared as constants on `BeplusAdvancedSwatchesForWoocommerce\Core\HookManager`.

**Filters**

* `beplus_advanced_swatches.swatch_types` — register or replace swatch types.
* `beplus_advanced_swatches.swatch_html` — modify an individual swatch's HTML.
* `beplus_advanced_swatches.swatch_wrapper` — modify the wrapper HTML for a set of swatches.
* `beplus_advanced_swatches.swatch_group` — modify a single attribute group's HTML.
* `beplus_advanced_swatches.tooltip_html` — modify the tooltip markup.
* `beplus_advanced_swatches.swatch_classes` — modify the CSS classes applied to a swatch.
* `beplus_advanced_swatches.loop_position` — override the chosen loop position.
* `beplus_advanced_swatches.swatch_data` — modify the swatch data payload for a product.
* `beplus_advanced_swatches.swatch_image` — modify the resolved swatch image URL.
* `beplus_advanced_swatches_for_woocommerce_template_paths` — register additional template lookup paths.
* `beplus_advanced_swatches_for_woocommerce_load_frontend_assets` — conditionally control front-end asset loading.
* `beplus_advanced_swatches_for_woocommerce_load_admin_assets` — conditionally control admin asset loading.
* `beplus_advanced_swatches_for_woocommerce_inline_css` — modify the generated CSS custom properties.

**Actions**

* `beplus_advanced_swatches.before_swatches` / `beplus_advanced_swatches.after_swatches`
* `beplus_advanced_swatches.before_swatch_group` / `beplus_advanced_swatches.after_swatch_group`
* `beplus_advanced_swatches.before_swatch_item` / `beplus_advanced_swatches.after_swatch_item`
* `beplus_advanced_swatches.before_tooltip` / `beplus_advanced_swatches.after_tooltip`
* `beplus_advanced_swatches.swatch_selected` — fires client-side when a swatch is chosen.

**CSS custom properties** (override in your theme to restyle without touching plugin CSS):

`--bpaswc-swatch-width`, `--bpaswc-swatch-height`, `--bpaswc-swatch-radius`, `--bpaswc-spacing-between`, `--bpaswc-spacing-group`, `--bpaswc-swatch-bg`, `--bpaswc-swatch-border-color`, `--bpaswc-swatch-hover-border`, `--bpaswc-label-color`, `--bpaswc-clear-color`, `--bpaswc-selected-border-color`, `--bpaswc-selected-border-width`, `--bpaswc-selected-ring-color`, `--bpaswc-tooltip-bg`, `--bpaswc-tooltip-color`, `--bpaswc-oos-opacity`.

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/`.
2. Activate the plugin through the 'Plugins' menu in WordPress.
3. Ensure WooCommerce is installed and active.
4. Go to **WooCommerce → Advanced Swatches** to configure global settings.
5. Go to **Products → Attributes** to set the swatch type and shape per attribute, then assign colors or images to each term.

== Frequently Asked Questions ==

= Does this plugin require WooCommerce? =

Yes. WooCommerce must be installed and active. The plugin shows an admin notice if WooCommerce is missing and does not load its features.

= Will my variation pricing and stock still work? =

Yes. The plugin keeps WooCommerce's native `<select>` fields in place (hidden) and syncs swatch clicks to them, so all built-in variation logic continues to function.

= Can I customize the look without editing CSS files? =

Yes. Configure dimensions, shapes, colors, and tooltips from the settings page, or override the exposed CSS custom properties in your theme's stylesheet.

= How do I use the swatches in a custom template? =

Use the `[beplus_product_swatches]` shortcode, the "Product Swatches" Gutenberg block, or call the renderer via the `beplus_advanced_swatches_for_woocommerce_container()` helper. Templates can also be overridden by copying them into `your-theme/beplus-advanced-swatches-for-woocommerce/`.

The shortcode and block embed a **display-only** swatch preview: because an arbitrary post or block template has no WooCommerce variations form, clicking those swatches does not select a variation. Use them to showcase available options; variation selection happens on the product page itself.

= Can I add my own swatch type? =

Yes. Implement `BeplusAdvancedSwatchesForWoocommerce\Swatches\Types\SwatchTypeInterface` and register it through the `beplus_advanced_swatches.swatch_types` filter.

== Changelog ==

= 1.0.0 =
* Initial release.
* Color, Image, Button, and Select swatch types.
* Configurable width, height, and shape (round, square, rounded).
* Single product and product loop integration with configurable loop position.
* Tooltips, out-of-stock styling, auto-select, and hover variation image preview.
* Gutenberg block, template override system, and full developer hook set.

== Upgrade Notice ==

= 1.0.0 =
Initial release.
