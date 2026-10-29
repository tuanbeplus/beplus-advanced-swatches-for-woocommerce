<?php
/**
 * StylingModule — outputs dynamic CSS custom properties from settings.
 *
 * @package BeplusAdvancedSwatchesForWoocommerce
 * @subpackage Styling
 */

namespace BeplusAdvancedSwatchesForWoocommerce\Styling;

use BeplusAdvancedSwatchesForWoocommerce\Core\AbstractModule;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Injects a <style> block containing CSS variables and optional custom CSS.
 */
class StylingModule extends AbstractModule {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'wp_enqueue_scripts', array( $this, 'add_inline_style' ), 20 );
		add_action( 'admin_enqueue_scripts', array( $this, 'add_inline_style' ), 20 );
	}

	/**
	 * Attach the generated CSS to the swatches stylesheet.
	 *
	 * @return void
	 */
	public function add_inline_style(): void {
		$css = $this->get_css();

		if ( '' === $css ) {
			return;
		}

		wp_add_inline_style( 'bpaswc-swatches', $css );
	}

	/**
	 * Compose the CSS output.
	 *
	 * @return string
	 */
	public function get_css(): string {
		$settings = beplus_advanced_swatches_for_woocommerce_get_settings();
		$defaults = $this->get_defaults();

		$width        = absint( $settings['swatch_width'] ?? $defaults['swatch_width'] );
		$height       = absint( $settings['swatch_height'] ?? $defaults['swatch_height'] );
		$shape        = (string) ( $settings['swatch_shape'] ?? $defaults['swatch_shape'] );
		$border_rad   = absint( $settings['swatch_border_radius'] ?? $defaults['swatch_border_radius'] );
		$spacing      = absint( $settings['spacing_between'] ?? $defaults['spacing_between'] );
		$spacing_grp  = absint( $settings['spacing_group'] ?? $defaults['spacing_group'] );
		$sel_width    = absint( $settings['selected_border_width'] ?? $defaults['selected_border_width'] );
		$oos_opacity  = (float) ( $settings['out_of_stock_opacity'] ?? $defaults['out_of_stock_opacity'] );

		// Font sizes (px), clamped to the same readable range as the registry.
		$font_keys = array( 'label', 'clear', 'tooltip', 'swatch', 'select', 'more', 'image' );
		$fonts     = array();
		foreach ( $font_keys as $font_key ) {
			$font_option          = 'font_size_' . $font_key;
			$font_px              = absint( $settings[ $font_option ] ?? $defaults[ $font_option ] );
			$fonts[ $font_key ]   = min( 32, max( 8, $font_px ) ) . 'px';
		}

		$radius = 'round' === $shape ? '50%' : ( 'rounded' === $shape ? $border_rad . 'px' : '0' );

		$colors   = isset( $settings['colors'] ) && is_array( $settings['colors'] ) ? $settings['colors'] : array();
		$c_border = $this->safe_color( $colors['swatch_border'] ?? '', $defaults['colors']['swatch_border'] );
		$c_hover  = $this->safe_color( $colors['swatch_hover_border'] ?? '', $defaults['colors']['swatch_hover_border'] );
		$c_bg     = $this->safe_color( $colors['swatch_bg'] ?? '', $defaults['colors']['swatch_bg'] );
		$c_label  = $this->safe_color( $colors['label_text'] ?? '', $defaults['colors']['label_text'] );
		$c_clear  = $this->safe_color( $colors['clear_link'] ?? '', $defaults['colors']['clear_link'] );

		$sel_border = $this->safe_color( $settings['selected_border_color'] ?? '', $defaults['selected_border_color'] );
		$ring       = $this->safe_color( $settings['selected_ring_color'] ?? '', $defaults['selected_ring_color'] );
		$tip_bg     = $this->safe_color( $settings['tooltip_bg_color'] ?? '', $defaults['tooltip_bg_color'] );
		$tip_text   = $this->safe_color( $settings['tooltip_text_color'] ?? '', $defaults['tooltip_text_color'] );

		$vars = array(
			'--bpaswc-swatch-width'          => $width . 'px',
			'--bpaswc-swatch-height'         => $height . 'px',
			'--bpaswc-swatch-radius'         => $radius,
			'--bpaswc-swatch-border-color'   => $c_border,
			'--bpaswc-swatch-hover-border'   => $c_hover,
			'--bpaswc-swatch-bg'             => $c_bg,
			'--bpaswc-label-color'           => $c_label,
			'--bpaswc-clear-color'           => $c_clear,
			'--bpaswc-spacing-between'       => $spacing . 'px',
			'--bpaswc-spacing-group'         => $spacing_grp . 'px',
			'--bpaswc-selected-border-color' => $sel_border,
			'--bpaswc-selected-border-width' => $sel_width . 'px',
			'--bpaswc-selected-ring-color'   => $ring,
			'--bpaswc-tooltip-bg'            => $tip_bg,
			'--bpaswc-tooltip-color'         => $tip_text,
			'--bpaswc-oos-opacity'           => (string) $oos_opacity,
			'--bpaswc-font-label'            => $fonts['label'],
			'--bpaswc-font-clear'            => $fonts['clear'],
			'--bpaswc-font-tooltip'          => $fonts['tooltip'],
			'--bpaswc-font-swatch'           => $fonts['swatch'],
			'--bpaswc-font-select'           => $fonts['select'],
			'--bpaswc-font-more'             => $fonts['more'],
			'--bpaswc-font-image'            => $fonts['image'],
		);

		$declarations = '';
		foreach ( $vars as $name => $value ) {
			$declarations .= sprintf( '%s:%s;', $name, $this->sanitize_declaration( (string) $value ) );
		}

		$css = sprintf( ':root{%s}', $declarations );

		// Selected indicators (border, checkmark, ring) live in the stylesheet
		// and read the custom properties above, so they follow each swatch's
		// border-radius instead of painting a hard rectangle over the image.

		// Out-of-stock styles.
		$oos = beplus_advanced_swatches_for_woocommerce_get_out_of_stock_style();
		if ( 'hide' === $oos ) {
			$css .= '.bpaswc-swatch-item--out-of-stock{display:none;}';
		} elseif ( 'blur' === $oos ) {
			$css .= '.bpaswc-swatch-item--out-of-stock{filter:blur(2px);}';
		}

		// User custom CSS (last so it wins).
		if ( ! empty( $settings['custom_css'] ) ) {
			$css .= (string) $settings['custom_css'];
		}

		/**
		 * Filter the generated inline CSS.
		 *
		 * @param string               $css      CSS output.
		 * @param array<string, mixed> $settings Plugin settings.
		 */
		return (string) apply_filters( 'beplus_advanced_swatches_for_woocommerce_inline_css', $css, $settings );
	}

	/**
	 * Validate a CSS color value, falling back to a known-good default.
	 *
	 * @param string $value    Candidate color.
	 * @param string $fallback Fallback color.
	 * @return string
	 */
	private function safe_color( string $value, string $fallback ): string {
		$sanitized = sanitize_hex_color( $value );
		return $sanitized ? $sanitized : $fallback;
	}

	/**
	 * Strip characters that could break out of a CSS declaration.
	 *
	 * @param string $value Raw value.
	 * @return string
	 */
	private function sanitize_declaration( string $value ): string {
		return str_replace( array( ';', '{', '}', '<', '>' ), '', $value );
	}

	/**
	 * Default values, mirroring the settings registry.
	 *
	 * @return array<string, mixed>
	 */
	private function get_defaults(): array {
		return array(
			'swatch_width'          => 36,
			'swatch_height'         => 36,
			'swatch_shape'          => 'round',
			'swatch_border_radius'  => 5,
			'spacing_between'       => 8,
			'spacing_group'         => 16,
			'selected_border_width' => 2,
			'selected_style'        => 'border',
			'selected_border_color' => '#000000',
			'selected_ring_color'   => '#000000',
			'out_of_stock_opacity'  => 0.4,
			'tooltip_bg_color'      => '#333333',
			'tooltip_text_color'    => '#FFFFFF',
			'font_size_label'       => 15,
			'font_size_clear'       => 14,
			'font_size_tooltip'     => 13,
			'font_size_swatch'      => 14,
			'font_size_select'      => 16,
			'font_size_more'        => 13,
			'font_size_image'       => 12,
			'colors'                => array(
				'swatch_border'       => '#DDDDDD',
				'swatch_hover_border' => '#999999',
				'swatch_bg'           => '#FFFFFF',
				'label_text'          => '#333333',
				'clear_link'          => '#0073aa',
			),
		);
	}
}
