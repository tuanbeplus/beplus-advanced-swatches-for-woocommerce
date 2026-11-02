<?php
/**
 * Loop swatches partial — compact swatch display for product loop items.
 *
 * @var int    $product_id Product ID.
 * @var string $html       Pre-rendered swatch markup.
 *
 * @package BeplusAdvancedSwatchesForWoocommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$product_url = get_permalink( (int) $product_id );
?>
<div class="bpaswc-loop-swatches" data-product-id="<?php echo esc_attr( (string) $product_id ); ?>" data-product-url="<?php echo esc_url( (string) $product_url ); ?>">
	<?php echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- pre-escaped. ?>
</div>
