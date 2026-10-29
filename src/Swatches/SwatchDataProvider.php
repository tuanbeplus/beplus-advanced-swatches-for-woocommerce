<?php
/**
 * SwatchDataProvider — assembles swatch data for a product.
 *
 * @package BeplusAdvancedSwatchesForWoocommerce
 * @subpackage Swatches
 */

namespace BeplusAdvancedSwatchesForWoocommerce\Swatches;

use BeplusAdvancedSwatchesForWoocommerce\Core\AbstractModule;
use BeplusAdvancedSwatchesForWoocommerce\Core\HookManager;
use BeplusAdvancedSwatchesForWoocommerce\Admin\AttributeConfig;
use BeplusAdvancedSwatchesForWoocommerce\Admin\ProductEditor;
use BeplusAdvancedSwatchesForWoocommerce\Admin\TermMeta;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Collects variation attribute data, term meta, and stock status for swatches.
 */
class SwatchDataProvider extends AbstractModule {

	/**
	 * Per-request cache keyed by "product_id:context".
	 *
	 * @var array<string, array<string, mixed>>
	 */
	private array $cache = array();

	/**
	 * Register hooks (none — consumed by the renderer).
	 *
	 * @return void
	 */
	public function register(): void {
		// Data provider is used directly by SwatchRenderer.
	}

	/**
	 * Get a single swatch group for a product attribute.
	 *
	 * @param int    $product_id Product ID.
	 * @param string $attribute  Attribute key (accepts 'pa_color' or 'attribute_pa_color').
	 * @param string $context    Render context.
	 * @return array<string, mixed>|null
	 */
	public function get_group( int $product_id, string $attribute, string $context = 'single' ): ?array {
		$data = $this->get_product_swatch_data( $product_id, $context );

		if ( empty( $data['groups'] ) ) {
			return null;
		}

		$clean = strtolower( 0 === strpos( $attribute, 'attribute_' ) ? substr( $attribute, 10 ) : $attribute );

		foreach ( $data['groups'] as $group ) {
			$group_raw = strtolower( isset( $group['attribute_raw'] ) ? (string) $group['attribute_raw'] : '' );
			$group_key = strtolower( isset( $group['attribute'] ) ? (string) $group['attribute'] : '' );

			if ( $clean === $group_raw || $clean === $group_key || strtolower( $attribute ) === $group_key ) {
				return $group;
			}

			// Also compare sanitized slugs for custom attributes (e.g. "Edition Custom" -> "edition-custom").
			if ( sanitize_title( $clean ) === sanitize_title( $group_raw ) || sanitize_title( $clean ) === sanitize_title( $group_key ) ) {
				return $group;
			}
		}

		return null;
	}

	/**
	 * Build the complete swatch data set for a product.
	 *
	 * @param int    $product_id Product ID.
	 * @param string $context    Render context: 'single' or 'loop'.
	 * @return array<string, mixed>
	 */
	public function get_product_swatch_data( int $product_id, string $context = 'single' ): array {
		$cache_key = $product_id . ':' . $context;
		if ( isset( $this->cache[ $cache_key ] ) ) {
			return $this->cache[ $cache_key ];
		}

		$product = wc_get_product( $product_id );
		if ( ! $product || ! $product->is_type( 'variable' ) ) {
			return array();
		}

		$settings       = beplus_advanced_swatches_for_woocommerce_get_settings();
		$product_config = $this->get_product_config( $product_id );
		$attributes     = $this->get_variation_attributes( $product );
		$groups         = array();

		foreach ( $attributes as $attribute_name => $data ) {
			$group = $this->build_group( $product, $attribute_name, $data, $settings, $product_config, $context );
			if ( $group ) {
				$groups[] = $group;
			}
		}

		$payload = array(
			'product_id'      => $product_id,
			'context'         => $context,
			'groups'          => $groups,
			'product_config'  => $product_config,
			'available_count' => count( $product->get_available_variations( 'objects' ) ),
		);

		/**
		 * Filter the resolved swatch data for a product.
		 *
		 * @param array<string, mixed> $payload    Swatch data payload.
		 * @param int                  $product_id Product ID.
		 * @param string               $context    Render context.
		 */
		$payload = (array) apply_filters( HookManager::FILTER_SWATCH_DATA, $payload, $product_id, $context );

		$this->cache[ $cache_key ] = $payload;

		return $payload;
	}

	/**
	 * Retrieve a product's config meta (per-product override).
	 *
	 * @param int $product_id Product ID.
	 * @return array<string, mixed>
	 */
	public function get_product_config( int $product_id ): array {
		$config = get_post_meta( $product_id, ProductEditor::META_CONFIG, true );
		return is_array( $config ) ? $config : array();
	}

	/**
	 * Extract the variation attributes for a product.
	 *
	 * @param \WC_Product $product Product object.
	 * @return array<string, array<string, mixed>>
	 */
	private function get_variation_attributes( \WC_Product $product ): array {
		$attributes = array();
		$raw_variation_attributes = $product->get_variation_attributes();

		if ( ! empty( $raw_variation_attributes ) ) {
			foreach ( $raw_variation_attributes as $attribute_name => $options ) {
				$attributes[ $attribute_name ] = array(
					'options'  => $options,
					'taxonomy' => 0 === strpos( $attribute_name, 'pa_' ) ? $attribute_name : '',
				);
			}
			return $attributes;
		}

		// Fallback to configured product attributes if variations have not been generated yet.
		if ( method_exists( $product, 'get_attributes' ) ) {
			foreach ( $product->get_attributes() as $attr_name => $attr_obj ) {
				if ( ! $attr_obj instanceof \WC_Product_Attribute || ! $attr_obj->get_variation() ) {
					continue;
				}
				$options = array();
				if ( $attr_obj->is_taxonomy() ) {
					$terms = $attr_obj->get_terms();
					if ( is_array( $terms ) ) {
						foreach ( $terms as $term ) {
							$options[] = $term->slug;
						}
					}
				} else {
					$options = array_map( 'trim', (array) $attr_obj->get_options() );
				}
				$attributes[ $attr_name ] = array(
					'options'  => $options,
					'taxonomy' => $attr_obj->is_taxonomy() ? $attr_name : '',
				);
			}
		}

		return $attributes;
	}

	/**
	 * Build a single swatch group (one attribute).
	 *
	 * @param \WC_Product          $product        Product object.
	 * @param string               $attribute_name Attribute key (e.g. attribute_pa_color or pa_color).
	 * @param array<string, mixed> $data           Attribute data (options, taxonomy).
	 * @param array<string, mixed> $settings       Plugin settings.
	 * @param array<string, mixed> $product_config Per-product override config.
	 * @param string               $context        Render context.
	 * @return array<string, mixed>|null
	 */
	private function build_group( \WC_Product $product, string $attribute_name, array $data, array $settings, array $product_config, string $context ): ?array {
		$options = $data['options'];
		if ( empty( $options ) ) {
			return null;
		}

		$taxonomy = $data['taxonomy'];
		$type     = $this->resolve_type( $attribute_name, $taxonomy, $settings, $product_config );
		$shape    = $this->resolve_shape( $attribute_name, $taxonomy, $product_config );
		$size     = $this->resolve_size( $attribute_name, $product_config );
		$label    = wc_attribute_label( $attribute_name );

		$terms = array();
		foreach ( $options as $option ) {
			$terms[] = $this->build_term( $product, $attribute_name, $taxonomy, (string) $option, $shape, $product_config, $type );
		}

		$group = array(
			'attribute'     => $attribute_name,
			'attribute_raw' => 0 === strpos( $attribute_name, 'attribute_' ) ? substr( $attribute_name, 10 ) : $attribute_name,
			'taxonomy'      => $taxonomy,
			'label'         => $label,
			'type'          => $type,
			'shape'         => $shape,
			'size'          => $size,
			'terms'         => $terms,
		);

		if ( 'select' === $type ) {
			$group['terms'] = $terms;
		}

		return $group;
	}

	/**
	 * Build term data for a single option.
	 *
	 * @param \WC_Product          $product        Product object.
	 * @param string               $attribute_name Attribute key.
	 * @param string               $taxonomy       Taxonomy or empty for custom attribute.
	 * @param string               $option         Option slug or name.
	 * @param string               $shape          Resolved shape.
	 * @param array<string, mixed> $product_config Per-product override config.
	 * @param string               $swatch_type    Resolved swatch type.
	 * @return array<string, mixed>
	 */
	private function build_term( \WC_Product $product, string $attribute_name, string $taxonomy, string $option, string $shape, array $product_config = array(), string $swatch_type = '' ): array {
		$term_id   = 0;
		$name      = $option;
		$color     = '';
		$image_id  = 0;
		$image_url = '';
		$tooltip   = '';

		if ( '' !== $taxonomy ) {
			$term = get_term_by( 'slug', $option, $taxonomy );
			if ( $term && ! is_wp_error( $term ) ) {
				$term_id   = (int) $term->term_id;
				$name      = $term->name;
				$color     = (string) get_term_meta( $term_id, TermMeta::META_COLOR, true );
				$image_id  = absint( get_term_meta( $term_id, TermMeta::META_IMAGE, true ) );
				$tooltip   = (string) get_term_meta( $term_id, TermMeta::META_TOOLTIP, true );
				$image_url = $image_id ? (string) wp_get_attachment_image_url( $image_id, 'woocommerce_thumbnail' ) : '';
			}
		}

		// Per-product override check for custom attributes or term-level customizations.
		// Keys may be stored with original case (e.g. "Spider-Man") while WooCommerce
		// normalises custom-attribute options to slugs ("spider-man"), so match loosely.
		$attr_key       = sanitize_title( $attribute_name );
		$opt_key        = sanitize_title( $option );
		$term_overrides = null;
		$attr_buckets   = array();
		if ( isset( $product_config['attributes'][ $attribute_name ] ) ) {
			$attr_buckets[] = $product_config['attributes'][ $attribute_name ];
		}
		if ( isset( $product_config['attributes'][ $attr_key ] ) ) {
			$attr_buckets[] = $product_config['attributes'][ $attr_key ];
		}
		foreach ( $attr_buckets as $bucket ) {
			if ( empty( $bucket['terms'] ) || ! is_array( $bucket['terms'] ) ) {
				continue;
			}
			foreach ( $bucket['terms'] as $saved_key => $saved_overrides ) {
				if ( ! is_array( $saved_overrides ) ) {
					continue;
				}
				if ( $saved_key === $option || sanitize_title( $saved_key ) === $opt_key ) {
					$term_overrides = $saved_overrides;
					break 2;
				}
			}
		}

		if ( is_array( $term_overrides ) ) {
			if ( ! empty( $term_overrides['image_id'] ) ) {
				$image_id  = absint( $term_overrides['image_id'] );
				$image_url = (string) wp_get_attachment_image_url( $image_id, 'woocommerce_thumbnail' );
			} elseif ( ! empty( $term_overrides['image_url'] ) ) {
				$image_url = (string) $term_overrides['image_url'];
			}

			if ( ! empty( $term_overrides['color'] ) ) {
				$color = (string) $term_overrides['color'];
			}

			if ( ! empty( $term_overrides['tooltip'] ) ) {
				$tooltip = (string) $term_overrides['tooltip'];
			}
		}

		// Automatic variation image fallback for image swatches.
		$variation_image = $this->find_variation_image( $product, $attribute_name, $option );
		if ( empty( $image_url ) && 'image' === $swatch_type && ! empty( $variation_image ) ) {
			$image_url = $variation_image;
		}

		$term_data = array(
			'term_id'         => $term_id,
			'name'            => $name,
			'slug'            => $option,
			'color'           => $color,
			'image_id'        => $image_id,
			'image_url'       => $image_url,
			'tooltip'         => $tooltip,
			'shape'           => $shape,
			'disabled'        => false,
			'variation_image' => $variation_image,
		);

		return $term_data;
	}

	/**
	 * Attempt to find a variation image for a given attribute value.
	 *
	 * Matches variation attributes case-insensitively and handles both taxonomy and custom attributes.
	 *
	 * @param \WC_Product $product        Product object.
	 * @param string      $attribute_name Attribute key.
	 * @param string      $option         Option slug or name.
	 * @return string Image URL or empty string.
	 */
	private function find_variation_image( \WC_Product $product, string $attribute_name, string $option ): string {
		$attr_clean = strtolower( 0 === strpos( $attribute_name, 'attribute_' ) ? substr( $attribute_name, 10 ) : $attribute_name );
		$attr_slug  = sanitize_title( $attr_clean );
		$opt_clean  = strtolower( trim( $option ) );
		$opt_slug   = sanitize_title( $option );

		foreach ( $product->get_children() as $child_id ) {
			$variation = wc_get_product( $child_id );
			if ( ! $variation instanceof \WC_Product_Variation ) {
				continue;
			}

			$match = $variation->get_variation_attributes();
			foreach ( $match as $v_key => $v_val ) {
				$v_attr = strtolower( 0 === strpos( $v_key, 'attribute_' ) ? substr( $v_key, 10 ) : $v_key );
				$v_slug = sanitize_title( $v_attr );

				if ( $v_attr === $attr_clean || $v_slug === $attr_slug ) {
					$v_opt_clean = strtolower( trim( (string) $v_val ) );
					$v_opt_slug  = sanitize_title( (string) $v_val );

					// If variation is 'any' (empty value) or matches option specifically.
					if ( '' === $v_val || $v_opt_clean === $opt_clean || $v_opt_slug === $opt_slug ) {
						$image_id = $variation->get_image_id();
						if ( $image_id ) {
							return (string) wp_get_attachment_image_url( $image_id, 'woocommerce_thumbnail' );
						}
					}
				}
			}
		}

		return '';
	}

	/**
	 * Resolve the swatch type for an attribute, honouring per-attribute and per-product overrides.
	 *
	 * @param string               $attribute_name Attribute name.
	 * @param string               $taxonomy       Taxonomy name (or empty if custom attribute).
	 * @param array<string, mixed> $settings       Plugin settings.
	 * @param array<string, mixed> $product_config Per-product config.
	 * @return string
	 */
	private function resolve_type( string $attribute_name, string $taxonomy, array $settings, array $product_config ): string {
		$attr_key = sanitize_title( $attribute_name );

		// 1. Per-attribute product override.
		$per_attr_type = $product_config['attributes'][ $attribute_name ]['type']
			?? $product_config['attributes'][ $attr_key ]['type']
			?? '';
		if ( ! empty( $per_attr_type ) && 'default' !== $per_attr_type ) {
			return (string) $per_attr_type;
		}

		// 2. Product-wide override.
		if ( ! empty( $product_config['override'] ) && ! empty( $product_config['type'] ) && 'default' !== $product_config['type'] ) {
			return (string) $product_config['type'];
		}

		// 3. Global taxonomy setting.
		if ( '' !== $taxonomy ) {
			return AttributeConfig::get_swatch_type_for_taxonomy( $taxonomy );
		}

		// 4. Global fallback setting.
		$type = (string) ( $settings['swatch_default_type'] ?? 'select' );
		return in_array( $type, array( 'select', 'color', 'image', 'button' ), true ) ? $type : 'select';
	}

	/**
	 * Resolve the swatch size (px) for an attribute, honouring per-attribute overrides.
	 *
	 * Returns 0 when the attribute inherits the global swatch size.
	 *
	 * @param string               $attribute_name Attribute name.
	 * @param array<string, mixed> $product_config Per-product config.
	 * @return int Pixel size, or 0 to inherit global.
	 */
	private function resolve_size( string $attribute_name, array $product_config ): int {
		$attr_key = sanitize_title( $attribute_name );

		$size = $product_config['attributes'][ $attribute_name ]['size']
			?? $product_config['attributes'][ $attr_key ]['size']
			?? 0;

		return absint( $size );
	}

	/**
	 * Resolve the swatch shape, honouring per-attribute and per-product overrides.
	 *
	 * @param string               $attribute_name Attribute name.
	 * @param string               $taxonomy       Taxonomy name.
	 * @param array<string, mixed> $product_config Per-product config.
	 * @return string
	 */
	private function resolve_shape( string $attribute_name, string $taxonomy, array $product_config ): string {
		$attr_key = sanitize_title( $attribute_name );

		// 1. Per-attribute product override.
		$per_attr_shape = $product_config['attributes'][ $attribute_name ]['shape']
			?? $product_config['attributes'][ $attr_key ]['shape']
			?? '';
		if ( ! empty( $per_attr_shape ) && 'default' !== $per_attr_shape ) {
			return (string) $per_attr_shape;
		}

		// 2. Product-wide override.
		if ( ! empty( $product_config['override'] ) && ! empty( $product_config['shape'] ) && 'default' !== $product_config['shape'] ) {
			return (string) $product_config['shape'];
		}

		// 3. Global taxonomy setting.
		if ( '' !== $taxonomy ) {
			return AttributeConfig::get_swatch_shape_for_taxonomy( $taxonomy );
		}

		return beplus_advanced_swatches_for_woocommerce_get_swatch_shape();
	}
}
