<?php
/**
 * Tooltip — renders the CSS-only hover tooltip markup for swatches.
 *
 * @package BeplusAdvancedSwatchesForWoocommerce
 * @subpackage Swatches
 */

namespace BeplusAdvancedSwatchesForWoocommerce\Swatches;

use BeplusAdvancedSwatchesForWoocommerce\Core\HookManager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Tooltip {

	/**
	 * Render tooltip markup for a term.
	 *
	 * @param array<string, mixed> $term_data Term data.
	 * @param array<string, mixed> $settings Plugin settings.
	 * @return string Escaped HTML (empty string when disabled).
	 */
	public static function render( array $term_data, array $settings ): string {
		if ( empty( $settings['tooltip_enabled'] ) ) {
			return '';
		}

		$text = ! empty( $term_data['tooltip'] ) ? $term_data['tooltip'] : ( $term_data['name'] ?? '' );
		$text = trim( (string) $text );

		if ( '' === $text ) {
			return '';
		}

		$position = ( isset( $settings['tooltip_position'] ) && 'bottom' === $settings['tooltip_position'] ) ? 'bottom' : 'top';

		$html = sprintf(
			'<span class="bpaswc-tooltip bpaswc-tooltip--%s" role="tooltip" aria-hidden="true">%s</span>',
			esc_attr( $position ),
			esc_html( $text )
		);

		/**
		 * Filter the tooltip HTML.
		 *
		 * @param string               $html     Tooltip markup.
		 * @param string               $text     Tooltip text.
		 * @param array<string, mixed> $settings Plugin settings.
		 */
		return (string) apply_filters( HookManager::FILTER_TOOLTIP_HTML, $html, $text, $settings );
	}
}
