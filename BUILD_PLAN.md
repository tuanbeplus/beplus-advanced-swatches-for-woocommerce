# BePlus Advanced Swatches for WooCommerce — Build Plan

> **Target audience:** AI agents (and developers) building this plugin from scratch.
> **Architecture source:** The proven BePlus house style documented in
> `BEPLUS_PLUGIN_REVIEW_AND_BUILD_GUIDE.md` and implemented across
> `beplus-advanced-reviews-for-woocommerce`, `beplus-fast-product-filter-live-search-for-woocommerce`,
> and `beplus-site-assistant`.

---

## 0. Plugin Identity

| Field | Value |
|---|---|
| **Plugin Name** | Beplus Advanced Swatches for WooCommerce |
| **Slug** | `beplus-advanced-swatches-for-woocommerce` |
| **Text Domain** | `beplus-advanced-swatches-for-woocommerce` |
| **Prefix (PHP constants)** | `BEPLUS_ADVANCED_SWATCHES_FOR_WOOCOMMERCE_` |
| **Prefix (functions/options/hooks)** | `beplus_advanced_swatches_for_woocommerce_` |
| **Namespace** | `BeplusAdvancedSwatchesForWoocommerce` |
| **CSS class prefix** | `bpaswc-` |
| **JS global** | `bpaswcData` (frontend), `bpaswcAdmin` (admin) |
| **REST namespace** | `beplus-advanced-swatches-for-woocommerce/v1` |
| **Hook constant prefix** | `beplus_advanced_swatches.` |
| **Option key** | `beplus_advanced_swatches_for_woocommerce_settings` |
| **Version** | `1.0.0` |
| **Requires PHP** | 7.4 |
| **Requires at least (WP)** | 6.5 |
| **Requires Plugins** | `woocommerce` |
| **License** | GPL-2.0-or-later |

---

## 1. Product Vision & Feature Scope

### 1.1 What This Plugin Does

Replaces the default WooCommerce variation dropdown `<select>` with rich visual
swatches — **color circles**, **image thumbnails**, **label/button text**, or a
**styled dropdown** — on both **product single pages** and **product loop/archive
pages**. Every aspect is admin-controllable via a tabbed settings page under
WooCommerce in wp-admin.

### 1.2 Feature Matrix

| Feature | Description | Settings Control |
|---|---|---|
| **Swatch Types** | `select` (enhanced default), `color`, `image`, `button` (label/text) | Per-attribute config in product edit |
| **Swatch Dimensions** | Width & height in `px` | Global setting (per type override possible) |
| **Swatch Shape** | `round`, `square`, `rounded` (rounded corner) | Global setting + per-attribute override |
| **Tooltip** | Hover tooltip showing attribute term name | Global enable/disable toggle |
| **Tooltip Style** | Tooltip background color, text color, position (top/bottom) | Global setting |
| **Product Single** | Replace variation dropdown on single product pages | Enable/disable toggle |
| **Product Loop** | Display swatches on shop/archive/category pages | Enable/disable toggle |
| **Loop Position** | Position of swatches in product card: `before_title`, `after_title`, `after_price`, `after_rating`, `after_add_to_cart` | Dropdown/radio setting |
| **Loop Swatch Limit** | Max number of swatches visible in loop (e.g., show 4 + "+3 more") | Number input |
| **Out-of-Stock Style** | Visual treatment for unavailable variations: `cross`, `blur`, `hide`, `none` | Dropdown setting |
| **Selected State** | Border color, checkmark overlay, ring style for active swatch | Color picker + style select |
| **Disabled State** | Opacity, cross-out line for disabled/unavailable swatches | Range slider + toggle |
| **Separator/Divider** | Optional separator between swatch groups on single product | Toggle |
| **Attribute Label** | Show/hide attribute label above swatches (e.g., "Color:", "Size:") | Toggle |
| **Clear Selection** | Show/hide "Clear" link to reset selection | Toggle |
| **Auto-Select First** | Auto-select the first available variation on page load | Toggle |
| **AJAX Variation Image** | Swap product image in loop on swatch hover | Toggle |
| **Custom CSS** | Textarea for user's custom CSS | Textarea field |
| **Performance** | Lazy-load swatches on scroll in loops | Toggle |

### 1.3 Future-Ready Extension Points

- Filter hooks for every render output (swatch HTML, tooltip, wrapper)
- Action hooks before/after swatch groups, before/after individual swatches
- Pluggable swatch type registry (third parties can add new types like "radio", "dual-color", etc.)
- Template override system (theme can override templates from `theme/beplus-advanced-swatches-for-woocommerce/`)
- REST API for programmatic swatch data access
- Gutenberg block for manual swatch placement

---

## 2. Directory & File Structure

```
beplus-advanced-swatches-for-woocommerce/
├── beplus-advanced-swatches-for-woocommerce.php   # Bootstrap entry point
├── readme.txt                                      # WP.org spec
├── uninstall.php                                   # Clean removal
├── composer.json                                   # Composer config (PSR-4)
├── package.json                                    # Node tooling (SCSS, JS build)
├── webpack.config.js                               # Webpack for SCSS/JS compilation
├── .browserslistrc                                 # Browser support targets
├── .gitignore
│
├── src/                                            # PSR-4 autoloaded PHP classes
│   ├── Core/
│   │   ├── Plugin.php                              # Main boot, container wire-up
│   │   ├── Container.php                           # PSR-11-style DI container
│   │   ├── AbstractModule.php                      # Base module with register()
│   │   ├── HookManager.php                         # Hook name constants
│   │   ├── AssetLoader.php                         # Script/style enqueue
│   │   └── Placement.php                           # WooCommerce integration hooks
│   │
│   ├── Settings/
│   │   └── SettingsRegistry.php                    # Option array, sanitize, admin page
│   │
│   ├── Swatches/
│   │   ├── SwatchTypeRegistry.php                  # Registry of swatch types
│   │   ├── SwatchRenderer.php                      # Render swatch HTML output
│   │   ├── SwatchDataProvider.php                  # Get swatch data for attributes
│   │   ├── Types/
│   │   │   ├── SwatchTypeInterface.php             # Contract for all swatch types
│   │   │   ├── ColorSwatch.php                     # Color circle/square renderer
│   │   │   ├── ImageSwatch.php                     # Image thumbnail renderer
│   │   │   ├── ButtonSwatch.php                    # Text/label button renderer
│   │   │   └── SelectSwatch.php                    # Enhanced dropdown renderer
│   │   └── Tooltip.php                             # Tooltip logic & markup
│   │
│   ├── Frontend/
│   │   ├── SingleProduct.php                       # Single product page integration
│   │   ├── ProductLoop.php                         # Shop/archive loop integration
│   │   └── VariationHandler.php                    # AJAX variation data & image swap
│   │
│   ├── Admin/
│   │   ├── AttributeConfig.php                     # Per-attribute swatch type config UI
│   │   ├── TermMeta.php                            # Term meta for color/image per term
│   │   └── ProductEditor.php                       # Product edit screen enhancements
│   │
│   ├── Styling/
│   │   └── StylingModule.php                       # Inline CSS variables from settings
│   │
│   ├── REST/
│   │   ├── SwatchController.php                    # REST endpoints for swatch data
│   │   └── SettingsController.php                  # REST endpoint for settings (admin)
│   │
│   ├── Blocks/
│   │   └── BlockRegistry.php                       # Auto-discover blocks from blocks/
│   │
│   └── Functions/
│       └── helpers.php                             # Global helper functions
│
├── includes/
│   ├── common.php                                  # Prefixed helper functions
│   └── hooks.php                                   # Global hook registrations
│
├── admin/
│   ├── views/
│   │   └── settings-page.php                       # (optional) Settings page partial
│   ├── css/
│   │   └── admin.css                               # Admin settings page styles
│   ├── js/
│   │   ├── settings.js                             # Admin settings page JS
│   │   └── settings.asset.php                      # WP deps/version for settings.js
│   └── scss/
│       └── admin.scss                              # Admin SCSS source
│
├── assets/
│   ├── css/
│   │   ├── swatches.css                            # Compiled frontend CSS (min)
│   │   └── swatches.css.map                        # Source map (dev only, excluded from release)
│   ├── js/
│   │   ├── swatches.js                             # Compiled frontend JS (min)
│   │   ├── swatches.js.map                         # Source map (dev only)
│   │   └── swatches.asset.php                      # WP deps/version
│   └── scss/
│       ├── swatches.scss                           # Main SCSS entry
│       ├── _variables.scss                         # SCSS variables (sizes, colors, shapes)
│       ├── _mixins.scss                            # Reusable SCSS mixins
│       ├── _swatch-base.scss                       # Base swatch styles
│       ├── _swatch-color.scss                      # Color type specific
│       ├── _swatch-image.scss                      # Image type specific
│       ├── _swatch-button.scss                     # Button/label type specific
│       ├── _swatch-select.scss                     # Enhanced select type
│       ├── _tooltip.scss                           # Tooltip styles
│       ├── _loop.scss                              # Product loop swatch styles
│       ├── _single.scss                            # Single product swatch styles
│       └── _states.scss                            # Active, disabled, out-of-stock states
│
├── blocks/
│   └── product-swatches/
│       ├── block.json                              # Block metadata (apiVersion 3)
│       ├── index.js                                # Editor script
│       ├── index.asset.php                         # Editor deps/version
│       ├── view.js                                 # Frontend script
│       ├── view.asset.php                          # Frontend deps/version
│       ├── render.php                              # Server-side render
│       └── style.css                               # Block styles
│
├── templates/
│   ├── swatch-wrapper.php                          # Main swatches wrapper
│   ├── swatch-item.php                             # Individual swatch item
│   ├── swatch-group.php                            # Group of swatches per attribute
│   ├── tooltip.php                                 # Tooltip markup
│   └── partials/
│       ├── loop-swatches.php                       # Product loop swatches
│       └── single-swatches.php                     # Single product swatches
│
├── languages/
│   └── index.php                                   # Placeholder
│
└── vendor/                                         # Composer autoloader (if present)
    └── autoload.php
```

---

## 3. Build Steps (Ordered)

### Phase 1: Scaffold & Core Architecture

#### Step 1: Bootstrap File
**File:** `beplus-advanced-swatches-for-woocommerce.php`

Follow the exact BePlus pattern from `beplus-advanced-reviews-for-woocommerce.php`:

```
- Plugin header with all required fields (Name, URI, Description, Version,
  Requires at least, Requires PHP, Requires Plugins: woocommerce, Author,
  License, Text Domain, Domain Path)
- ABSPATH guard
- Define constants: VERSION, PLUGIN_DIR, PLUGIN_URL, PLUGIN_BASENAME
- Dual autoloader (Composer + manual spl_autoload_register fallback)
- require includes/common.php and includes/hooks.php
- is_woocommerce_active() check function
- boot() function (static $plugin singleton)
- plugins_loaded init hook
- admin_notices for missing WooCommerce
- register_activation_hook with PHP version + WooCommerce guards
- register_deactivation_hook
```

#### Step 2: Core Container & Module System
**Files:** `src/Core/Container.php`, `src/Core/AbstractModule.php`

Copy verbatim from the Reviews plugin:
- `Container` with `set()`, `get()`, `register()` — singleton-per-request
- `AbstractModule` with `$container`, `$version`, `$plugin_dir`, `$plugin_url`, abstract `register()`

#### Step 3: Hook Manager
**File:** `src/Core/HookManager.php`

```php
final class HookManager {
    // Service/extension hooks
    public const SERVICES              = 'beplus_advanced_swatches.services';
    public const BLOCKS                = 'beplus_advanced_swatches.blocks';

    // Swatch type registry
    public const SWATCH_TYPES          = 'beplus_advanced_swatches.swatch_types';

    // Render filters
    public const FILTER_SWATCH_HTML    = 'beplus_advanced_swatches.swatch_html';
    public const FILTER_SWATCH_WRAPPER = 'beplus_advanced_swatches.swatch_wrapper';
    public const FILTER_SWATCH_GROUP   = 'beplus_advanced_swatches.swatch_group';
    public const FILTER_TOOLTIP_HTML   = 'beplus_advanced_swatches.tooltip_html';
    public const FILTER_SWATCH_CLASSES = 'beplus_advanced_swatches.swatch_classes';
    public const FILTER_LOOP_POSITION  = 'beplus_advanced_swatches.loop_position';
    public const FILTER_SWATCH_DATA    = 'beplus_advanced_swatches.swatch_data';
    public const FILTER_SWATCH_IMAGE   = 'beplus_advanced_swatches.swatch_image';

    // Action hooks
    public const ACTION_BEFORE_SWATCHES       = 'beplus_advanced_swatches.before_swatches';
    public const ACTION_AFTER_SWATCHES        = 'beplus_advanced_swatches.after_swatches';
    public const ACTION_BEFORE_SWATCH_GROUP   = 'beplus_advanced_swatches.before_swatch_group';
    public const ACTION_AFTER_SWATCH_GROUP    = 'beplus_advanced_swatches.after_swatch_group';
    public const ACTION_BEFORE_SWATCH_ITEM    = 'beplus_advanced_swatches.before_swatch_item';
    public const ACTION_AFTER_SWATCH_ITEM     = 'beplus_advanced_swatches.after_swatch_item';
    public const ACTION_BEFORE_TOOLTIP        = 'beplus_advanced_swatches.before_tooltip';
    public const ACTION_AFTER_TOOLTIP         = 'beplus_advanced_swatches.after_tooltip';
    public const ACTION_SWATCH_SELECTED       = 'beplus_advanced_swatches.swatch_selected';

    // Template override
    public static function template_paths(): string {
        return 'beplus_advanced_swatches_for_woocommerce_template_paths';
    }
}
```

#### Step 4: Plugin Boot
**File:** `src/Core/Plugin.php`

Following the Reviews plugin pattern:

```php
class Plugin {
    private Container $container;

    public function __construct() {
        $this->container = new Container();
    }

    public function boot(): void {
        $this->register_core_services();
        $this->register_services_from_filter();
        $this->boot_registered_modules();
        add_action( 'rest_api_init', array( $this, 'init_rest_controllers' ) );
        add_filter( 'block_categories_all', array( $this, 'register_block_category' ) );
    }

    private function register_core_services(): void {
        // Register: SettingsRegistry, BlockRegistry, AssetLoader,
        //   Placement, SwatchTypeRegistry, SwatchRenderer,
        //   SwatchDataProvider, SingleProduct, ProductLoop,
        //   VariationHandler, AttributeConfig, TermMeta,
        //   StylingModule, Tooltip
    }

    private function boot_registered_modules(): void {
        // Instantiate and call ->register() on each module
    }

    public function init_rest_controllers(): void {
        // Register SwatchController, SettingsController
    }

    public function activate(): void { flush_rewrite_rules(); }
    public function deactivate(): void { flush_rewrite_rules(); }
}
```

---

### Phase 2: Settings System

#### Step 5: Settings Defaults & Registry
**File:** `src/Settings/SettingsRegistry.php`

One option array with exhaustive sanitization. Tabs: **General**, **Single Product**, **Product Loop**, **Styling**.

**Default settings tree:**

```php
private function get_defaults(): array {
    return array(
        // === General Tab ===
        'swatch_default_type'       => 'select',      // select|color|image|button
        'swatch_width'              => 36,             // px
        'swatch_height'             => 36,             // px
        'swatch_shape'              => 'round',        // round|square|rounded
        'swatch_border_radius'      => 5,              // px (for 'rounded' shape)
        'tooltip_enabled'           => true,
        'tooltip_bg_color'          => '#333333',
        'tooltip_text_color'        => '#FFFFFF',
        'tooltip_position'          => 'top',          // top|bottom
        'show_attribute_label'      => true,
        'show_clear_link'           => true,
        'auto_select_first'         => false,
        'out_of_stock_style'        => 'cross',        // cross|blur|hide|none
        'out_of_stock_opacity'      => 0.4,

        // === Single Product Tab ===
        'enable_single'             => true,
        'single_separator'          => false,

        // === Product Loop Tab ===
        'enable_loop'               => false,
        'loop_position'             => 'after_title',  // before_title|after_title|after_price|after_rating|after_add_to_cart
        'loop_swatch_limit'         => 0,              // 0 = show all
        'loop_more_text'            => '+{count} more',
        'loop_image_swap'           => false,           // swap product image on hover
        'loop_lazy_load'            => false,

        // === Styling Tab ===
        'selected_border_color'     => '#000000',
        'selected_border_width'     => 2,              // px
        'selected_style'            => 'border',       // border|checkmark|ring
        'selected_ring_color'       => '#000000',
        'spacing_between'           => 8,              // px gap between swatches
        'spacing_group'             => 16,             // px gap between swatch groups

        // === Colors (CSS custom properties) ===
        'colors' => array(
            'swatch_border'           => '#DDDDDD',
            'swatch_hover_border'     => '#999999',
            'swatch_bg'               => '#FFFFFF',
            'label_text'              => '#333333',
            'clear_link'              => '#0073aa',
        ),

        // === Advanced ===
        'custom_css'                => '',
    );
}
```

**Sanitization rules:**

```
- swatch_default_type       → in_array whitelist ['select','color','image','button']
- swatch_width/height       → absint, min(12), max(120)
- swatch_shape              → in_array whitelist ['round','square','rounded']
- swatch_border_radius      → absint, min(0), max(60)
- tooltip_enabled           → boolean
- tooltip_bg_color          → sanitize_hex_color
- tooltip_text_color        → sanitize_hex_color
- tooltip_position          → in_array whitelist ['top','bottom']
- show_attribute_label      → boolean
- show_clear_link           → boolean
- auto_select_first         → boolean
- out_of_stock_style        → in_array whitelist ['cross','blur','hide','none']
- out_of_stock_opacity      → floatval, min(0), max(1)
- enable_single             → boolean
- single_separator          → boolean
- enable_loop               → boolean
- loop_position             → in_array whitelist
- loop_swatch_limit         → absint, min(0), max(20)
- loop_more_text            → sanitize_text_field
- loop_image_swap           → boolean
- loop_lazy_load            → boolean
- selected_border_color     → sanitize_hex_color
- selected_border_width     → absint, min(1), max(6)
- selected_style            → in_array whitelist ['border','checkmark','ring']
- selected_ring_color       → sanitize_hex_color
- spacing_between           → absint, min(0), max(30)
- spacing_group             → absint, min(0), max(50)
- colors.*                  → sanitize_hex_color per key
- custom_css                → wp_strip_all_tags
```

#### Step 6: Settings Page UI
**Inside:** `src/Settings/SettingsRegistry.php` → `render_settings_page()`

Admin submenu under WooCommerce: `add_submenu_page('woocommerce', ...)`

**Tab structure:**

```
┌──────────────────────────────────────────────────────────────────┐
│  Advanced Swatches Settings                                       │
│  Configure product variation swatches appearance and behavior.    │
│                                                                   │
│  ┌─────────┐ ┌──────────────┐ ┌──────────────┐ ┌─────────┐      │
│  │ General │ │ Single Prod. │ │ Product Loop │ │ Styling │      │
│  └─────────┘ └──────────────┘ └──────────────┘ └─────────┘      │
│                                                                   │
│  ┌─ General ─────────────────────────────────────────────────┐   │
│  │                                                            │   │
│  │  ┌─ Swatch Appearance ──────────────────────────────────┐ │   │
│  │  │  Default Type:    [Select ▾] (select|color|image|btn)│ │   │
│  │  │  Width:           [36] px                             │ │   │
│  │  │  Height:          [36] px                             │ │   │
│  │  │  Shape:           ○ Round  ○ Square  ○ Rounded Corner│ │   │
│  │  │  Border Radius:   [5] px  (visible when Rounded)     │ │   │
│  │  └──────────────────────────────────────────────────────┘ │   │
│  │                                                            │   │
│  │  ┌─ Tooltip ────────────────────────────────────────────┐ │   │
│  │  │  Enable Tooltip:  [ON/OFF toggle switch]              │ │   │
│  │  │  Background:      [■ #333333]                         │ │   │
│  │  │  Text Color:      [■ #FFFFFF]                         │ │   │
│  │  │  Position:        [Top ▾]                             │ │   │
│  │  └──────────────────────────────────────────────────────┘ │   │
│  │                                                            │   │
│  │  ┌─ Behavior ───────────────────────────────────────────┐ │   │
│  │  │  Show Attribute Label:  [ON/OFF]                      │ │   │
│  │  │  Show Clear Link:       [ON/OFF]                      │ │   │
│  │  │  Auto-select First:     [ON/OFF]                      │ │   │
│  │  │  Out-of-Stock Style:    [Cross ▾]                     │ │   │
│  │  │  Out-of-Stock Opacity:  [────●── 0.4]                 │ │   │
│  │  └──────────────────────────────────────────────────────┘ │   │
│  │                                                            │   │
│  └───────────────────────────────────────────────────────────┘   │
│                                                                   │
│  [Save Changes]                                                   │
└──────────────────────────────────────────────────────────────────┘
```

**UI Component Pattern:**

Each section is a **card** (`bpaswc-settings__card`) containing:
- Card title (`h2.bpaswc-settings__card-title`)
- Description text where needed
- `form-table` for label/input rows
- Toggle switches rendered as styled `<input type="checkbox">` with a custom CSS toggle
- Color pickers as `<input type="color">`
- Radio groups for shape selection with visual preview
- Range sliders with displayed value for opacity
- Clear group labels and inline instructions (`<p class="description">`)

---

### Phase 3: Attribute Configuration (Admin)

#### Step 7: Term Meta for Swatch Values
**File:** `src/Admin/TermMeta.php`

Hook into WooCommerce attribute term edit screens to add:
- **Color picker** field (for `color` type) → stores as `bpaswc_color` term meta
- **Image upload** field (for `image` type) → stores as `bpaswc_image` term meta (attachment ID)
- **Swatch type override** per-attribute → stores as `bpaswc_swatch_type` taxonomy meta

**WooCommerce hooks used:**
```php
// Add fields to attribute term add/edit forms
add_action( 'pa_{attribute}_add_form_fields', ... );
add_action( 'pa_{attribute}_edit_form_fields', ... );
add_action( 'created_pa_{attribute}', ... );  // save on create
add_action( 'edited_pa_{attribute}', ... );   // save on edit

// Or dynamically for all product attributes:
add_action( 'admin_init', function() {
    $taxonomies = wc_get_attribute_taxonomy_names();
    foreach ( $taxonomies as $taxonomy ) {
        add_action( "{$taxonomy}_add_form_fields", ... );
        add_action( "{$taxonomy}_edit_form_fields", ... );
        add_action( "created_{$taxonomy}", ... );
        add_action( "edited_{$taxonomy}", ... );
    }
});
```

#### Step 8: Attribute-Level Swatch Type Config
**File:** `src/Admin/AttributeConfig.php`

On the WooCommerce **Attributes** admin page (`product_page_product_attributes`), add a
column showing the configured swatch type and a way to set the default type for
each attribute taxonomy.

**Data storage:**
- Global attribute swatch type: stored as `wc_attribute_` option or via
  `wc_get_attribute()` → custom meta via `update_option('bpaswc_attribute_type_pa_color', 'color')`

#### Step 9: Product Editor Enhancements
**File:** `src/Admin/ProductEditor.php`

On the product edit screen's **Variations** tab:
- Show a preview of which swatch type each attribute uses
- Allow per-product override of swatch type
- Store as product meta: `_bpaswc_swatch_config` (serialized array)

---

### Phase 4: Swatch Type System

#### Step 10: Swatch Type Interface
**File:** `src/Swatches/Types/SwatchTypeInterface.php`

```php
interface SwatchTypeInterface {
    public function get_type(): string;
    public function get_label(): string;
    public function render( array $term_data, array $settings, bool $is_selected, bool $is_disabled ): string;
    public function get_admin_fields(): array;
}
```

#### Step 11: Implement Swatch Types

**`ColorSwatch.php`:**
- Renders a `<span>` with inline `background-color` from term meta `bpaswc_color`
- Supports CSS border for selected state
- Shape controlled by settings (round = 50% border-radius, square = 0, rounded = Npx)

**`ImageSwatch.php`:**
- Renders an `<img>` from term meta `bpaswc_image` (attachment URL via `wp_get_attachment_image_url`)
- Fallback to term name text if no image set
- Lazy-loading attribute when `loop_lazy_load` is on

**`ButtonSwatch.php`:**
- Renders a `<span>` or `<button>` with the term name as text
- Clean label styling with padding, border, background

**`SelectSwatch.php`:**
- Enhanced `<select>` dropdown with custom styling
- Option to show color/image preview inline with option text
- Fallback for accessibility

#### Step 12: Swatch Type Registry
**File:** `src/Swatches/SwatchTypeRegistry.php`

```php
class SwatchTypeRegistry extends AbstractModule {
    private array $types = array();

    public function register(): void {
        $this->register_default_types();
        // Allow third-party swatch types
        $this->types = apply_filters( HookManager::SWATCH_TYPES, $this->types );
    }

    private function register_default_types(): void {
        $this->add_type( new Types\SelectSwatch() );
        $this->add_type( new Types\ColorSwatch() );
        $this->add_type( new Types\ImageSwatch() );
        $this->add_type( new Types\ButtonSwatch() );
    }

    public function add_type( Types\SwatchTypeInterface $type ): void { ... }
    public function get_type( string $slug ): ?Types\SwatchTypeInterface { ... }
    public function get_all_types(): array { ... }
}
```

---

### Phase 5: Frontend Rendering

#### Step 13: Swatch Data Provider
**File:** `src/Swatches/SwatchDataProvider.php`

Collects all data needed to render swatches for a product:
- Product's variation attributes
- Term meta (colors, images) for each term
- Variation availability/stock status
- Active swatch type per attribute
- Merges global settings + per-attribute + per-product overrides

#### Step 14: Swatch Renderer
**File:** `src/Swatches/SwatchRenderer.php`

The central rendering engine:

```php
class SwatchRenderer extends AbstractModule {
    public function register(): void {
        // Nothing here — called by SingleProduct and ProductLoop
    }

    public function render_swatches( int $product_id, string $context = 'single' ): string {
        // 1. Get swatch data from SwatchDataProvider
        // 2. For each attribute:
        //    a. do_action( HookManager::ACTION_BEFORE_SWATCH_GROUP, ... )
        //    b. Optional label
        //    c. For each term:
        //       - do_action( HookManager::ACTION_BEFORE_SWATCH_ITEM, ... )
        //       - Render via SwatchTypeInterface->render()
        //       - apply_filters( HookManager::FILTER_SWATCH_HTML, ... )
        //       - Optional tooltip
        //       - do_action( HookManager::ACTION_AFTER_SWATCH_ITEM, ... )
        //    d. Optional clear link
        //    e. do_action( HookManager::ACTION_AFTER_SWATCH_GROUP, ... )
        // 3. Wrap in container with hooks
        // 4. Return filtered HTML
    }
}
```

#### Step 15: Single Product Integration
**File:** `src/Frontend/SingleProduct.php`

```php
class SingleProduct extends AbstractModule {
    public function register(): void {
        if ( ! beplus_advanced_swatches_for_woocommerce_is_single_enabled() ) {
            return;
        }

        // Remove default WooCommerce variation dropdown
        remove_action( 'woocommerce_variable_add_to_cart',
            'woocommerce_variable_add_to_cart', 30 );

        // Add our swatch-enhanced variation form
        add_action( 'woocommerce_variable_add_to_cart',
            array( $this, 'render_swatch_form' ), 30 );

        // OR: Filter the variation form template
        add_filter( 'wc_get_template', array( $this, 'override_variation_template' ), 10, 5 );
    }
}
```

**Strategy for single product:**
- Hook into `woocommerce_variable_add_to_cart` or filter `wc_get_template` for
  `single-product/add-to-cart/variable.php`
- Render the swatch UI _alongside_ (or replacing) the `<select>` dropdowns
- Keep hidden `<select>` elements for WooCommerce JS compatibility
- Use JS to sync swatch clicks → hidden select values → WooCommerce variation JS

#### Step 16: Product Loop Integration
**File:** `src/Frontend/ProductLoop.php`

```php
class ProductLoop extends AbstractModule {
    public function register(): void {
        if ( ! beplus_advanced_swatches_for_woocommerce_is_loop_enabled() ) {
            return;
        }

        $position = beplus_advanced_swatches_for_woocommerce_get_loop_position();
        $hook = $this->get_woo_hook_for_position( $position );
        $priority = $this->get_priority_for_position( $position );

        add_action( $hook, array( $this, 'render_loop_swatches' ), $priority );
    }

    private function get_woo_hook_for_position( string $position ): string {
        $map = array(
            'before_title'     => 'woocommerce_shop_loop_item_title',
            'after_title'      => 'woocommerce_shop_loop_item_title',
            'after_price'      => 'woocommerce_after_shop_loop_item_title',
            'after_rating'     => 'woocommerce_after_shop_loop_item_title',
            'after_add_to_cart'=> 'woocommerce_after_shop_loop_item',
        );
        return $map[ $position ] ?? 'woocommerce_after_shop_loop_item_title';
    }
}
```

**Loop position → WooCommerce hooks mapping:**

| Position Setting | WooCommerce Hook | Priority |
|---|---|---|
| `before_title` | `woocommerce_shop_loop_item_title` | 5 (before default 10) |
| `after_title` | `woocommerce_shop_loop_item_title` | 15 (after default 10) |
| `after_price` | `woocommerce_after_shop_loop_item_title` | 15 (after price at 10) |
| `after_rating` | `woocommerce_after_shop_loop_item_title` | 8 (after rating at 5) |
| `after_add_to_cart` | `woocommerce_after_shop_loop_item` | 15 (after button at 10) |

#### Step 17: Variation Handler (AJAX)
**File:** `src/Frontend/VariationHandler.php`

- Listen for swatch clicks via JS
- Sync selected values to WooCommerce variation form
- Trigger `wc_variation_form` events (`found_variation`, `check_variations`)
- Handle image swap on loop hover (AJAX or data-attribute based)

---

### Phase 6: Tooltip System

#### Step 18: Tooltip
**File:** `src/Swatches/Tooltip.php`

```php
class Tooltip {
    public static function render( string $text, array $settings ): string {
        if ( empty( $settings['tooltip_enabled'] ) ) {
            return '';
        }

        $html = sprintf(
            '<span class="bpaswc-tooltip bpaswc-tooltip--%s">%s</span>',
            esc_attr( $settings['tooltip_position'] ),
            esc_html( $text )
        );

        return apply_filters( HookManager::FILTER_TOOLTIP_HTML, $html, $text, $settings );
    }
}
```

CSS-only tooltip using `::before`/`::after` pseudo-elements with CSS custom
properties for colors. No JS required for basic tooltip — just CSS hover states.

---

### Phase 7: Styling Module

#### Step 19: Dynamic CSS Variables
**File:** `src/Styling/StylingModule.php`

Following the Reviews plugin `StylingModule` pattern:

```php
class StylingModule extends AbstractModule {
    private const CSS_MAP = array(
        'swatch_width'          => '--bpaswc-width',
        'swatch_height'         => '--bpaswc-height',
        'swatch_border_radius'  => '--bpaswc-radius',
        'selected_border_color' => '--bpaswc-selected-border',
        'selected_border_width' => '--bpaswc-selected-width',
        'selected_ring_color'   => '--bpaswc-ring-color',
        'spacing_between'       => '--bpaswc-gap',
        'spacing_group'         => '--bpaswc-group-gap',
        'out_of_stock_opacity'  => '--bpaswc-oos-opacity',
        'tooltip_bg_color'      => '--bpaswc-tooltip-bg',
        'tooltip_text_color'    => '--bpaswc-tooltip-text',
    );

    // + color map from settings['colors']

    public function register(): void {
        add_action( 'wp_head', array( $this, 'output_inline_css' ), 9999 );
    }

    public function output_inline_css(): void {
        // Only output variables that differ from CSS defaults
        // Output custom_css from settings if present
    }
}
```

---

### Phase 8: Asset Pipeline (SCSS / JS Build System)

#### Step 20: Build Tooling

**`package.json`:**
```json
{
    "name": "beplus-advanced-swatches-for-woocommerce",
    "version": "1.0.0",
    "private": true,
    "scripts": {
        "dev": "webpack --mode=development --watch",
        "build": "webpack --mode=production",
        "lint:scss": "stylelint 'assets/scss/**/*.scss'",
        "lint:js": "eslint 'assets/js/src/**/*.js'"
    },
    "devDependencies": {
        "webpack": "^5.x",
        "webpack-cli": "^5.x",
        "mini-css-extract-plugin": "^2.x",
        "css-minimizer-webpack-plugin": "^5.x",
        "sass": "^1.x",
        "sass-loader": "^13.x",
        "css-loader": "^6.x",
        "postcss-loader": "^7.x",
        "postcss": "^8.x",
        "autoprefixer": "^10.x",
        "terser-webpack-plugin": "^5.x",
        "@wordpress/dependency-extraction-webpack-plugin": "^5.x",
        "stylelint": "^15.x",
        "eslint": "^8.x"
    }
}
```

**Why Webpack:**
- Official WordPress tooling uses Webpack (`@wordpress/scripts` is Webpack-based)
- `@wordpress/dependency-extraction-webpack-plugin` auto-generates `*.asset.php`
  files mapping WordPress script handles to dependencies — required for the
  "ZIP must run as-is" rule
- Produces minified CSS from SCSS, minified JS, source maps, and asset manifests
- Single tool for both SCSS compilation and JS bundling

**`webpack.config.js` produces:**
```
assets/css/swatches.css          ← compiled + minified from SCSS
assets/js/swatches.js            ← compiled + minified frontend JS
assets/js/swatches.asset.php     ← auto-generated dependencies
admin/css/admin.css              ← compiled + minified admin SCSS
admin/js/settings.js             ← compiled + minified admin JS
admin/js/settings.asset.php      ← auto-generated dependencies
```

#### Step 21: SCSS Architecture

**`assets/scss/swatches.scss` (main entry):**
```scss
// Foundation
@import 'variables';
@import 'mixins';

// Components
@import 'swatch-base';
@import 'swatch-color';
@import 'swatch-image';
@import 'swatch-button';
@import 'swatch-select';
@import 'tooltip';
@import 'states';

// Contexts
@import 'single';
@import 'loop';
```

**`assets/scss/_variables.scss`:**
```scss
// Dimensions (overridable via CSS custom properties)
$bpaswc-width: var(--bpaswc-width, 36px);
$bpaswc-height: var(--bpaswc-height, 36px);
$bpaswc-radius: var(--bpaswc-radius, 50%);
$bpaswc-gap: var(--bpaswc-gap, 8px);
$bpaswc-group-gap: var(--bpaswc-group-gap, 16px);

// Colors
$bpaswc-border: var(--bpaswc-border, #ddd);
$bpaswc-hover-border: var(--bpaswc-hover-border, #999);
$bpaswc-selected-border: var(--bpaswc-selected-border, #000);
$bpaswc-selected-width: var(--bpaswc-selected-width, 2px);
$bpaswc-oos-opacity: var(--bpaswc-oos-opacity, 0.4);

// Tooltip
$bpaswc-tooltip-bg: var(--bpaswc-tooltip-bg, #333);
$bpaswc-tooltip-text: var(--bpaswc-tooltip-text, #fff);

// Transitions
$bpaswc-transition: 0.2s ease;
```

**`assets/scss/_mixins.scss`:**
```scss
@mixin bpaswc-shape($shape) {
    @if $shape == 'round' {
        border-radius: 50%;
    } @else if $shape == 'square' {
        border-radius: 0;
    } @else if $shape == 'rounded' {
        border-radius: $bpaswc-radius;
    }
}

@mixin bpaswc-swatch-base {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: $bpaswc-width;
    height: $bpaswc-height;
    border: 1px solid $bpaswc-border;
    cursor: pointer;
    transition: border-color $bpaswc-transition, opacity $bpaswc-transition,
                box-shadow $bpaswc-transition;
    position: relative;
    box-sizing: border-box;
    overflow: hidden;

    &:hover {
        border-color: $bpaswc-hover-border;
    }
}

@mixin bpaswc-disabled {
    opacity: $bpaswc-oos-opacity;
    pointer-events: none;
    cursor: not-allowed;
}
```

#### Step 22: Frontend JavaScript (jQuery)

**`assets/js/src/swatches.js`:**

```javascript
(function($) {
    'use strict';

    var bpaswc = window.bpaswcData || {};

    /**
     * Single product swatch handler
     */
    var SingleSwatches = {
        init: function() {
            $(document).on('click', '.bpaswc-swatch-item:not(.bpaswc-swatch-item--disabled)',
                this.onSwatchClick.bind(this));
            $(document).on('click', '.bpaswc-clear-selection',
                this.onClearClick.bind(this));

            if (bpaswc.autoSelectFirst) {
                this.autoSelectFirst();
            }
        },

        onSwatchClick: function(e) {
            var $swatch = $(e.currentTarget);
            var $group = $swatch.closest('.bpaswc-swatch-group');
            var attribute = $group.data('attribute');
            var value = $swatch.data('value');

            // Toggle selection
            $group.find('.bpaswc-swatch-item').removeClass('bpaswc-swatch-item--selected');
            $swatch.addClass('bpaswc-swatch-item--selected');

            // Sync to hidden WooCommerce select
            var $select = $swatch.closest('.variations')
                .find('select[data-attribute_name="attribute_' + attribute + '"]');
            $select.val(value).trigger('change');

            // Fire custom event
            $(document).trigger('bpaswc:swatch_selected', [attribute, value, $swatch]);
        },

        onClearClick: function(e) {
            e.preventDefault();
            var $group = $(e.currentTarget).closest('.bpaswc-swatch-group');
            $group.find('.bpaswc-swatch-item').removeClass('bpaswc-swatch-item--selected');
            var attribute = $group.data('attribute');
            var $select = $group.closest('.variations')
                .find('select[data-attribute_name="attribute_' + attribute + '"]');
            $select.val('').trigger('change');
        },

        autoSelectFirst: function() { /* ... */ },

        updateAvailability: function(variations) { /* ... */ }
    };

    /**
     * Loop swatch handler (product archive pages)
     */
    var LoopSwatches = {
        init: function() {
            if (!bpaswc.loopEnabled) return;

            $(document).on('mouseenter', '.bpaswc-loop-swatch', this.onHover.bind(this));
            $(document).on('mouseleave', '.bpaswc-loop-swatch', this.onLeave.bind(this));
            $(document).on('click', '.bpaswc-loop-swatch', this.onClick.bind(this));
        },

        onHover: function(e) {
            if (!bpaswc.loopImageSwap) return;
            // Swap product image
        },

        onLeave: function(e) {
            // Restore original image
        },

        onClick: function(e) {
            // Navigate to product with pre-selected variation
        }
    };

    // Initialize on document ready
    $(function() {
        SingleSwatches.init();
        LoopSwatches.init();
    });

    // Re-init after WooCommerce AJAX (e.g., found_variation)
    $(document).on('found_variation', '.variations_form', function(e, variation) {
        SingleSwatches.updateAvailability(variation);
    });

    $(document).on('reset_data', '.variations_form', function() {
        // Reset all swatches to default state
    });

})(jQuery);
```

#### Step 23: Admin Settings JavaScript

**`admin/js/src/settings.js`:**

```javascript
(function($) {
    'use strict';

    // Tab switching
    $(document).on('click', '.bpaswc-settings__tab', function(e) {
        e.preventDefault();
        var tab = $(this).data('bpaswc-tab');
        $('.bpaswc-settings__tab').removeClass('is-active');
        $(this).addClass('is-active');
        $('.bpaswc-settings__panel').removeClass('is-active');
        $('[data-bpaswc-panel="' + tab + '"]').addClass('is-active');
    });

    // Toggle switch behavior
    $(document).on('change', '.bpaswc-toggle__input', function() {
        var $card = $(this).closest('.bpaswc-settings__card');
        var $conditional = $card.find('[data-bpaswc-depends="' + $(this).attr('name') + '"]');
        $conditional.toggle($(this).is(':checked'));
    });

    // Shape preview
    $(document).on('change', '[name*="swatch_shape"]', function() {
        var shape = $(this).val();
        $('.bpaswc-shape-preview').attr('data-shape', shape);
    });

    // Range slider value display
    $(document).on('input', '.bpaswc-range__input', function() {
        $(this).siblings('.bpaswc-range__value').text($(this).val());
    });

    // Conditional field visibility (e.g., border_radius only for 'rounded')
    $(document).on('change', '[name*="swatch_shape"]', function() {
        var isRounded = $(this).val() === 'rounded';
        $('.bpaswc-settings__radius-row').toggle(isRounded);
    });

})(jQuery);
```

---

### Phase 9: Asset Loading

#### Step 24: Asset Loader
**File:** `src/Core/AssetLoader.php`

Following the Reviews plugin pattern:

```php
class AssetLoader extends AbstractModule {
    public function register(): void {
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin' ) );
    }

    public function enqueue_frontend(): void {
        // Only enqueue on WooCommerce pages
        if ( ! is_woocommerce() && ! is_product() && ! is_shop() ) {
            return;
        }

        wp_enqueue_style(
            'bpaswc-swatches',
            $this->plugin_url . 'assets/css/swatches.css',
            array(),
            $this->version
        );

        $asset = include $this->plugin_dir . 'assets/js/swatches.asset.php';
        wp_enqueue_script(
            'bpaswc-swatches',
            $this->plugin_url . 'assets/js/swatches.js',
            array_merge( $asset['dependencies'], array( 'jquery', 'wc-add-to-cart-variation' ) ),
            $asset['version'],
            true
        );

        wp_localize_script( 'bpaswc-swatches', 'bpaswcData', $this->get_frontend_data() );
    }

    private function get_frontend_data(): array {
        $settings = beplus_advanced_swatches_for_woocommerce_get_settings();
        return array(
            'restUrl'         => rest_url( 'beplus-advanced-swatches-for-woocommerce/v1/' ),
            'nonce'           => wp_create_nonce( 'wp_rest' ),
            'autoSelectFirst' => ! empty( $settings['auto_select_first'] ),
            'loopEnabled'     => ! empty( $settings['enable_loop'] ),
            'loopImageSwap'   => ! empty( $settings['loop_image_swap'] ),
            'tooltipEnabled'  => ! empty( $settings['tooltip_enabled'] ),
            'i18n'            => array(
                'clear'        => __( 'Clear', 'beplus-advanced-swatches-for-woocommerce' ),
                'moreCount'    => $settings['loop_more_text'] ?? '+{count} more',
                'outOfStock'   => __( 'Out of stock', 'beplus-advanced-swatches-for-woocommerce' ),
                'selectOption' => __( 'Choose an option', 'beplus-advanced-swatches-for-woocommerce' ),
            ),
        );
    }

    public function enqueue_admin( string $hook_suffix ): void {
        // Only on our settings page
        if ( false === strpos( $hook_suffix, 'beplus-advanced-swatches-for-woocommerce' ) ) {
            return;
        }
        // Enqueue admin CSS + JS with wp_localize_script for bpaswcAdmin
    }
}
```

---

### Phase 10: Templates

#### Step 25: Template System

Following the Reviews plugin `beplus_advanced_reviews_for_woocommerce_get_template()` pattern:

**`includes/common.php` → `beplus_advanced_swatches_for_woocommerce_get_template()`:**

```php
function beplus_advanced_swatches_for_woocommerce_get_template( string $template_name, array $args = array() ): void {
    $paths = apply_filters(
        'beplus_advanced_swatches_for_woocommerce_template_paths',
        array(
            get_stylesheet_directory() . '/beplus-advanced-swatches-for-woocommerce/',
            BEPLUS_ADVANCED_SWATCHES_FOR_WOOCOMMERCE_PLUGIN_DIR . 'templates/',
        )
    );

    foreach ( $paths as $path ) {
        $file = trailingslashit( $path ) . $template_name;
        if ( file_exists( $file ) ) {
            extract( $args ); // phpcs:ignore WordPress.PHP.DontExtract.extract_extract
            include $file;
            return;
        }
    }
}
```

**Template files:**

- `templates/swatch-wrapper.php` — Main wrapper `<div class="bpaswc-swatches">`
- `templates/swatch-group.php` — Per-attribute group with label + swatches
- `templates/swatch-item.php` — Individual swatch (receives `$type`, `$term`, `$settings`, `$is_selected`, `$is_disabled`)
- `templates/tooltip.php` — Tooltip markup
- `templates/partials/loop-swatches.php` — Compact version for product loops
- `templates/partials/single-swatches.php` — Full version for single product

---

### Phase 11: REST API

#### Step 26: REST Controllers

**`src/REST/SwatchController.php`:**

```php
class SwatchController extends \WP_REST_Controller {
    protected $namespace = 'beplus-advanced-swatches-for-woocommerce/v1';
    protected $rest_base = 'swatches';

    public function register_routes(): void {
        register_rest_route( $this->namespace, '/' . $this->rest_base . '/(?P<product_id>[\d]+)', array(
            'methods'             => \WP_REST_Server::READABLE,
            'callback'            => array( $this, 'get_product_swatches' ),
            'permission_callback' => '__return_true', // Public endpoint — swatch data is already visible on the frontend.
            'args'                => array(
                'product_id' => array(
                    'type'              => 'integer',
                    'required'          => true,
                    'sanitize_callback' => 'absint',
                ),
            ),
        ) );
    }
}
```

**`src/REST/SettingsController.php`:**

```php
class SettingsController extends \WP_REST_Controller {
    // GET/POST with permission_callback => 'manage_woocommerce'
}
```

---

### Phase 12: Gutenberg Block

#### Step 27: Product Swatches Block
**Directory:** `blocks/product-swatches/`

**`block.json`:**
```json
{
    "apiVersion": 3,
    "name": "beplus-advanced-swatches/product-swatches",
    "title": "Product Swatches",
    "category": "woocommerce",
    "description": "Display variation swatches for a WooCommerce product.",
    "attributes": {
        "productId": { "type": "number", "default": 0 },
        "showLabel": { "type": "boolean", "default": true },
        "showTooltip": { "type": "boolean", "default": true }
    },
    "supports": { "html": false, "align": ["wide", "full"] },
    "editorScript": "file:./index.js",
    "viewScript": "file:./view.js",
    "style": "file:./style.css",
    "render": "file:./render.php"
}
```

---

### Phase 13: Helper Functions

#### Step 28: Common Helpers
**File:** `includes/common.php`

```php
// Core settings accessor (cached per request)
function beplus_advanced_swatches_for_woocommerce_get_settings(): array { ... }

// Feature flags
function beplus_advanced_swatches_for_woocommerce_is_single_enabled(): bool { ... }
function beplus_advanced_swatches_for_woocommerce_is_loop_enabled(): bool { ... }
function beplus_advanced_swatches_for_woocommerce_is_tooltip_enabled(): bool { ... }

// Settings accessors
function beplus_advanced_swatches_for_woocommerce_get_swatch_type( string $attribute ): string { ... }
function beplus_advanced_swatches_for_woocommerce_get_swatch_shape(): string { ... }
function beplus_advanced_swatches_for_woocommerce_get_loop_position(): string { ... }
function beplus_advanced_swatches_for_woocommerce_get_out_of_stock_style(): string { ... }

// Template loader
function beplus_advanced_swatches_for_woocommerce_get_template( string $name, array $args = array() ): void { ... }
```

---

### Phase 14: Hooks File

#### Step 29: Global Hooks
**File:** `includes/hooks.php`

Register any global hooks that don't belong to a specific module:
- Plugin action links (Settings link on Plugins page)
- WooCommerce `product_data_tabs` for custom tab (if needed)
- `plugin_row_meta` for documentation links

---

### Phase 15: Uninstall

#### Step 30: Clean Removal
**File:** `uninstall.php`

```php
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) { exit; }

// Remove plugin option
delete_option( 'beplus_advanced_swatches_for_woocommerce_settings' );

// Remove all term meta
global $wpdb;
// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
// -- Uninstall cleanup: removing plugin-specific term meta from all attribute terms.
$wpdb->query( "DELETE FROM {$wpdb->termmeta} WHERE meta_key LIKE 'bpaswc_%'" );
// phpcs:enable

// Remove per-product meta
$wpdb->query( "DELETE FROM {$wpdb->postmeta} WHERE meta_key = '_bpaswc_swatch_config'" );

// Remove attribute-level options
$wpdb->query(
    $wpdb->prepare(
        "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
        'bpaswc_attribute_type_%'
    )
);
```

---

### Phase 16: readme.txt

#### Step 31: WP.org-Ready readme.txt

```
=== Beplus Advanced Swatches for WooCommerce ===
Contributors: beplusthemes
Tags: woocommerce, swatches, color swatches, variation swatches, product attributes
Requires at least: 6.5
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Transform WooCommerce product variation dropdowns into beautiful visual swatches —
color, image, button, or enhanced select — on single products and shop loops.

== Description ==

**Beplus Advanced Swatches for WooCommerce** replaces the default variation
dropdown selectors with rich, visually appealing swatches...

= Key Features =
* 4 swatch types: Color, Image, Button/Label, Enhanced Select
* Configurable dimensions, shapes (round/square/rounded)
* Product loop integration with position control
* Hover tooltips with customizable style
* Out-of-stock variation styling
* Auto-select first available variation
* AJAX image swap on hover (product loops)
* Clear selection link
* Template override system for developers
* 20+ action/filter hooks for customization
* Clean, performant SCSS-powered CSS
* Gutenberg block included

= For Developers =
...hooks documentation...

== Installation ==
1. Upload the plugin folder to `/wp-content/plugins/`
2. Activate through the 'Plugins' menu
3. Go to WooCommerce → Advanced Swatches to configure
4. Set swatch types per attribute in Products → Attributes

== Frequently Asked Questions ==
...

== Screenshots ==
1. Settings page — General tab
2. Color swatches on single product
3. Image swatches on product loop
4. Attribute term configuration

== Changelog ==
= 1.0.0 =
* Initial release
```

---

## 4. Complete Hook Reference

### Filters (for customization by themes/plugins)

| Hook Constant | Parameters | Description |
|---|---|---|
| `SWATCH_TYPES` | `(array $types)` | Register custom swatch types |
| `FILTER_SWATCH_HTML` | `(string $html, array $term, string $type, array $settings)` | Modify individual swatch HTML |
| `FILTER_SWATCH_WRAPPER` | `(string $html, int $product_id, string $context)` | Modify wrapper HTML |
| `FILTER_SWATCH_GROUP` | `(string $html, string $attribute, array $terms)` | Modify group HTML |
| `FILTER_TOOLTIP_HTML` | `(string $html, string $text, array $settings)` | Modify tooltip HTML |
| `FILTER_SWATCH_CLASSES` | `(array $classes, string $type, array $term)` | Modify CSS classes |
| `FILTER_LOOP_POSITION` | `(string $position)` | Override loop position |
| `FILTER_SWATCH_DATA` | `(array $data, int $product_id)` | Modify swatch data |
| `FILTER_SWATCH_IMAGE` | `(string $url, int $term_id, string $size)` | Modify image URL |

### Actions (for extending behavior)

| Hook Constant | Parameters | Description |
|---|---|---|
| `ACTION_BEFORE_SWATCHES` | `(int $product_id, string $context)` | Before all swatches |
| `ACTION_AFTER_SWATCHES` | `(int $product_id, string $context)` | After all swatches |
| `ACTION_BEFORE_SWATCH_GROUP` | `(string $attribute, array $terms)` | Before each attribute group |
| `ACTION_AFTER_SWATCH_GROUP` | `(string $attribute, array $terms)` | After each attribute group |
| `ACTION_BEFORE_SWATCH_ITEM` | `(array $term, string $type)` | Before each swatch item |
| `ACTION_AFTER_SWATCH_ITEM` | `(array $term, string $type)` | After each swatch item |
| `ACTION_BEFORE_TOOLTIP` | `(string $text)` | Before tooltip |
| `ACTION_AFTER_TOOLTIP` | `(string $text)` | After tooltip |
| `ACTION_SWATCH_SELECTED` | `(string $attribute, string $value)` | JS event bridge |

---

## 5. CSS Class Naming Convention (BEM)

```
.bpaswc-swatches                          // Main wrapper
.bpaswc-swatches--single                  // Single product context
.bpaswc-swatches--loop                    // Loop context

.bpaswc-swatch-group                      // Attribute group
.bpaswc-swatch-group__label               // "Color:", "Size:" label
.bpaswc-swatch-group__items               // Swatches container (flex)
.bpaswc-swatch-group__clear               // Clear selection link

.bpaswc-swatch-item                       // Individual swatch
.bpaswc-swatch-item--color                // Color type modifier
.bpaswc-swatch-item--image                // Image type modifier
.bpaswc-swatch-item--button               // Button type modifier
.bpaswc-swatch-item--select               // Select type modifier
.bpaswc-swatch-item--selected             // Active/selected state
.bpaswc-swatch-item--disabled             // Unavailable state
.bpaswc-swatch-item--out-of-stock         // Out of stock state
.bpaswc-swatch-item--round                // Round shape
.bpaswc-swatch-item--square               // Square shape
.bpaswc-swatch-item--rounded              // Rounded corner shape

.bpaswc-swatch-item__color                // Color circle inner
.bpaswc-swatch-item__image                // Image thumbnail inner
.bpaswc-swatch-item__label                // Button text inner

.bpaswc-tooltip                           // Tooltip element
.bpaswc-tooltip--top                      // Top position
.bpaswc-tooltip--bottom                   // Bottom position

.bpaswc-loop-swatches                     // Loop wrapper
.bpaswc-loop-swatches__more               // "+N more" indicator

.bpaswc-separator                         // Separator between groups
```

---

## 6. Data Flow Diagram

```
                        ┌─────────────────────────────────┐
                        │   WP Admin: Settings Page       │
                        │   (SettingsRegistry)             │
                        │                                  │
                        │   ┌─────────────┐               │
                        │   │ wp_options   │               │
                        │   │ (1 row)      │               │
                        │   └──────┬──────┘               │
                        └──────────┼──────────────────────┘
                                   │
                 ┌─────────────────┼─────────────────────┐
                 │                 │                       │
    ┌────────────▼───┐   ┌───────▼────────┐   ┌────────▼──────────┐
    │  Term Meta     │   │  Attribute     │   │  Product Meta     │
    │  (per term)    │   │  Options       │   │  (per product)    │
    │                │   │  (per attr)    │   │                    │
    │  bpaswc_color  │   │  bpaswc_attr_  │   │  _bpaswc_swatch_  │
    │  bpaswc_image  │   │  type_pa_*     │   │  config            │
    └───────┬────────┘   └───────┬────────┘   └────────┬──────────┘
            │                     │                      │
            └─────────────────────┼──────────────────────┘
                                  │
                    ┌─────────────▼───────────────┐
                    │   SwatchDataProvider         │
                    │   (merges all sources)        │
                    └─────────────┬───────────────┘
                                  │
              ┌───────────────────┼────────────────────┐
              │                   │                      │
    ┌─────────▼─────┐   ┌───────▼────────┐   ┌────────▼──────┐
    │ SwatchRenderer│   │ Tooltip        │   │ StylingModule │
    │               │   │                │   │ (CSS vars)    │
    └──────┬────────┘   └───────┬────────┘   └───────┬───────┘
           │                     │                     │
           └─────────────────────┼─────────────────────┘
                                 │
              ┌──────────────────┼──────────────────────┐
              │                  │                       │
    ┌─────────▼──────┐  ┌──────▼────────┐  ┌──────────▼────────┐
    │ SingleProduct  │  │ ProductLoop   │  │ Gutenberg Block   │
    │ (woo hooks)    │  │ (woo hooks)   │  │ (render.php)      │
    └────────────────┘  └───────────────┘  └───────────────────┘
```

---

## 7. WooCommerce Integration Points

### Single Product Page
1. Hook: `woocommerce_variable_add_to_cart` — replace/augment variation form
2. Template override: `single-product/add-to-cart/variable.php` via `wc_get_template`
3. Keep hidden `<select>` elements for WooCommerce JS compatibility
4. Listen to `found_variation` / `reset_data` jQuery events
5. Trigger `check_variations` after swatch selection

### Product Loop / Archive
1. Hooks: `woocommerce_shop_loop_item_title`, `woocommerce_after_shop_loop_item_title`, `woocommerce_after_shop_loop_item`
2. Position configurable via settings
3. Link swatch clicks to `?attribute_pa_color=red` query params
4. Optional: AJAX product image swap via `data-image` attribute on swatch

### Attribute Taxonomy Admin
1. Hooks: `{taxonomy}_add_form_fields`, `{taxonomy}_edit_form_fields`
2. Save hooks: `created_{taxonomy}`, `edited_{taxonomy}`
3. Columns: `manage_edit-{taxonomy}_columns`, `manage_{taxonomy}_custom_column`

---

## 8. Performance Considerations

1. **Conditional loading**: Only enqueue CSS/JS on WooCommerce pages (`is_woocommerce()`, `is_product()`, `is_shop()`)
2. **Settings caching**: `get_settings()` uses `static $settings` — one `get_option` call per request
3. **Lazy loading**: Optional lazy-load attribute on loop swatch images
4. **Minimal DOM**: Only render swatches for variable products (skip simple products)
5. **CSS-only tooltips**: No JS overhead for tooltips — pure CSS `:hover`
6. **No external dependencies**: Zero external API calls, no CDN resources
7. **Minified assets**: Webpack production build minifies CSS + JS
8. **Asset.php files**: Pre-built dependency maps — no runtime computation

---

## 9. Security Checklist (WP.org Compliance)

- [ ] ABSPATH guard in every PHP file
- [ ] All output escaped (`esc_html`, `esc_attr`, `esc_url`, `wp_kses_post`)
- [ ] All input sanitized (`sanitize_text_field`, `sanitize_hex_color`, `absint`)
- [ ] REST routes have `permission_callback` (public ones with justification comment)
- [ ] Settings use `register_setting` with `sanitize_callback`
- [ ] Admin pages check `current_user_can('manage_options')`
- [ ] Nonces on all state-changing forms (`settings_fields()`)
- [ ] Term meta saves check `current_user_can('manage_product_terms')`
- [ ] No raw `$_POST` / `$_GET` access without sanitization
- [ ] No `eval()`, no `file_get_contents()` for remote URLs
- [ ] `phpcs:ignore` annotations with written justification where needed
- [ ] Text domain = slug on every translatable string
- [ ] PHP 7.4 compatible (no union types, enums, readonly, etc.)
- [ ] Unique prefix on all globals (constants, functions, classes, hooks, CSS, JS)

---

## 10. Build Order Summary

| Phase | Steps | Key Deliverables |
|---|---|---|
| **1. Scaffold** | 1–4 | Bootstrap, Container, AbstractModule, HookManager, Plugin boot |
| **2. Settings** | 5–6 | SettingsRegistry, defaults, sanitization, tabbed admin page |
| **3. Admin Config** | 7–9 | Term meta (color/image), attribute config, product editor |
| **4. Swatch Types** | 10–12 | Interface, 4 implementations, registry |
| **5. Frontend** | 13–17 | DataProvider, Renderer, SingleProduct, ProductLoop, VariationHandler |
| **6. Tooltip** | 18 | CSS-only tooltip with settings |
| **7. Styling** | 19 | CSS custom properties from settings |
| **8. Assets** | 20–23 | SCSS architecture, Webpack config, frontend JS, admin JS |
| **9. Asset Loading** | 24 | AssetLoader module |
| **10. Templates** | 25 | Template files with override system |
| **11. REST** | 26 | SwatchController, SettingsController |
| **12. Block** | 27 | Gutenberg block with render.php |
| **13. Helpers** | 28 | Common helper functions |
| **14. Hooks** | 29 | Plugin action links, global hooks |
| **15. Uninstall** | 30 | Clean option/meta removal |
| **16. readme.txt** | 31 | WP.org spec compliant readme |

---

## 11. Testing Plan

### Manual Testing Checklist
- [ ] Plugin activates/deactivates without errors
- [ ] WooCommerce missing → admin notice, no fatal
- [ ] PHP 7.4 guard works on activation
- [ ] Settings page renders all 4 tabs correctly
- [ ] Settings save and persist across page reloads
- [ ] Color swatches display on single product with variable product
- [ ] Image swatches display correctly with uploaded images
- [ ] Button swatches display with term labels
- [ ] Enhanced select renders styled dropdown
- [ ] Swatch click syncs to WooCommerce variation form
- [ ] Price updates on variation selection
- [ ] Product image updates on variation selection
- [ ] Out-of-stock variations show correct style
- [ ] Tooltip appears on hover (when enabled)
- [ ] "Clear" link resets selection
- [ ] Auto-select first works (when enabled)
- [ ] Loop swatches appear at configured position
- [ ] Loop swatch limit + "+N more" works
- [ ] Image swap on loop hover works (when enabled)
- [ ] CSS custom properties override correctly
- [ ] Custom CSS from settings applies
- [ ] Template overrides from theme work
- [ ] REST endpoints return correct data
- [ ] Gutenberg block renders in editor and frontend
- [ ] Plugin uninstall removes all data
- [ ] No PHP errors/warnings in debug.log
- [ ] No JS console errors

### Automated (if time allows)
- PHPStan level 5+ analysis
- PHPCS with WordPress coding standards
- WordPress Plugin Check (`plugin-check` plugin)

---

## 12. Dependencies & Requirements

| Dependency | Type | Purpose |
|---|---|---|
| WordPress 6.5+ | Required | `Requires Plugins:` header support |
| WooCommerce 8.0+ | Required | Product variations API |
| PHP 7.4+ | Required | Typed properties |
| jQuery | Bundled (WP) | Frontend interaction (via `wc-add-to-cart-variation`) |
| Node.js 18+ | Dev only | SCSS/JS compilation (Webpack) |
| Composer | Dev only | PSR-4 autoloader generation |

---

*This plan produces a plugin that follows every BePlus house-style convention,
passes WP.org review requirements, and delivers a complete, production-ready
variation swatches solution for WooCommerce.*
