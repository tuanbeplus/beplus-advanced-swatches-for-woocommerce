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

		// Mirror WooCommerce's canonical variation field name
		// ("attribute_" . sanitize_title( $attribute )), so the enhanced
		// dropdown is a valid, syncable form control. The frontend JS syncs it
		// into the native <select> when one exists (single-product/shortcode
		// contexts); in a pure block context it stays a display-only control.
		$attr_clean = 0 === strpos( $attribute, 'attribute_' ) ? substr( $attribute, 10 ) : $attribute;
		$field_name = 'attribute_' . sanitize_title( $attr_clean );

		// Use the group label as the accessible name when available; the
		// generic placeholder only stands in when no label exists.
		$label = isset( $term_data['label'] ) ? trim( (string) $term_data['label'] ) : '';
		if ( '' === $label ) {
			$label = __( 'Choose an option', 'beplus-advanced-swatches-for-woocommerce' );
		}

		$html  = sprintf(
			'<select class="bpaswc-select" name="%s" data-attribute="%s" aria-label="%s">',
			esc_attr( $field_name ),
			esc_attr( $attribute ),
			esc_attr( $label )
		);
		$html .= sprintf(
			'<option value="">%s</option>',
			esc_html__( 'Choose an option', 'beplus-advanced-swatches-for-woocommerce' )
		);

		foreach ( $terms as $term ) {
			// A per-product label override replaces the visible option text; the
			// value stays the real slug so the form keeps submitting valid data.
			$term_label = isset( $term['label'] ) ? trim( (string) $term['label'] ) : '';
			if ( '' === $term_label ) {
				$term_label = (string) ( $term['name'] ?? '' );
			}

			$html .= sprintf(
				'<option value="%s"%s%s>%s</option>',
				esc_attr( $term['slug'] ?? '' ),
				! empty( $term['selected'] ) ? ' selected="selected"' : '',
				! empty( $term['disabled'] ) ? ' disabled="disabled"' : '',
				esc_html( $term_label )
			);
		}

		$html .= '</select>';

		return $html;
	}
}
