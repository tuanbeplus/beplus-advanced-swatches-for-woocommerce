<?php
/**
 * Swatch item template — a single swatch (used for custom/overridden markup).
 *
 * The built-in swatch types render their own markup via SwatchTypeInterface;
 * this template is provided for themes that wish to fully control item output.
 *
 * @var string               $type        Swatch type slug.
 * @var array<string, mixed> $term        Term data.
 * @var array<string, mixed> $settings    Plugin settings.
 * @var bool                 $is_selected Whether selected.
 * @var bool                 $is_disabled Whether disabled.
 * @var string               $attribute   Attribute form name.
 *
 * @package BeplusAdvancedSwatchesForWoocommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shape = isset( $term['shape'] ) ? (string) $term['shape'] : beplus_advanced_swatches_for_woocommerce_get_swatch_shape();

$classes = array(
	'bpaswc-swatch-item',
	'bpaswc-swatch-item--' . sanitize_html_class( $type ),
	'bpaswc-swatch-item--' . sanitize_html_class( $shape ),
);

if ( ! empty( $is_selected ) ) {
	$classes[] = 'bpaswc-swatch-item--selected';
}

if ( ! empty( $is_disabled ) ) {
	$classes[] = 'bpaswc-swatch-item--disabled';
	$classes[] = 'bpaswc-swatch-item--out-of-stock';
}

$accessible_name = trim( (string) ( $term['name'] ?? '' ) );

// Button / Label swatches can override their visible text per option.
$label = 'button' === $type ? trim( (string) ( $term['label'] ?? '' ) ) : '';
if ( '' !== $label ) {
	$accessible_name = $label;
}

if ( '' === $accessible_name ) {
	$accessible_name = (string) ( $term['slug'] ?? '' );
}
?>
<span class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>"
	role="button"
	tabindex="<?php echo $is_disabled ? '-1' : '0'; ?>"
	data-attribute="<?php echo esc_attr( $attribute ); ?>"
	data-value="<?php echo esc_attr( $term['slug'] ?? '' ); ?>"
	data-term-id="<?php echo esc_attr( (string) ( $term['term_id'] ?? '' ) ); ?>"
	aria-label="<?php echo esc_attr( $accessible_name ); ?>"
	aria-pressed="<?php echo ! empty( $is_selected ) ? 'true' : 'false'; ?>"
>
	<?php if ( 'color' === $type ) : ?>
		<span class="bpaswc-swatch-item__color" style="background-color:<?php echo esc_attr( ! empty( $term['color'] ) ? $term['color'] : '#CCCCCC' ); ?>;" aria-hidden="true"></span>
	<?php elseif ( 'multicolor' === $type ) : ?>
		<?php
		$colors = \BeplusAdvancedSwatchesForWoocommerce\Swatches\ColorPattern::normalize_colors( $term['colors'] ?? array() );
		if ( empty( $colors ) && ! empty( $term['color'] ) ) {
			$colors = \BeplusAdvancedSwatchesForWoocommerce\Swatches\ColorPattern::normalize_colors( array( $term['color'] ) );
		}
		$layout = \BeplusAdvancedSwatchesForWoocommerce\Swatches\ColorPattern::normalize_layout( (string) ( $term['colors_layout'] ?? '' ) );
		$base   = ! empty( $colors ) ? $colors[0] : '#CCCCCC';
		$image  = count( $colors ) > 1 ? \BeplusAdvancedSwatchesForWoocommerce\Swatches\ColorPattern::build( $colors, $layout ) : '';
		$style  = 'background-color:' . $base . ';';
		if ( '' !== $image ) {
			$style .= 'background-image:' . $image . ';';
		}
		?>
		<span class="bpaswc-swatch-item__color" style="<?php echo esc_attr( $style ); ?>" aria-hidden="true"></span>
	<?php elseif ( 'image' === $type && ! empty( $term['image_url'] ) ) : ?>
		<img class="bpaswc-swatch-item__image" src="<?php echo esc_url( $term['image_url'] ); ?>" alt="<?php echo esc_attr( $term['name'] ?? '' ); ?>">
	<?php else : ?>
		<span class="bpaswc-swatch-item__label"><?php echo esc_html( '' !== $label ? $label : ( $term['name'] ?? '' ) ); ?></span>
	<?php endif; ?>

	<?php
	if ( ! empty( $settings['tooltip_enabled'] ) ) {
		beplus_advanced_swatches_for_woocommerce_get_template( 'tooltip.php', array( 'term' => $term, 'settings' => $settings ) );
	}
	?>
</span>
