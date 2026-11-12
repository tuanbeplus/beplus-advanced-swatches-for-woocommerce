<?php
/**
 * SingleTab — Single Product tab card.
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
 * Renders the Single tab panels.
 */
class SingleTab {

	/**
	 * Render Single Product Card.
	 *
	 * @param array<string, mixed> $settings Settings array.
	 * @return void
	 */
	public static function render( array $settings ): void {
		$enable_single    = ! empty( $settings['enable_single'] );
		$single_separator = ! empty( $settings['single_separator'] );
		?>
		<div class="bpaswc-settings__card">
			<div class="bpaswc-settings__card-header">
				<h2 class="bpaswc-settings__card-title"><?php echo esc_html__( 'Single Product Settings', 'beplus-advanced-swatches-for-woocommerce' ); ?></h2>
				<p class="bpaswc-settings__card-desc"><?php echo esc_html__( 'Manage swatches appearance on product detail pages.', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
			</div>

			<table class="form-table" role="presentation">
				<tbody>
					<tr>
						<th scope="row"><?php echo esc_html__( 'Enable on Single Product', 'beplus-advanced-swatches-for-woocommerce' ); ?></th>
						<td>
							<label class="bpaswc-switch">
								<input type="checkbox" name="<?php echo esc_attr( SettingsRegistry::OPTION_KEY ); ?>[enable_single]" value="1" <?php checked( $enable_single ); ?>>
								<span class="bpaswc-switch__slider"></span>
							</label>
							<span class="bpaswc-switch__label"><?php echo esc_html__( 'Replace default variation dropdowns with visual swatches on product detail pages', 'beplus-advanced-swatches-for-woocommerce' ); ?></span>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php echo esc_html__( 'Attribute Separator', 'beplus-advanced-swatches-for-woocommerce' ); ?></th>
						<td>
							<label class="bpaswc-switch">
								<input type="checkbox" name="<?php echo esc_attr( SettingsRegistry::OPTION_KEY ); ?>[single_separator]" value="1" <?php checked( $single_separator ); ?>>
								<span class="bpaswc-switch__slider"></span>
							</label>
							<span class="bpaswc-switch__label"><?php echo esc_html__( 'Display subtle divider line between different attribute groups', 'beplus-advanced-swatches-for-woocommerce' ); ?></span>
						</td>
					</tr>
				</tbody>
			</table>
		</div>
		<?php
	}
}
