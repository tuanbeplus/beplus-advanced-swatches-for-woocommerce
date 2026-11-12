<?php
/**
 * StylingTab — Styling tab cards (selection, spacing, colors, fonts).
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
 * Renders the Styling tab panels.
 */
class StylingTab {

	/**
	 * Render Styling Settings Card.
	 *
	 * @param array<string, mixed> $settings Settings array.
	 * @return void
	 */
	public static function render( array $settings ): void {
		$border_color   = $settings['selected_border_color'] ?? '#000000';
		$border_width   = absint( $settings['selected_border_width'] ?? 2 );
		$sel_style      = $settings['selected_style'] ?? 'border';
		$ring_color     = $settings['selected_ring_color'] ?? '#000000';
		$gap_between    = absint( $settings['spacing_between'] ?? 8 );
		$gap_group      = absint( $settings['spacing_group'] ?? 16 );
		$colors         = $settings['colors'] ?? array();
		$custom_css     = $settings['custom_css'] ?? '';

		$font_defaults = array(
			'label'   => 15,
			'clear'   => 14,
			'tooltip' => 13,
			'swatch'  => 14,
			'select'  => 16,
			'more'    => 13,
			'image'   => 12,
		);

		$font_fields = array(
			'label'   => array(
				'label' => __( 'Attribute Label', 'beplus-advanced-swatches-for-woocommerce' ),
				'desc'  => __( 'Size of the attribute name shown above each swatch group.', 'beplus-advanced-swatches-for-woocommerce' ),
			),
			'clear'   => array(
				'label' => __( 'Clear Selection Link', 'beplus-advanced-swatches-for-woocommerce' ),
				'desc'  => __( 'Size of the "Clear" call-to-action link.', 'beplus-advanced-swatches-for-woocommerce' ),
			),
			'tooltip' => array(
				'label' => __( 'Tooltip Text', 'beplus-advanced-swatches-for-woocommerce' ),
				'desc'  => __( 'Size of tooltip text shown on hover or focus.', 'beplus-advanced-swatches-for-woocommerce' ),
			),
			'swatch'  => array(
				'label' => __( 'Text / Button Swatch Items', 'beplus-advanced-swatches-for-woocommerce' ),
				'desc'  => __( 'Size of the text inside button-style swatch items.', 'beplus-advanced-swatches-for-woocommerce' ),
			),
			'select'  => array(
				'label' => __( 'Dropdown Select', 'beplus-advanced-swatches-for-woocommerce' ),
				'desc'  => __( 'Size of the enhanced select dropdown text.', 'beplus-advanced-swatches-for-woocommerce' ),
			),
			'image'   => array(
				'label' => __( 'Image Swatch Caption', 'beplus-advanced-swatches-for-woocommerce' ),
				'desc'  => __( 'Size of the caption shown beneath image swatches.', 'beplus-advanced-swatches-for-woocommerce' ),
			),
			'more'    => array(
				'label' => __( 'Loop Counter ("+N more")', 'beplus-advanced-swatches-for-woocommerce' ),
				'desc'  => __( 'Size of the overflow counter used in product loops.', 'beplus-advanced-swatches-for-woocommerce' ),
			),
		);
		?>
		<div class="bpaswc-settings__card">
			<div class="bpaswc-settings__card-header">
				<h2 class="bpaswc-settings__card-title"><?php echo esc_html__( 'Selected State & Highlight', 'beplus-advanced-swatches-for-woocommerce' ); ?></h2>
				<p class="bpaswc-settings__card-desc"><?php echo esc_html__( 'Highlight styles for active and chosen swatches.', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
			</div>

			<table class="form-table" role="presentation">
				<tbody>
					<tr>
						<th scope="row">
							<label for="bpaswc-sel-style"><?php echo esc_html__( 'Selected Style Indicator', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
						</th>
						<td>
							<select id="bpaswc-sel-style" name="<?php echo esc_attr( SettingsRegistry::OPTION_KEY ); ?>[selected_style]">
								<option value="border" <?php selected( 'border', $sel_style ); ?>><?php echo esc_html__( 'Thick Border Outline', 'beplus-advanced-swatches-for-woocommerce' ); ?></option>
								<option value="checkmark" <?php selected( 'checkmark', $sel_style ); ?>><?php echo esc_html__( 'Checkmark Overlay Icon', 'beplus-advanced-swatches-for-woocommerce' ); ?></option>
								<option value="ring" <?php selected( 'ring', $sel_style ); ?>><?php echo esc_html__( 'Outer Offset Ring', 'beplus-advanced-swatches-for-woocommerce' ); ?></option>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="bpaswc-sel-border-color"><?php echo esc_html__( 'Selected Border Color', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
						</th>
						<td>
							<input type="text" class="bpaswc-color-picker" id="bpaswc-sel-border-color" name="<?php echo esc_attr( SettingsRegistry::OPTION_KEY ); ?>[selected_border_color]" value="<?php echo esc_attr( $border_color ); ?>" data-default-color="#000000">
							<code><?php echo esc_html( $border_color ); ?></code>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="bpaswc-sel-border-width"><?php echo esc_html__( 'Selected Border Width', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
						</th>
						<td>
							<div class="bpaswc-input-with-unit">
								<input type="number" id="bpaswc-sel-border-width" name="<?php echo esc_attr( SettingsRegistry::OPTION_KEY ); ?>[selected_border_width]" value="<?php echo esc_attr( (string) $border_width ); ?>" min="1" max="6" class="small-text">
								<span class="bpaswc-unit">px</span>
							</div>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="bpaswc-sel-ring-color"><?php echo esc_html__( 'Selected Ring Color', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
						</th>
						<td>
							<input type="text" class="bpaswc-color-picker" id="bpaswc-sel-ring-color" name="<?php echo esc_attr( SettingsRegistry::OPTION_KEY ); ?>[selected_ring_color]" value="<?php echo esc_attr( $ring_color ); ?>" data-default-color="#000000">
							<code><?php echo esc_html( $ring_color ); ?></code>
							<p class="description"><?php echo esc_html__( 'Used when Selected Style is set to Outer Offset Ring.', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
						</td>
					</tr>
				</tbody>
			</table>
		</div>

		<div class="bpaswc-settings__card">
			<div class="bpaswc-settings__card-header">
				<h2 class="bpaswc-settings__card-title"><?php echo esc_html__( 'Spacing & Theme Colors', 'beplus-advanced-swatches-for-woocommerce' ); ?></h2>
				<p class="bpaswc-settings__card-desc"><?php echo esc_html__( 'Adjust padding gaps and palette custom properties.', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
			</div>

			<table class="form-table" role="presentation">
				<tbody>
					<tr>
						<th scope="row">
							<label for="bpaswc-spacing-between"><?php echo esc_html__( 'Gap Between Swatches', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
						</th>
						<td>
							<div class="bpaswc-input-with-unit">
								<input type="number" id="bpaswc-spacing-between" name="<?php echo esc_attr( SettingsRegistry::OPTION_KEY ); ?>[spacing_between]" value="<?php echo esc_attr( (string) $gap_between ); ?>" min="0" max="30" class="small-text">
								<span class="bpaswc-unit">px</span>
							</div>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="bpaswc-spacing-group"><?php echo esc_html__( 'Gap Between Attribute Groups', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
						</th>
						<td>
							<div class="bpaswc-input-with-unit">
								<input type="number" id="bpaswc-spacing-group" name="<?php echo esc_attr( SettingsRegistry::OPTION_KEY ); ?>[spacing_group]" value="<?php echo esc_attr( (string) $gap_group ); ?>" min="0" max="50" class="small-text">
								<span class="bpaswc-unit">px</span>
							</div>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php echo esc_html__( 'Swatch Default Border', 'beplus-advanced-swatches-for-woocommerce' ); ?></th>
						<td>
							<input type="text" class="bpaswc-color-picker" name="<?php echo esc_attr( SettingsRegistry::OPTION_KEY ); ?>[colors][swatch_border]" value="<?php echo esc_attr( $colors['swatch_border'] ?? '#DDDDDD' ); ?>" data-default-color="#DDDDDD">
						</td>
					</tr>
					<tr>
						<th scope="row"><?php echo esc_html__( 'Swatch Hover Border', 'beplus-advanced-swatches-for-woocommerce' ); ?></th>
						<td>
							<input type="text" class="bpaswc-color-picker" name="<?php echo esc_attr( SettingsRegistry::OPTION_KEY ); ?>[colors][swatch_hover_border]" value="<?php echo esc_attr( $colors['swatch_hover_border'] ?? '#999999' ); ?>" data-default-color="#999999">
						</td>
					</tr>
					<tr>
						<th scope="row"><?php echo esc_html__( 'Swatch Background', 'beplus-advanced-swatches-for-woocommerce' ); ?></th>
						<td>
							<input type="text" class="bpaswc-color-picker" name="<?php echo esc_attr( SettingsRegistry::OPTION_KEY ); ?>[colors][swatch_bg]" value="<?php echo esc_attr( $colors['swatch_bg'] ?? '#FFFFFF' ); ?>" data-default-color="#FFFFFF">
						</td>
					</tr>
					<tr>
						<th scope="row"><?php echo esc_html__( 'Attribute Label Color', 'beplus-advanced-swatches-for-woocommerce' ); ?></th>
						<td>
							<input type="text" class="bpaswc-color-picker" name="<?php echo esc_attr( SettingsRegistry::OPTION_KEY ); ?>[colors][label_text]" value="<?php echo esc_attr( $colors['label_text'] ?? '#333333' ); ?>" data-default-color="#333333">
						</td>
					</tr>
					<tr>
						<th scope="row"><?php echo esc_html__( 'Clear Link Color', 'beplus-advanced-swatches-for-woocommerce' ); ?></th>
						<td>
							<input type="text" class="bpaswc-color-picker" name="<?php echo esc_attr( SettingsRegistry::OPTION_KEY ); ?>[colors][clear_link]" value="<?php echo esc_attr( $colors['clear_link'] ?? '#0073AA' ); ?>" data-default-color="#0073AA">
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="bpaswc-custom-css"><?php echo esc_html__( 'Custom CSS', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
						</th>
						<td>
							<textarea id="bpaswc-custom-css" name="<?php echo esc_attr( SettingsRegistry::OPTION_KEY ); ?>[custom_css]" rows="12" cols="50" class="large-text code" placeholder=".bpaswc-swatch-item { /* custom styles */ }&#10;.bpaswc-swatch-group__label { letter-spacing: 0.04em; }&#10;.bpaswc-swatch-item--selected { border-color: #6750a4; }"><?php echo esc_textarea( $custom_css ); ?></textarea>
							<p class="description"><?php echo esc_html__( 'Add custom CSS rules without modifying theme files.', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
						</td>
					</tr>
				</tbody>
			</table>
		</div>

		<div class="bpaswc-settings__card">
			<div class="bpaswc-settings__card-header">
				<h2 class="bpaswc-settings__card-title"><?php echo esc_html__( 'Font Sizes', 'beplus-advanced-swatches-for-woocommerce' ); ?></h2>
				<p class="bpaswc-settings__card-desc"><?php echo esc_html__( 'Control the storefront typography scale for labels, calls to action, tooltips and text-based swatches.', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
			</div>

			<table class="form-table" role="presentation">
				<tbody>
					<?php
					foreach ( $font_fields as $font_key => $font_meta ) :
						$font_input_id = 'bpaswc-font-' . $font_key;
						$font_value    = absint( $settings[ 'font_size_' . $font_key ] ?? $font_defaults[ $font_key ] );
						?>
						<tr>
							<th scope="row">
								<label for="<?php echo esc_attr( $font_input_id ); ?>"><?php echo esc_html( $font_meta['label'] ); ?></label>
							</th>
							<td>
								<div class="bpaswc-input-with-unit">
									<input type="number" id="<?php echo esc_attr( $font_input_id ); ?>" name="<?php echo esc_attr( SettingsRegistry::OPTION_KEY ); ?>[font_size_<?php echo esc_attr( $font_key ); ?>]" value="<?php echo esc_attr( (string) $font_value ); ?>" min="8" max="32" class="small-text">
									<span class="bpaswc-unit">px</span>
								</div>
								<p class="description"><?php echo esc_html( $font_meta['desc'] ); ?></p>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
	}
}
