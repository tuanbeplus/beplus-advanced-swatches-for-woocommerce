<?php
/**
 * SingleProduct — replaces variation dropdowns on single product pages with swatches.
 *
 * @package BeplusAdvancedSwatchesForWoocommerce
 * @subpackage Frontend
 */

namespace BeplusAdvancedSwatchesForWoocommerce\Frontend;

use BeplusAdvancedSwatchesForWoocommerce\Core\AbstractModule;
use BeplusAdvancedSwatchesForWoocommerce\Swatches\SwatchDataProvider;
use BeplusAdvancedSwatchesForWoocommerce\Swatches\SwatchRenderer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Swaps the native variation <select> for swatch markup on the product page.
 *
 * The hidden <select> element is retained so WooCommerce's own variation
 * JavaScript continues to function; our JS syncs swatch clicks into it.
 */
class SingleProduct extends AbstractModule {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		if ( ! beplus_advanced_swatches_for_woocommerce_is_single_enabled() ) {
			return;
		}

		add_filter( 'woocommerce_dropdown_variation_attribute_options_html', array( $this, 'filter_dropdown_html' ), 10, 2 );
	}

	/**
	 * Replace the variation dropdown HTML with swatches for applicable attributes.
	 *
	 * @param string               $html Dropdown HTML.
	 * @param array<string, mixed> $args Attribute args from WooCommerce.
	 * @return string
	 */
	public function filter_dropdown_html( string $html, array $args ): string {
		$product = isset( $args['product'] ) ? $args['product'] : null;
		if ( ! $product instanceof \WC_Product ) {
			return $html;
		}

		$attribute = isset( $args['attribute'] ) ? (string) $args['attribute'] : '';
		if ( '' === $attribute ) {
			return $html;
		}

		$provider = $this->container->get( SwatchDataProvider::class );
		$renderer = $this->container->get( SwatchRenderer::class );

		$group = $provider->get_group( (int) $product->get_id(), $attribute, 'single' );
		if ( empty( $group ) || empty( $group['type'] ) || 'select' === $group['type'] ) {
			return $html;
		}

		$settings = beplus_advanced_swatches_for_woocommerce_get_settings();

		// Align the swatch data-attribute with WooCommerce's native field name.
		//
		// WooCommerce derives the <select> name as
		// 'attribute_' . sanitize_title( $attribute ) (see
		// wc_dropdown_variation_attribute_options()) but does NOT write it back
		// into $args['name'], so that value is usually empty. Custom
		// (non-taxonomy) attributes are especially affected: the attribute key
		// is "Edition" while the select name is "attribute_edition". Our JS
		// must target the exact name WooCommerce uses, or the synced change
		// event never reaches the variation form and found_variation never
		// fires (add-to-cart stays disabled, gallery never swaps).
		$field_attribute = ! empty( $args['name'] )
			? (string) $args['name']
			: 'attribute_' . sanitize_title( $attribute );

		$group['attribute_raw'] = $field_attribute;

		$selected = isset( $args['selected'] ) ? (string) $args['selected'] : '';
		if ( '' !== $selected && ! empty( $group['terms'] ) ) {
			foreach ( $group['terms'] as $index => $term ) {
				$group['terms'][ $index ]['selected'] = ( ( $term['slug'] ?? '' ) === $selected );
			}
		}

		$dock = $renderer->render_group( $group, $settings, 'single' );
		if ( '' === $dock ) {
			return $html;
		}

		// Hide the native <select> so only the swatches are shown. WooCommerce
		// still needs the field present (our JS drives it), so we add a class
		// rather than removing it. Inline style covers themes that strip classes.
		$hidden_select = $this->hide_native_select( $html );

		// Append the docked swatch UI after the (now hidden) native select.
		ob_start();
		beplus_advanced_swatches_for_woocommerce_get_template(
			'partials/single-swatches.php',
			array(
				'product_id' => (int) $product->get_id(),
				'html'       => $dock,
				'attribute'  => $field_attribute,
				'separators' => ! empty( $settings['single_separator'] ),
			)
		);
		$wrapper = (string) ob_get_clean();

		if ( '' === trim( $wrapper ) ) {
			$wrapper = sprintf(
				'<div class="bpaswc-single-swatches bpaswc-single-dock" data-attribute="%s" data-product-id="%d">%s</div>',
				esc_attr( $field_attribute ),
				(int) $product->get_id(),
				$dock
			);
		}

		return $hidden_select . $wrapper;
	}

	/**
	 * Add a hiding class/style to the native variation <select>.
	 *
	 * WooCommerce renders `<select class="..." name="attribute_...">`. We inject
	 * `bpaswc-select--hidden` and an inline `display:none` style so the control
	 * is never visible, regardless of theme CSS specificity.
	 *
	 * @param string $html Original dropdown HTML.
	 * @return string
	 */
	private function hide_native_select( string $html ): string {
		if ( false === strpos( $html, '<select' ) ) {
			return $html;
		}

		return (string) preg_replace_callback(
			'/<select\b([^>]*)>/i',
			static function ( array $matches ): string {
				$attributes = $matches[1];

				// Avoid duplicating the class if WooCommerce already has it.
				if ( false !== strpos( $attributes, 'bpaswc-select--hidden' ) ) {
					return $matches[0];
				}

				// Merge into an existing class attribute when present.
				if ( preg_match( '/class=(["\'])(.*?)\1/i', $attributes, $class_match ) ) {
					$original_class = $class_match[2];
					$new_class      = trim( $original_class . ' bpaswc-select--hidden' );
					$attributes     = str_replace(
						$class_match[0],
						'class="' . $new_class . '"',
						$attributes
					);
				} else {
					$attributes .= ' class="bpaswc-select--hidden"';
				}

				// Inline style guarantees hiding even before CSS loads. Merge
				// into an existing style attribute (rather than appending a
				// second one) in case the theme/plugin already set one.
				if ( preg_match( '/style=(["\'])(.*?)\1/i', $attributes, $style_match ) ) {
					$original_style = rtrim( $style_match[2], " \t\n\r\0\x0B;" );
					$new_style      = '' === $original_style
						? 'display:none !important;'
						: $original_style . ';display:none !important;';
					$attributes     = str_replace(
						$style_match[0],
						'style="' . $new_style . '"',
						$attributes
					);
				} else {
					$attributes .= ' style="display:none !important;"';
				}

				return '<select' . $attributes . '>';
			},
			$html,
			1
		);
	}
}
