<?php
/**
 * Tooltip template for swatch items.
 *
 * @var array<string, mixed> $term     Term data.
 * @var array<string, mixed> $settings Plugin settings.
 *
 * @package BeplusAdvancedSwatchesForWoocommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( empty( $settings['tooltip_enabled'] ) ) {
	return;
}

$text = ! empty( $term['tooltip'] ) ? $term['tooltip'] : ( $term['name'] ?? '' );
$text = trim( (string) $text );

if ( '' === $text ) {
	return;
}

$position = ( isset( $settings['tooltip_position'] ) && 'bottom' === $settings['tooltip_position'] ) ? 'bottom' : 'top';
?>
<span class="bpaswc-tooltip bpaswc-tooltip--<?php echo esc_attr( $position ); ?>" role="tooltip" aria-hidden="true"><?php echo esc_html( $text ); ?></span>
