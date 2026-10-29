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

// 3. Delete swatch term meta across every WooCommerce attribute taxonomy.
$taxonomies = function_exists( 'wc_get_attribute_taxonomies' ) ? wc_get_attribute_taxonomies() : array();

if ( is_array( $taxonomies ) ) {
	foreach ( $taxonomies as $taxonomy ) {
		$tax_name = wc_attribute_taxonomy_name( $taxonomy->attribute_name );
		$term_ids = get_terms(
			array(
				'taxonomy'   => $tax_name,
				'hide_empty' => false,
				'fields'     => 'ids',
			)
		);

		if ( is_wp_error( $term_ids ) || empty( $term_ids ) ) {
			continue;
		}

		foreach ( $term_ids as $term_id ) {
			delete_term_meta( (int) $term_id, 'bpaswc_color' );
			delete_term_meta( (int) $term_id, 'bpaswc_image' );
			delete_term_meta( (int) $term_id, 'bpaswc_tooltip' );
		}
	}
}

// 4. Delete product-level swatch overrides.
$meta_keys = array( '_bpaswc_swatch_config' );

foreach ( $meta_keys as $meta_key ) {
	$wpdb->delete( $wpdb->postmeta, array( 'meta_key' => $meta_key ) );
}
