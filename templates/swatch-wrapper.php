<?php
/**
 * Swatch wrapper template — outer container for all swatch groups.
 *
 * @var int                  $product_id Product ID.
 * @var string               $context    Render context (single|loop).
 * @var array<string, mixed> $data       Full swatch data payload.
 * @var string               $before     Output of the "before swatches" action.
 * @var string               $groups     All rendered swatch groups.
 * @var string               $after      Output of the "after swatches" action.
 * @var array<string, mixed> $settings   Plugin settings.
 *
 * @package BeplusAdvancedSwatchesForWoocommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$wrapper_classes = array(
	'bpaswc-swatches',
	'bpaswc-swatches--' . sanitize_html_class( $context ),
);

if ( 'single' === $context && ! empty( $settings['single_separator'] ) ) {
	$wrapper_classes[] = 'bpaswc-swatches--separators';
}
?>
<div class="<?php echo esc_attr( implode( ' ', $wrapper_classes ) ); ?>" data-product-id="<?php echo esc_attr( (string) $product_id ); ?>" data-context="<?php echo esc_attr( $context ); ?>">
	<?php echo $before; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- hook output. ?>
	<?php echo $groups; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- pre-escaped. ?>
	<?php echo $after; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- hook output. ?>
</div>
