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
			'out_of_stock_style'    => 'cross',
			'out_of_stock_opacity'  => 0.4,

			// Single Product Tab.
			'enable_single'         => true,
			'single_separator'      => false,

			// Product Loop Tab.
			'enable_loop'           => false,
			'loop_position'         => 'after_title',
			'loop_swatch_limit'     => 0,
			'loop_more_text'        => '+{count} more',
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

		// Swatch width & height (px).
		$width  = absint( $input['swatch_width'] ?? $defaults['swatch_width'] );
		$height = absint( $input['swatch_height'] ?? $defaults['swatch_height'] );
		$output['swatch_width']  = min( 120, max( 12, $width ) );
		$output['swatch_height'] = min( 120, max( 12, $height ) );

		// Swatch shape.
		$valid_shapes = array( 'round', 'square', 'rounded' );
		$output['swatch_shape'] = in_array( $input['swatch_shape'] ?? '', $valid_shapes, true )
			? $input['swatch_shape']
			: $defaults['swatch_shape'];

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

		// Product loop.
		$output['enable_loop'] = ! empty( $input['enable_loop'] );
		$valid_positions       = array( 'before_title', 'after_title', 'after_price', 'after_rating', 'after_add_to_cart' );
		$output['loop_position'] = in_array( $input['loop_position'] ?? '', $valid_positions, true )
			? $input['loop_position']
			: $defaults['loop_position'];

		$loop_limit = absint( $input['loop_swatch_limit'] ?? 0 );
		$output['loop_swatch_limit'] = min( 20, max( 0, $loop_limit ) );
		$output['loop_more_text']    = sanitize_text_field( $input['loop_more_text'] ?? $defaults['loop_more_text'] );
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
					<?php $this->render_general_appearance_card( $settings ); ?>
					<?php $this->render_tooltip_card( $settings ); ?>
					<?php $this->render_behavior_card( $settings ); ?>
				</div>

				<!-- TAB: SINGLE PRODUCT -->
				<div class="bpaswc-settings__panel<?php echo 'single' === $active_tab ? ' is-active' : ''; ?>" data-bpaswc-panel="single">
					<?php $this->render_single_product_card( $settings ); ?>
				</div>

				<!-- TAB: PRODUCT LOOP -->
				<div class="bpaswc-settings__panel<?php echo 'loop' === $active_tab ? ' is-active' : ''; ?>" data-bpaswc-panel="loop">
					<?php $this->render_loop_card( $settings ); ?>
				</div>

				<!-- TAB: STYLING -->
				<div class="bpaswc-settings__panel<?php echo 'styling' === $active_tab ? ' is-active' : ''; ?>" data-bpaswc-panel="styling">
					<?php $this->render_styling_card( $settings ); ?>
				</div>

				<!-- TAB: TOOLS -->
				<div class="bpaswc-settings__panel<?php echo 'tools' === $active_tab ? ' is-active' : ''; ?>" data-bpaswc-panel="tools">
					<?php $this->render_tools_cards( $settings ); ?>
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

	/**
	 * Render General: Swatch Appearance Card.
	 *
	 * @param array<string, mixed> $settings Settings array.
	 * @return void
	 */
	private function render_general_appearance_card( array $settings ): void {
		$default_type  = $settings['swatch_default_type'] ?? 'select';
		$multicolor_layout = ColorPattern::normalize_layout( (string) ( $settings['multicolor_layout'] ?? ColorPattern::DEFAULT_LAYOUT ) );
		$width         = absint( $settings['swatch_width'] ?? 36 );
		$height        = absint( $settings['swatch_height'] ?? 36 );
		$shape         = $settings['swatch_shape'] ?? 'round';
		$border_radius = absint( $settings['swatch_border_radius'] ?? 5 );
		?>
		<div class="bpaswc-settings__card">
			<div class="bpaswc-settings__card-header">
				<h2 class="bpaswc-settings__card-title"><?php echo esc_html__( 'Default Swatch Appearance', 'beplus-advanced-swatches-for-woocommerce' ); ?></h2>
				<p class="bpaswc-settings__card-desc"><?php echo esc_html__( 'Global dimensions, fallback type, and visual shape for product swatches.', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
			</div>

			<table class="form-table" role="presentation">
				<tbody>
					<tr>
						<th scope="row">
							<label for="bpaswc-default-type"><?php echo esc_html__( 'Default Swatch Type', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
						</th>
						<td>
							<select id="bpaswc-default-type" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[swatch_default_type]">
								<option value="select" <?php selected( 'select', $default_type ); ?>><?php echo esc_html__( 'Select Dropdown (WooCommerce default)', 'beplus-advanced-swatches-for-woocommerce' ); ?></option>
								<option value="color" <?php selected( 'color', $default_type ); ?>><?php echo esc_html__( 'Color Swatch', 'beplus-advanced-swatches-for-woocommerce' ); ?></option>
								<option value="multicolor" <?php selected( 'multicolor', $default_type ); ?>><?php echo esc_html__( 'Multi-Color Swatch', 'beplus-advanced-swatches-for-woocommerce' ); ?></option>
								<option value="image" <?php selected( 'image', $default_type ); ?>><?php echo esc_html__( 'Image Swatch', 'beplus-advanced-swatches-for-woocommerce' ); ?></option>
								<option value="button" <?php selected( 'button', $default_type ); ?>><?php echo esc_html__( 'Button / Label', 'beplus-advanced-swatches-for-woocommerce' ); ?></option>
							</select>
							<p class="description"><?php echo esc_html__( 'Used when an individual attribute does not have an explicit swatch type set.', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="bpaswc-multicolor-layout"><?php echo esc_html__( 'Multi-Color Layout', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
						</th>
						<td>
							<select id="bpaswc-multicolor-layout" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[multicolor_layout]">
								<?php foreach ( ColorPattern::layouts() as $layout_slug => $layout_label ) : ?>
									<option value="<?php echo esc_attr( $layout_slug ); ?>" <?php selected( $layout_slug, $multicolor_layout ); ?>><?php echo esc_html( $layout_label ); ?></option>
								<?php endforeach; ?>
							</select>
							<p class="description"><?php echo esc_html__( 'Default arrangement for Multi-Color swatches. An individual attribute can override it; custom product attributes use this value.', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label><?php echo wp_kses_post( __( 'Swatch Dimensions <br> (Width x Height)', 'beplus-advanced-swatches-for-woocommerce' ) ); ?></label>
						</th>
						<td>
							<div class="bpaswc-dimension-group">
								<div class="bpaswc-input-with-unit">
									<input type="number" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[swatch_width]" value="<?php echo esc_attr( (string) $width ); ?>" min="12" max="120" class="small-text">
								</div>
								<span class="bpaswc-dimension-x">×</span>
								<div class="bpaswc-input-with-unit">
									<input type="number" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[swatch_height]" value="<?php echo esc_attr( (string) $height ); ?>" min="12" max="120" class="small-text">
									<span class="bpaswc-unit">px</span>
								</div>
							</div>
							<p class="description"><?php echo esc_html__( 'Default swatch box size in pixels (minimum 12px, maximum 120px).', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label><?php echo esc_html__( 'Swatch Shape', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
						</th>
						<td>
							<div class="bpaswc-shape-options">
								<label class="bpaswc-shape-option">
									<input type="radio" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[swatch_shape]" value="round" <?php checked( 'round', $shape ); ?>>
									<span class="bpaswc-shape-preview bpaswc-shape-preview--round"></span>
									<span class="bpaswc-shape-text"><?php echo esc_html__( 'Round', 'beplus-advanced-swatches-for-woocommerce' ); ?></span>
								</label>
								<label class="bpaswc-shape-option">
									<input type="radio" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[swatch_shape]" value="square" <?php checked( 'square', $shape ); ?>>
									<span class="bpaswc-shape-preview bpaswc-shape-preview--square"></span>
									<span class="bpaswc-shape-text"><?php echo esc_html__( 'Square', 'beplus-advanced-swatches-for-woocommerce' ); ?></span>
								</label>
								<label class="bpaswc-shape-option">
									<input type="radio" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[swatch_shape]" value="rounded" <?php checked( 'rounded', $shape ); ?>>
									<span class="bpaswc-shape-preview bpaswc-shape-preview--rounded"></span>
									<span class="bpaswc-shape-text"><?php echo esc_html__( 'Rounded Corner', 'beplus-advanced-swatches-for-woocommerce' ); ?></span>
								</label>
							</div>
						</td>
					</tr>
					<tr class="bpaswc-settings__radius-row" style="<?php echo 'rounded' === $shape ? '' : 'display:none;'; ?>">
						<th scope="row">
							<label for="bpaswc-border-radius"><?php echo esc_html__( 'Border Radius', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
						</th>
						<td>
							<div class="bpaswc-input-with-unit">
								<input type="number" id="bpaswc-border-radius" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[swatch_border_radius]" value="<?php echo esc_attr( (string) $border_radius ); ?>" min="0" max="60" class="small-text">
								<span class="bpaswc-unit">px</span>
							</div>
							<p class="description"><?php echo esc_html__( 'Applied when shape is set to Rounded Corner.', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
						</td>
					</tr>
				</tbody>
			</table>
		</div>
		<?php
	}

	/**
	 * Render Tooltip Settings Card.
	 *
	 * @param array<string, mixed> $settings Settings array.
	 * @return void
	 */
	private function render_tooltip_card( array $settings ): void {
		$tooltip_enabled = ! empty( $settings['tooltip_enabled'] );
		$tooltip_bg      = $settings['tooltip_bg_color'] ?? '#333333';
		$tooltip_text    = $settings['tooltip_text_color'] ?? '#FFFFFF';
		$tooltip_pos     = $settings['tooltip_position'] ?? 'top';
		?>
		<div class="bpaswc-settings__card">
			<div class="bpaswc-settings__card-header">
				<h2 class="bpaswc-settings__card-title"><?php echo esc_html__( 'Tooltip Options', 'beplus-advanced-swatches-for-woocommerce' ); ?></h2>
				<p class="bpaswc-settings__card-desc"><?php echo esc_html__( 'Display a clean, animated label on hover displaying the attribute value name.', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
			</div>

			<table class="form-table" role="presentation">
				<tbody>
					<tr>
						<th scope="row"><?php echo esc_html__( 'Enable Tooltip', 'beplus-advanced-swatches-for-woocommerce' ); ?></th>
						<td>
							<label class="bpaswc-switch">
								<input type="checkbox" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[tooltip_enabled]" value="1" <?php checked( $tooltip_enabled ); ?> class="bpaswc-toggle__input">
								<span class="bpaswc-switch__slider"></span>
							</label>
							<span class="bpaswc-switch__label"><?php echo esc_html__( 'Show tooltip when hovering over swatches', 'beplus-advanced-swatches-for-woocommerce' ); ?></span>
						</td>
					</tr>
					<tr class="bpaswc-tooltip-field" style="<?php echo $tooltip_enabled ? '' : 'display:none;'; ?>">
						<th scope="row">
							<label for="bpaswc-tooltip-pos"><?php echo esc_html__( 'Tooltip Position', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
						</th>
						<td>
							<select id="bpaswc-tooltip-pos" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[tooltip_position]">
								<option value="top" <?php selected( 'top', $tooltip_pos ); ?>><?php echo esc_html__( 'Above Swatch (Top)', 'beplus-advanced-swatches-for-woocommerce' ); ?></option>
								<option value="bottom" <?php selected( 'bottom', $tooltip_pos ); ?>><?php echo esc_html__( 'Below Swatch (Bottom)', 'beplus-advanced-swatches-for-woocommerce' ); ?></option>
							</select>
						</td>
					</tr>
					<tr class="bpaswc-tooltip-field" style="<?php echo $tooltip_enabled ? '' : 'display:none;'; ?>">
						<th scope="row">
							<label for="bpaswc-tooltip-bg"><?php echo esc_html__( 'Tooltip Background Color', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
						</th>
						<td>
							<input type="text" class="bpaswc-color-picker" id="bpaswc-tooltip-bg" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[tooltip_bg_color]" value="<?php echo esc_attr( $tooltip_bg ); ?>" data-default-color="#333333">
							<code style="position: relative;bottom: -8px;"><?php echo esc_html( $tooltip_bg ); ?></code>
						</td>
					</tr>
					<tr class="bpaswc-tooltip-field" style="<?php echo $tooltip_enabled ? '' : 'display:none;'; ?>">
						<th scope="row">
							<label for="bpaswc-tooltip-text"><?php echo esc_html__( 'Tooltip Text Color', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
						</th>
						<td>
							<input type="text" class="bpaswc-color-picker" id="bpaswc-tooltip-text" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[tooltip_text_color]" value="<?php echo esc_attr( $tooltip_text ); ?>" data-default-color="#FFFFFF">
							<code style="position: relative;bottom: -8px;"><?php echo esc_html( $tooltip_text ); ?></code>
						</td>
					</tr>
				</tbody>
			</table>
		</div>
		<?php
	}

	/**
	 * Render Behavior Settings Card.
	 *
	 * @param array<string, mixed> $settings Settings array.
	 * @return void
	 */
	private function render_behavior_card( array $settings ): void {
		$show_label    = ! empty( $settings['show_attribute_label'] );
		$show_clear    = ! empty( $settings['show_clear_link'] );
		$auto_select   = ! empty( $settings['auto_select_first'] );
		$oos_style     = $settings['out_of_stock_style'] ?? 'cross';
		$oos_opacity   = floatval( $settings['out_of_stock_opacity'] ?? 0.4 );
		?>
		<div class="bpaswc-settings__card">
			<div class="bpaswc-settings__card-header">
				<h2 class="bpaswc-settings__card-title"><?php echo esc_html__( 'Behavior & Availability', 'beplus-advanced-swatches-for-woocommerce' ); ?></h2>
				<p class="bpaswc-settings__card-desc"><?php echo esc_html__( 'Controls how swatches react to user interactions and unavailable inventory.', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
			</div>

			<table class="form-table" role="presentation">
				<tbody>
					<tr>
						<th scope="row"><?php echo esc_html__( 'Attribute Label', 'beplus-advanced-swatches-for-woocommerce' ); ?></th>
						<td>
							<label class="bpaswc-switch">
								<input type="checkbox" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[show_attribute_label]" value="1" <?php checked( $show_label ); ?>>
								<span class="bpaswc-switch__slider"></span>
							</label>
							<span class="bpaswc-switch__label"><?php echo esc_html__( 'Display attribute name above swatch items (e.g., "Color: Blue")', 'beplus-advanced-swatches-for-woocommerce' ); ?></span>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php echo esc_html__( 'Clear Selection Button', 'beplus-advanced-swatches-for-woocommerce' ); ?></th>
						<td>
							<label class="bpaswc-switch">
								<input type="checkbox" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[show_clear_link]" value="1" <?php checked( $show_clear ); ?>>
								<span class="bpaswc-switch__slider"></span>
							</label>
							<span class="bpaswc-switch__label"><?php echo esc_html__( 'Display "Clear" link to reset variation selection', 'beplus-advanced-swatches-for-woocommerce' ); ?></span>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php echo esc_html__( 'Auto-Select First Variation', 'beplus-advanced-swatches-for-woocommerce' ); ?></th>
						<td>
							<label class="bpaswc-switch">
								<input type="checkbox" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[auto_select_first]" value="1" <?php checked( $auto_select ); ?>>
								<span class="bpaswc-switch__slider"></span>
							</label>
							<span class="bpaswc-switch__label"><?php echo esc_html__( 'Automatically select the first in-stock variation on page load', 'beplus-advanced-swatches-for-woocommerce' ); ?></span>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="bpaswc-oos-style"><?php echo esc_html__( 'Out-of-Stock Swatch Style', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
						</th>
						<td>
							<select id="bpaswc-oos-style" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[out_of_stock_style]">
								<option value="cross" <?php selected( 'cross', $oos_style ); ?>><?php echo esc_html__( 'Cross-out line (diagonal strike-through)', 'beplus-advanced-swatches-for-woocommerce' ); ?></option>
								<option value="blur" <?php selected( 'blur', $oos_style ); ?>><?php echo esc_html__( 'Dim opacity only', 'beplus-advanced-swatches-for-woocommerce' ); ?></option>
								<option value="hide" <?php selected( 'hide', $oos_style ); ?>><?php echo esc_html__( 'Hide completely', 'beplus-advanced-swatches-for-woocommerce' ); ?></option>
								<option value="none" <?php selected( 'none', $oos_style ); ?>><?php echo esc_html__( 'None (keep normal appearance)', 'beplus-advanced-swatches-for-woocommerce' ); ?></option>
							</select>
							<p class="description"><?php echo esc_html__( 'Visual feedback applied to swatches of variations that are out of stock.', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="bpaswc-oos-opacity"><?php echo esc_html__( 'Disabled / Out-of-Stock Opacity', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
						</th>
						<td>
							<div class="bpaswc-range-control">
								<input type="range" id="bpaswc-oos-opacity" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[out_of_stock_opacity]" value="<?php echo esc_attr( (string) $oos_opacity ); ?>" min="0.1" max="1.0" step="0.05" class="bpaswc-range__input">
								<span class="bpaswc-range__value"><?php echo esc_html( (string) $oos_opacity ); ?></span>
							</div>
						</td>
					</tr>
				</tbody>
			</table>
		</div>
		<?php
	}

	/**
	 * Render Single Product Card.
	 *
	 * @param array<string, mixed> $settings Settings array.
	 * @return void
	 */
	private function render_single_product_card( array $settings ): void {
		$enable_single    = ! empty( $settings['enable_single'] );
		$single_separator = ! empty( $settings['single_separator'] );
		?>
		<div class="bpaswc-settings__card">
			<div class="bpaswc-settings__card-header">
				<h2 class="bpaswc-settings__card-title"><?php echo esc_html__( 'Single Product Settings', 'beplus-advanced-swatches-for-woocommerce' ); ?></h2>
				<p class="bpaswc-settings__card-desc"><?php echo esc_html__( 'Manage swatches appearance on product detail pages.', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
			</div>

			<table class="form-table" role="presentation">
				<tbody>
					<tr>
						<th scope="row"><?php echo esc_html__( 'Enable on Single Product', 'beplus-advanced-swatches-for-woocommerce' ); ?></th>
						<td>
							<label class="bpaswc-switch">
								<input type="checkbox" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[enable_single]" value="1" <?php checked( $enable_single ); ?>>
								<span class="bpaswc-switch__slider"></span>
							</label>
							<span class="bpaswc-switch__label"><?php echo esc_html__( 'Replace default variation dropdowns with visual swatches on product detail pages', 'beplus-advanced-swatches-for-woocommerce' ); ?></span>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php echo esc_html__( 'Attribute Separator', 'beplus-advanced-swatches-for-woocommerce' ); ?></th>
						<td>
							<label class="bpaswc-switch">
								<input type="checkbox" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[single_separator]" value="1" <?php checked( $single_separator ); ?>>
								<span class="bpaswc-switch__slider"></span>
							</label>
							<span class="bpaswc-switch__label"><?php echo esc_html__( 'Display subtle divider line between different attribute groups', 'beplus-advanced-swatches-for-woocommerce' ); ?></span>
						</td>
					</tr>
				</tbody>
			</table>
		</div>
		<?php
	}

	/**
	 * Render Product Loop Card.
	 *
	 * @param array<string, mixed> $settings Settings array.
	 * @return void
	 */
	private function render_loop_card( array $settings ): void {
		$enable_loop   = ! empty( $settings['enable_loop'] );
		$loop_pos      = $settings['loop_position'] ?? 'after_title';
		$loop_limit    = absint( $settings['loop_swatch_limit'] ?? 0 );
		$more_text     = $settings['loop_more_text'] ?? '+{count} more';
		$image_swap    = ! empty( $settings['loop_image_swap'] );
		$lazy_load     = ! empty( $settings['loop_lazy_load'] );
		?>
		<div class="bpaswc-settings__card">
			<div class="bpaswc-settings__card-header">
				<h2 class="bpaswc-settings__card-title"><?php echo esc_html__( 'Product Loop & Catalog Settings', 'beplus-advanced-swatches-for-woocommerce' ); ?></h2>
				<p class="bpaswc-settings__card-desc"><?php echo esc_html__( 'Display interactive variation swatches inside shop, category, and archive product cards.', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
			</div>

			<table class="form-table" role="presentation">
				<tbody>
					<tr>
						<th scope="row"><?php echo esc_html__( 'Enable on Product Loop', 'beplus-advanced-swatches-for-woocommerce' ); ?></th>
						<td>
							<label class="bpaswc-switch">
								<input type="checkbox" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[enable_loop]" value="1" <?php checked( $enable_loop ); ?> class="bpaswc-toggle__input">
								<span class="bpaswc-switch__slider"></span>
							</label>
							<span class="bpaswc-switch__label"><?php echo esc_html__( 'Display swatches inside shop/archive product cards', 'beplus-advanced-swatches-for-woocommerce' ); ?></span>
						</td>
					</tr>
					<tr class="bpaswc-loop-field" style="<?php echo $enable_loop ? '' : 'display:none;'; ?>">
						<th scope="row">
							<label for="bpaswc-loop-position"><?php echo esc_html__( 'Position in Product Card', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
						</th>
						<td>
							<select id="bpaswc-loop-position" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[loop_position]">
								<option value="before_title" <?php selected( 'before_title', $loop_pos ); ?>><?php echo esc_html__( 'Before Product Title', 'beplus-advanced-swatches-for-woocommerce' ); ?></option>
								<option value="after_title" <?php selected( 'after_title', $loop_pos ); ?>><?php echo esc_html__( 'After Product Title', 'beplus-advanced-swatches-for-woocommerce' ); ?></option>
								<option value="after_price" <?php selected( 'after_price', $loop_pos ); ?>><?php echo esc_html__( 'After Price', 'beplus-advanced-swatches-for-woocommerce' ); ?></option>
								<option value="after_rating" <?php selected( 'after_rating', $loop_pos ); ?>><?php echo esc_html__( 'After Rating', 'beplus-advanced-swatches-for-woocommerce' ); ?></option>
								<option value="after_add_to_cart" <?php selected( 'after_add_to_cart', $loop_pos ); ?>><?php echo esc_html__( 'After Add to Cart Button', 'beplus-advanced-swatches-for-woocommerce' ); ?></option>
							</select>
							<p class="description"><?php echo esc_html__( 'Choose where the swatches should be injected within each product card.', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
						</td>
					</tr>
					<tr class="bpaswc-loop-field" style="<?php echo $enable_loop ? '' : 'display:none;'; ?>">
						<th scope="row">
							<label for="bpaswc-loop-limit"><?php echo esc_html__( 'Max Swatches in Loop', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
						</th>
						<td>
							<input type="number" id="bpaswc-loop-limit" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[loop_swatch_limit]" value="<?php echo esc_attr( (string) $loop_limit ); ?>" min="0" max="20" class="small-text">
							<p class="description"><?php echo esc_html__( 'Maximum swatches shown per item in loop. Set 0 to display all swatches.', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
						</td>
					</tr>
					<tr class="bpaswc-loop-field" style="<?php echo $enable_loop ? '' : 'display:none;'; ?>">
						<th scope="row">
							<label for="bpaswc-more-text"><?php echo esc_html__( 'More Swatches Indicator Text', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
						</th>
						<td>
							<input type="text" id="bpaswc-more-text" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[loop_more_text]" value="<?php echo esc_attr( $more_text ); ?>" class="regular-text">
							<p class="description"><?php echo esc_html__( 'Use {count} as placeholder for remaining swatches (e.g., "+{count} more").', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
						</td>
					</tr>
					<tr class="bpaswc-loop-field" style="<?php echo $enable_loop ? '' : 'display:none;'; ?>">
						<th scope="row"><?php echo esc_html__( 'Swap Image on Click', 'beplus-advanced-swatches-for-woocommerce' ); ?></th>
						<td>
							<label class="bpaswc-switch">
								<input type="checkbox" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[loop_image_swap]" value="1" <?php checked( $image_swap ); ?>>
								<span class="bpaswc-switch__slider"></span>
							</label>
							<span class="bpaswc-switch__label"><?php echo esc_html__( 'Swap the loop product thumbnail to the matching variation image when a swatch is clicked', 'beplus-advanced-swatches-for-woocommerce' ); ?></span>
						</td>
					</tr>
					<tr class="bpaswc-loop-field" style="<?php echo $enable_loop ? '' : 'display:none;'; ?>">
						<th scope="row"><?php echo esc_html__( 'Lazy Load Swatch Images', 'beplus-advanced-swatches-for-woocommerce' ); ?></th>
						<td>
							<label class="bpaswc-switch">
								<input type="checkbox" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[loop_lazy_load]" value="1" <?php checked( $lazy_load ); ?>>
								<span class="bpaswc-switch__slider"></span>
							</label>
							<span class="bpaswc-switch__label"><?php echo esc_html__( 'Add loading="lazy" attribute to image swatches in loops to improve page load speed', 'beplus-advanced-swatches-for-woocommerce' ); ?></span>
						</td>
					</tr>
				</tbody>
			</table>
		</div>
		<?php
	}

	/**
	 * Render Styling Settings Card.
	 *
	 * @param array<string, mixed> $settings Settings array.
	 * @return void
	 */
	private function render_styling_card( array $settings ): void {
		$border_color   = $settings['selected_border_color'] ?? '#000000';
		$border_width   = absint( $settings['selected_border_width'] ?? 2 );
		$sel_style      = $settings['selected_style'] ?? 'border';
		$ring_color     = $settings['selected_ring_color'] ?? '#000000';
		$gap_between    = absint( $settings['spacing_between'] ?? 8 );
		$gap_group      = absint( $settings['spacing_group'] ?? 16 );
		$colors         = $settings['colors'] ?? array();
		$custom_css     = $settings['custom_css'] ?? '';

		$font_defaults = array(
			'label'   => 15,
			'clear'   => 14,
			'tooltip' => 13,
			'swatch'  => 14,
			'select'  => 16,
			'more'    => 13,
			'image'   => 12,
		);

		$font_fields = array(
			'label'   => array(
				'label' => __( 'Attribute Label', 'beplus-advanced-swatches-for-woocommerce' ),
				'desc'  => __( 'Size of the attribute name shown above each swatch group.', 'beplus-advanced-swatches-for-woocommerce' ),
			),
			'clear'   => array(
				'label' => __( 'Clear Selection Link', 'beplus-advanced-swatches-for-woocommerce' ),
				'desc'  => __( 'Size of the "Clear" call-to-action link.', 'beplus-advanced-swatches-for-woocommerce' ),
			),
			'tooltip' => array(
				'label' => __( 'Tooltip Text', 'beplus-advanced-swatches-for-woocommerce' ),
				'desc'  => __( 'Size of tooltip text shown on hover or focus.', 'beplus-advanced-swatches-for-woocommerce' ),
			),
			'swatch'  => array(
				'label' => __( 'Text / Button Swatch Items', 'beplus-advanced-swatches-for-woocommerce' ),
				'desc'  => __( 'Size of the text inside button-style swatch items.', 'beplus-advanced-swatches-for-woocommerce' ),
			),
			'select'  => array(
				'label' => __( 'Dropdown Select', 'beplus-advanced-swatches-for-woocommerce' ),
				'desc'  => __( 'Size of the enhanced select dropdown text.', 'beplus-advanced-swatches-for-woocommerce' ),
			),
			'image'   => array(
				'label' => __( 'Image Swatch Caption', 'beplus-advanced-swatches-for-woocommerce' ),
				'desc'  => __( 'Size of the caption shown beneath image swatches.', 'beplus-advanced-swatches-for-woocommerce' ),
			),
			'more'    => array(
				'label' => __( 'Loop Counter ("+N more")', 'beplus-advanced-swatches-for-woocommerce' ),
				'desc'  => __( 'Size of the overflow counter used in product loops.', 'beplus-advanced-swatches-for-woocommerce' ),
			),
		);
		?>
		<div class="bpaswc-settings__card">
			<div class="bpaswc-settings__card-header">
				<h2 class="bpaswc-settings__card-title"><?php echo esc_html__( 'Selected State & Highlight', 'beplus-advanced-swatches-for-woocommerce' ); ?></h2>
				<p class="bpaswc-settings__card-desc"><?php echo esc_html__( 'Highlight styles for active and chosen swatches.', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
			</div>

			<table class="form-table" role="presentation">
				<tbody>
					<tr>
						<th scope="row">
							<label for="bpaswc-sel-style"><?php echo esc_html__( 'Selected Style Indicator', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
						</th>
						<td>
							<select id="bpaswc-sel-style" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[selected_style]">
								<option value="border" <?php selected( 'border', $sel_style ); ?>><?php echo esc_html__( 'Thick Border Outline', 'beplus-advanced-swatches-for-woocommerce' ); ?></option>
								<option value="checkmark" <?php selected( 'checkmark', $sel_style ); ?>><?php echo esc_html__( 'Checkmark Overlay Icon', 'beplus-advanced-swatches-for-woocommerce' ); ?></option>
								<option value="ring" <?php selected( 'ring', $sel_style ); ?>><?php echo esc_html__( 'Outer Offset Ring', 'beplus-advanced-swatches-for-woocommerce' ); ?></option>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="bpaswc-sel-border-color"><?php echo esc_html__( 'Selected Border Color', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
						</th>
						<td>
							<input type="text" class="bpaswc-color-picker" id="bpaswc-sel-border-color" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[selected_border_color]" value="<?php echo esc_attr( $border_color ); ?>" data-default-color="#000000">
							<code><?php echo esc_html( $border_color ); ?></code>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="bpaswc-sel-border-width"><?php echo esc_html__( 'Selected Border Width', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
						</th>
						<td>
							<div class="bpaswc-input-with-unit">
								<input type="number" id="bpaswc-sel-border-width" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[selected_border_width]" value="<?php echo esc_attr( (string) $border_width ); ?>" min="1" max="6" class="small-text">
								<span class="bpaswc-unit">px</span>
							</div>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="bpaswc-sel-ring-color"><?php echo esc_html__( 'Selected Ring Color', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
						</th>
						<td>
							<input type="text" class="bpaswc-color-picker" id="bpaswc-sel-ring-color" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[selected_ring_color]" value="<?php echo esc_attr( $ring_color ); ?>" data-default-color="#000000">
							<code><?php echo esc_html( $ring_color ); ?></code>
							<p class="description"><?php echo esc_html__( 'Used when Selected Style is set to Outer Offset Ring.', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
						</td>
					</tr>
				</tbody>
			</table>
		</div>

		<div class="bpaswc-settings__card">
			<div class="bpaswc-settings__card-header">
				<h2 class="bpaswc-settings__card-title"><?php echo esc_html__( 'Spacing & Theme Colors', 'beplus-advanced-swatches-for-woocommerce' ); ?></h2>
				<p class="bpaswc-settings__card-desc"><?php echo esc_html__( 'Adjust padding gaps and palette custom properties.', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
			</div>

			<table class="form-table" role="presentation">
				<tbody>
					<tr>
						<th scope="row">
							<label for="bpaswc-spacing-between"><?php echo esc_html__( 'Gap Between Swatches', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
						</th>
						<td>
							<div class="bpaswc-input-with-unit">
								<input type="number" id="bpaswc-spacing-between" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[spacing_between]" value="<?php echo esc_attr( (string) $gap_between ); ?>" min="0" max="30" class="small-text">
								<span class="bpaswc-unit">px</span>
							</div>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="bpaswc-spacing-group"><?php echo esc_html__( 'Gap Between Attribute Groups', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
						</th>
						<td>
							<div class="bpaswc-input-with-unit">
								<input type="number" id="bpaswc-spacing-group" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[spacing_group]" value="<?php echo esc_attr( (string) $gap_group ); ?>" min="0" max="50" class="small-text">
								<span class="bpaswc-unit">px</span>
							</div>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php echo esc_html__( 'Swatch Default Border', 'beplus-advanced-swatches-for-woocommerce' ); ?></th>
						<td>
							<input type="text" class="bpaswc-color-picker" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[colors][swatch_border]" value="<?php echo esc_attr( $colors['swatch_border'] ?? '#DDDDDD' ); ?>" data-default-color="#DDDDDD">
						</td>
					</tr>
					<tr>
						<th scope="row"><?php echo esc_html__( 'Swatch Hover Border', 'beplus-advanced-swatches-for-woocommerce' ); ?></th>
						<td>
							<input type="text" class="bpaswc-color-picker" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[colors][swatch_hover_border]" value="<?php echo esc_attr( $colors['swatch_hover_border'] ?? '#999999' ); ?>" data-default-color="#999999">
						</td>
					</tr>
					<tr>
						<th scope="row"><?php echo esc_html__( 'Swatch Background', 'beplus-advanced-swatches-for-woocommerce' ); ?></th>
						<td>
							<input type="text" class="bpaswc-color-picker" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[colors][swatch_bg]" value="<?php echo esc_attr( $colors['swatch_bg'] ?? '#FFFFFF' ); ?>" data-default-color="#FFFFFF">
						</td>
					</tr>
					<tr>
						<th scope="row"><?php echo esc_html__( 'Attribute Label Color', 'beplus-advanced-swatches-for-woocommerce' ); ?></th>
						<td>
							<input type="text" class="bpaswc-color-picker" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[colors][label_text]" value="<?php echo esc_attr( $colors['label_text'] ?? '#333333' ); ?>" data-default-color="#333333">
						</td>
					</tr>
					<tr>
						<th scope="row"><?php echo esc_html__( 'Clear Link Color', 'beplus-advanced-swatches-for-woocommerce' ); ?></th>
						<td>
							<input type="text" class="bpaswc-color-picker" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[colors][clear_link]" value="<?php echo esc_attr( $colors['clear_link'] ?? '#0073AA' ); ?>" data-default-color="#0073AA">
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="bpaswc-custom-css"><?php echo esc_html__( 'Custom CSS', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
						</th>
						<td>
							<textarea id="bpaswc-custom-css" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[custom_css]" rows="12" cols="50" class="large-text code" placeholder=".bpaswc-swatch-item { /* custom styles */ }&#10;.bpaswc-swatch-group__label { letter-spacing: 0.04em; }&#10;.bpaswc-swatch-item--selected { border-color: #6750a4; }"><?php echo esc_textarea( $custom_css ); ?></textarea>
							<p class="description"><?php echo esc_html__( 'Add custom CSS rules without modifying theme files.', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
						</td>
					</tr>
				</tbody>
			</table>
		</div>

		<div class="bpaswc-settings__card">
			<div class="bpaswc-settings__card-header">
				<h2 class="bpaswc-settings__card-title"><?php echo esc_html__( 'Font Sizes', 'beplus-advanced-swatches-for-woocommerce' ); ?></h2>
				<p class="bpaswc-settings__card-desc"><?php echo esc_html__( 'Control the storefront typography scale for labels, calls to action, tooltips and text-based swatches.', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
			</div>

			<table class="form-table" role="presentation">
				<tbody>
					<?php
					foreach ( $font_fields as $font_key => $font_meta ) :
						$font_input_id = 'bpaswc-font-' . $font_key;
						$font_value    = absint( $settings[ 'font_size_' . $font_key ] ?? $font_defaults[ $font_key ] );
						?>
						<tr>
							<th scope="row">
								<label for="<?php echo esc_attr( $font_input_id ); ?>"><?php echo esc_html( $font_meta['label'] ); ?></label>
							</th>
							<td>
								<div class="bpaswc-input-with-unit">
									<input type="number" id="<?php echo esc_attr( $font_input_id ); ?>" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[font_size_<?php echo esc_attr( $font_key ); ?>]" value="<?php echo esc_attr( (string) $font_value ); ?>" min="8" max="32" class="small-text">
									<span class="bpaswc-unit">px</span>
								</div>
								<p class="description"><?php echo esc_html( $font_meta['desc'] ); ?></p>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	/**
	 * Render Tools: global-settings export and import.
	 *
	 * Only the global settings option is exported/imported. Attribute-level,
	 * term-level and per-product swatch data live in their own meta and are
	 * deliberately excluded, so a settings file cannot overwrite term swatches.
	 *
	 * Every control here is `type="button"` or has no `name`, because the panel
	 * sits inside the options.php form.
	 *
	 * @param array<string, mixed> $settings Current settings.
	 * @return void
	 */
	private function render_tools_cards( array $settings ): void {
		$export_json = (string) wp_json_encode( $settings, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
		?>
		<div class="bpaswc-settings__card bpaswc-tools__card" data-bpaswc-tools="export">
			<div class="bpaswc-settings__card-header">
				<h2 class="bpaswc-settings__card-title"><?php echo esc_html__( 'Export Settings', 'beplus-advanced-swatches-for-woocommerce' ); ?></h2>
				<p class="bpaswc-settings__card-desc"><?php echo esc_html__( 'Download a JSON copy of the global swatch settings. Use it as a backup or to copy the configuration to another site.', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
			</div>

			<label class="screen-reader-text" for="bpaswc-export-json"><?php echo esc_html__( 'Exported settings JSON', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
			<textarea id="bpaswc-export-json" class="large-text code bpaswc-tools__textarea" rows="10" readonly spellcheck="false"><?php echo esc_textarea( $export_json ); ?></textarea>

			<p class="bpaswc-tools__actions">
				<button type="button" class="button" id="bpaswc-tools-copy">
					<?php echo esc_html__( 'Copy JSON', 'beplus-advanced-swatches-for-woocommerce' ); ?>
				</button>
				<button type="button" class="button" id="bpaswc-tools-download">
					<?php echo esc_html__( 'Download JSON', 'beplus-advanced-swatches-for-woocommerce' ); ?>
				</button>
			</p>
		</div>

		<div class="bpaswc-settings__card bpaswc-tools__card" data-bpaswc-tools="import">
			<div class="bpaswc-settings__card-header">
				<h2 class="bpaswc-settings__card-title"><?php echo esc_html__( 'Import Settings', 'beplus-advanced-swatches-for-woocommerce' ); ?></h2>
				<p class="bpaswc-settings__card-desc"><?php echo esc_html__( 'Paste a settings JSON file or choose one, then import. The imported values replace the global settings; any field missing from the file falls back to its default.', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
			</div>

			<p class="bpaswc-tools__warning">
				<span class="dashicons dashicons-warning" aria-hidden="true"></span>
				<?php echo esc_html__( 'Only global settings are included. Attribute, term and per-product swatch data (colors, images, tooltips) are not exported or overwritten.', 'beplus-advanced-swatches-for-woocommerce' ); ?>
			</p>

			<p class="bpaswc-tools__file">
				<label for="bpaswc-tools-file"><?php echo esc_html__( 'Choose a .json file', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
				<input type="file" id="bpaswc-tools-file" accept="application/json,.json">
			</p>

			<label class="screen-reader-text" for="bpaswc-tools-import-json"><?php echo esc_html__( 'Settings JSON to import', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
			<textarea id="bpaswc-tools-import-json" class="large-text code bpaswc-tools__textarea" rows="10" spellcheck="false" placeholder="<?php echo esc_attr( '{ "swatch_default_type": "color" }' ); ?>"></textarea>

			<p class="bpaswc-tools__actions">
				<button type="button" class="button button-primary" id="bpaswc-tools-import">
					<?php echo esc_html__( 'Import Settings', 'beplus-advanced-swatches-for-woocommerce' ); ?>
				</button>
			</p>

			<p class="bpaswc-tools__status" id="bpaswc-tools-status" role="status" aria-live="polite"></p>
		</div>
		<?php
	}
}
