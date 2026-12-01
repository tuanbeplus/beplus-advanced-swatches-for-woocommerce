<?php
/**
 * LoopTab — Product Loop tab card.
 *
 * Extracted from SettingsRegistry so each tab can be read and edited on its own.
 *
 * @package BeplusAdvancedSwatchesForWoocommerce
 * @subpackage Settings\Tabs
 */

namespace BeplusAdvancedSwatchesForWoocommerce\Settings\Tabs;

use BeplusAdvancedSwatchesForWoocommerce\Settings\SettingsRegistry;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders the Loop tab panels.
 */
class LoopTab {

	/**
	 * Render Product Loop Card.
	 *
	 * @param array<string, mixed> $settings Settings array.
	 * @return void
	 */
	public static function render( array $settings ): void {
		$enable_loop   = ! empty( $settings['enable_loop'] );
		$loop_pos      = $settings['loop_position'] ?? 'after_title';
		$loop_limit    = absint( $settings['loop_swatch_limit'] ?? 0 );
		$loop_width    = absint( $settings['loop_swatch_width'] ?? 32 );
		$loop_height   = absint( $settings['loop_swatch_height'] ?? 32 );
		$more_text     = $settings['loop_more_text'] ?? '+{count} more';
		$show_label    = ! empty( $settings['loop_show_label'] );
		$image_swap    = ! empty( $settings['loop_image_swap'] );
		$lazy_load     = ! empty( $settings['loop_lazy_load'] );
		?>
		<div class="bpaswc-settings__card">
			<div class="bpaswc-settings__card-header">
				<h2 class="bpaswc-settings__card-title"><?php echo esc_html__( 'Product Loop & Catalog Settings', 'beplus-advanced-swatches-for-woocommerce' ); ?></h2>
				<p class="bpaswc-settings__card-desc"><?php echo esc_html__( 'Display interactive variation swatches inside shop, category, and archive product cards.', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
			</div>

			<table class="form-table" role="presentation">
				<tbody>
					<tr>
						<th scope="row"><?php echo esc_html__( 'Enable on Product Loop', 'beplus-advanced-swatches-for-woocommerce' ); ?></th>
						<td>
							<label class="bpaswc-switch">
								<input type="checkbox" name="<?php echo esc_attr( SettingsRegistry::OPTION_KEY ); ?>[enable_loop]" value="1" <?php checked( $enable_loop ); ?> class="bpaswc-toggle__input">
								<span class="bpaswc-switch__slider"></span>
							</label>
							<span class="bpaswc-switch__label"><?php echo esc_html__( 'Display swatches inside shop/archive product cards', 'beplus-advanced-swatches-for-woocommerce' ); ?></span>
						</td>
					</tr>
					<tr class="bpaswc-loop-field" style="<?php echo $enable_loop ? '' : 'display:none;'; ?>">
						<th scope="row">
							<label for="bpaswc-loop-position"><?php echo esc_html__( 'Position in Product Card', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
						</th>
						<td>
							<select id="bpaswc-loop-position" name="<?php echo esc_attr( SettingsRegistry::OPTION_KEY ); ?>[loop_position]">
								<option value="before_title" <?php selected( 'before_title', $loop_pos ); ?>><?php echo esc_html__( 'Before Product Title', 'beplus-advanced-swatches-for-woocommerce' ); ?></option>
								<option value="after_title" <?php selected( 'after_title', $loop_pos ); ?>><?php echo esc_html__( 'After Product Title', 'beplus-advanced-swatches-for-woocommerce' ); ?></option>
								<option value="after_price" <?php selected( 'after_price', $loop_pos ); ?>><?php echo esc_html__( 'After Price', 'beplus-advanced-swatches-for-woocommerce' ); ?></option>
								<option value="after_rating" <?php selected( 'after_rating', $loop_pos ); ?>><?php echo esc_html__( 'After Rating', 'beplus-advanced-swatches-for-woocommerce' ); ?></option>
								<option value="after_add_to_cart" <?php selected( 'after_add_to_cart', $loop_pos ); ?>><?php echo esc_html__( 'After Add to Cart Button', 'beplus-advanced-swatches-for-woocommerce' ); ?></option>
							</select>
							<p class="description"><?php echo esc_html__( 'Choose where the swatches should be injected within each product card.', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
						</td>
					</tr>
					<tr class="bpaswc-loop-field" style="<?php echo $enable_loop ? '' : 'display:none;'; ?>">
						<th scope="row">
							<label for="bpaswc-loop-width"><?php echo esc_html__( 'Swatch Size (Width × Height)', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
						</th>
						<td>
							<input type="number" id="bpaswc-loop-width" name="<?php echo esc_attr( SettingsRegistry::OPTION_KEY ); ?>[loop_swatch_width]" value="<?php echo esc_attr( (string) $loop_width ); ?>" min="1" step="1" class="small-text">
							<span aria-hidden="true"> × </span>
							<input type="number" id="bpaswc-loop-height" name="<?php echo esc_attr( SettingsRegistry::OPTION_KEY ); ?>[loop_swatch_height]" value="<?php echo esc_attr( (string) $loop_height ); ?>" min="1" step="1" class="small-text">
							<span><?php echo esc_html__( 'px', 'beplus-advanced-swatches-for-woocommerce' ); ?></span>
							<p class="description"><?php echo esc_html__( 'Size of each swatch on shop / archive cards. Independent from the single-product size; a non-square size turns round swatches into ovals, and buttons keep their content width using the width as a minimum.', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
						</td>
					</tr>
					<tr class="bpaswc-loop-field" style="<?php echo $enable_loop ? '' : 'display:none;'; ?>">
						<th scope="row">
							<label for="bpaswc-loop-limit"><?php echo esc_html__( 'Max Swatches in Loop', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
						</th>
						<td>
							<input type="number" id="bpaswc-loop-limit" name="<?php echo esc_attr( SettingsRegistry::OPTION_KEY ); ?>[loop_swatch_limit]" value="<?php echo esc_attr( (string) $loop_limit ); ?>" min="0" max="20" class="small-text">
							<p class="description"><?php echo esc_html__( 'Maximum swatches shown per item in loop. Set 0 to display all swatches.', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
						</td>
					</tr>
					<tr class="bpaswc-loop-field" style="<?php echo $enable_loop ? '' : 'display:none;'; ?>">
						<th scope="row">
							<label for="bpaswc-more-text"><?php echo esc_html__( 'More Swatches Indicator Text', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
						</th>
						<td>
							<input type="text" id="bpaswc-more-text" name="<?php echo esc_attr( SettingsRegistry::OPTION_KEY ); ?>[loop_more_text]" value="<?php echo esc_attr( $more_text ); ?>" class="regular-text">
							<p class="description"><?php echo esc_html__( 'Use {count} as placeholder for remaining swatches (e.g., "+{count} more").', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
						</td>
					</tr>
					<tr class="bpaswc-loop-field" style="<?php echo $enable_loop ? '' : 'display:none;'; ?>">
						<th scope="row"><?php echo esc_html__( 'Show Attribute Label', 'beplus-advanced-swatches-for-woocommerce' ); ?></th>
						<td>
							<label class="bpaswc-switch">
								<input type="checkbox" name="<?php echo esc_attr( SettingsRegistry::OPTION_KEY ); ?>[loop_show_label]" value="1" <?php checked( $show_label ); ?>>
								<span class="bpaswc-switch__slider"></span>
							</label>
							<span class="bpaswc-switch__label"><?php echo esc_html__( 'Display the attribute name above each swatch group in product cards', 'beplus-advanced-swatches-for-woocommerce' ); ?></span>
						</td>
					</tr>
					<tr class="bpaswc-loop-field" style="<?php echo $enable_loop ? '' : 'display:none;'; ?>">
						<th scope="row"><?php echo esc_html__( 'Swap Image on Click', 'beplus-advanced-swatches-for-woocommerce' ); ?></th>
						<td>
							<label class="bpaswc-switch">
								<input type="checkbox" name="<?php echo esc_attr( SettingsRegistry::OPTION_KEY ); ?>[loop_image_swap]" value="1" <?php checked( $image_swap ); ?>>
								<span class="bpaswc-switch__slider"></span>
							</label>
							<span class="bpaswc-switch__label"><?php echo esc_html__( 'Swap the loop product thumbnail to the matching variation image when a swatch is clicked', 'beplus-advanced-swatches-for-woocommerce' ); ?></span>
						</td>
					</tr>
					<tr class="bpaswc-loop-field" style="<?php echo $enable_loop ? '' : 'display:none;'; ?>">
						<th scope="row"><?php echo esc_html__( 'Lazy Load Swatch Images', 'beplus-advanced-swatches-for-woocommerce' ); ?></th>
						<td>
							<label class="bpaswc-switch">
								<input type="checkbox" name="<?php echo esc_attr( SettingsRegistry::OPTION_KEY ); ?>[loop_lazy_load]" value="1" <?php checked( $lazy_load ); ?>>
								<span class="bpaswc-switch__slider"></span>
							</label>
							<span class="bpaswc-switch__label"><?php echo esc_html__( 'Add loading="lazy" attribute to image swatches in loops to improve page load speed', 'beplus-advanced-swatches-for-woocommerce' ); ?></span>
						</td>
					</tr>
				</tbody>
			</table>
		</div>
		<?php
	}
}
