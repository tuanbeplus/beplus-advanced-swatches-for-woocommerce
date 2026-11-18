<?php
/**
 * ProductEditor — per-product swatch configuration overrides in the product data panel.
 *
 * @package BeplusAdvancedSwatchesForWoocommerce
 * @subpackage Admin
 */

namespace BeplusAdvancedSwatchesForWoocommerce\Admin;

use BeplusAdvancedSwatchesForWoocommerce\Core\AbstractModule;
use BeplusAdvancedSwatchesForWoocommerce\Swatches\ColorPattern;
use BeplusAdvancedSwatchesForWoocommerce\Admin\TermMeta;
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ProductEditor extends AbstractModule {

	public const META_CONFIG = '_bpaswc_swatch_config';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		add_filter( 'woocommerce_product_data_tabs', array( $this, 'add_product_data_tab' ) );
		add_action( 'woocommerce_product_data_panels', array( $this, 'render_product_data_panel' ) );
		add_action( 'woocommerce_process_product_meta', array( $this, 'save_product_meta' ) );
	}

	/**
	 * Add a product data tab.
	 *
	 * @param array<string, mixed> $tabs Existing tabs.
	 * @return array<string, mixed>
	 */
	public function add_product_data_tab( array $tabs ): array {
		$tabs['bpaswc_swatches'] = array(
			'label'    => __( 'Swatches', 'beplus-advanced-swatches-for-woocommerce' ),
			'target'   => 'bpaswc_swatches_panel',
			'class'    => array( 'show_if_variable' ),
			'priority' => 65,
		);
		return $tabs;
	}

	/**
	 * Render the product data panel.
	 *
	 * @return void
	 */
	public function render_product_data_panel(): void {
		global $post;

		$product_id = $post ? absint( $post->ID ) : 0;

		wp_nonce_field( 'bpaswc_save_product_meta', 'bpaswc_product_meta_nonce' );
		?>
		<div id="bpaswc_swatches_panel" class="panel woocommerce_options_panel bpaswc-product-panel">
			<?php
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Markup is escaped within the template.
			echo $this->get_panel_html( $product_id );
			?>
		</div>
		<?php
	}

	/**
	 * Build the inner markup for the Swatches panel.
	 *
	 * Shared by the initial product-page render and the AJAX refresh that runs
	 * after WooCommerce saves the Attributes tab, so the swatch option list
	 * stays in sync with the product's current attributes.
	 *
	 * @param int $product_id Product ID.
	 * @return string Panel inner HTML.
	 */
	public function get_panel_html( int $product_id ): string {
		$product  = $product_id ? wc_get_product( $product_id ) : null;
		$config   = self::get_product_config( $product_id );
		$settings = beplus_advanced_swatches_for_woocommerce_get_settings();

		// Retrieve all variation attributes configured on this product.
		$variation_attributes = array();
		if ( $product ) {
			$attributes = $product->get_attributes();
			if ( is_array( $attributes ) ) {
				foreach ( $attributes as $attr_key => $attr_obj ) {
					if ( $attr_obj instanceof \WC_Product_Attribute && $attr_obj->get_variation() ) {
						$variation_attributes[ $attr_key ] = $attr_obj;
					}
				}
			}
		}

		// Track whether any attribute resolves to the Image type, so the image
		// help notice can be rendered visible on first paint (and after the
		// panel is re-rendered over AJAX) instead of waiting for JS.
		$has_image_type = false;

		ob_start();
		?>
			<?php if ( empty( $variation_attributes ) ) : ?>
				<div class="bpaswc-product-notice bpaswc-product-notice--info">
					<div class="bpaswc-product-notice__icon">
						<span class="dashicons dashicons-info"></span>
					</div>
					<div class="bpaswc-product-notice__body">
						<h4><?php echo esc_html__( 'No Variation Attributes Configured Yet', 'beplus-advanced-swatches-for-woocommerce' ); ?></h4>
						<p><?php echo esc_html__( 'To use swatches and generate variations for this product:', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
						<ol>
							<li><?php echo wp_kses_post( __( 'Click the <strong>Attributes</strong> tab on the left menu.', 'beplus-advanced-swatches-for-woocommerce' ) ); ?></li>
							<li><?php echo wp_kses_post( __( 'Add a global attribute (e.g. <em>Color</em>) OR create a custom attribute specific to this product (e.g. <em>Edition</em>).', 'beplus-advanced-swatches-for-woocommerce' ) ); ?></li>
							<li><?php echo wp_kses_post( __( 'Enter your attribute values separated by <code>|</code> (e.g. <code>Spider-Man | God of War | Camo</code>).', 'beplus-advanced-swatches-for-woocommerce' ) ); ?></li>
							<li><?php echo wp_kses_post( __( 'Make sure <strong>"Used for variations"</strong> is checked.', 'beplus-advanced-swatches-for-woocommerce' ) ); ?></li>
							<li><?php echo wp_kses_post( __( 'Click <strong>Save attributes</strong>. Then return here to configure swatch types and images.', 'beplus-advanced-swatches-for-woocommerce' ) ); ?></li>
						</ol>
					</div>
				</div>
			<?php else : ?>
				<div class="bpaswc-product-attrs">
					<div class="bpaswc-product-attrs__header">
						<h3><?php echo esc_html__( 'Product-specific Attribute & Swatch Configuration', 'beplus-advanced-swatches-for-woocommerce' ); ?></h3>
						<p class="description">
							<?php echo esc_html__( 'Choose the swatch type for each variation attribute below. Image swatches automatically use each variation’s image when no custom swatch image is set.', 'beplus-advanced-swatches-for-woocommerce' ); ?>
						</p>
					</div>

					<?php
					$saved_attrs = $config['attributes'] ?? array();

					foreach ( $variation_attributes as $attr_name => $attr_obj ) :
						$attr_label    = wc_attribute_label( $attr_name, $product );
						$attr_key      = sanitize_title( $attr_name );
						$saved_attr    = $saved_attrs[ $attr_name ] ?? $saved_attrs[ $attr_key ] ?? array();
						$current_type     = $saved_attr['type'] ?? 'default';
						$current_shape    = $saved_attr['shape'] ?? 'default';
						$current_width    = absint( $saved_attr['size_width'] ?? $saved_attr['size'] ?? 0 );
						$current_height   = absint( $saved_attr['size_height'] ?? $saved_attr['size'] ?? 0 );

						// Size falls back to the attribute setting, then the global
						// size — show each inherited dimension as the input hint.
						$inherited_size   = $attr_obj->is_taxonomy()
							? AttributeConfig::get_swatch_size_for_taxonomy( $attr_name )
							: array(
								'width'  => 0,
								'height' => 0,
							);

						// The "Override swatch settings" toggle only applies to a
						// global (taxonomy) attribute: its primary setup lives on the
						// attribute / term screens, so the product needs an opt-in to
						// override it. A custom product attribute exists only on this
						// product, so the card is always open (and always saved as
						// overridden) — there is nothing to opt in to.
						$is_global_attr   = $attr_obj->is_taxonomy();
						$override_terms   = $is_global_attr ? ! empty( $saved_attr['override_terms'] ) : true;
						$attr_layout     = $attr_obj->is_taxonomy()
							? AttributeConfig::get_multicolor_layout_for_taxonomy( $attr_name )
							: ColorPattern::normalize_layout( (string) ( $settings['multicolor_layout'] ?? ColorPattern::DEFAULT_LAYOUT ) );

						// Loop visibility: product override wins, otherwise inherit
						// the attribute (taxonomy) setting, defaulting to visible.
						if ( array_key_exists( 'loop', $saved_attr ) ) {
							$loop_visible = ( 'no' !== $saved_attr['loop'] );
						} elseif ( $attr_obj->is_taxonomy() ) {
							$loop_visible = AttributeConfig::is_loop_visible_for_taxonomy( $attr_name );
						} else {
							$loop_visible = true;
						}

						// Resolve the inherited type (attribute taxonomy → global
						// setting) separately from the product override, so the
						// admin script can restore it when "Inherit Default" is
						// selected again after choosing another type.
						$inherited_type = $attr_obj->is_taxonomy()
							? AttributeConfig::get_swatch_type_for_taxonomy( $attr_name )
							: (string) ( $settings['swatch_default_type'] ?? 'select' );
						if ( ! in_array( $inherited_type, array( 'image', 'color', 'multicolor', 'button', 'select' ), true ) ) {
							$inherited_type = 'select';
						}

						// Resolve the effective swatch type so the correct column shows on load.
						$effective_type = ( 'default' === $current_type ) ? $inherited_type : $current_type;
						if ( ! in_array( $effective_type, array( 'image', 'color', 'multicolor', 'button', 'select' ), true ) ) {
							$effective_type = 'select';
						}
						if ( 'image' === $effective_type ) {
							$has_image_type = true;
						}

						// Resolve options for this attribute. For global attributes we
						// also collect the term-level label (the site-wide default for
						// text types), so the input placeholder shows what the option
						// will render as when the product override is left empty.
						$options     = array();
						$term_labels = array();
						if ( $attr_obj->is_taxonomy() ) {
							$terms = $attr_obj->get_terms();
							if ( is_array( $terms ) ) {
								foreach ( $terms as $term ) {
									$options[ $term->slug ] = $term->name;
									$term_labels[ $term->slug ] = (string) get_term_meta( $term->term_id, TermMeta::META_LABEL, true );
								}
							}
						} else {
							$raw_options = $attr_obj->get_options();
							if ( is_array( $raw_options ) ) {
								foreach ( $raw_options as $opt ) {
									$opt = trim( (string) $opt );
									if ( '' !== $opt ) {
										$options[ $opt ] = $opt;
									}
								}
							}
						}
						?>
						<div class="bpaswc-attr-card<?php echo $override_terms ? ' bpaswc-override-on' : ''; ?>" data-bpaswc-effective="<?php echo esc_attr( $effective_type ); ?>" data-bpaswc-inherited="<?php echo esc_attr( $inherited_type ); ?>">
							<div class="bpaswc-attr-card__title">
								<strong><?php echo esc_html( $attr_label ); ?></strong>
								<?php if ( $is_global_attr ) : ?>
								<label class="bpaswc-attr-card__override-label" for="bpaswc-attr-override-<?php echo esc_attr( $attr_key ); ?>" title="<?php echo esc_attr__( 'Open this card to override the global swatch settings (type, shape, size, loop visibility and per-option image / color / label) for this product only.', 'beplus-advanced-swatches-for-woocommerce' ); ?>">
									<input type="checkbox" id="bpaswc-attr-override-<?php echo esc_attr( $attr_key ); ?>" class="bpaswc-override-terms-toggle" name="bpaswc_product_attrs[<?php echo esc_attr( $attr_name ); ?>][override_terms]" value="1" <?php checked( $override_terms ); ?>>
									<span><?php echo esc_html__( 'Override swatch settings for this attribute', 'beplus-advanced-swatches-for-woocommerce' ); ?></span>
								</label>
								<?php else : ?>
								<input type="hidden" name="bpaswc_product_attrs[<?php echo esc_attr( $attr_name ); ?>][override_terms]" value="1">
								<?php endif; ?>
								<span class="bpaswc-attr-card__badge">
									<?php echo $attr_obj->is_taxonomy() ? esc_html__( 'Global Attribute', 'beplus-advanced-swatches-for-woocommerce' ) : esc_html__( 'Custom Product Attribute', 'beplus-advanced-swatches-for-woocommerce' ); ?>
								</span>
							</div>

							<div class="bpaswc-attr-card__controls">
								<div class="bpaswc-attr-card__control">
									<label for="bpaswc-attr-type-<?php echo esc_attr( $attr_key ); ?>"><?php echo esc_html__( 'Swatch Type', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
									<select id="bpaswc-attr-type-<?php echo esc_attr( $attr_key ); ?>" class="bpaswc-attr-type" name="bpaswc_product_attrs[<?php echo esc_attr( $attr_name ); ?>][type]">
										<option value="default" <?php selected( 'default', $current_type ); ?>><?php echo esc_html__( 'Inherit Default', 'beplus-advanced-swatches-for-woocommerce' ); ?></option>
										<option value="image" <?php selected( 'image', $current_type ); ?>><?php echo esc_html__( 'Image Swatch', 'beplus-advanced-swatches-for-woocommerce' ); ?></option>
										<option value="color" <?php selected( 'color', $current_type ); ?>><?php echo esc_html__( 'Color Swatch', 'beplus-advanced-swatches-for-woocommerce' ); ?></option>
										<option value="multicolor" <?php selected( 'multicolor', $current_type ); ?>><?php echo esc_html__( 'Multi-Color Swatch', 'beplus-advanced-swatches-for-woocommerce' ); ?></option>
										<option value="button" <?php selected( 'button', $current_type ); ?>><?php echo esc_html__( 'Button / Label', 'beplus-advanced-swatches-for-woocommerce' ); ?></option>
										<option value="select" <?php selected( 'select', $current_type ); ?>><?php echo esc_html__( 'Select Dropdown', 'beplus-advanced-swatches-for-woocommerce' ); ?></option>
									</select>
								</div>
								<div class="bpaswc-attr-card__control">
									<label for="bpaswc-attr-shape-<?php echo esc_attr( $attr_key ); ?>"><?php echo esc_html__( 'Swatch Shape', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
									<select id="bpaswc-attr-shape-<?php echo esc_attr( $attr_key ); ?>" name="bpaswc_product_attrs[<?php echo esc_attr( $attr_name ); ?>][shape]">
										<option value="default" <?php selected( 'default', $current_shape ); ?>><?php echo esc_html__( 'Inherit Default', 'beplus-advanced-swatches-for-woocommerce' ); ?></option>
										<option value="round" <?php selected( 'round', $current_shape ); ?>><?php echo esc_html__( 'Round', 'beplus-advanced-swatches-for-woocommerce' ); ?></option>
										<option value="square" <?php selected( 'square', $current_shape ); ?>><?php echo esc_html__( 'Square', 'beplus-advanced-swatches-for-woocommerce' ); ?></option>
										<option value="rounded" <?php selected( 'rounded', $current_shape ); ?>><?php echo esc_html__( 'Rounded Corner', 'beplus-advanced-swatches-for-woocommerce' ); ?></option>
									</select>
								</div>
								<div class="bpaswc-attr-card__control">
									<label><?php echo esc_html__( 'Swatch Size', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
									<input type="number" id="bpaswc-attr-size-w-<?php echo esc_attr( $attr_key ); ?>" name="bpaswc_product_attrs[<?php echo esc_attr( $attr_name ); ?>][size_width]" value="<?php echo esc_attr( $current_width ? (string) $current_width : '' ); ?>" min="1" step="1" class="small-text" placeholder="<?php echo esc_attr( absint( $inherited_size['width'] ) > 0 ? (string) absint( $inherited_size['width'] ) : __( 'Inherit', 'beplus-advanced-swatches-for-woocommerce' ) ); ?>">
									<span aria-hidden="true">×</span>
									<input type="number" id="bpaswc-attr-size-h-<?php echo esc_attr( $attr_key ); ?>" name="bpaswc_product_attrs[<?php echo esc_attr( $attr_name ); ?>][size_height]" value="<?php echo esc_attr( $current_height ? (string) $current_height : '' ); ?>" min="1" step="1" class="small-text" placeholder="<?php echo esc_attr( absint( $inherited_size['height'] ) > 0 ? (string) absint( $inherited_size['height'] ) : __( 'Inherit', 'beplus-advanced-swatches-for-woocommerce' ) ); ?>">
									<span class="bpaswc-unit">px</span>
								</div>
								<div class="bpaswc-attr-card__control bpaswc-attr-card__control--checkbox">
									<input type="checkbox" id="bpaswc-attr-loop-<?php echo esc_attr( $attr_key ); ?>" name="bpaswc_product_attrs[<?php echo esc_attr( $attr_name ); ?>][loop]" value="1" <?php checked( $loop_visible ); ?>>
									<label for="bpaswc-attr-loop-<?php echo esc_attr( $attr_key ); ?>"><?php echo esc_html__( 'Display in the Products Archive / Loop', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
								</div>
							</div>

							<?php if ( ! empty( $options ) ) : ?>
								<table class="widefat bpaswc-terms-table">
									<thead>
										<tr>
											<th><?php echo esc_html__( 'Option / Value', 'beplus-advanced-swatches-for-woocommerce' ); ?></th>
											<th class="bpaswc-col bpaswc-col--label"><?php echo esc_html__( 'Swatch Label', 'beplus-advanced-swatches-for-woocommerce' ); ?></th>
											<th class="bpaswc-col bpaswc-col--image"><?php echo esc_html__( 'Swatch Image', 'beplus-advanced-swatches-for-woocommerce' ); ?></th>
											<th class="bpaswc-col bpaswc-col--color"><?php echo esc_html__( 'Swatch Color', 'beplus-advanced-swatches-for-woocommerce' ); ?></th>
											<th class="bpaswc-col bpaswc-col--multicolor"><?php echo esc_html__( 'Swatch Colors', 'beplus-advanced-swatches-for-woocommerce' ); ?></th>
										</tr>
									</thead>
									<tbody>
										<?php
										foreach ( $options as $opt_slug => $opt_name ) :
											$opt_key   = sanitize_title( $opt_slug );
											$term_data = $saved_attr['terms'][ $opt_slug ] ?? $saved_attr['terms'][ $opt_key ] ?? array();
											$image_id  = absint( $term_data['image_id'] ?? 0 );
											$image_url = $image_id ? (string) wp_get_attachment_image_url( $image_id, 'woocommerce_thumbnail' ) : ( $term_data['image_url'] ?? '' );
											$color     = $term_data['color'] ?? '';
											$label     = (string) ( $term_data['label'] ?? '' );
											$label_hint = $term_labels[ $opt_slug ] ?? '';
											$colors    = ColorPattern::normalize_colors( $term_data['colors'] ?? array() );
											$base      = ! empty( $colors ) ? $colors[0] : '';
											$gradient  = count( $colors ) > 1 ? ColorPattern::build( $colors, $attr_layout ) : '';
											?>
											<tr>
												<td class="bpaswc-term-name">
													<strong><?php echo esc_html( $opt_name ); ?></strong>
												</td>
												<td class="bpaswc-col bpaswc-col--label">
													<input type="text" class="bpaswc-term-label" name="bpaswc_product_attrs[<?php echo esc_attr( $attr_name ); ?>][terms][<?php echo esc_attr( $opt_slug ); ?>][label]" value="<?php echo esc_attr( $label ); ?>" placeholder="<?php echo esc_attr( '' !== $label_hint ? $label_hint : $opt_name ); ?>" autocomplete="off">
												</td>
												<td class="bpaswc-col bpaswc-col--image">
													<div class="bpaswc-term-media">
														<span class="bpaswc-term-media__preview" style="<?php echo $image_url ? '' : 'display:none;'; ?>">
															<img src="<?php echo esc_url( $image_url ); ?>" alt="">
														</span>
														<span class="bpaswc-term-media__actions">
															<input type="hidden" class="bpaswc-term-media__id" name="bpaswc_product_attrs[<?php echo esc_attr( $attr_name ); ?>][terms][<?php echo esc_attr( $opt_slug ); ?>][image_id]" value="<?php echo esc_attr( $image_id ? (string) $image_id : '' ); ?>">
															<input type="hidden" class="bpaswc-term-media__url" name="bpaswc_product_attrs[<?php echo esc_attr( $attr_name ); ?>][terms][<?php echo esc_attr( $opt_slug ); ?>][image_url]" value="<?php echo esc_url( $image_url ); ?>">
															<button type="button" class="button button-small bpaswc-product-upload-btn">
																<?php echo $image_url ? esc_html__( 'Change', 'beplus-advanced-swatches-for-woocommerce' ) : esc_html__( 'Upload Image', 'beplus-advanced-swatches-for-woocommerce' ); ?>
															</button>
															<button type="button" class="button button-small bpaswc-product-remove-btn" style="<?php echo $image_url ? '' : 'display:none;'; ?>">
																<?php echo esc_html__( 'Remove', 'beplus-advanced-swatches-for-woocommerce' ); ?>
															</button>
														</span>
													</div>
												</td>
												<td class="bpaswc-col bpaswc-col--color">
													<input type="text" class="bpaswc-color-picker" name="bpaswc_product_attrs[<?php echo esc_attr( $attr_name ); ?>][terms][<?php echo esc_attr( $opt_slug ); ?>][color]" value="<?php echo esc_attr( $color ); ?>" data-default-color="">
												</td>
												<td class="bpaswc-col bpaswc-col--multicolor">
													<div class="bpaswc-multicolor-cell">
														<div class="bpaswc-colors-repeater bpaswc-colors-repeater--product"
															data-min="0"
															data-max="<?php echo esc_attr( (string) ColorPattern::MAX_COLORS ); ?>">
															<?php
															$seed = $colors;
															foreach ( $seed as $hex ) :
															?>
															<div class="bpaswc-color-row">
																<input type="text" class="bpaswc-color-picker"
																	name="bpaswc_product_attrs[<?php echo esc_attr( $attr_name ); ?>][terms][<?php echo esc_attr( $opt_slug ); ?>][colors][]"
																	value="<?php echo esc_attr( $hex ); ?>"
																	data-default-color="">
																<button type="button" class="button-link bpaswc-remove-color">
																	<?php echo esc_html__( 'Remove', 'beplus-advanced-swatches-for-woocommerce' ); ?>
																</button>
															</div>
															<?php endforeach; ?>
															<template class="bpaswc-color-row-template">
																<div class="bpaswc-color-row">
																	<input type="text" class="bpaswc-color-picker"
																		name="bpaswc_product_attrs[<?php echo esc_attr( $attr_name ); ?>][terms][<?php echo esc_attr( $opt_slug ); ?>][colors][]"
																		value="#000000"
																		data-default-color="">
																	<button type="button" class="button-link bpaswc-remove-color">
																		<?php echo esc_html__( 'Remove', 'beplus-advanced-swatches-for-woocommerce' ); ?>
																	</button>
																</div>
															</template>
														</div>
														<p class="bpaswc-multicolor-actions">
															<button type="button" class="button button-small bpaswc-add-color">
																<?php echo esc_html__( '+ Add color', 'beplus-advanced-swatches-for-woocommerce' ); ?>
															</button>
															<span class="bpaswc-multicolor-preview"
																style="background-color:<?php echo esc_attr( $base ); ?>; background-image:<?php echo esc_attr( $gradient ); ?>;"
																aria-hidden="true"></span>
														</p>
													</div>
												</td>
											</tr>
										<?php endforeach; ?>
									</tbody>
								</table>
							<?php endif; ?>
						</div>
					<?php endforeach; ?>

					<div class="bpaswc-product-actions">
						<button type="button" class="button button-primary bpaswc-save-swatches-btn">
							<?php echo esc_html__( 'Save Swatches', 'beplus-advanced-swatches-for-woocommerce' ); ?>
						</button>
						<span class="bpaswc-save-swatches-status" role="status" aria-live="polite"></span>
					</div>
				</div>
			<?php endif; ?>

			<div class="bpaswc-product-notice bpaswc-product-notice--tip" data-bpaswc-tip="image" style="<?php echo $has_image_type ? '' : 'display:none;'; ?>">
				<div class="bpaswc-product-notice__icon">
					<span class="dashicons dashicons-lightbulb"></span>
				</div>
				<div class="bpaswc-product-notice__body">
					<h4><?php echo esc_html__( 'Tip: Swatch Image vs. Product Image', 'beplus-advanced-swatches-for-woocommerce' ); ?></h4>
					<p><?php echo esc_html__( 'For image swatches, the plugin displays an image in this priority order:', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
					<ol>
						<li><?php echo wp_kses_post( __( '<strong>Swatch image</strong> — the image you set for each option in the table above (highest priority).', 'beplus-advanced-swatches-for-woocommerce' ) ); ?></li>
						<li><?php echo wp_kses_post( __( '<strong>Variation image</strong> — the image assigned to the matching variation.', 'beplus-advanced-swatches-for-woocommerce' ) ); ?></li>
						<li><?php echo wp_kses_post( __( '<strong>Product featured image</strong> — used only when neither a swatch nor variation image exists.', 'beplus-advanced-swatches-for-woocommerce' ) ); ?></li>
					</ol>
					<p class="description"><?php echo esc_html__( 'Set a swatch image for every option to keep swatches consistent, even before variations are generated.', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
				</div>
			</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Save product-level swatch configuration.
	 *
	 * @param int $product_id Product ID.
	 * @return void
	 */
	public function save_product_meta( int $product_id ): void {
		if ( ! isset( $_POST['bpaswc_product_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['bpaswc_product_meta_nonce'] ) ), 'bpaswc_save_product_meta' ) ) {
			return;
		}

		if ( ! current_user_can( 'edit_product', $product_id ) ) {
			return;
		}

		$raw_attrs = array();
		if ( isset( $_POST['bpaswc_product_attrs'] ) && is_array( $_POST['bpaswc_product_attrs'] ) ) {
			$raw_attrs = wp_unslash( $_POST['bpaswc_product_attrs'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		}

		$this->persist_swatch_config( $product_id, (array) $raw_attrs );
	}

	/**
	 * Validate and persist the product swatch configuration.
	 *
	 * Shared by the product meta-box save routine and the REST endpoint that
	 * powers the Swatches tab's AJAX save, so both stay in sync.
	 *
	 * @param int                  $product_id Product ID.
	 * @param array<string, mixed> $raw_attrs  Raw `bpaswc_product_attrs` payload (already unslashed).
	 * @return array<string, mixed> Saved config array (empty when the config was cleared).
	 */
	public function persist_swatch_config( int $product_id, array $raw_attrs ): array {
		$valid_types  = array( 'default', 'color', 'multicolor', 'image', 'button', 'select' );
		$valid_shapes = array( 'default', 'round', 'square', 'rounded' );

		$attributes_data = array();
		if ( ! empty( $raw_attrs ) ) {
			foreach ( $raw_attrs as $attr_name => $attr_payload ) {
				if ( ! is_array( $attr_payload ) ) {
					continue;
				}

				$attr_clean = sanitize_text_field( (string) $attr_name );
				$raw_type   = isset( $attr_payload['type'] ) && is_string( $attr_payload['type'] ) ? $attr_payload['type'] : '';
				$raw_shape  = isset( $attr_payload['shape'] ) && is_string( $attr_payload['shape'] ) ? $attr_payload['shape'] : '';

				$attr_type = in_array( $raw_type, $valid_types, true )
					? sanitize_text_field( $raw_type )
					: 'default';
				$attr_shape = in_array( $raw_shape, $valid_shapes, true )
					? sanitize_text_field( $raw_shape )
					: 'default';

				// Optional per-attribute size in px, per dimension
				// (0 = inherit that dimension from the attribute / global size).
				$attr_size_width  = isset( $attr_payload['size_width'] ) ? absint( $attr_payload['size_width'] ) : 0;
				$attr_size_height = isset( $attr_payload['size_height'] ) ? absint( $attr_payload['size_height'] ) : 0;
				if ( $attr_size_width < 1 ) {
					$attr_size_width = 0;
				}
				if ( $attr_size_height < 1 ) {
					$attr_size_height = 0;
				}

				// Per-product loop visibility for this attribute (checked = yes).
				$attr_loop = isset( $attr_payload['loop'] ) ? 'yes' : 'no';

				// Whether per-option data (image/color/colors) may be edited for
				// types whose terms table is normally hidden (button/select).
				$attr_override_terms = ! empty( $attr_payload['override_terms'] ) ? '1' : '0';

				$terms_data = array();
				if ( ! empty( $attr_payload['terms'] ) && is_array( $attr_payload['terms'] ) ) {
					foreach ( $attr_payload['terms'] as $term_slug => $term_payload ) {
						if ( ! is_array( $term_payload ) ) {
							continue;
						}

						$slug_clean = sanitize_text_field( (string) $term_slug );
						$raw_color  = isset( $term_payload['color'] ) && is_string( $term_payload['color'] ) ? $term_payload['color'] : '';
						$color      = sanitize_hex_color( $raw_color ) ?: '';
						$raw_colors = $term_payload['colors'] ?? array();
						$colors     = ColorPattern::normalize_colors( is_array( $raw_colors ) || is_string( $raw_colors ) ? $raw_colors : array() );
						$image_id   = isset( $term_payload['image_id'] ) ? absint( $term_payload['image_id'] ) : 0;
						$image_url  = isset( $term_payload['image_url'] ) ? esc_url_raw( (string) $term_payload['image_url'] ) : '';
						$label      = isset( $term_payload['label'] ) ? sanitize_text_field( (string) $term_payload['label'] ) : '';

						$terms_data[ $slug_clean ] = array(
							'image_id'  => $image_id,
							'image_url' => $image_url,
							'color'     => $color,
							'colors'    => $colors,
							'label'     => $label,
						);
					}
				}

				$attributes_data[ $attr_clean ] = array(
					'type'           => $attr_type,
					'shape'          => $attr_shape,
					'size_width'     => $attr_size_width,
					'size_height'    => $attr_size_height,
					'loop'           => $attr_loop,
					'override_terms' => $attr_override_terms,
					'terms'          => $terms_data,
				);
			}
		}

		// Nothing meaningful to store — clear any previous config.
		if ( empty( $attributes_data ) ) {
			delete_post_meta( $product_id, self::META_CONFIG );
			return array();
		}

		// Only per-attribute configuration is persisted. The former top-level
		// product-wide override keys (`override`/`type`/`shape`/`tooltip`) were
		// never writable from the UI and never read, so they are no longer
		// stored (see SwatchDataProvider::resolve_type()/resolve_shape()).
		$config = array(
			'attributes' => $attributes_data,
		);

		update_post_meta( $product_id, self::META_CONFIG, $config );

		return $config;
	}

	/**
	 * Get product swatch config array.
	 *
	 * Static so the front-end data provider (and any integrator) can read the
	 * same config through a single source of truth.
	 *
	 * @param int $product_id Product ID.
	 * @return array<string, mixed>
	 */
	public static function get_product_config( int $product_id ): array {
		$config = get_post_meta( $product_id, self::META_CONFIG, true );
		return is_array( $config ) ? $config : array();
	}
}
