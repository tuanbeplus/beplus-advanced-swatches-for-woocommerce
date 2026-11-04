<?php
/**
 * ImageSwatch — renders an image thumbnail swatch.
 *
 * @package BeplusAdvancedSwatchesForWoocommerce
 * @subpackage Swatches\Types
 */

namespace BeplusAdvancedSwatchesForWoocommerce\Swatches\Types;

use BeplusAdvancedSwatchesForWoocommerce\Core\HookManager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ImageSwatch extends AbstractSwatchType {

	/**
	 * Type slug.
	 *
	 * @return string
	 */
	public function get_type(): string {
		return 'image';
	}

	/**
	 * Type label.
	 *
	 * @return string
	 */
	public function get_label(): string {
		return __( 'Image Swatch', 'beplus-advanced-swatches-for-woocommerce' );
	}

	/**
	 * Render an image swatch.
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
		$image = ! empty( $term_data['image_url'] ) ? (string) $term_data['image_url'] : '';

		/**
		 * Filter the resolved swatch image URL.
		 *
		 * The already-resolved image is passed as the default so third parties
		 * can inspect or tweak it (e.g. append a CDN query) instead of starting
		 * from an empty string.
		 *
		 * @param string $image     Resolved image URL.
		 * @param int    $term_id   Term ID.
		 * @param string $size      Image size.
		 */
		$image = (string) apply_filters( HookManager::FILTER_SWATCH_IMAGE, $image, $term_data['term_id'] ?? 0, 'woocommerce_thumbnail' );

		$classes    = $this->build_classes( $term_data, $settings, $is_selected, $is_disabled, $shape );
		$tooltip_id = $this->tooltip_link( $term_data, $settings );
		$attributes = $this->build_attributes( $term_data, $attribute, $is_disabled, $is_selected, (string) ( $term_data['variation_image'] ?? '' ), $tooltip_id );

		$html = sprintf( '<span class="%s"%s>', esc_attr( implode( ' ', $classes ) ), $attributes );
		$html .= $this->render_state_layer();

		if ( $image ) {
			$lazy = ! empty( $settings['loop_lazy_load'] ) ? ' loading="lazy"' : '';
			$html .= sprintf(
				'<img class="bpaswc-swatch-item__image" src="%s" alt="%s"%s>',
				esc_url( $image ),
				esc_attr( $term_data['name'] ?? '' ),
				$lazy
			);
		} else {
			// Fallback: term name as text label.
			$html .= sprintf(
				'<span class="bpaswc-swatch-item__label">%s</span>',
				esc_html( $term_data['name'] ?? '' )
			);
		}

		$html .= $this->render_tooltip( $term_data, $settings, $tooltip_id );
		$html .= '</span>';

		return $html;
	}
}
