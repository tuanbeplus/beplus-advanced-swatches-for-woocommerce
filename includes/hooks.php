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

add_shortcode( 'beplus_product_swatches', 'beplus_advanced_swatches_for_woocommerce_shortcode' );

/**
 * Render swatches for a product via [beplus_product_swatches].
 *
 * Output is a static, display-only preview (matching the Product Swatches
 * block): an arbitrary post/page has no WooCommerce variations form to drive,
 * so the swatches do not select a variation.
 *
 * @param array<string, mixed>|string $atts Shortcode attributes.
 * @return string
 */
function beplus_advanced_swatches_for_woocommerce_shortcode( $atts ): string {
	$atts = shortcode_atts(
		array(
			'product_id' => 0,
			'context'    => 'single',
		),
		(array) $atts,
		'beplus_product_swatches'
	);

	$product_id = absint( $atts['product_id'] );
	if ( ! $product_id ) {
		$product_id = (int) get_the_ID();
	}

	if ( ! $product_id ) {
		return '';
	}

	$context = in_array( $atts['context'], array( 'single', 'loop' ), true ) ? (string) $atts['context'] : 'single';

	$renderer = beplus_advanced_swatches_for_woocommerce_container()->get( \BeplusAdvancedSwatchesForWoocommerce\Swatches\SwatchRenderer::class );
	if ( ! $renderer instanceof \BeplusAdvancedSwatchesForWoocommerce\Swatches\SwatchRenderer ) {
		return '';
	}

	return $renderer->render_swatches( $product_id, $context, array( 'display_only' => true ) );
}
