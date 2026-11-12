<?php
/**
 * TermMeta — manage term-level swatch data (color, image attachment ID, tooltip).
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

class TermMeta extends AbstractModule {

	public const META_COLOR   = 'bpaswc_color';
	public const META_COLORS  = 'bpaswc_colors';
	public const META_IMAGE   = 'bpaswc_image';
	public const META_TOOLTIP = 'bpaswc_tooltip';
	public const META_LABEL   = 'bpaswc_label';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'admin_init', array( $this, 'hook_attribute_taxonomies' ) );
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
	 * Render fields in Add New Term form.
	 *
	 * @param string $taxonomy Taxonomy name.
	 * @return void
	 */
	public function render_add_form_fields( string $taxonomy ): void {
		$fields = $this->get_field_visibility( $taxonomy );

		wp_nonce_field( 'bpaswc_term_meta_action', 'bpaswc_term_meta_nonce' );
		?>
		<div class="form-field bpaswc-term-field bpaswc-term-type-note">
			<p class="description"><?php echo esc_html( $this->get_type_note( $fields['label'] ) ); ?></p>
		</div>

		<?php if ( $fields['color'] ) : ?>
		<div class="form-field bpaswc-term-field bpaswc-term-field--color">
			<label for="bpaswc-term-color"><?php echo esc_html__( 'Swatch Color', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
			<input type="text" name="<?php echo esc_attr( self::META_COLOR ); ?>" id="bpaswc-term-color" class="bpaswc-color-picker" value="#000000" data-default-color="#000000">
			<p class="description"><?php echo esc_html__( 'Used by Color swatch type.', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
		</div>
		<?php endif; ?>

		<?php if ( $fields['colors'] ) : ?>
		<div class="form-field bpaswc-term-field bpaswc-term-field--colors">
			<label><?php echo esc_html__( 'Swatch Colors', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
			<div class="bpaswc-colors-repeater" data-min="<?php echo esc_attr( (string) ColorPattern::MIN_COLORS ); ?>" data-max="<?php echo esc_attr( (string) ColorPattern::MAX_COLORS ); ?>">
				<?php $this->render_color_rows( array() ); ?>
				<template class="bpaswc-color-row-template">
					<div class="bpaswc-color-row">
						<input type="text" class="bpaswc-color-picker" name="<?php echo esc_attr( self::META_COLORS ); ?>[]" value="#000000" data-default-color="">
						<button type="button" class="button-link bpaswc-remove-color"><?php echo esc_html__( 'Remove', 'beplus-advanced-swatches-for-woocommerce' ); ?></button>
					</div>
				</template>
			</div>
			<p><button type="button" class="button bpaswc-add-color"><?php echo esc_html__( '+ Add color', 'beplus-advanced-swatches-for-woocommerce' ); ?></button></p>
			<p class="description"><?php echo esc_html__( 'Used by Multi-Color swatch type. Add 2–5 colors; each one becomes a stripe (or dot) in the chosen layout.', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
		</div>
		<?php endif; ?>

		<?php if ( $fields['image'] ) : ?>
		<div class="form-field bpaswc-term-field bpaswc-term-field--image">
			<label><?php echo esc_html__( 'Swatch Image', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
			<div class="bpaswc-term-image-wrapper">
				<input type="hidden" name="<?php echo esc_attr( self::META_IMAGE ); ?>" id="bpaswc-term-image" value="">
				<div class="bpaswc-term-image-preview" style="display:none; margin-bottom:8px;">
					<img src="" alt="" style="max-width:48px; max-height:48px; border:1px solid #ddd; border-radius:4px; vertical-align:middle;">
					<button type="button" class="button bpaswc-remove-image-btn" style="vertical-align:middle; margin-left:6px;"><?php echo esc_html__( 'Remove', 'beplus-advanced-swatches-for-woocommerce' ); ?></button>
				</div>
				<button type="button" class="button bpaswc-upload-image-btn" style="margin-bottom:8px;"><?php echo esc_html__( 'Upload/Choose Image', 'beplus-advanced-swatches-for-woocommerce' ); ?></button>
			</div>
			<p class="description"><?php echo esc_html__( 'Used by Image swatch type.', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
		</div>
		<?php endif; ?>

		<?php if ( $fields['text'] ) : ?>
		<div class="form-field bpaswc-term-field bpaswc-term-field--label">
			<label for="bpaswc-term-label"><?php echo esc_html__( 'Swatch Label', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
			<input type="text" name="<?php echo esc_attr( self::META_LABEL ); ?>" id="bpaswc-term-label" value="">
			<p class="description"><?php echo esc_html__( 'Text shown on the swatch. Leave empty to use the term name.', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
		</div>
		<?php endif; ?>

		<?php if ( $fields['tooltip'] ) : ?>
		<div class="form-field bpaswc-term-field bpaswc-term-field--tooltip">
			<label for="bpaswc-term-tooltip"><?php echo esc_html__( 'Custom Tooltip Text', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
			<input type="text" name="<?php echo esc_attr( self::META_TOOLTIP ); ?>" id="bpaswc-term-tooltip" value="">
			<p class="description"><?php echo esc_html__( 'Leave empty to use the term name.', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
		</div>
		<?php endif; ?>
		<?php
	}

	/**
	 * Render fields in Edit Term form.
	 *
	 * @param \WP_Term $term Current term object.
	 * @param string   $taxonomy Taxonomy slug.
	 * @return void
	 */
	public function render_edit_form_fields( \WP_Term $term, string $taxonomy ): void {
		$fields    = $this->get_field_visibility( $taxonomy );
		$color     = get_term_meta( $term->term_id, self::META_COLOR, true ) ?: '#000000';
		$colors    = ColorPattern::normalize_colors( get_term_meta( $term->term_id, self::META_COLORS, true ) );
		$image_id  = absint( get_term_meta( $term->term_id, self::META_IMAGE, true ) );
		$tooltip   = get_term_meta( $term->term_id, self::META_TOOLTIP, true ) ?: '';
		$label     = get_term_meta( $term->term_id, self::META_LABEL, true ) ?: '';
		$image_url = $image_id ? wp_get_attachment_image_url( $image_id, 'thumbnail' ) : '';

		wp_nonce_field( 'bpaswc_term_meta_action', 'bpaswc_term_meta_nonce' );
		?>
		<tr class="form-field bpaswc-term-field bpaswc-term-type-note">
			<th scope="row"><?php echo esc_html__( 'Swatch Type', 'beplus-advanced-swatches-for-woocommerce' ); ?></th>
			<td>
				<p class="description"><?php echo esc_html( $this->get_type_note( $fields['label'] ) ); ?></p>
			</td>
		</tr>

		<?php if ( $fields['color'] ) : ?>
		<tr class="form-field bpaswc-term-field bpaswc-term-field--color">
			<th scope="row">
				<label for="bpaswc-term-color"><?php echo esc_html__( 'Swatch Color', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
			</th>
			<td>
				<input type="text" name="<?php echo esc_attr( self::META_COLOR ); ?>" id="bpaswc-term-color" class="bpaswc-color-picker" value="<?php echo esc_attr( $color ); ?>" data-default-color="#000000">
				<p class="description"><?php echo esc_html__( 'Used by Color swatch type.', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
			</td>
		</tr>
		<?php endif; ?>

		<?php if ( $fields['colors'] ) : ?>
		<tr class="form-field bpaswc-term-field bpaswc-term-field--colors">
			<th scope="row">
				<label><?php echo esc_html__( 'Swatch Colors', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
			</th>
			<td>
				<div class="bpaswc-colors-repeater" data-min="<?php echo esc_attr( (string) ColorPattern::MIN_COLORS ); ?>" data-max="<?php echo esc_attr( (string) ColorPattern::MAX_COLORS ); ?>">
					<?php $this->render_color_rows( $colors ); ?>
					<template class="bpaswc-color-row-template">
						<div class="bpaswc-color-row">
							<input type="text" class="bpaswc-color-picker" name="<?php echo esc_attr( self::META_COLORS ); ?>[]" value="#000000" data-default-color="">
							<button type="button" class="button-link bpaswc-remove-color"><?php echo esc_html__( 'Remove', 'beplus-advanced-swatches-for-woocommerce' ); ?></button>
						</div>
					</template>
				</div>
				<p><button type="button" class="button bpaswc-add-color"><?php echo esc_html__( '+ Add color', 'beplus-advanced-swatches-for-woocommerce' ); ?></button></p>
				<p class="description"><?php echo esc_html__( 'Used by Multi-Color swatch type. Add 2–5 colors; each one becomes a stripe (or dot) in the chosen layout.', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
			</td>
		</tr>
		<?php endif; ?>

		<?php if ( $fields['image'] ) : ?>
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
					<button type="button" class="button bpaswc-upload-image-btn" style="margin-bottom:8px;"><?php echo esc_html__( 'Upload/Choose Image', 'beplus-advanced-swatches-for-woocommerce' ); ?></button>
				</div>
				<p class="description"><?php echo esc_html__( 'Used by Image swatch type.', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
			</td>
		</tr>
		<?php endif; ?>

		<?php if ( $fields['text'] ) : ?>
		<tr class="form-field bpaswc-term-field bpaswc-term-field--label">
			<th scope="row">
				<label for="bpaswc-term-label"><?php echo esc_html__( 'Swatch Label', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
			</th>
			<td>
				<input type="text" name="<?php echo esc_attr( self::META_LABEL ); ?>" id="bpaswc-term-label" value="<?php echo esc_attr( (string) $label ); ?>" class="regular-text">
				<p class="description"><?php echo esc_html__( 'Text shown on the swatch. Leave empty to use the term name.', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
			</td>
		</tr>
		<?php endif; ?>

		<?php if ( $fields['tooltip'] ) : ?>
		<tr class="form-field bpaswc-term-field bpaswc-term-field--tooltip">
			<th scope="row">
				<label for="bpaswc-term-tooltip"><?php echo esc_html__( 'Custom Tooltip Text', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
			</th>
			<td>
				<input type="text" name="<?php echo esc_attr( self::META_TOOLTIP ); ?>" id="bpaswc-term-tooltip" value="<?php echo esc_attr( $tooltip ); ?>" class="regular-text">
				<p class="description"><?php echo esc_html__( 'Leave empty to use the term name.', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
			</td>
		</tr>
		<?php endif; ?>
		<?php
	}

	/**
	 * Render one color-picker row per saved color.
	 *
	 * When no colors are stored, two empty rows are shown so the admin can
	 * immediately enter a pattern without clicking "Add color".
	 *
	 * @param array<int, string> $colors Saved color list.
	 * @return void
	 */
	private function render_color_rows( array $colors ): void {
		$colors = ColorPattern::normalize_colors( $colors );

		if ( count( $colors ) < ColorPattern::MIN_COLORS ) {
			$colors = array_fill( 0, ColorPattern::MIN_COLORS, '#000000' );
		}

		foreach ( $colors as $color ) {
			printf(
				'<div class="bpaswc-color-row"><input type="text" class="bpaswc-color-picker" name="%1$s[]" value="%2$s" data-default-color=""><button type="button" class="button-link bpaswc-remove-color">%3$s</button></div>',
				esc_attr( self::META_COLORS ),
				esc_attr( $color ),
				esc_html__( 'Remove', 'beplus-advanced-swatches-for-woocommerce' )
			);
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

		if ( isset( $_POST[ self::META_COLORS ] ) ) {
			$raw_colors = wp_unslash( $_POST[ self::META_COLORS ] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized per color by ColorPattern.
			$colors     = ColorPattern::normalize_colors( is_array( $raw_colors ) ? $raw_colors : array() );

			if ( ! empty( $colors ) ) {
				update_term_meta( $term_id, self::META_COLORS, $colors );
			} else {
				delete_term_meta( $term_id, self::META_COLORS );
			}
		}

		if ( isset( $_POST[ self::META_IMAGE ] ) ) {
			$image_id = absint( wp_unslash( $_POST[ self::META_IMAGE ] ) );
			if ( $image_id > 0 ) {
				update_term_meta( $term_id, self::META_IMAGE, $image_id );
			} else {
				delete_term_meta( $term_id, self::META_IMAGE );
			}
		}

		if ( isset( $_POST[ self::META_LABEL ] ) ) {
			$label = sanitize_text_field( wp_unslash( $_POST[ self::META_LABEL ] ) );
			if ( '' !== $label ) {
				update_term_meta( $term_id, self::META_LABEL, $label );
			} else {
				delete_term_meta( $term_id, self::META_LABEL );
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
		$layout = ( $term instanceof \WP_Term )
			? AttributeConfig::get_multicolor_layout_for_taxonomy( $term->taxonomy )
			: ColorPattern::DEFAULT_LAYOUT;

		// Button / Select show the term-level label when one is set.
		$label = (string) get_term_meta( $term_id, self::META_LABEL, true );
		$name  = $term instanceof \WP_Term ? $term->name : '';
		if ( '' !== $label && in_array( $type, array( 'button', 'select' ), true ) ) {
			$name = $label;
		}

		return self::render_preview(
			$type,
			$name,
			(string) get_term_meta( $term_id, self::META_COLOR, true ),
			absint( get_term_meta( $term_id, self::META_IMAGE, true ) ),
			ColorPattern::normalize_colors( get_term_meta( $term_id, self::META_COLORS, true ) ),
			$layout
		);
	}

	/**
	 * Render a swatch preview cell.
	 *
	 * Shared by the attribute-term list column and the read-only Swatch
	 * Overview screen, so both always show the same visual.
	 *
	 * @param string             $type     Resolved swatch type.
	 * @param string             $name     Term name (used by the button/label type).
	 * @param string             $color    Hex color, if any.
	 * @param int                $image_id Attachment id, if any.
	 * @param array<int, string> $colors   Multi-color list, if any.
	 * @param string             $layout   Multi-color layout slug.
	 * @return string Escaped HTML.
	 */
	public static function render_preview( string $type, string $name, string $color, int $image_id, array $colors = array(), string $layout = ColorPattern::DEFAULT_LAYOUT ): string {
		$output = '<div class="bpaswc-preview" style="display:flex; align-items:center; gap:8px;">';

		if ( 'color' === $type && '' !== $color ) {
			$output .= sprintf(
				'<span title="%1$s" style="display:inline-block; width:22px; height:22px; border-radius:50%%; background-color:%1$s; border:1px solid #ccc;"></span>',
				esc_attr( $color )
			);
		} elseif ( 'multicolor' === $type && ! empty( $colors ) ) {
			$colors = ColorPattern::normalize_colors( $colors );
			$base   = (string) reset( $colors );
			$image  = count( $colors ) > 1 ? ColorPattern::build( $colors, $layout ) : '';

			$output .= sprintf(
				'<span title="%1$s" style="display:inline-block; width:22px; height:22px; border-radius:50%%; background-color:%2$s; background-image:%3$s; border:1px solid #ccc;"></span>',
				esc_attr( implode( ', ', $colors ) ),
				esc_attr( $base ),
				esc_attr( $image )
			);
		} elseif ( 'image' === $type && $image_id > 0 ) {
			$img_url = wp_get_attachment_image_url( $image_id, 'thumbnail' );
			if ( $img_url ) {
				$output .= sprintf(
					'<img src="%s" alt="" style="width:22px; height:22px; border-radius:3px; object-fit:cover; border:1px solid #ccc;">',
					esc_url( $img_url )
				);
			}
		} elseif ( 'button' === $type && '' !== $name ) {
			$output .= sprintf(
				'<span style="display:inline-block; padding:2px 8px; border:1px solid #ccc; border-radius:3px; font-size:12px;">%s</span>',
				esc_html( $name )
			);
		} else {
			$output .= '<span style="color:#999;">—</span>';
		}

		$output .= '</div>';
		return $output;
	}

	/**
	 * Determine which swatch fields apply to an attribute's resolved type.
	 *
	 * The resolved type is the attribute's own type (falling back to the global
	 * default), matching what the front end actually renders. Fields the type
	 * does not use are hidden on the term screen so admins are not offered
	 * irrelevant controls (e.g. no color/image for a Button/Label attribute).
	 *
	 * Hidden fields are simply not rendered, so their saved term meta is left
	 * untouched on save (see save_term_meta()) and reappears if the type is
	 * switched back later.
	 *
	 * @param string $taxonomy Taxonomy name (e.g. 'pa_size').
	 * @return array{type:string, label:string, color:bool, colors:bool, image:bool, text:bool, tooltip:bool}
	 */
	private function get_field_visibility( string $taxonomy ): array {
		$type = $this->get_taxonomy_swatch_type( $taxonomy );

		$labels = array(
			'color'      => __( 'Color Swatch', 'beplus-advanced-swatches-for-woocommerce' ),
			'multicolor' => __( 'Multi-Color Swatch', 'beplus-advanced-swatches-for-woocommerce' ),
			'image'      => __( 'Image Swatch', 'beplus-advanced-swatches-for-woocommerce' ),
			'button'     => __( 'Button / Label', 'beplus-advanced-swatches-for-woocommerce' ),
			'select'     => __( 'Select Dropdown', 'beplus-advanced-swatches-for-woocommerce' ),
		);

		return array(
			'type'    => $type,
			'label'   => isset( $labels[ $type ] ) ? $labels[ $type ] : $type,
			'color'   => 'color' === $type,
			'colors'  => 'multicolor' === $type,
			'image'   => 'image' === $type,
			// Button / Label and Select Dropdown render the option text, so they
			// accept a term-level label (a global default for every product).
			'text'    => in_array( $type, array( 'button', 'select' ), true ),
			// Tooltips render on color, multi-color, image, and button swatches only.
			'tooltip' => in_array( $type, array( 'color', 'multicolor', 'image', 'button' ), true ),
		);
	}

	/**
	 * Explanatory note shown above the term swatch fields.
	 *
	 * @param string $label Resolved swatch type label.
	 * @return string
	 */
	private function get_type_note( string $label ): string {
		return sprintf(
			/* translators: %s: swatch type label (e.g. "Button / Label"). */
			__( 'Swatch type: %s. Only the fields used by this type are shown.', 'beplus-advanced-swatches-for-woocommerce' ),
			$label
		);
	}

	/**
	 * Resolved swatch type for an attribute taxonomy.
	 *
	 * Uses the attribute's own type, then the global default.
	 *
	 * @param string $taxonomy Taxonomy name, e.g. pa_color.
	 * @return string color|multicolor|image|button|select
	 */
	private function get_taxonomy_swatch_type( string $taxonomy ): string {
		$type = AttributeConfig::get_swatch_type_for_taxonomy( $taxonomy );

		return in_array( $type, array( 'color', 'multicolor', 'image', 'button', 'select' ), true ) ? $type : 'select';
	}

}
