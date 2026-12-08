<?php
/**
 * GeneralTab — General tab cards (appearance, tooltip, behavior).
 *
 * Extracted from SettingsRegistry so each tab can be read and edited on its own.
 *
 * @package BeplusAdvancedSwatchesForWoocommerce
 * @subpackage Settings\Tabs
 */

namespace BeplusAdvancedSwatchesForWoocommerce\Settings\Tabs;

use BeplusAdvancedSwatchesForWoocommerce\Settings\SettingsRegistry;
use BeplusAdvancedSwatchesForWoocommerce\Swatches\ColorPattern;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders the General tab panels.
 */
class GeneralTab {

	/**
	 * Render General: Swatch Appearance Card.
	 *
	 * @param array<string, mixed> $settings Settings array.
	 * @return void
	 */
	public static function render_appearance( array $settings ): void {
		$default_type  = $settings['swatch_default_type'] ?? 'select';
		$multicolor_layout = ColorPattern::normalize_layout( (string) ( $settings['multicolor_layout'] ?? ColorPattern::DEFAULT_LAYOUT ) );
		$width         = absint( $settings['swatch_width'] ?? 36 );
		$height        = absint( $settings['swatch_height'] ?? 36 );
		$shape         = $settings['swatch_shape'] ?? 'round';
		$border_radius = absint( $settings['swatch_border_radius'] ?? 5 );
		$group_layout  = isset( $settings['group_layout'] ) ? (string) $settings['group_layout'] : 'inline';
		$grid_columns  = absint( $settings['grid_columns'] ?? 4 );
		?>
		<div class="bpaswc-settings__card">
			<div class="bpaswc-settings__card-header">
				<h2 class="bpaswc-settings__card-title"><?php echo esc_html__( 'Default Swatch Appearance', 'beplus-advanced-swatches-for-woocommerce' ); ?></h2>
				<p class="bpaswc-settings__card-desc"><?php echo esc_html__( 'Global dimensions, fallback type, and visual shape for product swatches.', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
			</div>

			<table class="form-table" role="presentation">
				<tbody>
					<tr>
						<th scope="row">
							<label for="bpaswc-default-type"><?php echo esc_html__( 'Default Swatch Type', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
						</th>
						<td>
							<select id="bpaswc-default-type" name="<?php echo esc_attr( SettingsRegistry::OPTION_KEY ); ?>[swatch_default_type]">
								<option value="select" <?php selected( 'select', $default_type ); ?>><?php echo esc_html__( 'Select Dropdown (WooCommerce default)', 'beplus-advanced-swatches-for-woocommerce' ); ?></option>
								<option value="color" <?php selected( 'color', $default_type ); ?>><?php echo esc_html__( 'Color Swatch', 'beplus-advanced-swatches-for-woocommerce' ); ?></option>
								<option value="multicolor" <?php selected( 'multicolor', $default_type ); ?>><?php echo esc_html__( 'Multi-Color Swatch', 'beplus-advanced-swatches-for-woocommerce' ); ?></option>
								<option value="image" <?php selected( 'image', $default_type ); ?>><?php echo esc_html__( 'Image Swatch', 'beplus-advanced-swatches-for-woocommerce' ); ?></option>
								<option value="button" <?php selected( 'button', $default_type ); ?>><?php echo esc_html__( 'Button / Label', 'beplus-advanced-swatches-for-woocommerce' ); ?></option>
							</select>
							<p class="description"><?php echo esc_html__( 'Used when an individual attribute does not have an explicit swatch type set.', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
						</td>
					</tr>
					<tr class="bpaswc-grouplayout-field">
						<th scope="row">
							<label for="bpaswc-group-layout"><?php echo esc_html__( 'Swatch Layout', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
						</th>
						<td>
							<select id="bpaswc-group-layout" name="<?php echo esc_attr( SettingsRegistry::OPTION_KEY ); ?>[group_layout]">
								<option value="inline" <?php selected( 'inline', $group_layout ); ?>><?php echo esc_html__( 'Inline Row (wrap)', 'beplus-advanced-swatches-for-woocommerce' ); ?></option>
								<option value="grid" <?php selected( 'grid', $group_layout ); ?>><?php echo esc_html__( 'Grid (aligned columns)', 'beplus-advanced-swatches-for-woocommerce' ); ?></option>
							</select>
							<p class="description"><?php echo esc_html__( 'How one attribute\'s swatches are arranged on the product page and in the loop. Grid tiles fill their column, so the column count decides the tile size.', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
						</td>
					</tr>
					<tr class="bpaswc-gridcolumns-field">
						<th scope="row">
							<label for="bpaswc-grid-columns"><?php echo esc_html__( 'Grid Columns', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
						</th>
						<td>
							<input type="number" id="bpaswc-grid-columns" name="<?php echo esc_attr( SettingsRegistry::OPTION_KEY ); ?>[grid_columns]" value="<?php echo esc_attr( (string) $grid_columns ); ?>" min="2" max="10" step="1" class="small-text">
							<p class="description"><?php echo esc_html__( 'Columns per grid row (2–10). Narrow screens drop to at most 3 columns. Only used when the layout above is Grid.', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="bpaswc-multicolor-layout"><?php echo esc_html__( 'Multi-Color Layout', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
						</th>
						<td>
							<select id="bpaswc-multicolor-layout" name="<?php echo esc_attr( SettingsRegistry::OPTION_KEY ); ?>[multicolor_layout]">
								<?php foreach ( ColorPattern::layouts() as $layout_slug => $layout_label ) : ?>
									<option value="<?php echo esc_attr( $layout_slug ); ?>" <?php selected( $layout_slug, $multicolor_layout ); ?>><?php echo esc_html( $layout_label ); ?></option>
								<?php endforeach; ?>
							</select>
							<p class="description"><?php echo esc_html__( 'Default arrangement for Multi-Color swatches. An individual attribute can override it; custom product attributes use this value.', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label><?php echo wp_kses_post( __( 'Swatch Size <br> (Width × Height)', 'beplus-advanced-swatches-for-woocommerce' ) ); ?></label>
						</th>
						<td>
							<div class="bpaswc-dimension-group">
								<div class="bpaswc-input-with-unit">
									<input type="number" name="<?php echo esc_attr( SettingsRegistry::OPTION_KEY ); ?>[swatch_width]" value="<?php echo esc_attr( (string) $width ); ?>" min="1" step="1" class="small-text">
								</div>
								<span class="bpaswc-dimension-x">×</span>
								<div class="bpaswc-input-with-unit">
									<input type="number" name="<?php echo esc_attr( SettingsRegistry::OPTION_KEY ); ?>[swatch_height]" value="<?php echo esc_attr( (string) $height ); ?>" min="1" step="1" class="small-text">
									<span class="bpaswc-unit">px</span>
								</div>
							</div>
							<p class="description"><?php echo esc_html__( 'Default swatch box size in pixels. Any value above 0 is accepted; leave a field empty to keep the current value.', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label><?php echo esc_html__( 'Swatch Shape', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
						</th>
						<td>
							<div class="bpaswc-shape-options">
								<label class="bpaswc-shape-option">
									<input type="radio" name="<?php echo esc_attr( SettingsRegistry::OPTION_KEY ); ?>[swatch_shape]" value="round" <?php checked( 'round', $shape ); ?>>
									<span class="bpaswc-shape-preview bpaswc-shape-preview--round"></span>
									<span class="bpaswc-shape-text"><?php echo esc_html__( 'Round', 'beplus-advanced-swatches-for-woocommerce' ); ?></span>
								</label>
								<label class="bpaswc-shape-option">
									<input type="radio" name="<?php echo esc_attr( SettingsRegistry::OPTION_KEY ); ?>[swatch_shape]" value="square" <?php checked( 'square', $shape ); ?>>
									<span class="bpaswc-shape-preview bpaswc-shape-preview--square"></span>
									<span class="bpaswc-shape-text"><?php echo esc_html__( 'Square', 'beplus-advanced-swatches-for-woocommerce' ); ?></span>
								</label>
								<label class="bpaswc-shape-option">
									<input type="radio" name="<?php echo esc_attr( SettingsRegistry::OPTION_KEY ); ?>[swatch_shape]" value="rounded" <?php checked( 'rounded', $shape ); ?>>
									<span class="bpaswc-shape-preview bpaswc-shape-preview--rounded"></span>
									<span class="bpaswc-shape-text"><?php echo esc_html__( 'Rounded Corner', 'beplus-advanced-swatches-for-woocommerce' ); ?></span>
								</label>
							</div>
						</td>
					</tr>
					<tr class="bpaswc-settings__radius-row" style="<?php echo 'rounded' === $shape ? '' : 'display:none;'; ?>">
						<th scope="row">
							<label for="bpaswc-border-radius"><?php echo esc_html__( 'Border Radius', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
						</th>
						<td>
							<div class="bpaswc-input-with-unit">
								<input type="number" id="bpaswc-border-radius" name="<?php echo esc_attr( SettingsRegistry::OPTION_KEY ); ?>[swatch_border_radius]" value="<?php echo esc_attr( (string) $border_radius ); ?>" min="0" max="60" class="small-text">
								<span class="bpaswc-unit">px</span>
							</div>
							<p class="description"><?php echo esc_html__( 'Applied when shape is set to Rounded Corner.', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
						</td>
					</tr>
				</tbody>
			</table>
		</div>
		<?php
	}

	/**
	 * Render Tooltip Settings Card.
	 *
	 * @param array<string, mixed> $settings Settings array.
	 * @return void
	 */
	public static function render_tooltip( array $settings ): void {
		$tooltip_enabled = ! empty( $settings['tooltip_enabled'] );
		$tooltip_bg      = $settings['tooltip_bg_color'] ?? '#333333';
		$tooltip_text    = $settings['tooltip_text_color'] ?? '#FFFFFF';
		$tooltip_pos     = $settings['tooltip_position'] ?? 'top';
		?>
		<div class="bpaswc-settings__card">
			<div class="bpaswc-settings__card-header">
				<h2 class="bpaswc-settings__card-title"><?php echo esc_html__( 'Tooltip Options', 'beplus-advanced-swatches-for-woocommerce' ); ?></h2>
				<p class="bpaswc-settings__card-desc"><?php echo esc_html__( 'Display a clean, animated label on hover displaying the attribute value name.', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
			</div>

			<table class="form-table" role="presentation">
				<tbody>
					<tr>
						<th scope="row"><?php echo esc_html__( 'Enable Tooltip', 'beplus-advanced-swatches-for-woocommerce' ); ?></th>
						<td>
							<label class="bpaswc-switch">
								<input type="checkbox" name="<?php echo esc_attr( SettingsRegistry::OPTION_KEY ); ?>[tooltip_enabled]" value="1" <?php checked( $tooltip_enabled ); ?> class="bpaswc-toggle__input">
								<span class="bpaswc-switch__slider"></span>
							</label>
							<span class="bpaswc-switch__label"><?php echo esc_html__( 'Show tooltip when hovering over swatches', 'beplus-advanced-swatches-for-woocommerce' ); ?></span>
						</td>
					</tr>
					<tr class="bpaswc-tooltip-field" style="<?php echo $tooltip_enabled ? '' : 'display:none;'; ?>">
						<th scope="row">
							<label for="bpaswc-tooltip-pos"><?php echo esc_html__( 'Tooltip Position', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
						</th>
						<td>
							<select id="bpaswc-tooltip-pos" name="<?php echo esc_attr( SettingsRegistry::OPTION_KEY ); ?>[tooltip_position]">
								<option value="top" <?php selected( 'top', $tooltip_pos ); ?>><?php echo esc_html__( 'Above Swatch (Top)', 'beplus-advanced-swatches-for-woocommerce' ); ?></option>
								<option value="bottom" <?php selected( 'bottom', $tooltip_pos ); ?>><?php echo esc_html__( 'Below Swatch (Bottom)', 'beplus-advanced-swatches-for-woocommerce' ); ?></option>
							</select>
						</td>
					</tr>
					<tr class="bpaswc-tooltip-field" style="<?php echo $tooltip_enabled ? '' : 'display:none;'; ?>">
						<th scope="row">
							<label for="bpaswc-tooltip-bg"><?php echo esc_html__( 'Tooltip Background Color', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
						</th>
						<td>
							<input type="text" class="bpaswc-color-picker" id="bpaswc-tooltip-bg" name="<?php echo esc_attr( SettingsRegistry::OPTION_KEY ); ?>[tooltip_bg_color]" value="<?php echo esc_attr( $tooltip_bg ); ?>" data-default-color="#333333">
							<code style="position: relative;bottom: -8px;"><?php echo esc_html( $tooltip_bg ); ?></code>
						</td>
					</tr>
					<tr class="bpaswc-tooltip-field" style="<?php echo $tooltip_enabled ? '' : 'display:none;'; ?>">
						<th scope="row">
							<label for="bpaswc-tooltip-text"><?php echo esc_html__( 'Tooltip Text Color', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
						</th>
						<td>
							<input type="text" class="bpaswc-color-picker" id="bpaswc-tooltip-text" name="<?php echo esc_attr( SettingsRegistry::OPTION_KEY ); ?>[tooltip_text_color]" value="<?php echo esc_attr( $tooltip_text ); ?>" data-default-color="#FFFFFF">
							<code style="position: relative;bottom: -8px;"><?php echo esc_html( $tooltip_text ); ?></code>
						</td>
					</tr>
				</tbody>
			</table>
		</div>
		<?php
	}

	/**
	 * Render Behavior Settings Card.
	 *
	 * @param array<string, mixed> $settings Settings array.
	 * @return void
	 */
	public static function render_behavior( array $settings ): void {
		$show_label    = ! empty( $settings['show_attribute_label'] );
		$show_clear    = ! empty( $settings['show_clear_link'] );
		$auto_select   = ! empty( $settings['auto_select_first'] );
		$oos_style     = $settings['out_of_stock_style'] ?? 'cross';
		$oos_opacity   = floatval( $settings['out_of_stock_opacity'] ?? 0.4 );
		?>
		<div class="bpaswc-settings__card">
			<div class="bpaswc-settings__card-header">
				<h2 class="bpaswc-settings__card-title"><?php echo esc_html__( 'Behavior & Availability', 'beplus-advanced-swatches-for-woocommerce' ); ?></h2>
				<p class="bpaswc-settings__card-desc"><?php echo esc_html__( 'Controls how swatches react to user interactions and unavailable inventory.', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
			</div>

			<table class="form-table" role="presentation">
				<tbody>
					<tr>
						<th scope="row"><?php echo esc_html__( 'Attribute Label', 'beplus-advanced-swatches-for-woocommerce' ); ?></th>
						<td>
							<label class="bpaswc-switch">
								<input type="checkbox" name="<?php echo esc_attr( SettingsRegistry::OPTION_KEY ); ?>[show_attribute_label]" value="1" <?php checked( $show_label ); ?>>
								<span class="bpaswc-switch__slider"></span>
							</label>
							<span class="bpaswc-switch__label"><?php echo esc_html__( 'Display attribute name above swatch items (e.g., "Color: Blue")', 'beplus-advanced-swatches-for-woocommerce' ); ?></span>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php echo esc_html__( 'Clear Selection Button', 'beplus-advanced-swatches-for-woocommerce' ); ?></th>
						<td>
							<label class="bpaswc-switch">
								<input type="checkbox" name="<?php echo esc_attr( SettingsRegistry::OPTION_KEY ); ?>[show_clear_link]" value="1" <?php checked( $show_clear ); ?>>
								<span class="bpaswc-switch__slider"></span>
							</label>
							<span class="bpaswc-switch__label"><?php echo esc_html__( 'Display "Clear" link to reset variation selection', 'beplus-advanced-swatches-for-woocommerce' ); ?></span>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php echo esc_html__( 'Auto-Select First Variation', 'beplus-advanced-swatches-for-woocommerce' ); ?></th>
						<td>
							<label class="bpaswc-switch">
								<input type="checkbox" name="<?php echo esc_attr( SettingsRegistry::OPTION_KEY ); ?>[auto_select_first]" value="1" <?php checked( $auto_select ); ?>>
								<span class="bpaswc-switch__slider"></span>
							</label>
							<span class="bpaswc-switch__label"><?php echo esc_html__( 'Automatically select the first in-stock variation on page load', 'beplus-advanced-swatches-for-woocommerce' ); ?></span>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="bpaswc-oos-style"><?php echo esc_html__( 'Out-of-Stock Swatch Style', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
						</th>
						<td>
							<select id="bpaswc-oos-style" name="<?php echo esc_attr( SettingsRegistry::OPTION_KEY ); ?>[out_of_stock_style]">
								<option value="cross" <?php selected( 'cross', $oos_style ); ?>><?php echo esc_html__( 'Cross-out line (diagonal strike-through)', 'beplus-advanced-swatches-for-woocommerce' ); ?></option>
								<option value="blur" <?php selected( 'blur', $oos_style ); ?>><?php echo esc_html__( 'Dim opacity only', 'beplus-advanced-swatches-for-woocommerce' ); ?></option>
								<option value="hide" <?php selected( 'hide', $oos_style ); ?>><?php echo esc_html__( 'Hide completely', 'beplus-advanced-swatches-for-woocommerce' ); ?></option>
								<option value="none" <?php selected( 'none', $oos_style ); ?>><?php echo esc_html__( 'None (keep normal appearance)', 'beplus-advanced-swatches-for-woocommerce' ); ?></option>
							</select>
							<p class="description"><?php echo esc_html__( 'Visual feedback applied to swatches of variations that are out of stock.', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="bpaswc-oos-opacity"><?php echo esc_html__( 'Disabled / Out-of-Stock Opacity', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
						</th>
						<td>
							<div class="bpaswc-range-control">
								<input type="range" id="bpaswc-oos-opacity" name="<?php echo esc_attr( SettingsRegistry::OPTION_KEY ); ?>[out_of_stock_opacity]" value="<?php echo esc_attr( (string) $oos_opacity ); ?>" min="0.1" max="1.0" step="0.05" class="bpaswc-range__input">
								<span class="bpaswc-range__value"><?php echo esc_html( (string) $oos_opacity ); ?></span>
							</div>
						</td>
					</tr>
				</tbody>
			</table>
		</div>
		<?php
	}
}
