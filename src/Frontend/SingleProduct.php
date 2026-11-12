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

		// Select Dropdown type keeps WooCommerce's native <select>; rewrite each
		// option label so the per-product "Swatch Label" text is what shoppers read.
		add_filter( 'woocommerce_variation_option_name', array( $this, 'filter_variation_option_name' ), 10, 4 );

		// WooCommerce's block Product Gallery hides product images that are not
		// part of the selected variation's image list; keep them all visible.
		add_filter( 'render_block', array( $this, 'preserve_gallery_images' ), 10, 2 );
	}

	/**
	 * Keep every product gallery image visible after a variation is selected.
	 *
	 * WooCommerce's block Product Gallery replaces the visible image list with
	 * the selected variation's `image_ids`. That list is built from the
	 * variation's own image plus the parent gallery, but it drops the parent
	 * *featured* image (and any variation-gallery-only images). Selecting a
	 * variation other than the default one therefore hides the first product
	 * image from both the large image strip and the thumbnail list, and only
	 * re-selecting the default variation brings it back.
	 *
	 * WooCommerce builds this data without a filter, but it is stored in the
	 * Interactivity API config, which stays mutable until the footer data is
	 * printed. Merging the product-level image list into every variation list
	 * keeps the product gallery's own order (so the featured image stays first)
	 * while the large image still swaps, because the gallery scrolls to the
	 * variation's own `image_id` separately.
	 *
	 * @param string               $block_content Rendered block HTML.
	 * @param array<string, mixed> $block         Parsed block.
	 * @return string
	 */
	public function preserve_gallery_images( string $block_content, array $block ): string {
		if ( 'woocommerce/product-gallery' !== ( $block['blockName'] ?? '' ) ) {
			return $block_content;
		}

		if ( ! function_exists( 'wp_interactivity_config' ) ) {
			return $block_content;
		}

		$config = wp_interactivity_config( 'woocommerce' );
		if ( empty( $config['products'] ) || ! is_array( $config['products'] ) ) {
			return $block_content;
		}

		$changed = false;

		foreach ( $config['products'] as $product_id => $product ) {
			if ( empty( $product['image_ids'] ) || empty( $product['variations'] ) || ! is_array( $product['variations'] ) ) {
				continue;
			}

			$product_image_ids = array_filter(
				array_map( 'intval', (array) $product['image_ids'] ),
				static function ( $image_id ) {
					return $image_id > 0;
				}
			);

			if ( empty( $product_image_ids ) ) {
				continue;
			}

			foreach ( $product['variations'] as $variation_id => $variation ) {
				if ( empty( $variation['image_ids'] ) || ! is_array( $variation['image_ids'] ) ) {
					continue;
				}

				$variation_image_ids = array_map( 'intval', $variation['image_ids'] );

				// Keep the product's own gallery order (so the featured image
				// stays first) and only append variation images that the
				// product gallery does not already contain. The gallery still
				// scrolls to the variation image because it tracks the
				// variation's image_id separately.
				$merged_image_ids = array_values( array_unique( array_merge( $product_image_ids, $variation_image_ids ) ) );

				if ( $merged_image_ids === $variation_image_ids ) {
					continue;
				}

				$config['products'][ $product_id ]['variations'][ $variation_id ]['image_ids'] = $merged_image_ids;
				$changed = true;
			}
		}

		if ( $changed ) {
			wp_interactivity_config( 'woocommerce', $config );
		}

		return $block_content;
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
	 * Rewrite a native variation `<option>` label with the product's swatch label.
	 *
	 * Only the Select Dropdown type actually shows WooCommerce's native select
	 * (other types hide it), but the filter is type-agnostic: it returns the
	 * stored label whenever the admin set one, and the original name otherwise.
	 * Skipped outside a variable product context (e.g. cart item data) where the
	 * per-product config does not apply.
	 *
	 * @param string               $name      Option label.
	 * @param \WP_Term|string|null $option    Term object for taxonomy attributes, option text otherwise.
	 * @param string               $attribute Attribute name.
	 * @param \WC_Product|null     $product   Product being rendered.
	 * @return string
	 */
	public function filter_variation_option_name( $name, $option, $attribute, $product ) {
		if ( ! $product instanceof \WC_Product || ! $product->is_type( 'variable' ) ) {
			return $name;
		}

		// Taxonomy attributes pass the WP_Term (slug matters); custom attributes
		// pass NULL and put the option text in $name.
		if ( $option instanceof \WP_Term ) {
			$option_value = (string) $option->slug;
		} else {
			$option_value = '' !== (string) $option ? (string) $option : (string) $name;
		}

		if ( '' === $option_value ) {
			return $name;
		}

		$provider = $this->container->get( SwatchDataProvider::class );
		$label    = $provider->get_option_label( $product->get_id(), (string) $attribute, $option_value );

		return '' !== $label ? $label : $name;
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
