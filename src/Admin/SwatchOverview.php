<?php
/**
 * Read-only Swatches Overview screen.
 *
 * Shows every configured swatch in one place: global attribute-term swatches
 * (term meta) and product-specific swatches (the product → Swatches tab meta),
 * each row linking to the screen where it can actually be edited.
 *
 * @package BeplusAdvancedSwatchesForWoocommerce
 * @subpackage Admin
 */

namespace BeplusAdvancedSwatchesForWoocommerce\Admin;

use BeplusAdvancedSwatchesForWoocommerce\Core\AbstractModule;
use BeplusAdvancedSwatchesForWoocommerce\Swatches\ColorPattern;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Swatches Overview admin page.
 */
class SwatchOverview extends AbstractModule {

	/**
	 * Admin page slug.
	 *
	 * @var string
	 */
	public const PAGE_SLUG = 'beplus-advanced-swatches-overview';

	/**
	 * Rows per table page.
	 *
	 * @var int
	 */
	private const PER_PAGE = 50;

	/**
	 * Resolved swatch types.
	 *
	 * @var string[]
	 */
	private const TYPES = array( 'color', 'multicolor', 'image', 'button', 'select' );

	/**
	 * Per-request cache of taxonomy term slugs.
	 *
	 * @var array<string, array<int, string>>
	 */
	private array $taxonomy_slugs = array();

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'admin_menu', array( $this, 'add_page' ) );
	}

	/**
	 * Add the page under WooCommerce.
	 *
	 * @return void
	 */
	public function add_page(): void {
		add_submenu_page(
			'woocommerce',
			__( 'Swatches Overview', 'beplus-advanced-swatches-for-woocommerce' ),
			__( 'Swatches Overview', 'beplus-advanced-swatches-for-woocommerce' ),
			'manage_woocommerce',
			self::PAGE_SLUG,
			array( $this, 'render_page' )
		);
	}

	/**
	 * Render the overview page.
	 *
	 * Read-only: no form, no inputs, no write path.
	 *
	 * @return void
	 */
	public function render_page(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$term_data    = $this->get_term_rows();
		$product_data = $this->get_product_rows();

		$all    = isset( $_GET['all_terms'] ) && '1' === sanitize_key( wp_unslash( $_GET['all_terms'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only filter.
		$search = $this->get_search_arg( 'term_s' );

		?>
		<div class="wrap bpaswc-settings bpaswc-overview">
			<div class="bpaswc-settings__header">
				<div class="bpaswc-settings__title-group">
					<h1 class="bpaswc-settings__title"><?php esc_html_e( 'Swatches Overview', 'beplus-advanced-swatches-for-woocommerce' ); ?></h1>
					<p class="bpaswc-settings__subtitle">
						<?php esc_html_e( 'Every configured swatch in one place.', 'beplus-advanced-swatches-for-woocommerce' ); ?>
					</p>
				</div>
				<div class="bpaswc-settings__badge">
					<?php
					printf(
						/* translators: 1: global term swatch count, 2: configured product-specific swatch count. */
						esc_html__( '%1$d term swatches · %2$d product swatches', 'beplus-advanced-swatches-for-woocommerce' ),
						(int) $term_data['total'],
						(int) $product_data['total']
					);
					?>
				</div>
			</div>

			<div class="bpaswc-settings__card">
				<div class="bpaswc-settings__card-header">
					<h2 class="bpaswc-settings__card-title"><?php esc_html_e( 'Attribute terms (global)', 'beplus-advanced-swatches-for-woocommerce' ); ?></h2>
					<p class="bpaswc-settings__card-desc">
						<?php
						printf(
							/* translators: 1: link to the WooCommerce Attributes screen. */
							esc_html__( 'Swatch data stored on taxonomy terms. These render on every product that uses the attribute. Manage attributes on the %s screen.', 'beplus-advanced-swatches-for-woocommerce' ),
							'<a href="' . esc_url( admin_url( 'edit.php?post_type=product&page=product_attributes' ) ) . '">' . esc_html__( 'Products → Attributes', 'beplus-advanced-swatches-for-woocommerce' ) . '</a>'
						);
						?>
					</p>
				</div>

				<?php $this->render_term_filters( $all, $search ); ?>
				<?php $this->render_terms_table( $term_data['rows'] ); ?>
				<?php $this->render_pagination( 'paged_terms', $term_data['paged'], $term_data['max_pages'] ); ?>
			</div>

			<div class="bpaswc-settings__card">
				<div class="bpaswc-settings__card-header">
					<h2 class="bpaswc-settings__card-title"><?php esc_html_e( 'Product-specific swatches', 'beplus-advanced-swatches-for-woocommerce' ); ?></h2>
					<p class="bpaswc-settings__card-desc">
						<?php esc_html_e( 'Swatch settings stored on a single product (product data → Swatches). Custom attributes and per-term overrides live here, not on the taxonomy. Only configured setups are listed.', 'beplus-advanced-swatches-for-woocommerce' ); ?>
					</p>
				</div>

				<?php $this->render_product_filters(); ?>
				<?php $this->render_products_table( $product_data['rows'] ); ?>
				<?php $this->render_pagination( 'paged_products', $product_data['paged'], $product_data['max_pages'] ); ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Collect attribute-term swatch rows.
	 *
	 * @return array{rows: array<int, array<string, mixed>>, total: int, paged: int, max_pages: int}
	 */
	private function get_term_rows(): array {
		$paged     = $this->get_page_arg( 'paged_terms' );
		$search    = $this->get_search_arg( 'term_s' );
		$all_terms = isset( $_GET['all_terms'] ) && '1' === sanitize_key( wp_unslash( $_GET['all_terms'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only filter.
		$attr      = isset( $_GET['attr'] ) ? sanitize_key( wp_unslash( $_GET['attr'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only filter.

		$rows = array();

		if ( ! function_exists( 'wc_get_attribute_taxonomies' ) ) {
			return array(
				'rows'      => $rows,
				'total'     => 0,
				'paged'     => 1,
				'max_pages' => 0,
			);
		}

		foreach ( wc_get_attribute_taxonomies() as $attribute ) {
			$taxonomy = wc_attribute_taxonomy_name( $attribute->attribute_name );

			if ( '' !== $attr && $taxonomy !== $attr ) {
				continue;
			}

			$args = array(
				'taxonomy'               => $taxonomy,
				'hide_empty'             => false,
				'update_term_meta_cache' => true,
				'orderby'                => 'name',
				'order'                  => 'ASC',
			);

			if ( ! $all_terms ) {
				$args['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Bounded admin overview; presence check only.
					'relation' => 'OR',
					array(
						'key'     => TermMeta::META_COLOR,
						'compare' => 'EXISTS',
					),
					array(
						'key'     => TermMeta::META_COLORS,
						'compare' => 'EXISTS',
					),
					array(
						'key'     => TermMeta::META_IMAGE,
						'compare' => 'EXISTS',
					),
					array(
						'key'     => TermMeta::META_TOOLTIP,
						'compare' => 'EXISTS',
					),
				);
			}

			$terms = get_terms( $args );

			if ( is_wp_error( $terms ) || empty( $terms ) ) {
				continue;
			}

			$type = $this->resolve_type( $taxonomy );

			foreach ( $terms as $term ) {
				if ( ! $term instanceof \WP_Term ) {
					continue;
				}

				if ( '' !== $search && false === stripos( $term->name, $search ) ) {
					continue;
				}

				$color    = (string) get_term_meta( $term->term_id, TermMeta::META_COLOR, true );
				$colors   = ColorPattern::normalize_colors( get_term_meta( $term->term_id, TermMeta::META_COLORS, true ) );
				$tooltip  = (string) get_term_meta( $term->term_id, TermMeta::META_TOOLTIP, true );
				$label    = (string) get_term_meta( $term->term_id, TermMeta::META_LABEL, true );
				$image_id = absint( get_term_meta( $term->term_id, TermMeta::META_IMAGE, true ) );

				if ( ! $all_terms && '' === $color && empty( $colors ) && '' === $tooltip && '' === $label && 0 === $image_id ) {
					continue;
				}

				$image_url = $image_id > 0 ? (string) wp_get_attachment_image_url( $image_id, 'thumbnail' ) : '';

				$rows[] = array(
					'type'          => $type,
					'attribute'     => $attribute->attribute_label,
					'term_name'     => $term->name,
					'label'         => $label,
					'color'         => $color,
					'colors'        => $colors,
					'layout'        => AttributeConfig::get_multicolor_layout_for_taxonomy( $taxonomy ),
					'tooltip'       => $tooltip,
					'image_id'      => $image_id,
					'image_url'     => $image_url,
					'missing_image' => $image_id > 0 && '' === $image_url,
					'edit_url'      => (string) get_edit_term_link( $term->term_id, $taxonomy, 'product' ),
				);
			}
		}

		$total = count( $rows );

		return array(
			'rows'      => array_slice( $rows, ( $paged - 1 ) * self::PER_PAGE, self::PER_PAGE ),
			'total'     => $total,
			'paged'     => $paged,
			'max_pages' => (int) ceil( $total / self::PER_PAGE ),
		);
	}

	/**
	 * Collect product-specific swatch rows (one per configured product × attribute).
	 *
	 * Only setups that carry actual swatch data are listed: an attribute bucket
	 * with zero configured terms is skipped, because this screen answers "what
	 * swatches are configured", not "which attributes exist".
	 *
	 * @return array{rows: array<int, array<string, mixed>>, total: int, paged: int, max_pages: int}
	 */
	private function get_product_rows(): array {
		$paged  = $this->get_page_arg( 'paged_products' );
		$search = $this->get_search_arg( 'product_s' );

		$query_args = array(
			'post_type'      => 'product',
			'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
			'fields'         => 'ids',
			'posts_per_page' => -1,
			'no_found_rows'  => true,
			'orderby'        => 'title',
			'order'          => 'ASC',
			'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Presence check for the plugin's own meta.
				array(
					'key'     => ProductEditor::META_CONFIG,
					'compare' => 'EXISTS',
				),
			),
		);

		if ( '' !== $search ) {
			$query_args['s'] = $search;
		}

		$query = new \WP_Query( $query_args );
		$rows  = array();

		foreach ( $query->posts as $product_id ) {
			$product_id = absint( $product_id );
			$config     = ProductEditor::get_product_config( $product_id );

			if ( empty( $config['attributes'] ) || ! is_array( $config['attributes'] ) ) {
				continue;
			}

			$product   = function_exists( 'wc_get_product' ) ? wc_get_product( $product_id ) : null;
			$available = array();

			if ( $product && method_exists( $product, 'get_variation_attributes' ) ) {
				foreach ( $product->get_variation_attributes() as $key => $values ) {
					$available[ $key ] = array_map( 'strval', (array) $values );
				}
			}

			foreach ( $config['attributes'] as $attr_key => $bucket ) {
				if ( ! is_array( $bucket ) ) {
					continue;
				}

				$terms      = isset( $bucket['terms'] ) && is_array( $bucket['terms'] ) ? $bucket['terms'] : array();
				$configured = $this->count_configured_terms( $terms );

				// Only configured swatches belong on this screen.
				if ( 0 === $configured ) {
					continue;
				}

				$stale      = $this->count_stale_terms( $terms, (string) $attr_key, $available );
				$missing    = $this->count_missing_terms( $terms, (string) $attr_key );
				$edit_url   = get_edit_post_link( $product_id, 'raw' );

				$rows[] = array(
					'product_id'    => $product_id,
					'product_name'  => get_the_title( $product_id ),
					'attribute_key' => (string) $attr_key,
					'attribute'     => $this->get_attribute_label( (string) $attr_key ),
					'type'          => $this->resolve_type( (string) $attr_key, isset( $bucket['type'] ) ? (string) $bucket['type'] : 'default' ),
					'shape'         => isset( $bucket['shape'] ) ? (string) $bucket['shape'] : 'default',
					'size_width'    => absint( $bucket['size_width'] ?? ( $bucket['size'] ?? 0 ) ),
					'size_height'   => absint( $bucket['size_height'] ?? ( $bucket['size'] ?? 0 ) ),
					'loop'          => isset( $bucket['loop'] ) ? 'no' !== (string) $bucket['loop'] : null,
					'terms'         => $terms,
					'configured'    => $configured,
					'term_count'    => count( $terms ),
					'stale'         => $stale,
					'missing'       => $missing,
					'edit_url'      => $edit_url ?: '',
				);
			}
		}

		$total = count( $rows );

		return array(
			'rows'      => array_slice( $rows, ( $paged - 1 ) * self::PER_PAGE, self::PER_PAGE ),
			'total'     => $total,
			'paged'     => $paged,
			'max_pages' => (int) ceil( $total / self::PER_PAGE ),
		);
	}

	/**
	 * Count term overrides that actually carry swatch data.
	 *
	 * @param array<string, mixed> $terms Term override map.
	 * @return int
	 */
	private function count_configured_terms( array $terms ): int {
		$count = 0;

		foreach ( $terms as $term ) {
			if ( ! is_array( $term ) ) {
				continue;
			}

			$color     = isset( $term['color'] ) ? (string) $term['color'] : '';
			$colors    = isset( $term['colors'] ) ? ColorPattern::normalize_colors( $term['colors'] ) : array();
			$image_id  = isset( $term['image_id'] ) ? absint( $term['image_id'] ) : 0;
			$image_url = isset( $term['image_url'] ) ? (string) $term['image_url'] : '';
			$label     = isset( $term['label'] ) ? trim( (string) $term['label'] ) : '';

			if ( '' !== $color || ! empty( $colors ) || $image_id > 0 || '' !== $image_url || '' !== $label ) {
				++$count;
			}
		}

		return $count;
	}

	/**
	 * Count term overrides whose value is no longer on the product.
	 *
	 * @param array<string, mixed> $terms     Term override map.
	 * @param string               $attr_key  Attribute key.
	 * @param array<string, array<int, string>> $available Product variation attributes.
	 * @return int
	 */
	private function count_stale_terms( array $terms, string $attr_key, array $available ): int {
		$values = array();

		if ( isset( $available[ $attr_key ] ) ) {
			$values = $available[ $attr_key ];
		} elseif ( isset( $available[ preg_replace( '/^pa_/', '', $attr_key ) ] ) ) {
			$values = $available[ preg_replace( '/^pa_/', '', $attr_key ) ];
		}

		if ( empty( $values ) ) {
			return 0;
		}

		$stale = 0;

		foreach ( array_keys( $terms ) as $key ) {
			if ( ! in_array( (string) $key, $values, true ) ) {
				++$stale;
			}
		}

		return $stale;
	}

	/**
	 * Count term overrides whose taxonomy term no longer exists.
	 *
	 * Custom (non-taxonomy) attributes return 0: their values are free text
	 * and have no term to look up.
	 *
	 * @param array<string, mixed> $terms    Term override map.
	 * @param string               $attr_key Attribute key.
	 * @return int
	 */
	private function count_missing_terms( array $terms, string $attr_key ): int {
		if ( 0 !== strpos( $attr_key, 'pa_' ) || ! function_exists( 'get_terms' ) ) {
			return 0;
		}

		if ( ! isset( $this->taxonomy_slugs[ $attr_key ] ) ) {
			$found = get_terms(
				array(
					'taxonomy'   => $attr_key,
					'hide_empty' => false,
					'fields'     => 'id=>slug',
				)
			);

			$this->taxonomy_slugs[ $attr_key ] = array();
			if ( ! is_wp_error( $found ) && is_array( $found ) ) {
				$this->taxonomy_slugs[ $attr_key ] = array_values( $found );
			}
		}

		$slugs   = $this->taxonomy_slugs[ $attr_key ];
		$missing = 0;

		foreach ( array_keys( $terms ) as $key ) {
			if ( ! in_array( (string) $key, $slugs, true ) ) {
				++$missing;
			}
		}

		return $missing;
	}

	/**
	 * Render the attribute-term table.
	 *
	 * @param array<int, array<string, mixed>> $rows Row data.
	 * @return void
	 */
	private function render_terms_table( array $rows ): void {
		?>
		<table class="widefat striped bpaswc-overview__table">
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Preview', 'beplus-advanced-swatches-for-woocommerce' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Attribute', 'beplus-advanced-swatches-for-woocommerce' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Term', 'beplus-advanced-swatches-for-woocommerce' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Type', 'beplus-advanced-swatches-for-woocommerce' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Color', 'beplus-advanced-swatches-for-woocommerce' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Image', 'beplus-advanced-swatches-for-woocommerce' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Tooltip', 'beplus-advanced-swatches-for-woocommerce' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Edit', 'beplus-advanced-swatches-for-woocommerce' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php if ( empty( $rows ) ) : ?>
					<tr><td colspan="8"><?php esc_html_e( 'No term swatches found.', 'beplus-advanced-swatches-for-woocommerce' ); ?></td></tr>
				<?php else : ?>
					<?php foreach ( $rows as $row ) : ?>
						<tr>
							<td><?php echo TermMeta::render_preview( (string) $row['type'], (string) ( '' !== (string) ( $row['label'] ?? '' ) ? $row['label'] : $row['term_name'] ), (string) $row['color'], (int) $row['image_id'], isset( $row['colors'] ) && is_array( $row['colors'] ) ? $row['colors'] : array(), (string) ( $row['layout'] ?? ColorPattern::DEFAULT_LAYOUT ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside render_preview(). ?></td>
							<td><?php echo esc_html( (string) $row['attribute'] ); ?></td>
							<td><?php echo esc_html( (string) $row['term_name'] ); ?></td>
							<td><?php echo esc_html( $this->type_label( (string) $row['type'] ) ); ?></td>
							<td>
								<?php
								$row_colors = isset( $row['colors'] ) && is_array( $row['colors'] ) ? $row['colors'] : array();
								if ( ! empty( $row_colors ) ) {
									echo esc_html( implode( ', ', $row_colors ) );
								} elseif ( '' !== (string) $row['color'] ) {
									echo esc_html( (string) $row['color'] );
								} else {
									echo '&mdash;';
								}
								?>
							</td>
							<td>
								<?php if ( ! empty( $row['missing_image'] ) ) : ?>
									<span class="bpaswc-overview__badge bpaswc-overview__badge--warn"><?php esc_html_e( 'missing image', 'beplus-advanced-swatches-for-woocommerce' ); ?></span>
								<?php elseif ( '' !== (string) $row['image_url'] ) : ?>
									<img class="bpaswc-overview__thumb" src="<?php echo esc_url( (string) $row['image_url'] ); ?>" alt="" />
								<?php else : ?>
									&mdash;
								<?php endif; ?>
							</td>
							<td><?php echo '' !== (string) $row['tooltip'] ? esc_html( (string) $row['tooltip'] ) : '&mdash;'; ?></td>
							<td>
								<?php if ( '' !== (string) $row['edit_url'] ) : ?>
									<a class="button button-small" href="<?php echo esc_url( (string) $row['edit_url'] ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Edit', 'beplus-advanced-swatches-for-woocommerce' ); ?></a>
								<?php else : ?>
									&mdash;
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>
		<?php
	}

	/**
	 * Render the product-specific table.
	 *
	 * @param array<int, array<string, mixed>> $rows Row data.
	 * @return void
	 */
	private function render_products_table( array $rows ): void {
		?>
		<table class="widefat striped bpaswc-overview__table">
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Product', 'beplus-advanced-swatches-for-woocommerce' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Attribute', 'beplus-advanced-swatches-for-woocommerce' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Type', 'beplus-advanced-swatches-for-woocommerce' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Overrides', 'beplus-advanced-swatches-for-woocommerce' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Terms', 'beplus-advanced-swatches-for-woocommerce' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Edit', 'beplus-advanced-swatches-for-woocommerce' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php if ( empty( $rows ) ) : ?>
					<tr><td colspan="6"><?php esc_html_e( 'No product-specific swatch setups found.', 'beplus-advanced-swatches-for-woocommerce' ); ?></td></tr>
				<?php else : ?>
					<?php foreach ( $rows as $row ) : ?>
						<tr>
							<td>
								<strong><?php echo esc_html( (string) $row['product_name'] ); ?></strong>
								<div class="bpaswc-overview__muted">#<?php echo esc_html( (string) $row['product_id'] ); ?></div>
							</td>
							<td>
								<?php echo esc_html( (string) $row['attribute'] ); ?>
								<?php if ( (string) $row['attribute'] !== (string) $row['attribute_key'] ) : ?>
									<div class="bpaswc-overview__muted"><?php echo esc_html( (string) $row['attribute_key'] ); ?></div>
								<?php endif; ?>
							</td>
							<td><?php echo esc_html( $this->type_label( (string) $row['type'] ) ); ?></td>
							<td>
								<?php echo esc_html( $this->get_override_summary( $row ) ); ?>
							</td>
							<td>
								<?php echo $this->render_term_chips( $row['terms'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside render_term_chips(). ?>
								<div class="bpaswc-overview__muted">
									<?php
									printf(
										/* translators: 1: configured term count, 2: total term count. */
										esc_html__( '%1$d / %2$d configured', 'beplus-advanced-swatches-for-woocommerce' ),
										(int) $row['configured'],
										(int) $row['term_count']
									);
									?>
								</div>
								<?php if ( (int) $row['stale'] > 0 ) : ?>
									<span class="bpaswc-overview__badge bpaswc-overview__badge--warn">
										<?php
										printf(
											/* translators: %d: number of stale term values. */
											esc_html__( '%d stale', 'beplus-advanced-swatches-for-woocommerce' ),
											(int) $row['stale']
										);
										?>
									</span>
								<?php endif; ?>
								<?php if ( (int) $row['missing'] > 0 ) : ?>
									<span class="bpaswc-overview__badge bpaswc-overview__badge--warn">
										<?php
										printf(
											/* translators: %d: number of term values with no matching taxonomy term. */
											esc_html__( '%d missing terms', 'beplus-advanced-swatches-for-woocommerce' ),
											(int) $row['missing']
										);
										?>
									</span>
								<?php endif; ?>
							</td>
							<td>
								<?php if ( '' !== (string) $row['edit_url'] ) : ?>
									<a class="button button-small" href="<?php echo esc_url( (string) $row['edit_url'] ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Edit', 'beplus-advanced-swatches-for-woocommerce' ); ?></a>
								<?php else : ?>
									&mdash;
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>
		<?php
	}

	/**
	 * Render the term-table filters.
	 *
	 * @param bool   $all_terms Whether unconfigured terms are shown.
	 * @param string $search    Search string.
	 * @return void
	 */
	private function render_term_filters( bool $all_terms, string $search ): void {
		$attributes = $this->get_attribute_labels();
		$current    = isset( $_GET['attr'] ) ? sanitize_key( wp_unslash( $_GET['attr'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only filter.
		$action     = admin_url( 'admin.php' );
		?>
		<form class="bpaswc-overview__filters" method="get" action="<?php echo esc_url( $action ); ?>">
			<input type="hidden" name="page" value="<?php echo esc_attr( self::PAGE_SLUG ); ?>" />
			<label>
				<span class="screen-reader-text"><?php esc_html_e( 'Search terms', 'beplus-advanced-swatches-for-woocommerce' ); ?></span>
				<input type="search" name="term_s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Search terms…', 'beplus-advanced-swatches-for-woocommerce' ); ?>" />
			</label>
			<label>
				<span class="screen-reader-text"><?php esc_html_e( 'Filter by attribute', 'beplus-advanced-swatches-for-woocommerce' ); ?></span>
				<select name="attr">
					<option value=""><?php esc_html_e( 'All attributes', 'beplus-advanced-swatches-for-woocommerce' ); ?></option>
					<?php foreach ( $attributes as $taxonomy => $label ) : ?>
						<option value="<?php echo esc_attr( $taxonomy ); ?>" <?php selected( $current, $taxonomy ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<label class="bpaswc-overview__checkbox">
				<input type="checkbox" name="all_terms" value="1" <?php checked( $all_terms ); ?> />
				<?php esc_html_e( 'Show terms without swatch data', 'beplus-advanced-swatches-for-woocommerce' ); ?>
			</label>
			<button type="submit" class="button"><?php esc_html_e( 'Filter', 'beplus-advanced-swatches-for-woocommerce' ); ?></button>
		</form>
		<?php
	}

	/**
	 * Render the product-table filters.
	 *
	 * @return void
	 */
	private function render_product_filters(): void {
		$search = $this->get_search_arg( 'product_s' );
		$action = admin_url( 'admin.php' );
		?>
		<form class="bpaswc-overview__filters" method="get" action="<?php echo esc_url( $action ); ?>">
			<input type="hidden" name="page" value="<?php echo esc_attr( self::PAGE_SLUG ); ?>" />
			<label>
				<span class="screen-reader-text"><?php esc_html_e( 'Search products', 'beplus-advanced-swatches-for-woocommerce' ); ?></span>
				<input type="search" name="product_s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Search products…', 'beplus-advanced-swatches-for-woocommerce' ); ?>" />
			</label>
			<button type="submit" class="button"><?php esc_html_e( 'Filter', 'beplus-advanced-swatches-for-woocommerce' ); ?></button>
		</form>
		<?php
	}

	/**
	 * Render pagination for a table.
	 *
	 * @param string $page_param Query arg holding the page number.
	 * @param int    $current    Current page.
	 * @param int    $max_pages  Total pages.
	 * @return void
	 */
	private function render_pagination( string $page_param, int $current, int $max_pages ): void {
		if ( $max_pages < 2 ) {
			return;
		}

		$base = remove_query_arg( $page_param );

		$links = paginate_links(
			array(
				'base'      => add_query_arg( $page_param, '%#%', $base ),
				'format'    => '',
				'current'   => max( 1, $current ),
				'total'     => $max_pages,
				'type'      => 'plain',
				'prev_text' => '&laquo;',
				'next_text' => '&raquo;',
			)
		);

		if ( $links ) {
			echo '<div class="tablenav"><div class="tablenav-pages">' . wp_kses_post( $links ) . '</div></div>';
		}
	}

	/**
	 * Render preview chips for a product's configured terms.
	 *
	 * @param array<string, mixed> $terms Term override map.
	 * @return string
	 */
	private function render_term_chips( array $terms ): string {
		$output = '<div class="bpaswc-overview__chips">';

		foreach ( $terms as $key => $term ) {
			if ( ! is_array( $term ) ) {
				continue;
			}

			$color     = isset( $term['color'] ) ? (string) $term['color'] : '';
			$colors    = isset( $term['colors'] ) ? ColorPattern::normalize_colors( $term['colors'] ) : array();
			$image_id  = isset( $term['image_id'] ) ? absint( $term['image_id'] ) : 0;
			$image_url = isset( $term['image_url'] ) ? (string) $term['image_url'] : '';

			if ( '' === $color && empty( $colors ) && 0 === $image_id && '' === $image_url ) {
				continue;
			}

			$output .= '<span class="bpaswc-overview__chip" title="' . esc_attr( (string) $key ) . '">';

			if ( ! empty( $colors ) ) {
				$base    = (string) reset( $colors );
				$gradient = count( $colors ) > 1 ? ColorPattern::build( $colors, ColorPattern::DEFAULT_LAYOUT ) : '';
				$output  .= '<span class="bpaswc-overview__dot" style="background-color:' . esc_attr( $base ) . '; background-image:' . esc_attr( $gradient ) . ';"></span>';
			} elseif ( '' !== $color ) {
				$output .= '<span class="bpaswc-overview__dot" style="background-color:' . esc_attr( $color ) . ';"></span>';
			} elseif ( $image_id > 0 ) {
				$url     = (string) wp_get_attachment_image_url( $image_id, 'thumbnail' );
				$output .= '' !== $url
					? '<img class="bpaswc-overview__thumb" src="' . esc_url( $url ) . '" alt="" />'
					: '<span class="bpaswc-overview__badge bpaswc-overview__badge--warn">?</span>';
			} elseif ( '' !== $image_url ) {
				$output .= '<img class="bpaswc-overview__thumb" src="' . esc_url( $image_url ) . '" alt="" />';
			}

			$output .= '<span class="bpaswc-overview__chip-label">' . esc_html( (string) $key ) . '</span></span>';
		}

		$output .= '</div>';

		return $output;
	}

	/**
	 * Describe the product-level overrides for a row.
	 *
	 * @param array<string, mixed> $row Row data.
	 * @return string
	 */
	private function get_override_summary( array $row ): string {
		$parts = array();

		if ( 'default' !== (string) $row['shape'] ) {
			/* translators: %s: swatch shape. */
			$parts[] = sprintf( __( 'Shape: %s', 'beplus-advanced-swatches-for-woocommerce' ), (string) $row['shape'] );
		}

		$size_width  = (int) ( $row['size_width'] ?? 0 );
		$size_height = (int) ( $row['size_height'] ?? 0 );

		if ( $size_width > 0 && $size_height > 0 ) {
			/* translators: 1: swatch width in pixels, 2: swatch height in pixels. */
			$parts[] = sprintf( __( 'Size: %1$d × %2$d px', 'beplus-advanced-swatches-for-woocommerce' ), $size_width, $size_height );
		} elseif ( $size_width > 0 ) {
			/* translators: %d: swatch width in pixels. */
			$parts[] = sprintf( __( 'Width: %dpx', 'beplus-advanced-swatches-for-woocommerce' ), $size_width );
		} elseif ( $size_height > 0 ) {
			/* translators: %d: swatch height in pixels. */
			$parts[] = sprintf( __( 'Height: %dpx', 'beplus-advanced-swatches-for-woocommerce' ), $size_height );
		}

		if ( false === $row['loop'] ) {
			$parts[] = __( 'Hidden in loop', 'beplus-advanced-swatches-for-woocommerce' );
		}

		if ( empty( $parts ) ) {
			return __( 'Type only', 'beplus-advanced-swatches-for-woocommerce' );
		}

		return implode( ' · ', $parts );
	}

	/**
	 * Resolve the effective swatch type for an attribute.
	 *
	 * @param string $attribute_key Attribute name or taxonomy.
	 * @param string $product_type  Product-level type (`default` when not set).
	 * @return string
	 */
	private function resolve_type( string $attribute_key, string $product_type = 'default' ): string {
		if ( in_array( $product_type, self::TYPES, true ) ) {
			return $product_type;
		}

		$taxonomy = function_exists( 'wc_attribute_taxonomy_name' ) && 0 === strpos( $attribute_key, 'pa_' )
			? $attribute_key
			: ( function_exists( 'wc_attribute_taxonomy_name' ) ? wc_attribute_taxonomy_name( $attribute_key ) : $attribute_key );

		$type = AttributeConfig::get_swatch_type_for_taxonomy( $taxonomy );

		return in_array( $type, self::TYPES, true ) ? $type : 'select';
	}

	/**
	 * Human label for a swatch type.
	 *
	 * @param string $type Swatch type.
	 * @return string
	 */
	private function type_label( string $type ): string {
		$labels = array(
			'color'      => __( 'Color', 'beplus-advanced-swatches-for-woocommerce' ),
			'multicolor' => __( 'Multi-Color', 'beplus-advanced-swatches-for-woocommerce' ),
			'image'      => __( 'Image', 'beplus-advanced-swatches-for-woocommerce' ),
			'button' => __( 'Button', 'beplus-advanced-swatches-for-woocommerce' ),
			'select' => __( 'Select', 'beplus-advanced-swatches-for-woocommerce' ),
		);

		return isset( $labels[ $type ] ) ? $labels[ $type ] : $type;
	}

	/**
	 * Map attribute taxonomy → label.
	 *
	 * @return array<string, string>
	 */
	private function get_attribute_labels(): array {
		$labels = array();

		if ( ! function_exists( 'wc_get_attribute_taxonomies' ) ) {
			return $labels;
		}

		foreach ( wc_get_attribute_taxonomies() as $attribute ) {
			$labels[ wc_attribute_taxonomy_name( $attribute->attribute_name ) ] = $attribute->attribute_label;
		}

		return $labels;
	}

	/**
	 * Human label for an attribute key (taxonomy attributes use their label).
	 *
	 * @param string $attribute_key Attribute key.
	 * @return string
	 */
	private function get_attribute_label( string $attribute_key ): string {
		$labels   = $this->get_attribute_labels();
		$taxonomy = function_exists( 'wc_attribute_taxonomy_name' ) && 0 === strpos( $attribute_key, 'pa_' )
			? $attribute_key
			: ( function_exists( 'wc_attribute_taxonomy_name' ) ? wc_attribute_taxonomy_name( $attribute_key ) : $attribute_key );

		return isset( $labels[ $taxonomy ] ) ? $labels[ $taxonomy ] : $attribute_key;
	}

	/**
	 * Read a sanitised page number from the query string.
	 *
	 * @param string $key Query arg.
	 * @return int
	 */
	private function get_page_arg( string $key ): int {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only pagination.
		$value = isset( $_GET[ $key ] ) ? absint( wp_unslash( $_GET[ $key ] ) ) : 1;

		return max( 1, $value );
	}

	/**
	 * Read a sanitised search string from the query string.
	 *
	 * @param string $key Query arg.
	 * @return string
	 */
	private function get_search_arg( string $key ): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only filter.
		$value = isset( $_GET[ $key ] ) ? sanitize_text_field( wp_unslash( $_GET[ $key ] ) ) : '';

		return trim( (string) $value );
	}
}
