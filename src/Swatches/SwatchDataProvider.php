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
	 * Per-request cache of resolved term data, keyed by "taxonomy|slug".
	 *
	 * Avoids repeating the same term lookups/meta reads across the products in
	 * a loop and across loop + single renders.
	 *
	 * @var array<string, array{term_id:int, name:string, label:string, color:string, image_id:int, tooltip:string, image_url:string}>
	 */
	private array $term_cache = array();

	/**
	 * Term sets whose term/meta object caches have already been primed.
	 *
	 * @var array<string, bool>
	 */
	private array $primed_term_sets = array();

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

		if ( ! function_exists( 'wc_get_product' ) ) {
			return array();
		}

		$product = wc_get_product( $product_id );
		if ( ! $product || ! $product->is_type( 'variable' ) ) {
			return array();
		}

		$settings       = beplus_advanced_swatches_for_woocommerce_get_settings();
		$product_config = $this->get_product_config( $product_id );
		$attributes     = $this->get_variation_attributes( $product );
		$groups         = array();

		// Build one variation index up front: it powers per-option stock state
		// and image fallbacks without walking every child for every option.
		$variation_index = $this->build_variation_index( $product );

		foreach ( $attributes as $attribute_name => $data ) {
			// Per-attribute loop visibility: a product-level override wins, then
			// the WooCommerce attribute (taxonomy) setting, then default (visible).
			if ( 'loop' === $context && ! $this->is_loop_visible( $attribute_name, (string) ( $data['taxonomy'] ?? '' ), $product_config ) ) {
				continue;
			}

			$group = $this->build_group( $product, $attribute_name, $data, $settings, $product_config, $context, $variation_index );
			if ( $group ) {
				$groups[] = $group;
			}
		}

		$payload = array(
			'product_id'      => $product_id,
			'context'         => $context,
			'groups'          => $groups,
			'product_config'  => $product_config,
			'available_count' => absint( $variation_index['available_count'] ?? 0 ),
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
	 * Delegates to `ProductEditor` so there is a single reader for the
	 * `_bpaswc_swatch_config` meta (see L6 in AGENTS.md).
	 *
	 * @param int $product_id Product ID.
	 * @return array<string, mixed>
	 */
	public function get_product_config( int $product_id ): array {
		return ProductEditor::get_product_config( $product_id );
	}

	/**
	 * Whether an attribute should render in the product loop.
	 *
	 * Resolution order: per-product override → attribute (taxonomy) setting →
	 * default (visible). Product overrides are stored by `ProductEditor` under
	 * the `loop` key ('yes'/'no').
	 *
	 * @param string               $attribute_name Attribute key (e.g. pa_color or attribute_pa_color).
	 * @param string               $taxonomy       Taxonomy name, or '' for custom attributes.
	 * @param array<string, mixed> $product_config Per-product config.
	 * @return bool
	 */
	private function is_loop_visible( string $attribute_name, string $taxonomy, array $product_config ): bool {
		$bucket = $this->get_attribute_config( $product_config, $attribute_name );

		if ( isset( $bucket['loop'] ) ) {
			return 'no' !== $bucket['loop'];
		}

		return AttributeConfig::is_loop_visible_for_taxonomy( $taxonomy );
	}

	/**
	 * Read a product's config for one attribute, but only while its
	 * "Override swatch settings" toggle is enabled.
	 *
	 * The saved map is kept when the toggle is off (unchecking must never
	 * destroy data), but an unchecked attribute has to behave exactly like an
	 * unconfigured one: the attribute taxonomy, the term data and the global
	 * settings win. This keeps the front end in sync with what the panel shows
	 * — a collapsed card means "these values are not used".
	 *
	 * @param array<string, mixed> $product_config Per-product config.
	 * @param string               $attribute_name Attribute key.
	 * @return array<string, mixed> Attribute config, or an empty array when the override is off.
	 */
	private function get_attribute_config( array $product_config, string $attribute_name ): array {
		$attributes = $product_config['attributes'] ?? null;
		if ( empty( $attributes ) || ! is_array( $attributes ) ) {
			return array();
		}

		$candidates = array_unique(
			array_filter(
				array(
					$attribute_name,
					sanitize_title( $attribute_name ),
					$this->normalize_attribute_key( $attribute_name ),
				)
			)
		);

		foreach ( $candidates as $key ) {
			if ( ! isset( $attributes[ $key ] ) || ! is_array( $attributes[ $key ] ) ) {
				continue;
			}

			$bucket = $attributes[ $key ];

			return $this->is_override_enabled( $attribute_name, $bucket ) ? $bucket : array();
		}

		return array();
	}

	/**
	 * Whether an attribute config bucket is active.
	 *
	 * @param string               $attribute_name Attribute key.
	 * @param array<string, mixed> $bucket         Saved config for the attribute.
	 * @return bool
	 */
	private function is_override_enabled( string $attribute_name, array $bucket ): bool {
		if ( array_key_exists( 'override_terms', $bucket ) ) {
			return ! empty( $bucket['override_terms'] ) && '0' !== (string) $bucket['override_terms'];
		}

		// Legacy config saved before the toggle existed. A custom product
		// attribute has no taxonomy/term screens, so the product panel is its
		// only editor — keep using it. A global attribute is configured
		// site-wide, and the panel renders it unchecked, so the front end must
		// fall back until the admin opts in.
		$taxonomy = 0 === strpos( $attribute_name, 'attribute_' ) ? substr( $attribute_name, 10 ) : $attribute_name;

		return ! taxonomy_exists( $taxonomy );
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
	 * @param array<string, mixed> $product_config  Per-product override config.
	 * @param string               $context         Render context.
	 * @param array<string, mixed> $variation_index Pre-built variation index.
	 * @return array<string, mixed>|null
	 */
	private function build_group( \WC_Product $product, string $attribute_name, array $data, array $settings, array $product_config, string $context, array $variation_index = array() ): ?array {
		$options = $data['options'];
		if ( empty( $options ) ) {
			return null;
		}

		$taxonomy = $data['taxonomy'];
		$type     = $this->resolve_type( $attribute_name, $taxonomy, $settings, $product_config );
		$shape    = $this->resolve_shape( $attribute_name, $taxonomy, $product_config );
		$size     = $this->resolve_size( $attribute_name, $taxonomy, $product_config );
		$layout   = $this->resolve_multicolor_layout( $taxonomy );
		$label    = wc_attribute_label( $attribute_name );

		// How the group's items are arranged (flex-wrap row vs. grid columns).
		// A `select` group on the product page renders one dropdown control, so
		// there is nothing to arrange — but in the loop the same group renders
		// as button swatches, which can be gridded like any other type.
		$group_layout = 'select' === $type && 'single' === $context
			? 'inline'
			: $this->resolve_group_layout( $taxonomy );
		$grid_columns = $this->resolve_grid_columns( $taxonomy );

		$terms = array();
		if ( '' !== $taxonomy ) {
			// Prime the term + termmeta object caches for this group's options
			// in one query, so the per-option lookups below are cache hits
			// (matters on loop pages with many products sharing a taxonomy).
			$this->prime_terms( $taxonomy, $options );
		}

		foreach ( $options as $option ) {
			$term = $this->build_term( $product, $attribute_name, $taxonomy, (string) $option, $shape, $product_config, $type, $variation_index, $layout );

			// A taxonomy attribute whose option has no term (term_id 0) comes
			// from stale variation meta: WooCommerce never offers it in the
			// native <select>, so the swatch could never select anything —
			// clicking it silently does nothing (ghost option, D-019).
			// Custom attributes have no taxonomy, so they are kept as-is.
			if ( '' !== $taxonomy && 0 === (int) $term['term_id'] ) {
				continue;
			}

			$terms[] = $term;
		}

		if ( empty( $terms ) ) {
			return null;
		}

		$group = array(
			'attribute'     => $attribute_name,
			'attribute_raw' => 0 === strpos( $attribute_name, 'attribute_' ) ? substr( $attribute_name, 10 ) : $attribute_name,
			'taxonomy'      => $taxonomy,
			'label'         => $label,
			'type'          => $type,
			'shape'         => $shape,
			'size_width'    => absint( $size['width'] ),
			'size_height'   => absint( $size['height'] ),
			'group_layout'  => $group_layout,
			'grid_columns'  => absint( $grid_columns ),
			'terms'         => $terms,
		);

		if ( 'select' === $type ) {
			$group['terms'] = $terms;
		}

		return $group;
	}

	/**
	 * Prime the term and termmeta object caches for a set of slugs.
	 *
	 * Runs a single `get_terms()` query per distinct taxonomy+slug-set so the
	 * subsequent per-option `get_term_by()` / `get_term_meta()` calls are
	 * served from the object cache instead of issuing a query each.
	 *
	 * @param string            $taxonomy Taxonomy name.
	 * @param array<int, mixed> $slugs    Term slugs for the group.
	 * @return void
	 */
	private function prime_terms( string $taxonomy, array $slugs ): void {
		if ( '' === $taxonomy || empty( $slugs ) || ! taxonomy_exists( $taxonomy ) ) {
			return;
		}

		$clean = array();
		foreach ( $slugs as $slug ) {
			$clean[] = (string) $slug;
		}
		$clean = array_values( array_unique( $clean ) );
		sort( $clean );

		$key = $taxonomy . '|' . md5( implode( ',', $clean ) );
		if ( isset( $this->primed_term_sets[ $key ] ) ) {
			return;
		}
		$this->primed_term_sets[ $key ] = true;

		get_terms(
			array(
				'taxonomy'               => $taxonomy,
				'slug'                   => $clean,
				'hide_empty'             => false,
				'update_term_meta_cache' => true,
			)
		);
	}

	/**
	 * Resolve a taxonomy term (and its swatch meta) for one option slug.
	 *
	 * Results are memoised per request. Returns the option slug as the display
	 * name when no matching term exists (custom/unknown option).
	 *
	 * @param string $taxonomy Taxonomy name.
	 * @param string $option   Option slug.
	 * @return array{term_id:int, name:string, color:string, colors:array<int,string>, image_id:int, tooltip:string, image_url:string}
	 */
	private function resolve_term( string $taxonomy, string $option ): array {
		$key = $taxonomy . '|' . $option;
		if ( isset( $this->term_cache[ $key ] ) ) {
			return $this->term_cache[ $key ];
		}

		$resolved = array(
			'term_id'   => 0,
			'name'      => $option,
			'label'     => '',
			'color'     => '',
			'colors'    => array(),
			'image_id'  => 0,
			'tooltip'   => '',
			'image_url' => '',
		);

		$term = get_term_by( 'slug', $option, $taxonomy );
		if ( $term && ! is_wp_error( $term ) ) {
			$resolved['term_id']   = (int) $term->term_id;
			$resolved['name']      = $term->name;
			$resolved['label']     = (string) get_term_meta( $term->term_id, TermMeta::META_LABEL, true );
			$resolved['color']     = (string) get_term_meta( $term->term_id, TermMeta::META_COLOR, true );
			$resolved['colors']    = ColorPattern::normalize_colors( get_term_meta( $term->term_id, TermMeta::META_COLORS, true ) );
			$resolved['image_id']  = absint( get_term_meta( $term->term_id, TermMeta::META_IMAGE, true ) );
			$resolved['tooltip']   = (string) get_term_meta( $term->term_id, TermMeta::META_TOOLTIP, true );
			$resolved['image_url'] = $resolved['image_id']
				? (string) wp_get_attachment_image_url( $resolved['image_id'], 'woocommerce_thumbnail' )
				: '';
		}

		$this->term_cache[ $key ] = $resolved;

		return $resolved;
	}

	/**
	 * Build term data for a single option.
	 *
	 * @param \WC_Product          $product        Product object.
	 * @param string               $attribute_name Attribute key.
	 * @param string               $taxonomy       Taxonomy or empty for custom attribute.
	 * @param string               $option         Option slug or name.
	 * @param string               $shape          Resolved shape.
	 * @param array<string, mixed> $product_config  Per-product override config.
	 * @param string               $swatch_type     Resolved swatch type.
	 * @param array<string, mixed> $variation_index Pre-built variation index.
	 * @param string               $colors_layout   Resolved multi-color layout.
	 * @return array<string, mixed>
	 */
	private function build_term( \WC_Product $product, string $attribute_name, string $taxonomy, string $option, string $shape, array $product_config = array(), string $swatch_type = '', array $variation_index = array(), string $colors_layout = '' ): array {
		$term_id   = 0;
		$name      = $option;
		$label     = '';
		$color     = '';
		$colors    = array();
		$image_id  = 0;
		$image_url = '';
		$tooltip   = '';

		if ( '' !== $taxonomy ) {
			$resolved  = $this->resolve_term( $taxonomy, $option );
			$term_id   = $resolved['term_id'];
			$name      = $resolved['name'];
			$label     = $resolved['label'];
			$color     = $resolved['color'];
			$colors    = $resolved['colors'];
			$image_id  = $resolved['image_id'];
			$tooltip   = $resolved['tooltip'];
			$image_url = $resolved['image_url'];
		}

		// Per-product override for custom attributes and per-term data. Keys may
		// be stored with original case (e.g. "Spider-Man") while WooCommerce
		// normalises custom-attribute options to slugs ("spider-man"), so the
		// lookup matches loosely (attribute_ prefix, case and separators).
		$term_overrides = $this->find_term_overrides( $product_config, $attribute_name, $option );

		if ( ! empty( $term_overrides ) ) {
			if ( ! empty( $term_overrides['image_id'] ) ) {
				$image_id  = absint( $term_overrides['image_id'] );
				$image_url = (string) wp_get_attachment_image_url( $image_id, 'woocommerce_thumbnail' );
			} elseif ( ! empty( $term_overrides['image_url'] ) ) {
				$image_url = (string) $term_overrides['image_url'];
			}

			if ( ! empty( $term_overrides['color'] ) ) {
				$color = (string) $term_overrides['color'];
			}

			if ( ! empty( $term_overrides['colors'] ) ) {
				$colors = ColorPattern::normalize_colors( $term_overrides['colors'] );
			}

			// Per-product label text for the Button / Label swatch type.
			if ( ! empty( $term_overrides['label'] ) ) {
				$label = (string) $term_overrides['label'];
			}
		}

		// Automatic variation image + stock availability from the shared index.
		$availability    = $this->get_option_availability( $variation_index, $attribute_name, $option );
		$variation_image = $availability['image_url'];

		if ( empty( $image_url ) && 'image' === $swatch_type && ! empty( $variation_image ) ) {
			$image_url = $variation_image;
		}

		$term_data = array(
			'term_id'         => $term_id,
			'name'            => $name,
			'label'           => $label,
			'slug'            => $option,
			'color'           => $color,
			'colors'          => $colors,
			'colors_layout'   => ColorPattern::normalize_layout( $colors_layout ),
			'image_id'        => $image_id,
			'image_url'       => $image_url,
			'tooltip'         => $tooltip,
			'shape'           => $shape,
			'disabled'        => (bool) $availability['disabled'],
			'variation_image' => $variation_image,
			'variation_srcset' => (string) $availability['image_srcset'],
			'variation_image_large'  => (string) $availability['image_large'],
			'variation_image_width'  => (int) $availability['image_width'],
			'variation_image_height' => (int) $availability['image_height'],
		);

		return $term_data;
	}

	/**
	 * Build a compact per-attribute/per-option variation index in one pass.
	 *
	 * Each option records whether at least one matching variation is in stock
	 * and the first usable variation image. Variations with an "any" value are
	 * tracked separately so they can mark every option as available.
	 *
	 * @param \WC_Product $product Product object.
	 * @return array<string, mixed>
	 */
	private function build_variation_index( \WC_Product $product ): array {
		$index = array(
			'attributes'      => array(),
			'available_count' => 0,
		);

		$child_ids = array_map( 'absint', (array) $product->get_children() );

		// Prime the post + postmeta caches for every variation in one query each,
		// instead of one `wp_posts` + one `wp_postmeta` query per `wc_get_product()`.
		if ( ! empty( $child_ids ) ) {
			_prime_post_caches( $child_ids, true, true );
		}

		foreach ( $child_ids as $child_id ) {
			$variation = wc_get_product( $child_id );
			if ( ! $variation instanceof \WC_Product_Variation ) {
				continue;
			}

			$in_stock = $variation->is_in_stock() && $variation->is_purchasable();
			if ( $in_stock ) {
				++$index['available_count'];
			}

			$image_id      = $variation->get_image_id();
			$image_url     = $image_id ? (string) wp_get_attachment_image_url( $image_id, 'woocommerce_thumbnail' ) : '';
			// Responsive candidates for the loop image swap. Read from the same
			// attachment whose metadata `wp_get_attachment_image_url()` just
			// primed, so this adds no query; without them the card falls back to
			// the single 400×400 thumbnail and loses its aspect ratio.
			$image_srcset  = $image_id ? (string) wp_get_attachment_image_srcset( $image_id, 'large' ) : '';
			$image_large   = $image_id ? (string) wp_get_attachment_image_url( $image_id, 'large' ) : '';

			foreach ( $variation->get_variation_attributes() as $v_key => $v_val ) {
				$attr_key = $this->normalize_attribute_key( (string) $v_key );

				if ( ! isset( $index['attributes'][ $attr_key ] ) ) {
					$index['attributes'][ $attr_key ] = array(
						'any_in_stock' => false,
						'options'      => array(),
					);
				}

				if ( '' === (string) $v_val ) {
					if ( $in_stock ) {
						$index['attributes'][ $attr_key ]['any_in_stock'] = true;
					}
					continue;
				}

				$opt_key = sanitize_title( (string) $v_val );
				if ( ! isset( $index['attributes'][ $attr_key ]['options'][ $opt_key ] ) ) {
					$index['attributes'][ $attr_key ]['options'][ $opt_key ] = array(
						'in_stock'     => false,
						'image_url'    => '',
						'image_srcset' => '',
						'image_large'  => '',
						'image_width'  => 0,
						'image_height' => 0,
					);
				}

				if ( $in_stock ) {
					$index['attributes'][ $attr_key ]['options'][ $opt_key ]['in_stock'] = true;
				}

				$bucket =& $index['attributes'][ $attr_key ]['options'][ $opt_key ];
				if ( '' === $bucket['image_url'] && '' !== $image_url ) {
					$bucket['image_url']    = $image_url;
					$bucket['image_srcset'] = $image_srcset;
					$bucket['image_large']  = $image_large;

					// The attachment's intrinsic ratio keeps the card's photo box
					// identical before and after the swap (CLS stays 0).
					$meta = $image_id ? wp_get_attachment_metadata( $image_id ) : array();
					if ( is_array( $meta ) && ! empty( $meta['width'] ) && ! empty( $meta['height'] ) ) {
						$bucket['image_width']  = (int) $meta['width'];
						$bucket['image_height'] = (int) $meta['height'];
					}
				}
				unset( $bucket );
			}
		}

		return $index;
	}

	/**
	 * Resolve stock availability and variation image for one option.
	 *
	 * @param array<string, mixed> $index          Variation index.
	 * @param string               $attribute_name Attribute key.
	 * @param string               $option         Option slug or name.
	 * @return array{disabled: bool, image_url: string, image_srcset: string, image_large: string, image_width: int, image_height: int}
	 */
	private function get_option_availability( array $index, string $attribute_name, string $option ): array {
		$result = array(
			'disabled'     => false,
			'image_url'    => '',
			'image_srcset' => '',
			'image_large'  => '',
			'image_width'  => 0,
			'image_height' => 0,
		);

		if ( empty( $index['attributes'] ) ) {
			return $result;
		}

		$attr_key = $this->normalize_attribute_key( $attribute_name );
		if ( ! isset( $index['attributes'][ $attr_key ] ) ) {
			return $result;
		}

		$bucket  = $index['attributes'][ $attr_key ];
		$opt_key = sanitize_title( $option );
		$option  = $bucket['options'][ $opt_key ] ?? null;

		if ( is_array( $option ) ) {
			$result['image_url']    = (string) ( $option['image_url'] ?? '' );
			$result['image_srcset'] = (string) ( $option['image_srcset'] ?? '' );
			$result['image_large']  = (string) ( $option['image_large'] ?? '' );
			$result['image_width']  = (int) ( $option['image_width'] ?? 0 );
			$result['image_height'] = (int) ( $option['image_height'] ?? 0 );
			$result['disabled']     = empty( $option['in_stock'] ) && empty( $bucket['any_in_stock'] );
		} else {
			// No variation exists for this option at all.
			$result['disabled'] = true;
		}

		return $result;
	}

	/**
	 * Read the effective display-label override for one option.
	 *
	 * Resolution order: per-product override → term-level label (global
	 * attributes only) → empty string ("use the natural name"). Button / Label
	 * renders it as the swatch text; Select Dropdown rewrites the native
	 * `<option>` text with it.
	 *
	 * @param int    $product_id     Product ID.
	 * @param string $attribute_name Attribute key (`pa_size`, `attribute_pa_size`, `Edition`, …).
	 * @param string $option         Term slug (taxonomy) or option text (custom attribute).
	 * @return string
	 */
	public function get_option_label( int $product_id, string $attribute_name, string $option ): string {
		$option = (string) $option;

		if ( $product_id <= 0 || '' === $option || '' === (string) $attribute_name ) {
			return '';
		}

		$overrides = $this->find_term_overrides(
			ProductEditor::get_product_config( $product_id ),
			(string) $attribute_name,
			$option
		);

		$label = isset( $overrides['label'] ) ? trim( (string) $overrides['label'] ) : '';
		if ( '' !== $label ) {
			return $label;
		}

		// Global attributes can define a site-wide default on the term screen.
		$taxonomy = 0 === strpos( (string) $attribute_name, 'attribute_' )
			? substr( (string) $attribute_name, 10 )
			: (string) $attribute_name;

		if ( taxonomy_exists( $taxonomy ) ) {
			$resolved = $this->resolve_term( $taxonomy, $option );
			return trim( (string) ( $resolved['label'] ?? '' ) );
		}

		return '';
	}

	/**
	 * Find the saved per-term override entry for an option.
	 *
	 * Accepts the attribute key with or without the `attribute_` prefix and
	 * matches term keys loosely, because WooCommerce lower-cases custom
	 * attribute options while the admin may have stored the original case.
	 *
	 * @param array<string, mixed> $product_config Per-product config.
	 * @param string               $attribute_name Attribute key.
	 * @param string               $option         Term slug or option text.
	 * @return array<string, mixed> Override map (empty when nothing is stored).
	 */
	private function find_term_overrides( array $product_config, string $attribute_name, string $option ): array {
		$option = (string) $option;

		$bucket = $this->get_attribute_config( $product_config, $attribute_name );
		$terms  = $bucket['terms'] ?? null;

		if ( empty( $terms ) || ! is_array( $terms ) ) {
			return array();
		}

		$opt_key = sanitize_title( $option );

		foreach ( $terms as $saved_key => $saved_overrides ) {
			if ( ! is_array( $saved_overrides ) ) {
				continue;
			}

			if ( (string) $saved_key === $option || sanitize_title( (string) $saved_key ) === $opt_key ) {
				return $saved_overrides;
			}
		}

		return array();
	}

	/**
	 * Normalise an attribute key so "attribute_pa_color" and "pa_color" match.
	 *
	 * @param string $attribute Attribute key.
	 * @return string
	 */
	private function normalize_attribute_key( string $attribute ): string {
		$clean = 0 === strpos( $attribute, 'attribute_' ) ? substr( $attribute, 10 ) : $attribute;
		return sanitize_title( strtolower( $clean ) );
	}

	/**
	 * Resolve the swatch type for an attribute, honouring per-attribute overrides.
	 *
	 * @param string               $attribute_name Attribute name.
	 * @param string               $taxonomy       Taxonomy name (or empty if custom attribute).
	 * @param array<string, mixed> $settings       Plugin settings.
	 * @param array<string, mixed> $product_config Per-product config.
	 * @return string
	 */
	private function resolve_type( string $attribute_name, string $taxonomy, array $settings, array $product_config ): string {
		// 1. Per-attribute product override (only while the override toggle is on).
		$per_attr_type = (string) ( $this->get_attribute_config( $product_config, $attribute_name )['type'] ?? '' );
		if ( ! empty( $per_attr_type ) && 'default' !== $per_attr_type ) {
			return in_array( $per_attr_type, array( 'select', 'color', 'multicolor', 'image', 'button' ), true ) ? $per_attr_type : 'select';
		}

		// 2. Global taxonomy setting.
		if ( '' !== $taxonomy ) {
			return AttributeConfig::get_swatch_type_for_taxonomy( $taxonomy );
		}

		// 3. Global fallback setting.
		$type = (string) ( $settings['swatch_default_type'] ?? 'select' );
		return in_array( $type, array( 'select', 'color', 'multicolor', 'image', 'button' ), true ) ? $type : 'select';
	}

	/**
	 * Resolve the multi-color layout for an attribute.
	 *
	 * Multi-color layouts are configured per attribute (WooCommerce attribute
	 * option), falling back to the global setting, then to `vertical`. Custom
	 * (non-taxonomy) attributes can only use the global default.
	 *
	 * @param string $taxonomy Taxonomy name (or empty for a custom attribute).
	 * @return string
	 */
	private function resolve_multicolor_layout( string $taxonomy ): string {
		if ( '' !== $taxonomy ) {
			return AttributeConfig::get_multicolor_layout_for_taxonomy( $taxonomy );
		}

		return ColorPattern::normalize_layout(
			(string) beplus_advanced_swatches_for_woocommerce_get_setting( 'multicolor_layout', ColorPattern::DEFAULT_LAYOUT )
		);
	}

	/**
	 * Resolve the swatch size (width × height, px) for an attribute.
	 *
	 * Each dimension is resolved independently: per-product override (only
	 * while the override toggle is on) → per-attribute (taxonomy) setting →
	 * 0, which means "inherit the global size". The product loop has its own
	 * size (Settings → Product Loop) and ignores this value on purpose.
	 *
	 * @param string               $attribute_name Attribute name.
	 * @param string               $taxonomy       Taxonomy name (or empty for custom attributes).
	 * @param array<string, mixed> $product_config Per-product config.
	 * @return array{width:int, height:int} Pixel sizes (0 = inherit global).
	 */
	private function resolve_size( string $attribute_name, string $taxonomy, array $product_config ): array {
		$bucket = $this->get_attribute_config( $product_config, $attribute_name );

		$product_width  = absint( $bucket['size_width'] ?? 0 );
		$product_height = absint( $bucket['size_height'] ?? 0 );

		// Legacy configs stored one value for both dimensions.
		if ( 0 === $product_width && 0 === $product_height && ! empty( $bucket['size'] ) ) {
			$product_width  = absint( $bucket['size'] );
			$product_height = $product_width;
		}

		$attr_size = array(
			'width'  => 0,
			'height' => 0,
		);
		if ( '' !== $taxonomy ) {
			$attr_size = AttributeConfig::get_swatch_size_for_taxonomy( $taxonomy );
		}

		return array(
			'width'  => $product_width > 0 ? $product_width : absint( $attr_size['width'] ),
			'height' => $product_height > 0 ? $product_height : absint( $attr_size['height'] ),
		);
	}

	/**
	 * Resolve the swatch shape, honouring per-attribute overrides.
	 *
	 * @param string               $attribute_name Attribute name.
	 * @param string               $taxonomy       Taxonomy name.
	 * @param array<string, mixed> $product_config Per-product config.
	 * @return string
	 */
	private function resolve_shape( string $attribute_name, string $taxonomy, array $product_config ): string {
		// 1. Per-attribute product override (only while the override toggle is on).
		$per_attr_shape = (string) ( $this->get_attribute_config( $product_config, $attribute_name )['shape'] ?? '' );
		if ( ! empty( $per_attr_shape ) && 'default' !== $per_attr_shape ) {
			return $per_attr_shape;
		}

		// 2. Global taxonomy setting.
		if ( '' !== $taxonomy ) {
			return AttributeConfig::get_swatch_shape_for_taxonomy( $taxonomy );
		}

		return beplus_advanced_swatches_for_woocommerce_get_swatch_shape();
	}

	/**
	 * Resolve how one attribute's swatches are arranged.
	 *
	 * `inline` keeps the historical flex-wrap row; `grid` lines the options up
	 * in equal columns. The attribute-level option wins, then the global
	 * `group_layout` setting, then `inline`. Applies to the product page and to
	 * the product loop — the loop only differs in tile size, not in arrangement.
	 *
	 * @param string $taxonomy Taxonomy name (or empty for custom attributes).
	 * @return string Layout slug (inline|grid).
	 */
	private function resolve_group_layout( string $taxonomy ): string {
		if ( '' !== $taxonomy ) {
			return AttributeConfig::get_group_layout_for_taxonomy( $taxonomy );
		}

		return AttributeConfig::normalize_group_layout(
			(string) beplus_advanced_swatches_for_woocommerce_get_setting( 'group_layout', 'inline' )
		);
	}

	/**
	 * Resolve the grid column count for an attribute's swatches.
	 *
	 * Only meaningful when the group layout is `grid`. The attribute-level
	 * option wins, then the global `grid_columns` setting, then 4.
	 *
	 * @param string $taxonomy Taxonomy name (or empty for custom attributes).
	 * @return int Column count (2–10).
	 */
	private function resolve_grid_columns( string $taxonomy ): int {
		if ( '' !== $taxonomy ) {
			return AttributeConfig::get_grid_columns_for_taxonomy( $taxonomy );
		}

		$columns = absint( beplus_advanced_swatches_for_woocommerce_get_setting( 'grid_columns', 4 ) );

		return min( 10, max( 2, $columns ) );
	}
}
