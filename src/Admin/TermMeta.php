<?php
/**
 * TermMeta — manage term-level swatch data (color, image attachment ID, tooltip).
 *
 * @package BeplusAdvancedSwatchesForWoocommerce
 * @subpackage Admin
 */

namespace BeplusAdvancedSwatchesForWoocommerce\Admin;

use BeplusAdvancedSwatchesForWoocommerce\Core\AbstractModule;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TermMeta extends AbstractModule {

	public const META_COLOR   = 'bpaswc_color';
	public const META_IMAGE   = 'bpaswc_image';
	public const META_TOOLTIP = 'bpaswc_tooltip';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'admin_init', array( $this, 'hook_attribute_taxonomies' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_media_assets' ) );
	}

	/**
	 * Attach hooks dynamically to all WooCommerce product attribute taxonomies.
	 *
	 * @return void
	 */
	public function hook_attribute_taxonomies(): void {
		if ( ! function_exists( 'wc_get_attribute_taxonomies' ) ) {
			return;
		}

		$taxonomies = wc_get_attribute_taxonomy_names();
		foreach ( $taxonomies as $taxonomy ) {
			add_action( "{$taxonomy}_add_form_fields", array( $this, 'render_add_form_fields' ) );
			add_action( "{$taxonomy}_edit_form_fields", array( $this, 'render_edit_form_fields' ), 10, 2 );
			add_action( "created_{$taxonomy}", array( $this, 'save_term_meta' ) );
			add_action( "edited_{$taxonomy}", array( $this, 'save_term_meta' ) );

			// Table column.
			add_filter( "manage_edit-{$taxonomy}_columns", array( $this, 'add_term_columns' ) );
			add_filter( "manage_{$taxonomy}_custom_column", array( $this, 'render_term_column' ), 10, 3 );
		}
	}

	/**
	 * Enqueue WP media & color picker on term edit pages.
	 *
	 * @param string $hook Admin page hook.
	 * @return void
	 */
	public function enqueue_media_assets( string $hook ): void {
		if ( 'edit-tags.php' !== $hook && 'term.php' !== $hook ) {
			return;
		}

		$taxonomy = isset( $_REQUEST['taxonomy'] ) ? sanitize_key( wp_unslash( $_REQUEST['taxonomy'] ) ) : '';
		$screen   = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $screen && ! empty( $screen->taxonomy ) ) {
			$taxonomy = $screen->taxonomy;
		}

		if ( empty( $taxonomy ) || 0 !== strpos( $taxonomy, 'pa_' ) ) {
			return;
		}

		$type = $this->get_taxonomy_swatch_type( $taxonomy );

		if ( 'image' === $type ) {
			wp_enqueue_media();
		}

		if ( 'color' === $type ) {
			wp_enqueue_style( 'wp-color-picker' );
			wp_enqueue_script( 'wp-color-picker' );

			// Immediate fallback init to ensure color picker widget displays reliably.
			wp_add_inline_script(
				'wp-color-picker',
				'jQuery(document).ready(function($){ if($.fn.wpColorPicker){ $(".bpaswc-color-picker").wpColorPicker(); } });'
			);
		}

		$plugin_dir  = dirname( __DIR__, 2 ) . '/';
		$plugin_url  = plugin_dir_url( dirname( __DIR__ ) );
		$admin_style = $plugin_dir . 'admin/css/admin.css';

		if ( file_exists( $admin_style ) ) {
			wp_enqueue_style(
				'bpaswc-admin',
				$plugin_url . 'admin/css/admin.css',
				'color' === $type ? array( 'wp-color-picker' ) : array(),
				(string) filemtime( $admin_style )
			);
		}

		$settings_asset = $plugin_dir . 'admin/js/settings.asset.php';
		$asset          = file_exists( $settings_asset ) ? include $settings_asset : array(
			'dependencies' => array( 'jquery', 'wp-color-picker' ),
			'version'      => '1.0.0',
		);

		$dependencies   = isset( $asset['dependencies'] ) && is_array( $asset['dependencies'] )
			? $asset['dependencies']
			: array( 'jquery', 'wp-color-picker' );

		wp_enqueue_script(
			'bpaswc-admin',
			$plugin_url . 'admin/js/settings.js',
			$dependencies,
			isset( $asset['version'] ) ? (string) $asset['version'] : '1.0.0',
			true
		);

		wp_localize_script(
			'bpaswc-admin',
			'bpaswcAdmin',
			array(
				'i18n' => array(
					'chooseImage' => __( 'Select or Upload Swatch Image', 'beplus-advanced-swatches-for-woocommerce' ),
					'useImage'    => __( 'Use this image', 'beplus-advanced-swatches-for-woocommerce' ),
				),
			)
		);
	}

	/**
	 * Render fields in Add New Term form.
	 *
	 * @param string $taxonomy Taxonomy name.
	 * @return void
	 */
	public function render_add_form_fields( string $taxonomy ): void {
		$type = $this->get_taxonomy_swatch_type( $taxonomy );
		wp_nonce_field( 'bpaswc_term_meta_action', 'bpaswc_term_meta_nonce' );

		if ( 'color' === $type ) {
			?>
			<div class="form-field bpaswc-term-field bpaswc-term-field--color">
				<label for="bpaswc-term-color"><?php echo esc_html__( 'Swatch Color', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
				<input type="text" name="<?php echo esc_attr( self::META_COLOR ); ?>" id="bpaswc-term-color" class="bpaswc-color-picker" value="#000000" data-default-color="#000000">
				<p class="description"><?php echo esc_html__( 'Choose color for Color swatch type.', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
			</div>
			<?php
		}

		if ( 'image' === $type ) {
			?>
			<div class="form-field bpaswc-term-field bpaswc-term-field--image">
				<label><?php echo esc_html__( 'Swatch Image', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
				<div class="bpaswc-term-image-wrapper">
					<input type="hidden" name="<?php echo esc_attr( self::META_IMAGE ); ?>" id="bpaswc-term-image" value="">
					<div class="bpaswc-term-image-preview" style="display:none; margin-bottom:8px;">
						<img src="" alt="" style="max-width:48px; max-height:48px; border:1px solid #ddd; border-radius:4px; vertical-align:middle;">
						<button type="button" class="button bpaswc-remove-image-btn" style="vertical-align:middle; margin-left:6px;"><?php echo esc_html__( 'Remove', 'beplus-advanced-swatches-for-woocommerce' ); ?></button>
					</div>
					<button type="button" class="button bpaswc-upload-image-btn"><?php echo esc_html__( 'Upload/Choose Image', 'beplus-advanced-swatches-for-woocommerce' ); ?></button>
				</div>
				<p class="description"><?php echo esc_html__( 'Thumbnail image for Image swatch type.', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
			</div>
			<?php
		}

		if ( $this->supports_tooltip( $type ) ) {
			?>
			<div class="form-field bpaswc-term-field bpaswc-term-field--tooltip">
				<label for="bpaswc-term-tooltip"><?php echo esc_html__( 'Custom Tooltip Text', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
				<input type="text" name="<?php echo esc_attr( self::META_TOOLTIP ); ?>" id="bpaswc-term-tooltip" value="">
				<p class="description"><?php echo esc_html__( 'Leave empty to use term name.', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
			</div>
			<?php
		}
	}

	/**
	 * Render fields in Edit Term form.
	 *
	 * @param \WP_Term $term Current term object.
	 * @param string   $taxonomy Taxonomy slug.
	 * @return void
	 */
	public function render_edit_form_fields( \WP_Term $term, string $taxonomy ): void {
		$type      = $this->get_taxonomy_swatch_type( $taxonomy );
		$color     = get_term_meta( $term->term_id, self::META_COLOR, true ) ?: '#000000';
		$image_id  = absint( get_term_meta( $term->term_id, self::META_IMAGE, true ) );
		$tooltip   = get_term_meta( $term->term_id, self::META_TOOLTIP, true ) ?: '';
		$image_url = $image_id ? wp_get_attachment_image_url( $image_id, 'thumbnail' ) : '';

		wp_nonce_field( 'bpaswc_term_meta_action', 'bpaswc_term_meta_nonce' );

		if ( 'color' === $type ) {
			?>
			<tr class="form-field bpaswc-term-field bpaswc-term-field--color">
				<th scope="row">
					<label for="bpaswc-term-color"><?php echo esc_html__( 'Swatch Color', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
				</th>
				<td>
					<input type="text" name="<?php echo esc_attr( self::META_COLOR ); ?>" id="bpaswc-term-color" class="bpaswc-color-picker" value="<?php echo esc_attr( $color ); ?>" data-default-color="#000000">
					<p class="description"><?php echo esc_html__( 'Choose color for Color swatch type.', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
				</td>
			</tr>
			<?php
		}

		if ( 'image' === $type ) {
			?>
			<tr class="form-field bpaswc-term-field bpaswc-term-field--image">
				<th scope="row">
					<label><?php echo esc_html__( 'Swatch Image', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
				</th>
				<td>
					<div class="bpaswc-term-image-wrapper">
						<input type="hidden" name="<?php echo esc_attr( self::META_IMAGE ); ?>" id="bpaswc-term-image" value="<?php echo esc_attr( (string) $image_id ); ?>">
						<div class="bpaswc-term-image-preview" style="<?php echo $image_url ? 'margin-bottom:8px;' : 'display:none; margin-bottom:8px;'; ?>">
							<img src="<?php echo esc_url( $image_url ); ?>" alt="" style="max-width:48px; max-height:48px; border:1px solid #ddd; border-radius:4px; vertical-align:middle;">
							<button type="button" class="button bpaswc-remove-image-btn" style="vertical-align:middle; margin-left:6px;"><?php echo esc_html__( 'Remove', 'beplus-advanced-swatches-for-woocommerce' ); ?></button>
						</div>
						<button type="button" class="button bpaswc-upload-image-btn"><?php echo esc_html__( 'Upload/Choose Image', 'beplus-advanced-swatches-for-woocommerce' ); ?></button>
					</div>
					<p class="description"><?php echo esc_html__( 'Thumbnail image for Image swatch type.', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
				</td>
			</tr>
			<?php
		}

		if ( $this->supports_tooltip( $type ) ) {
			?>
			<tr class="form-field bpaswc-term-field bpaswc-term-field--tooltip">
				<th scope="row">
					<label for="bpaswc-term-tooltip"><?php echo esc_html__( 'Custom Tooltip Text', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
				</th>
				<td>
					<input type="text" name="<?php echo esc_attr( self::META_TOOLTIP ); ?>" id="bpaswc-term-tooltip" value="<?php echo esc_attr( $tooltip ); ?>" class="regular-text">
					<p class="description"><?php echo esc_html__( 'Leave empty to use the standard term name.', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
				</td>
			</tr>
			<?php
		}
	}

	/**
	 * Save term meta for color, image, and tooltip.
	 *
	 * @param int $term_id Term ID.
	 * @return void
	 */
	public function save_term_meta( int $term_id ): void {
		if ( ! isset( $_POST['bpaswc_term_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['bpaswc_term_meta_nonce'] ) ), 'bpaswc_term_meta_action' ) ) {
			return;
		}

		if ( ! current_user_can( 'manage_product_terms' ) ) {
			return;
		}

		if ( isset( $_POST[ self::META_COLOR ] ) ) {
			$color = sanitize_hex_color( wp_unslash( $_POST[ self::META_COLOR ] ) );
			if ( $color ) {
				update_term_meta( $term_id, self::META_COLOR, $color );
			} else {
				delete_term_meta( $term_id, self::META_COLOR );
			}
		}

		if ( isset( $_POST[ self::META_IMAGE ] ) ) {
			$image_id = absint( $_POST[ self::META_IMAGE ] );
			if ( $image_id > 0 ) {
				update_term_meta( $term_id, self::META_IMAGE, $image_id );
			} else {
				delete_term_meta( $term_id, self::META_IMAGE );
			}
		}

		if ( isset( $_POST[ self::META_TOOLTIP ] ) ) {
			$tooltip = sanitize_text_field( wp_unslash( $_POST[ self::META_TOOLTIP ] ) );
			if ( '' !== $tooltip ) {
				update_term_meta( $term_id, self::META_TOOLTIP, $tooltip );
			} else {
				delete_term_meta( $term_id, self::META_TOOLTIP );
			}
		}
	}

	/**
	 * Add custom column to term list table.
	 *
	 * @param array<string, string> $columns Existing columns.
	 * @return array<string, string>
	 */
	public function add_term_columns( array $columns ): array {
		$new_columns = array();
		foreach ( $columns as $key => $title ) {
			$new_columns[ $key ] = $title;
			if ( 'name' === $key ) {
				$new_columns['bpaswc_preview'] = __( 'Swatch Preview', 'beplus-advanced-swatches-for-woocommerce' );
			}
		}
		return $new_columns;
	}

	/**
	 * Render custom column in term list table.
	 *
	 * @param string $content Existing content.
	 * @param string $column_name Column key.
	 * @param int    $term_id Term ID.
	 * @return string
	 */
	public function render_term_column( string $content, string $column_name, int $term_id ): string {
		if ( 'bpaswc_preview' !== $column_name ) {
			return $content;
		}

		$term = get_term( $term_id );
		$type = ( $term instanceof \WP_Term ) ? $this->get_taxonomy_swatch_type( $term->taxonomy ) : 'select';

		$color    = get_term_meta( $term_id, self::META_COLOR, true );
		$image_id = absint( get_term_meta( $term_id, self::META_IMAGE, true ) );

		$output = '<div style="display:flex; align-items:center; gap:8px;">';

		if ( 'color' === $type && $color ) {
			$output .= sprintf(
				'<span title="%1$s" style="display:inline-block; width:22px; height:22px; border-radius:50%%; background-color:%1$s; border:1px solid #ccc;"></span>',
				esc_attr( $color )
			);
		} elseif ( 'image' === $type && $image_id ) {
			$img_url = wp_get_attachment_image_url( $image_id, 'thumbnail' );
			if ( $img_url ) {
				$output .= sprintf(
					'<img src="%s" alt="" style="width:22px; height:22px; border-radius:3px; object-fit:cover; border:1px solid #ccc;">',
					esc_url( $img_url )
				);
			}
		} elseif ( 'button' === $type && $term instanceof \WP_Term ) {
			$output .= sprintf(
				'<span style="display:inline-block; padding:2px 8px; border:1px solid #ccc; border-radius:3px; font-size:12px;">%s</span>',
				esc_html( $term->name )
			);
		} else {
			$output .= '<span style="color:#999;">—</span>';
		}

		$output .= '</div>';
		return $output;
	}

	/**
	 * Resolved swatch type for an attribute taxonomy.
	 *
	 * Uses the attribute's own type, then the global default.
	 *
	 * @param string $taxonomy Taxonomy name, e.g. pa_color.
	 * @return string color|image|button|select
	 */
	private function get_taxonomy_swatch_type( string $taxonomy ): string {
		$type = AttributeConfig::get_swatch_type_for_taxonomy( $taxonomy );

		return in_array( $type, array( 'color', 'image', 'button', 'select' ), true ) ? $type : 'select';
	}

	/**
	 * Whether this swatch type shows a hover tooltip.
	 *
	 * @param string $type Swatch type slug.
	 * @return bool
	 */
	private function supports_tooltip( string $type ): bool {
		return in_array( $type, array( 'color', 'image', 'button' ), true );
	}
}
