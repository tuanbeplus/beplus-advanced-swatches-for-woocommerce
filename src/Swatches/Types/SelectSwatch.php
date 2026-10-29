<?php
/**
 * SelectSwatch — renders an enhanced native dropdown select.
 *
 * @package BeplusAdvancedSwatchesForWoocommerce
 * @subpackage Swatches\Types
 */

namespace BeplusAdvancedSwatchesForWoocommerce\Swatches\Types;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SelectSwatch extends AbstractSwatchType {

	/**
	 * Type slug.
	 *
	 * @return string
	 */
	public function get_type(): string {
		return 'select';
	}

	/**
	 * Type label.
	 *
	 * @return string
	 */
	public function get_label(): string {
		return __( 'Select Dropdown', 'beplus-advanced-swatches-for-woocommerce' );
	}

	/**
	 * Render an enhanced select dropdown.
	 *
	 * Rendered as a single group-level control; the renderer passes all terms
	 * via $term_data['terms'] when type is select.
	 *
	 * @param array<string, mixed> $term_data Term data (must include 'terms').
	 * @param array<string, mixed> $settings Plugin settings.
	 * @param bool                 $is_selected Selected state (unused for select).
	 * @param bool                 $is_disabled Disabled state (unused for select).
	 * @param string               $attribute Attribute taxonomy name.
	 * @return string
	 */
	public function render( array $term_data, array $settings, bool $is_selected, bool $is_disabled, string $attribute = '' ): string {
		$terms = isset( $term_data['terms'] ) && is_array( $term_data['terms'] ) ? $term_data['terms'] : array();

		$html  = sprintf(
			'<select class="bpaswc-select" data-attribute="%s" aria-label="%s">',
			esc_attr( $attribute ),
			esc_attr__( 'Choose an option', 'beplus-advanced-swatches-for-woocommerce' )
		);
		$html .= sprintf(
			'<option value="">%s</option>',
			esc_html__( 'Choose an option', 'beplus-advanced-swatches-for-woocommerce' )
		);

		foreach ( $terms as $term ) {
			$html .= sprintf(
				'<option value="%s"%s>%s</option>',
				esc_attr( $term['slug'] ?? '' ),
				! empty( $term['disabled'] ) ? ' disabled="disabled"' : '',
				esc_html( $term['name'] ?? '' )
			);
		}

		$html .= '</select>';

		return $html;
	}
}
