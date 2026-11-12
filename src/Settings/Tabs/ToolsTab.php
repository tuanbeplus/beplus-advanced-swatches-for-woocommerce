<?php
/**
 * ToolsTab — Tools tab cards (settings export / import).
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
 * Renders the Tools tab panels.
 */
class ToolsTab {

	/**
	 * Render Tools: global-settings export and import.
	 *
	 * Only the global settings option is exported/imported. Attribute-level,
	 * term-level and per-product swatch data live in their own meta and are
	 * deliberately excluded, so a settings file cannot overwrite term swatches.
	 *
	 * Every control here is `type="button"` or has no `name`, because the panel
	 * sits inside the options.php form.
	 *
	 * @param array<string, mixed> $settings Current settings.
	 * @return void
	 */
	public static function render( array $settings ): void {
		$export_json = (string) wp_json_encode( $settings, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
		?>
		<div class="bpaswc-settings__card bpaswc-tools__card" data-bpaswc-tools="export">
			<div class="bpaswc-settings__card-header">
				<h2 class="bpaswc-settings__card-title"><?php echo esc_html__( 'Export Settings', 'beplus-advanced-swatches-for-woocommerce' ); ?></h2>
				<p class="bpaswc-settings__card-desc"><?php echo esc_html__( 'Download a JSON copy of the global swatch settings. Use it as a backup or to copy the configuration to another site.', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
			</div>

			<label class="screen-reader-text" for="bpaswc-export-json"><?php echo esc_html__( 'Exported settings JSON', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
			<textarea id="bpaswc-export-json" class="large-text code bpaswc-tools__textarea" rows="10" readonly spellcheck="false"><?php echo esc_textarea( $export_json ); ?></textarea>

			<p class="bpaswc-tools__actions">
				<button type="button" class="button" id="bpaswc-tools-copy">
					<?php echo esc_html__( 'Copy JSON', 'beplus-advanced-swatches-for-woocommerce' ); ?>
				</button>
				<button type="button" class="button" id="bpaswc-tools-download">
					<?php echo esc_html__( 'Download JSON', 'beplus-advanced-swatches-for-woocommerce' ); ?>
				</button>
			</p>
		</div>

		<div class="bpaswc-settings__card bpaswc-tools__card" data-bpaswc-tools="import">
			<div class="bpaswc-settings__card-header">
				<h2 class="bpaswc-settings__card-title"><?php echo esc_html__( 'Import Settings', 'beplus-advanced-swatches-for-woocommerce' ); ?></h2>
				<p class="bpaswc-settings__card-desc"><?php echo esc_html__( 'Paste a settings JSON file or choose one, then import. The imported values replace the global settings; any field missing from the file falls back to its default.', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
			</div>

			<p class="bpaswc-tools__warning">
				<span class="dashicons dashicons-warning" aria-hidden="true"></span>
				<?php echo esc_html__( 'Only global settings are included. Attribute, term and per-product swatch data (colors, images, tooltips) are not exported or overwritten.', 'beplus-advanced-swatches-for-woocommerce' ); ?>
			</p>

			<p class="bpaswc-tools__file">
				<label for="bpaswc-tools-file"><?php echo esc_html__( 'Choose a .json file', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
				<input type="file" id="bpaswc-tools-file" accept="application/json,.json">
			</p>

			<label class="screen-reader-text" for="bpaswc-tools-import-json"><?php echo esc_html__( 'Settings JSON to import', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
			<textarea id="bpaswc-tools-import-json" class="large-text code bpaswc-tools__textarea" rows="10" spellcheck="false" placeholder="<?php echo esc_attr( '{ "swatch_default_type": "color" }' ); ?>"></textarea>

			<p class="bpaswc-tools__actions">
				<button type="button" class="button button-primary" id="bpaswc-tools-import">
					<?php echo esc_html__( 'Import Settings', 'beplus-advanced-swatches-for-woocommerce' ); ?>
				</button>
			</p>

			<p class="bpaswc-tools__status" id="bpaswc-tools-status" role="status" aria-live="polite"></p>
		</div>
		<?php
	}
}
