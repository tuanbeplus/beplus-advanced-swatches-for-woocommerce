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
	 * @param array<string, mixed> $settings  Plugin settings.
	 * @param string               $id        Element id when the tooltip is
	 *                                        referenced by the swatch via
	 *                                        aria-describedby; when empty the
	 *                                        tooltip is purely decorative and
	 *                                        hidden from assistive tech.
	 * @return string Escaped HTML (empty string when disabled).
	 */
	public static function render( array $term_data, array $settings, string $id = '' ): string {
		$visible = ! empty( $settings['tooltip_enabled'] );

		// With the visible tooltip switched off there is nothing to show —
		// unless the tooltip is referenced by `aria-describedby` (an unavailable
		// swatch explaining why), in which case it is rendered visually hidden.
		if ( ! $visible && '' === $id ) {
			return '';
		}

		$text = ! empty( $term_data['tooltip'] ) ? $term_data['tooltip'] : ( $term_data['name'] ?? '' );
		$text = trim( (string) $text );

		if ( '' === $text ) {
			return '';
		}

		$position = ( isset( $settings['tooltip_position'] ) && 'bottom' === $settings['tooltip_position'] ) ? 'bottom' : 'top';
		$classes  = 'bpaswc-tooltip bpaswc-tooltip--' . $position;

		if ( ! $visible ) {
			$classes .= ' bpaswc-tooltip--sr';
		}

		if ( '' !== $id ) {
			// A real, referenced tooltip: keep it in the accessibility tree so
			// aria-describedby can announce it.
			$html = sprintf(
				'<span id="%s" class="%s" role="tooltip">%s</span>',
				esc_attr( $id ),
				esc_attr( $classes ),
				esc_html( $text )
			);
		} else {
			// Decorative duplicate of the swatch name: hide from assistive tech.
			$html = sprintf(
				'<span class="%s" role="tooltip" aria-hidden="true">%s</span>',
				esc_attr( $classes ),
				esc_html( $text )
			);
		}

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
