<?php
/**
 * Single product swatches partial — full swatch display for the product page.
 *
 * @var int    $product_id Product ID.
 * @var string $html       Pre-rendered swatch markup.
 * @var string $attribute  Optional attribute form name for a single docked group.
 * @var bool   $separators Whether to draw an attribute separator above this dock.
 *
 * @package BeplusAdvancedSwatchesForWoocommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$attribute  = isset( $attribute ) ? (string) $attribute : '';
$separators = ! empty( $separators );
$classes    = array( 'bpaswc-single-swatches' );
if ( '' !== $attribute ) {
	$classes[] = 'bpaswc-single-dock';
}
if ( $separators ) {
	$classes[] = 'bpaswc-swatches--separators';
}
?>
<div class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>" data-product-id="<?php echo esc_attr( (string) $product_id ); ?>"<?php echo '' !== $attribute ? ' data-attribute="' . esc_attr( $attribute ) . '"' : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?>>
	<?php echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- pre-escaped. ?>
</div>
