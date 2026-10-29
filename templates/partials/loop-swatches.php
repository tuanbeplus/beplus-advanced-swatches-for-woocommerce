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
?>
<div class="bpaswc-loop-swatches" data-product-id="<?php echo esc_attr( (string) $product_id ); ?>">
	<?php echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- pre-escaped. ?>
</div>
