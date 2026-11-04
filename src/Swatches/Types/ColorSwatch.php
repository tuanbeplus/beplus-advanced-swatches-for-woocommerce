<?php
/**
 * ColorSwatch — renders a solid color circle/square swatch.
 *
 * @package BeplusAdvancedSwatchesForWoocommerce
 * @subpackage Swatches\Types
 */

namespace BeplusAdvancedSwatchesForWoocommerce\Swatches\Types;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ColorSwatch extends AbstractSwatchType {

	/**
	 * Type slug.
	 *
	 * @return string
	 */
	public function get_type(): string {
		return 'color';
	}

	/**
	 * Type label.
	 *
	 * @return string
	 */
	public function get_label(): string {
		return __( 'Color Swatch', 'beplus-advanced-swatches-for-woocommerce' );
	}

	/**
	 * Render a color swatch.
	 *
	 * @param array<string, mixed> $term_data Term data.
	 * @param array<string, mixed> $settings Plugin settings.
	 * @param bool                 $is_selected Selected state.
	 * @param bool                 $is_disabled Disabled state.
	 * @param string               $attribute Attribute taxonomy name.
	 * @return string
	 */
	public function render( array $term_data, array $settings, bool $is_selected, bool $is_disabled, string $attribute = '' ): string {
		$shape = $term_data['shape'] ?? beplus_advanced_swatches_for_woocommerce_get_swatch_shape();
		$color = ! empty( $term_data['color'] ) ? $term_data['color'] : '#CCCCCC';

		$classes    = $this->build_classes( $term_data, $settings, $is_selected, $is_disabled, $shape );
		$tooltip_id = $this->tooltip_link( $term_data, $settings );
		$attributes = $this->build_attributes( $term_data, $attribute, $is_disabled, $is_selected, (string) ( $term_data['variation_image'] ?? '' ), $tooltip_id );

		$html  = sprintf( '<span class="%s"%s>', esc_attr( implode( ' ', $classes ) ), $attributes );
		$html .= $this->render_state_layer();
		$html .= sprintf(
			'<span class="bpaswc-swatch-item__color" style="background-color:%s;" aria-hidden="true"></span>',
			esc_attr( $color )
		);
		$html .= $this->render_tooltip( $term_data, $settings, $tooltip_id );
		$html .= '</span>';

		return $html;
	}
}
