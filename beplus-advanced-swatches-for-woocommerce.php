<?php
/**
 * Plugin Name: Beplus Advanced Swatches for WooCommerce
 * Plugin URI:  https://beplusthemes.com/
 * Description: Transform WooCommerce product variation dropdowns into beautiful visual swatches (color, image, button, select) on single product pages and product loops.
 * Version:     1.0.0
 * Author:      Beplus
 * Author URI:  https://beplusthemes.com/
 * Text Domain: beplus-advanced-swatches-for-woocommerce
 * Domain Path: /languages
 * Requires at least: 6.5
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * License:     GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package BeplusAdvancedSwatchesForWoocommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'BEPLUS_ADVANCED_SWATCHES_FOR_WOOCOMMERCE_VERSION', '1.0.0' );
define( 'BEPLUS_ADVANCED_SWATCHES_FOR_WOOCOMMERCE_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'BEPLUS_ADVANCED_SWATCHES_FOR_WOOCOMMERCE_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'BEPLUS_ADVANCED_SWATCHES_FOR_WOOCOMMERCE_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

// Autoloader: Composer if available, otherwise manual PSR-4 fallback.
$beplus_advanced_swatches_autoload = BEPLUS_ADVANCED_SWATCHES_FOR_WOOCOMMERCE_PLUGIN_DIR . 'vendor/autoload.php';
if ( file_exists( $beplus_advanced_swatches_autoload ) ) {
	require_once $beplus_advanced_swatches_autoload;
} else {
	spl_autoload_register(
		function ( string $class_name ) {
			$prefix = 'BeplusAdvancedSwatchesForWoocommerce\\';
			if ( strncmp( $class_name, $prefix, strlen( $prefix ) ) !== 0 ) {
				return;
			}

			$relative_class = substr( $class_name, strlen( $prefix ) );
			$file           = BEPLUS_ADVANCED_SWATCHES_FOR_WOOCOMMERCE_PLUGIN_DIR
				. 'src/'
				. str_replace( '\\', '/', $relative_class )
				. '.php';

			if ( file_exists( $file ) ) {
				require_once $file;
			}
		}
	);
}

// Common helper functions and hooks.
require_once BEPLUS_ADVANCED_SWATCHES_FOR_WOOCOMMERCE_PLUGIN_DIR . 'includes/common.php';
require_once BEPLUS_ADVANCED_SWATCHES_FOR_WOOCOMMERCE_PLUGIN_DIR . 'includes/hooks.php';

/**
 * Check if WooCommerce is active.
 *
 * @return bool
 */
function beplus_advanced_swatches_for_woocommerce_is_woocommerce_active(): bool {
	return class_exists( 'WooCommerce' );
}

/**
 * Boot plugin singleton instance.
 *
 * @return \BeplusAdvancedSwatchesForWoocommerce\Core\Plugin|null
 */
function beplus_advanced_swatches_for_woocommerce_boot(): ?\BeplusAdvancedSwatchesForWoocommerce\Core\Plugin {
	static $plugin = null;

	if ( ! beplus_advanced_swatches_for_woocommerce_is_woocommerce_active() ) {
		return null;
	}

	if ( null === $plugin ) {
		$plugin = new \BeplusAdvancedSwatchesForWoocommerce\Core\Plugin();
		$plugin->boot();
	}

	return $plugin;
}

add_action( 'plugins_loaded', 'beplus_advanced_swatches_for_woocommerce_init' );

/**
 * Load bundled translations from /languages.
 *
 * WordPress loads language packs automatically for plugins hosted on
 * WordPress.org; this keeps local .mo files working too.
 *
 * @return void
 */
function beplus_advanced_swatches_for_woocommerce_load_textdomain(): void {
	load_plugin_textdomain(
		'beplus-advanced-swatches-for-woocommerce',
		false,
		dirname( BEPLUS_ADVANCED_SWATCHES_FOR_WOOCOMMERCE_PLUGIN_BASENAME ) . '/languages'
	);
}

add_action( 'init', 'beplus_advanced_swatches_for_woocommerce_load_textdomain' );

/**
 * Init plugin on plugins_loaded.
 *
 * @return void
 */
function beplus_advanced_swatches_for_woocommerce_init(): void {
	beplus_advanced_swatches_for_woocommerce_boot();
}

add_action( 'admin_notices', 'beplus_advanced_swatches_for_woocommerce_missing_wc_notice' );

/**
 * Admin notice if WooCommerce is missing.
 *
 * @return void
 */
function beplus_advanced_swatches_for_woocommerce_missing_wc_notice(): void {
	if ( beplus_advanced_swatches_for_woocommerce_is_woocommerce_active() ) {
		return;
	}

	printf(
		'<div class="notice notice-error"><p>%s</p></div>',
		esc_html__( 'Beplus Advanced Swatches for WooCommerce requires WooCommerce to be installed and active.', 'beplus-advanced-swatches-for-woocommerce' )
	);
}

register_activation_hook( __FILE__, 'beplus_advanced_swatches_for_woocommerce_activate' );
register_deactivation_hook( __FILE__, 'beplus_advanced_swatches_for_woocommerce_deactivate' );

/**
 * Activation hook callback.
 *
 * @return void
 */
function beplus_advanced_swatches_for_woocommerce_activate(): void {
	if ( version_compare( PHP_VERSION, '7.4', '<' ) ) {
		deactivate_plugins( plugin_basename( __FILE__ ) );
		wp_die(
			esc_html__( 'Beplus Advanced Swatches for WooCommerce requires PHP 7.4 or higher.', 'beplus-advanced-swatches-for-woocommerce' ),
			'Plugin Activation Error',
			array( 'back_link' => true )
		);
	}

	if ( ! class_exists( 'WooCommerce' ) ) {
		deactivate_plugins( plugin_basename( __FILE__ ) );
		wp_die(
			esc_html__( 'Beplus Advanced Swatches for WooCommerce requires WooCommerce to be installed and active.', 'beplus-advanced-swatches-for-woocommerce' ),
			'Plugin Activation Error',
			array( 'back_link' => true )
		);
	}

	$plugin = new \BeplusAdvancedSwatchesForWoocommerce\Core\Plugin();
	$plugin->activate();
}

/**
 * Deactivation hook callback.
 *
 * @return void
 */
function beplus_advanced_swatches_for_woocommerce_deactivate(): void {
	$plugin = new \BeplusAdvancedSwatchesForWoocommerce\Core\Plugin();
	$plugin->deactivate();
}
