<?php
/**
 * Uninstall routine for Beplus Advanced Swatches for WooCommerce.
 *
 * Fired when the plugin is deleted from the Plugins screen. Removes all
 * plugin data: options, term meta, and product meta.
 *
 * @package BeplusAdvancedSwatchesForWoocommerce
 */

// Exit if uninstall is not called by WordPress.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

// 1. Delete the main settings option.
delete_option( 'beplus_advanced_swatches_for_woocommerce_settings' );

// 2. Delete per-attribute configuration options (bpaswc_attr_type_*, bpaswc_attr_shape_*).
$option_names = $wpdb->get_col(
	$wpdb->prepare(
		"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s",
		$wpdb->esc_like( 'bpaswc_attr_' ) . '%'
	)
);

if ( is_array( $option_names ) ) {
	foreach ( $option_names as $option_name ) {
		delete_option( $option_name );
	}
}

// 3. Delete swatch term meta. A direct query avoids depending on WooCommerce
// (which may be inactive when this plugin is deleted) and covers termmeta
// rows belonging to any attribute taxonomy, including already-deleted ones.
$term_meta_keys = array( 'bpaswc_color', 'bpaswc_colors', 'bpaswc_image', 'bpaswc_label', 'bpaswc_tooltip' );

foreach ( $term_meta_keys as $term_meta_key ) {
	$wpdb->delete( $wpdb->termmeta, array( 'meta_key' => $term_meta_key ) );
}

// 4. Delete product-level swatch overrides.
$meta_keys = array( '_bpaswc_swatch_config' );

foreach ( $meta_keys as $meta_key ) {
	$wpdb->delete( $wpdb->postmeta, array( 'meta_key' => $meta_key ) );
}
