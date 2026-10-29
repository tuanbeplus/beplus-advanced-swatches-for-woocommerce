<?php
/**
 * SwatchTypeInterface — contract for all swatch type renderers.
 *
 * @package BeplusAdvancedSwatchesForWoocommerce
 * @subpackage Swatches\Types
 */

namespace BeplusAdvancedSwatchesForWoocommerce\Swatches\Types;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

interface SwatchTypeInterface {

	/**
	 * Unique type slug (e.g. 'color', 'image').
	 *
	 * @return string
	 */
	public function get_type(): string;

	/**
	 * Human readable label for admin UI.
	 *
	 * @return string
	 */
	public function get_label(): string;

	/**
	 * Render the swatch item markup.
	 *
	 * @param array<string, mixed> $term_data Term data (term_id, name, slug, color, image_id, image_url, tooltip).
	 * @param array<string, mixed> $settings Plugin settings.
	 * @param bool                 $is_selected Whether swatch is currently selected.
	 * @param bool                 $is_disabled Whether swatch is unavailable.
	 * @param string               $attribute Attribute taxonomy name.
	 * @return string Escaped HTML.
	 */
	public function render( array $term_data, array $settings, bool $is_selected, bool $is_disabled, string $attribute = '' ): string;
}
