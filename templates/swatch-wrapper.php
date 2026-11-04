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
 * @var bool                 $display_only Whether this is a static, non-interactive preview.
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

if ( ! empty( $display_only ) ) {
	$wrapper_classes[] = 'bpaswc-swatches--display-only';
}

if ( 'single' === $context && ! empty( $settings['single_separator'] ) ) {
	$wrapper_classes[] = 'bpaswc-swatches--separators';
}
?>
<div class="<?php echo esc_attr( implode( ' ', $wrapper_classes ) ); ?>" data-product-id="<?php echo esc_attr( (string) $product_id ); ?>" data-context="<?php echo esc_attr( $context ); ?>"<?php echo ! empty( $display_only ) ? ' data-bpaswc-display-only="1"' : ''; ?>>
	<?php echo $before; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- hook output. ?>
	<?php echo $groups; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- pre-escaped. ?>
	<?php echo $after; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- hook output. ?>
</div>
