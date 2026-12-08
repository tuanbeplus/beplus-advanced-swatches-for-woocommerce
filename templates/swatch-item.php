<?php
/**
 * Swatch item template — a single swatch (used for custom/overridden markup).
 *
 * The built-in swatch types render their own markup via SwatchTypeInterface;
 * this template is provided for themes that wish to fully control item output.
 *
 * Remove the file from the theme and the type renderer is used instead. While
 * the file *is* present it must stay behaviourally identical, so it reuses the
 * type renderer's public helpers (`build_classes()`, `build_attributes()`,
 * `tooltip_link()`, `render_tooltip()`). That keeps the loop image-swap payload
 * (`data-image*`), the availability classes, the selected-style class and the
 * `aria-describedby` tooltip link from drifting away from the default markup.
 * A third-party type that implements SwatchTypeInterface directly (without
 * extending AbstractSwatchType) is delegated to its own render() instead.
 *
 * @var string               $type        Swatch type slug.
 * @var array<string, mixed> $term        Term data.
 * @var array<string, mixed> $settings    Plugin settings.
 * @var bool                 $is_selected Whether selected.
 * @var bool                 $is_disabled Whether disabled.
 * @var string               $attribute   Attribute form name.
 * @var \BeplusAdvancedSwatchesForWoocommerce\Swatches\Types\SwatchTypeInterface|null $renderer Type renderer.
 *
 * @package BeplusAdvancedSwatchesForWoocommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$bpaswc_interface = \BeplusAdvancedSwatchesForWoocommerce\Swatches\Types\SwatchTypeInterface::class;

// The renderer is supplied by `SwatchRenderer::render_item()`. Resolve it from
// the registry as a fallback so a hand-included template still renders instead
// of emitting an empty swatch.
if ( ! isset( $renderer ) || ! ( $renderer instanceof $bpaswc_interface ) ) {
	$bpaswc_types = isset( $type ) ? (string) $type : '';
	$renderer     = null;

	if ( '' !== $bpaswc_types ) {
		$bpaswc_container = beplus_advanced_swatches_for_woocommerce_container();
		$bpaswc_registry  = \BeplusAdvancedSwatchesForWoocommerce\Swatches\SwatchTypeRegistry::class;

		if ( $bpaswc_container->has( $bpaswc_registry ) ) {
			$renderer = $bpaswc_container->get( $bpaswc_registry )->get_type( $bpaswc_types );
		}

		unset( $bpaswc_container, $bpaswc_registry );
	}

	unset( $bpaswc_types );
}

if ( ! ( $renderer instanceof $bpaswc_interface ) ) {
	unset( $bpaswc_interface );
	return;
}

// A third-party type may implement SwatchTypeInterface directly instead of
// extending AbstractSwatchType, in which case the shared helpers do not exist.
// Delegate to its own render() rather than calling a method it does not have.
if ( ! method_exists( $renderer, 'build_attributes' ) || ! method_exists( $renderer, 'build_classes' ) ) {
	echo $renderer->render( $term, $settings, (bool) $is_selected, (bool) $is_disabled, (string) $attribute ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the type renderer.
	unset( $bpaswc_interface );
	return;
}

// Key the presentation off the renderer's own type: a `select` group in the
// loop renders through the button renderer, so `$type` alone would mismatch.
$bpaswc_renderer_type = $renderer->get_type();
$bpaswc_shape         = isset( $term['shape'] ) ? (string) $term['shape'] : beplus_advanced_swatches_for_woocommerce_get_swatch_shape();

$bpaswc_classes    = $renderer->build_classes( $term, $settings, (bool) $is_selected, (bool) $is_disabled, $bpaswc_shape );
$bpaswc_tooltip_id = $renderer->tooltip_link( $term, $settings );
$bpaswc_attributes = $renderer->build_attributes( $term, $attribute, (bool) $is_disabled, (bool) $is_selected, $bpaswc_tooltip_id );

unset( $bpaswc_interface, $bpaswc_shape );
?>
<span class="<?php echo esc_attr( implode( ' ', $bpaswc_classes ) ); ?>"<?php echo $bpaswc_attributes; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by build_attributes(). ?>>
	<?php echo $renderer->render_state_layer(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static markup. ?>
	<?php if ( 'color' === $bpaswc_renderer_type ) : ?>
		<span class="bpaswc-swatch-item__color" style="background-color:<?php echo esc_attr( ! empty( $term['color'] ) ? $term['color'] : '#CCCCCC' ); ?>;" aria-hidden="true"></span>
	<?php elseif ( 'multicolor' === $bpaswc_renderer_type ) : ?>
		<?php
		$bpaswc_pattern = \BeplusAdvancedSwatchesForWoocommerce\Swatches\ColorPattern::class;

		$bpaswc_colors = $bpaswc_pattern::normalize_colors( $term['colors'] ?? array() );
		if ( empty( $bpaswc_colors ) && ! empty( $term['color'] ) ) {
			$bpaswc_colors = $bpaswc_pattern::normalize_colors( array( $term['color'] ) );
		}
		$bpaswc_layout = $bpaswc_pattern::normalize_layout( (string) ( $term['colors_layout'] ?? '' ) );
		$bpaswc_base   = ! empty( $bpaswc_colors ) ? $bpaswc_colors[0] : '#CCCCCC';
		$bpaswc_image  = count( $bpaswc_colors ) > 1 ? $bpaswc_pattern::build( $bpaswc_colors, $bpaswc_layout ) : '';
		$bpaswc_style  = 'background-color:' . $bpaswc_base . ';';
		if ( '' !== $bpaswc_image ) {
			$bpaswc_style .= 'background-image:' . $bpaswc_image . ';';
		}

		unset( $bpaswc_pattern, $bpaswc_colors, $bpaswc_layout, $bpaswc_base, $bpaswc_image );
		?>
		<span class="bpaswc-swatch-item__color" style="<?php echo esc_attr( $bpaswc_style ); ?>" aria-hidden="true"></span>
	<?php elseif ( 'image' === $bpaswc_renderer_type && ! empty( $term['image_url'] ) ) : ?>
		<img class="bpaswc-swatch-item__image" src="<?php echo esc_url( $term['image_url'] ); ?>" alt="<?php echo esc_attr( $term['name'] ?? '' ); ?>">
	<?php else : ?>
		<span class="bpaswc-swatch-item__label"><?php echo esc_html( $renderer->accessible_name( $term ) ); ?></span>
	<?php endif; ?>
	<?php echo $renderer->render_tooltip( $term, $settings, $bpaswc_tooltip_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by Tooltip::render(). ?>
</span>
<?php
unset( $bpaswc_renderer_type, $bpaswc_classes, $bpaswc_tooltip_id, $bpaswc_attributes );
?>
