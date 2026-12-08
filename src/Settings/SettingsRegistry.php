<?php
/**
 * SettingsRegistry — plugin options, defaults, exhaustive sanitization, and WooCommerce admin settings page.
 *
 * @package BeplusAdvancedSwatchesForWoocommerce
 * @subpackage Settings
 */

namespace BeplusAdvancedSwatchesForWoocommerce\Settings;

use BeplusAdvancedSwatchesForWoocommerce\Core\AbstractModule;
use BeplusAdvancedSwatchesForWoocommerce\Swatches\ColorPattern;
use BeplusAdvancedSwatchesForWoocommerce\Settings\DocumentsTab;
use BeplusAdvancedSwatchesForWoocommerce\Settings\Tabs\GeneralTab;
use BeplusAdvancedSwatchesForWoocommerce\Settings\Tabs\LoopTab;
use BeplusAdvancedSwatchesForWoocommerce\Settings\Tabs\SingleTab;
use BeplusAdvancedSwatchesForWoocommerce\Settings\Tabs\StylingTab;
use BeplusAdvancedSwatchesForWoocommerce\Settings\Tabs\ToolsTab;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SettingsRegistry extends AbstractModule {

	public const OPTION_KEY = 'beplus_advanced_swatches_for_woocommerce_settings';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'admin_menu', array( $this, 'add_settings_page' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_filter( 'wp_redirect', array( $this, 'preserve_settings_tab' ) );
	}

	/**
	 * Add submenu page under WooCommerce.
	 *
	 * @return void
	 */
	public function add_settings_page(): void {
		add_submenu_page(
			'woocommerce',
			__( 'Swatches Settings', 'beplus-advanced-swatches-for-woocommerce' ),
			__( 'Swatches Settings', 'beplus-advanced-swatches-for-woocommerce' ),
			'manage_woocommerce',
			'beplus-advanced-swatches-for-woocommerce',
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Register setting with sanitization callback.
	 *
	 * @return void
	 */
	public function register_settings(): void {
		register_setting(
			'beplus_advanced_swatches_for_woocommerce_settings',
			self::OPTION_KEY,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_settings' ),
				'default'           => self::get_defaults(),
			)
		);
	}

	/**
	 * Default settings array.
	 *
	 * Single canonical defaults source shared by the settings UI, the
	 * frontend settings helper, and the styling module.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_defaults(): array {
		return array(
			// General Tab.
			'swatch_default_type'   => 'select',
			'multicolor_layout'     => ColorPattern::DEFAULT_LAYOUT,
			'swatch_width'          => 36,
			'swatch_height'         => 36,
			'swatch_shape'          => 'round',
			'swatch_border_radius'  => 5,
			'tooltip_enabled'       => true,
			'tooltip_bg_color'      => '#333333',
			'tooltip_text_color'    => '#FFFFFF',
			'tooltip_position'      => 'top',
			'show_attribute_label'  => true,
			'show_clear_link'       => true,
			'auto_select_first'     => false,

			// Group layout (single product page and product loop cards).
			'group_layout'          => 'inline',
			'grid_columns'          => 4,
			'out_of_stock_style'    => 'cross',
			'out_of_stock_opacity'  => 0.4,

			// Single Product Tab.
			'enable_single'         => true,
			'single_separator'      => false,

			// Product Loop Tab.
			'enable_loop'           => false,
			'loop_position'         => 'after_title',
			'loop_swatch_limit'     => 0,
			'loop_swatch_width'     => 32,
			'loop_swatch_height'    => 32,
			'loop_more_text'        => '+{count} more',
			'loop_show_label'       => false,
			'loop_image_swap'       => false,
			'loop_lazy_load'        => false,

			// Styling Tab.
			'selected_border_color' => '#000000',
			'selected_border_width' => 2,
			'selected_style'        => 'border',
			'selected_ring_color'   => '#000000',
			'spacing_between'       => 8,
			'spacing_group'         => 16,

			// Styling Tab — Font Sizes (px).
			'font_size_label'       => 15,
			'font_size_clear'       => 14,
			'font_size_tooltip'     => 13,
			'font_size_swatch'      => 14,
			'font_size_select'      => 16,
			'font_size_more'        => 13,
			'font_size_image'       => 12,

			// Colors.
			'colors'                => array(
				'swatch_border'       => '#DDDDDD',
				'swatch_hover_border' => '#999999',
				'swatch_bg'           => '#FFFFFF',
				'label_text'          => '#333333',
				'clear_link'          => '#0073AA',
			),

			// Advanced.
			'custom_css'            => '',
		);
	}

	/**
	 * Get merged settings.
	 *
	 * @return array<string, mixed>
	 */
	public function get_all(): array {
		return beplus_advanced_swatches_for_woocommerce_get_settings();
	}

	/**
	 * Sanitize all plugin settings before saving.
	 *
	 * @param mixed $input Raw input from options.php.
	 * @return array<string, mixed>
	 */
	public function sanitize_settings( $input ): array {
		if ( ! is_array( $input ) ) {
			return self::get_defaults();
		}

		// Harden against malformed payloads (e.g. REST JSON where a scalar
		// field is sent as an array). Non-scalar values fall back to defaults.
		foreach ( $input as $key => $value ) {
			if ( in_array( $key, array( 'colors', 'custom_css' ), true ) ) {
				continue;
			}
			if ( null !== $value && ! is_scalar( $value ) ) {
				$input[ $key ] = '';
			}
		}

		if ( isset( $input['colors'] ) && ! is_array( $input['colors'] ) ) {
			$input['colors'] = array();
		}

		$defaults = self::get_defaults();
		$output   = array();

		// Swatch default type.
		$valid_types = array( 'select', 'color', 'multicolor', 'image', 'button' );
		$output['swatch_default_type'] = in_array( $input['swatch_default_type'] ?? '', $valid_types, true )
			? $input['swatch_default_type']
			: $defaults['swatch_default_type'];

		// Default multi-color layout.
		$layout = isset( $input['multicolor_layout'] ) ? sanitize_key( (string) $input['multicolor_layout'] ) : '';
		$output['multicolor_layout'] = array_key_exists( $layout, ColorPattern::layouts() )
			? $layout
			: $defaults['multicolor_layout'];

		// Swatch width & height (px). Any positive value is accepted; empty or
		// invalid input falls back to the default (there is no upper limit).
		$width  = absint( $input['swatch_width'] ?? 0 );
		$height = absint( $input['swatch_height'] ?? 0 );
		$output['swatch_width']  = $width >= 1 ? $width : absint( $defaults['swatch_width'] );
		$output['swatch_height'] = $height >= 1 ? $height : absint( $defaults['swatch_height'] );

		// Swatch shape.
		$valid_shapes = array( 'round', 'square', 'rounded' );
		$output['swatch_shape'] = in_array( $input['swatch_shape'] ?? '', $valid_shapes, true )
			? $input['swatch_shape']
			: $defaults['swatch_shape'];

		// Group layout: how one attribute's swatches are arranged. `inline` is
		// the historical flex-wrap row; `grid` lines the options up in columns.
		$valid_group_layouts = array( 'inline', 'grid' );
		$output['group_layout'] = in_array( $input['group_layout'] ?? '', $valid_group_layouts, true )
			? $input['group_layout']
			: $defaults['group_layout'];

		// Grid columns. Only meaningful when `group_layout` is `grid`.
		$grid_columns = absint( $input['grid_columns'] ?? $defaults['grid_columns'] );
		$output['grid_columns'] = min( 10, max( 2, $grid_columns ) );

		// Swatch border radius for rounded shape.
		$radius = absint( $input['swatch_border_radius'] ?? $defaults['swatch_border_radius'] );
		$output['swatch_border_radius'] = min( 60, max( 0, $radius ) );

		// Tooltip settings. An invalid non-empty hex makes sanitize_hex_color()
		// return null, so fall back to the default rather than persisting null.
		$output['tooltip_enabled']    = ! empty( $input['tooltip_enabled'] );
		$output['tooltip_bg_color']   = ! empty( $input['tooltip_bg_color'] ) ? ( sanitize_hex_color( $input['tooltip_bg_color'] ) ?: $defaults['tooltip_bg_color'] ) : $defaults['tooltip_bg_color'];
		$output['tooltip_text_color'] = ! empty( $input['tooltip_text_color'] ) ? ( sanitize_hex_color( $input['tooltip_text_color'] ) ?: $defaults['tooltip_text_color'] ) : $defaults['tooltip_text_color'];
		$output['tooltip_position']   = in_array( $input['tooltip_position'] ?? '', array( 'top', 'bottom' ), true )
			? $input['tooltip_position']
			: $defaults['tooltip_position'];

		// General switches.
		$output['show_attribute_label'] = ! empty( $input['show_attribute_label'] );
		$output['show_clear_link']      = ! empty( $input['show_clear_link'] );
		$output['auto_select_first']    = ! empty( $input['auto_select_first'] );

		// Out of stock behavior.
		$valid_oos_styles = array( 'cross', 'blur', 'hide', 'none' );
		$output['out_of_stock_style'] = in_array( $input['out_of_stock_style'] ?? '', $valid_oos_styles, true )
			? $input['out_of_stock_style']
			: $defaults['out_of_stock_style'];

		$oos_opacity = floatval( $input['out_of_stock_opacity'] ?? $defaults['out_of_stock_opacity'] );
		$output['out_of_stock_opacity'] = min( 1.0, max( 0.0, $oos_opacity ) );

		// Single product.
		$output['enable_single']    = ! empty( $input['enable_single'] );
		$output['single_separator'] = ! empty( $input['single_separator'] );

		// Swatch size for the product loop (px). Any positive value is accepted;
		// empty or invalid input falls back to the default.
		$loop_width  = absint( $input['loop_swatch_width'] ?? 0 );
		$loop_height = absint( $input['loop_swatch_height'] ?? 0 );
		$output['loop_swatch_width']  = $loop_width >= 1 ? $loop_width : absint( $defaults['loop_swatch_width'] );
		$output['loop_swatch_height'] = $loop_height >= 1 ? $loop_height : absint( $defaults['loop_swatch_height'] );

		// Product loop.
		$output['enable_loop'] = ! empty( $input['enable_loop'] );
		$valid_positions       = array( 'before_title', 'after_title', 'after_price', 'after_rating', 'after_add_to_cart' );
		$output['loop_position'] = in_array( $input['loop_position'] ?? '', $valid_positions, true )
			? $input['loop_position']
			: $defaults['loop_position'];

		$loop_limit = absint( $input['loop_swatch_limit'] ?? 0 );
		$output['loop_swatch_limit'] = min( 20, max( 0, $loop_limit ) );
		$output['loop_more_text']    = sanitize_text_field( $input['loop_more_text'] ?? $defaults['loop_more_text'] );
		$output['loop_show_label']   = ! empty( $input['loop_show_label'] );
		$output['loop_image_swap']   = ! empty( $input['loop_image_swap'] );
		$output['loop_lazy_load']    = ! empty( $input['loop_lazy_load'] );

		// Styling. Guard against sanitize_hex_color() returning null for a
		// non-empty but malformed value, which would otherwise be persisted.
		$output['selected_border_color'] = ! empty( $input['selected_border_color'] ) ? ( sanitize_hex_color( $input['selected_border_color'] ) ?: $defaults['selected_border_color'] ) : $defaults['selected_border_color'];
		$sel_width = absint( $input['selected_border_width'] ?? $defaults['selected_border_width'] );
		$output['selected_border_width'] = min( 6, max( 1, $sel_width ) );

		$valid_sel_styles = array( 'border', 'checkmark', 'ring' );
		$output['selected_style']      = in_array( $input['selected_style'] ?? '', $valid_sel_styles, true )
			? $input['selected_style']
			: $defaults['selected_style'];
		$output['selected_ring_color'] = ! empty( $input['selected_ring_color'] ) ? ( sanitize_hex_color( $input['selected_ring_color'] ) ?: $defaults['selected_ring_color'] ) : $defaults['selected_ring_color'];

		$spacing_between = absint( $input['spacing_between'] ?? $defaults['spacing_between'] );
		$output['spacing_between'] = min( 30, max( 0, $spacing_between ) );

		$spacing_group = absint( $input['spacing_group'] ?? $defaults['spacing_group'] );
		$output['spacing_group'] = min( 50, max( 0, $spacing_group ) );

		// Font sizes (px) — clamp to a readable, sane range.
		foreach ( array( 'label', 'clear', 'tooltip', 'swatch', 'select', 'more', 'image' ) as $font_key ) {
			$option_key      = 'font_size_' . $font_key;
			$font_value      = absint( $input[ $option_key ] ?? $defaults[ $option_key ] );
			$output[ $option_key ] = min( 32, max( 8, $font_value ) );
		}

		// Colors array.
		$output['colors'] = array();
		if ( isset( $input['colors'] ) && is_array( $input['colors'] ) ) {
			foreach ( $defaults['colors'] as $key => $default_color ) {
				$raw = $input['colors'][ $key ] ?? $default_color;
				$val = is_scalar( $raw ) ? (string) $raw : '';
				$output['colors'][ $key ] = '' !== $val ? strtoupper( sanitize_hex_color( $val ) ?: $default_color ) : $default_color;
			}
		} else {
			$output['colors'] = $defaults['colors'];
		}

		// Custom CSS.
		$output['custom_css'] = isset( $input['custom_css'] ) && is_scalar( $input['custom_css'] )
			? wp_strip_all_tags( (string) $input['custom_css'] )
			: '';

		return $output;
	}

	/**
	 * Allowed settings-page tab slugs.
	 *
	 * @return array<int, string>
	 */
	private function get_settings_tabs(): array {
		return array( 'general', 'single', 'loop', 'styling', 'tools', 'documents' );
	}

	/**
	 * Tab requested on the settings screen (query arg after save, otherwise General).
	 *
	 * @return string
	 */
	private function get_requested_tab(): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only UI state; the value is whitelisted below.
		$requested = isset( $_GET['bpaswc_tab'] ) ? sanitize_key( wp_unslash( $_GET['bpaswc_tab'] ) ) : '';

		return in_array( $requested, $this->get_settings_tabs(), true ) ? $requested : 'general';
	}

	/**
	 * Keep the admin on the tab they saved.
	 *
	 * The settings form posts to options.php, which redirects back without the
	 * URL hash the tab UI uses. The active tab is submitted as a hidden field
	 * and appended here as a query arg the settings screen reads on load.
	 *
	 * @param string $location Redirect target.
	 * @return string
	 */
	public function preserve_settings_tab( string $location ): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- options.php verifies the settings nonce before this redirect.
		if ( ! isset( $_POST['option_page'] ) ) {
			return $location;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- options.php verifies the settings nonce before this redirect.
		$option_page = sanitize_text_field( wp_unslash( $_POST['option_page'] ) );
		if ( 'beplus_advanced_swatches_for_woocommerce_settings' !== $option_page ) {
			return $location;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- options.php verifies the settings nonce before this redirect.
		$tab = isset( $_POST['bpaswc_active_tab'] ) ? sanitize_key( wp_unslash( $_POST['bpaswc_active_tab'] ) ) : '';
		if ( ! in_array( $tab, $this->get_settings_tabs(), true ) ) {
			return $location;
		}

		return add_query_arg( 'bpaswc_tab', $tab, $location );
	}

	/**
	 * Render settings page view.
	 *
	 * @return void
	 */
	public function render_settings_page(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'beplus-advanced-swatches-for-woocommerce' ) );
		}

		$settings   = $this->get_all();
		$active_tab = $this->get_requested_tab();
		?>
		<div class="wrap bpaswc-settings">
			<div class="bpaswc-settings__header" style="background-image:url(<?php echo esc_url( BEPLUS_ADVANCED_SWATCHES_FOR_WOOCOMMERCE_PLUGIN_URL . 'assets/img/swatches-banner.webp' ); ?>);">
				<div class="bpaswc-settings__title-group">
					<h1 class="bpaswc-settings__title"><?php echo esc_html__( 'Swatches Settings', 'beplus-advanced-swatches-for-woocommerce' ); ?></h1>
					<p class="bpaswc-settings__subtitle">
						<?php echo esc_html__( 'Configure visually appealing variation swatches for single product pages and catalog loops.', 'beplus-advanced-swatches-for-woocommerce' ); ?>
					</p>
				</div>
				<div class="bpaswc-settings__badge">v<?php echo esc_html( BEPLUS_ADVANCED_SWATCHES_FOR_WOOCOMMERCE_VERSION ); ?></div>
			</div>

			<nav class="bpaswc-settings__tabs" aria-label="<?php echo esc_attr__( 'Settings sections', 'beplus-advanced-swatches-for-woocommerce' ); ?>">
				<a href="#tab-general" class="bpaswc-settings__tab<?php echo 'general' === $active_tab ? ' is-active' : ''; ?>" data-bpaswc-tab="general">
					<span class="dashicons dashicons-admin-generic"></span>
					<?php echo esc_html__( 'General', 'beplus-advanced-swatches-for-woocommerce' ); ?>
				</a>
				<a href="#tab-single" class="bpaswc-settings__tab<?php echo 'single' === $active_tab ? ' is-active' : ''; ?>" data-bpaswc-tab="single">
					<span class="dashicons dashicons-products"></span>
					<?php echo esc_html__( 'Single Product', 'beplus-advanced-swatches-for-woocommerce' ); ?>
				</a>
				<a href="#tab-loop" class="bpaswc-settings__tab<?php echo 'loop' === $active_tab ? ' is-active' : ''; ?>" data-bpaswc-tab="loop">
					<span class="dashicons dashicons-grid-view"></span>
					<?php echo esc_html__( 'Product Loop', 'beplus-advanced-swatches-for-woocommerce' ); ?>
				</a>
				<a href="#tab-styling" class="bpaswc-settings__tab<?php echo 'styling' === $active_tab ? ' is-active' : ''; ?>" data-bpaswc-tab="styling">
					<span class="dashicons dashicons-art"></span>
					<?php echo esc_html__( 'Styling', 'beplus-advanced-swatches-for-woocommerce' ); ?>
				</a>
				<a href="#tab-tools" class="bpaswc-settings__tab<?php echo 'tools' === $active_tab ? ' is-active' : ''; ?>" data-bpaswc-tab="tools">
					<span class="dashicons dashicons-admin-tools"></span>
					<?php echo esc_html__( 'Tools', 'beplus-advanced-swatches-for-woocommerce' ); ?>
				</a>
				<a href="#tab-documents" class="bpaswc-settings__tab<?php echo 'documents' === $active_tab ? ' is-active' : ''; ?>" data-bpaswc-tab="documents">
					<span class="dashicons dashicons-book"></span>
					<?php echo esc_html__( 'Documentation', 'beplus-advanced-swatches-for-woocommerce' ); ?>
				</a>
			</nav>

			<form method="post" action="options.php" class="bpaswc-settings__form">
				<?php settings_fields( 'beplus_advanced_swatches_for_woocommerce_settings' ); ?>
				<input type="hidden" name="bpaswc_active_tab" id="bpaswc-active-tab" value="<?php echo esc_attr( $active_tab ); ?>">

				<!-- TAB: GENERAL -->
				<div class="bpaswc-settings__panel<?php echo 'general' === $active_tab ? ' is-active' : ''; ?>" data-bpaswc-panel="general">
					<?php GeneralTab::render_appearance( $settings ); ?>
					<?php GeneralTab::render_tooltip( $settings ); ?>
					<?php GeneralTab::render_behavior( $settings ); ?>
				</div>

				<!-- TAB: SINGLE PRODUCT -->
				<div class="bpaswc-settings__panel<?php echo 'single' === $active_tab ? ' is-active' : ''; ?>" data-bpaswc-panel="single">
					<?php SingleTab::render( $settings ); ?>
				</div>

				<!-- TAB: PRODUCT LOOP -->
				<div class="bpaswc-settings__panel<?php echo 'loop' === $active_tab ? ' is-active' : ''; ?>" data-bpaswc-panel="loop">
					<?php LoopTab::render( $settings ); ?>
				</div>

				<!-- TAB: STYLING -->
				<div class="bpaswc-settings__panel<?php echo 'styling' === $active_tab ? ' is-active' : ''; ?>" data-bpaswc-panel="styling">
					<?php StylingTab::render( $settings ); ?>
				</div>

				<!-- TAB: TOOLS -->
				<div class="bpaswc-settings__panel<?php echo 'tools' === $active_tab ? ' is-active' : ''; ?>" data-bpaswc-panel="tools">
					<?php ToolsTab::render( $settings ); ?>
				</div>

				<div class="bpaswc-settings__actions">
					<?php submit_button( __( 'Save Changes', 'beplus-advanced-swatches-for-woocommerce' ), 'primary', 'submit', false, array( 'id' => 'bpaswc-save-btn' ) ); ?>
				</div>
			</form>

			<!-- TAB: DOCUMENTATION (outside the form — no fields to save) -->
			<div class="bpaswc-settings__panel<?php echo 'documents' === $active_tab ? ' is-active' : ''; ?>" data-bpaswc-panel="documents">
				<?php DocumentsTab::render(); ?>
			</div>

		</div>
		<?php
	}







}
