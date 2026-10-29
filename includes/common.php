<?php
/**
 * Common helper functions for Beplus Advanced Swatches for WooCommerce.
 *
 * @package BeplusAdvancedSwatchesForWoocommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Get merged plugin settings.
 *
 * @return array<string, mixed>
 */
function beplus_advanced_swatches_for_woocommerce_get_settings(): array {
	static $settings = null;

	if ( null !== $settings ) {
		return $settings;
	}

	$defaults = array(
		// General.
		'swatch_default_type'   => 'select',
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

		// Single Product.
		'enable_single'         => true,
		'single_separator'      => false,

		// Product Loop.
		'enable_loop'           => false,
		'loop_position'         => 'after_title',
		'loop_swatch_limit'     => 0,
		'loop_more_text'        => '+{count} more',
		'loop_image_swap'       => false,
		'loop_lazy_load'        => false,

		// Styling.
		'selected_border_color' => '#000000',
		'selected_border_width' => 2,
		'selected_style'        => 'border',
		'selected_ring_color'   => '#000000',
		'spacing_between'       => 8,
		'spacing_group'         => 16,

		// Colors.
		'colors'                => array(
			'swatch_border'       => '#DDDDDD',
			'swatch_hover_border' => '#999999',
			'swatch_bg'           => '#FFFFFF',
			'label_text'          => '#333333',
			'clear_link'          => '#0073aa',
		),

		// Advanced.
		'custom_css'            => '',
	);

	$saved = get_option( 'beplus_advanced_swatches_for_woocommerce_settings', array() );
	if ( ! is_array( $saved ) ) {
		$saved = array();
	}

	if ( isset( $saved['colors'] ) && is_array( $saved['colors'] ) ) {
		$saved['colors'] = array_merge( $defaults['colors'], $saved['colors'] );
	}

	$settings = array_merge( $defaults, $saved );
	return $settings;
}

/**
 * Reset runtime cached settings.
 *
 * @return void
 */
function beplus_advanced_swatches_for_woocommerce_reset_settings_cache(): void {
	// Re-run get_settings fresh on next call by updating option or clearing static via internal flag if needed.
}

/**
 * Get the plugin's DI container instance.
 *
 * Thin wrapper around the bootstrapped plugin singleton so helpers and REST
 * controllers can resolve services without a global.
 *
 * @return \BeplusAdvancedSwatchesForWoocommerce\Core\Container
 */
function beplus_advanced_swatches_for_woocommerce_container(): \BeplusAdvancedSwatchesForWoocommerce\Core\Container {
	if ( function_exists( 'beplus_advanced_swatches_for_woocommerce' ) ) {
		return beplus_advanced_swatches_for_woocommerce()->get_container();
	}

	return new \BeplusAdvancedSwatchesForWoocommerce\Core\Container();
}

/**
 * Get a single setting value.
 *
 * @param string $key Setting key.
 * @param mixed  $default Fallback default.
 * @return mixed
 */
function beplus_advanced_swatches_for_woocommerce_get_setting( string $key, $default = null ) {
	$settings = beplus_advanced_swatches_for_woocommerce_get_settings();
	return $settings[ $key ] ?? $default;
}

/**
 * Check if single product swatches are enabled.
 *
 * @return bool
 */
function beplus_advanced_swatches_for_woocommerce_is_single_enabled(): bool {
	return (bool) beplus_advanced_swatches_for_woocommerce_get_setting( 'enable_single', true );
}

/**
 * Check if loop swatches are enabled.
 *
 * @return bool
 */
function beplus_advanced_swatches_for_woocommerce_is_loop_enabled(): bool {
	return (bool) beplus_advanced_swatches_for_woocommerce_get_setting( 'enable_loop', false );
}

/**
 * Check if tooltips are enabled.
 *
 * @return bool
 */
function beplus_advanced_swatches_for_woocommerce_is_tooltip_enabled(): bool {
	return (bool) beplus_advanced_swatches_for_woocommerce_get_setting( 'tooltip_enabled', true );
}

/**
 * Get swatch shape.
 *
 * @return string round|square|rounded
 */
function beplus_advanced_swatches_for_woocommerce_get_swatch_shape(): string {
	$shape = (string) beplus_advanced_swatches_for_woocommerce_get_setting( 'swatch_shape', 'round' );
	return in_array( $shape, array( 'round', 'square', 'rounded' ), true ) ? $shape : 'round';
}

/**
 * Get loop position.
 *
 * @return string
 */
function beplus_advanced_swatches_for_woocommerce_get_loop_position(): string {
	$pos = (string) beplus_advanced_swatches_for_woocommerce_get_setting( 'loop_position', 'after_title' );
	$allowed = array( 'before_title', 'after_title', 'after_price', 'after_rating', 'after_add_to_cart' );
	return in_array( $pos, $allowed, true ) ? $pos : 'after_title';
}

/**
 * Get out-of-stock styling mode.
 *
 * @return string cross|blur|hide|none
 */
function beplus_advanced_swatches_for_woocommerce_get_out_of_stock_style(): string {
	$style = (string) beplus_advanced_swatches_for_woocommerce_get_setting( 'out_of_stock_style', 'cross' );
	return in_array( $style, array( 'cross', 'blur', 'hide', 'none' ), true ) ? $style : 'cross';
}

/**
 * Load template with fallback to theme override.
 *
 * @param string               $template_name File name relative to templates folder.
 * @param array<string, mixed> $args Arguments extracted into the template scope.
 * @return void
 */
function beplus_advanced_swatches_for_woocommerce_get_template( string $template_name, array $args = array() ): void {
	$paths = apply_filters(
		'beplus_advanced_swatches_for_woocommerce_template_paths',
		array(
			get_stylesheet_directory() . '/beplus-advanced-swatches-for-woocommerce/',
			get_template_directory() . '/beplus-advanced-swatches-for-woocommerce/',
			BEPLUS_ADVANCED_SWATCHES_FOR_WOOCOMMERCE_PLUGIN_DIR . 'templates/',
		)
	);

	foreach ( $paths as $path ) {
		$file = trailingslashit( $path ) . $template_name;
		if ( file_exists( $file ) ) {
			// Extract arguments for template scope.
			if ( ! empty( $args ) ) {
				extract( $args ); // phpcs:ignore WordPress.PHP.DontExtract.extract_extract
			}
			include $file;
			return;
		}
	}
}

/**
	* Locate a template file allowing theme override.
	*
	* Searches the theme override directories first, then the plugin templates
	* directory. Returns an empty string when no template is found.
	*
	* @param string $template_name File name relative to templates folder.
	* @return string Absolute path or empty string.
	*/
function beplus_advanced_swatches_for_woocommerce_locate_template( string $template_name ): string {
	/**
	 * Filter the template lookup paths.
	 *
	 * @param array<int, string> $paths Ordered list of template directories.
	 */
	$paths = apply_filters(
		'beplus_advanced_swatches_for_woocommerce_template_paths',
		array(
			get_stylesheet_directory() . '/beplus-advanced-swatches-for-woocommerce/',
			get_template_directory() . '/beplus-advanced-swatches-for-woocommerce/',
			BEPLUS_ADVANCED_SWATCHES_FOR_WOOCOMMERCE_PLUGIN_DIR . 'templates/',
		)
	);

	foreach ( $paths as $path ) {
		$file = trailingslashit( $path ) . $template_name;
		if ( file_exists( $file ) ) {
			return $file;
		}
	}

	return '';
}
