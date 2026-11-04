<?php
/**
 * Server-side render for the Product Swatches block.
 *
 * @var array    $attributes Block attributes.
 * @var string   $content    Block content (unused).
 * @var WP_Block $block      Block instance.
 *
 * @package BeplusAdvancedSwatchesForWoocommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$product_id = isset( $attributes['productId'] ) ? absint( $attributes['productId'] ) : 0;

// Fall back to the current product inside a product context.
if ( ! $product_id ) {
	$product_id = (int) get_the_ID();
}

$product = ( function_exists( 'wc_get_product' ) && $product_id ) ? wc_get_product( $product_id ) : null;
if ( ! $product || ! $product->is_type( 'variable' ) ) {
	// Only show a message to editors/admins; output nothing for visitors.
	if ( current_user_can( 'edit_products' ) ) {
		echo '<p class="bpaswc-block-placeholder">' . esc_html__( 'Select a variable product to display its swatches.', 'beplus-advanced-swatches-for-woocommerce' ) . '</p>';
	}
	return;
}

$renderer = beplus_advanced_swatches_for_woocommerce_container()->get( 'BeplusAdvancedSwatchesForWoocommerce\Swatches\SwatchRenderer' );

if ( ! $renderer instanceof \BeplusAdvancedSwatchesForWoocommerce\Swatches\SwatchRenderer ) {
	return;
}

$html = $renderer->render_swatches(
	$product_id,
	'single',
	array(
		'show_attribute_label' => ! empty( $attributes['showLabel'] ),
		'tooltip_enabled'      => ! empty( $attributes['showTooltip'] ),
		// The block has no WooCommerce variations form, so it renders a
		// static, display-only preview (see SwatchRenderer::render_swatches()).
		'display_only'         => true,
	)
);

$wrapper_attributes = get_block_wrapper_attributes( array( 'class' => 'bpaswc-block-product-swatches' ) );

echo '<div ' . $wrapper_attributes . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core-generated attributes.
echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped within the renderer.
echo '</div>';
