<?php
/**
 * Global hooks and plugin action links.
 *
 * @package BeplusAdvancedSwatchesForWoocommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_filter( 'plugin_action_links_' . BEPLUS_ADVANCED_SWATCHES_FOR_WOOCOMMERCE_PLUGIN_BASENAME, 'beplus_advanced_swatches_for_woocommerce_action_links' );

/**
 * Add settings link to plugins page row.
 *
 * @param array<string, string> $links Default plugin links.
 * @return array<string, string>
 */
function beplus_advanced_swatches_for_woocommerce_action_links( array $links ): array {
	$settings_url = admin_url( 'admin.php?page=beplus-advanced-swatches-for-woocommerce' );
	$settings_link = sprintf(
		'<a href="%s">%s</a>',
		esc_url( $settings_url ),
		esc_html__( 'Settings', 'beplus-advanced-swatches-for-woocommerce' )
	);

	array_unshift( $links, $settings_link );
	return $links;
}
