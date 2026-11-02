<?php
/**
 * AbstractSwatchType — shared rendering helpers for swatch types.
 *
 * @package BeplusAdvancedSwatchesForWoocommerce
 * @subpackage Swatches\Types
 */

namespace BeplusAdvancedSwatchesForWoocommerce\Swatches\Types;

use BeplusAdvancedSwatchesForWoocommerce\Core\HookManager;
use BeplusAdvancedSwatchesForWoocommerce\Swatches\Tooltip;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

abstract class AbstractSwatchType implements SwatchTypeInterface {

	/**
	 * Build the list of CSS classes for a swatch item.
	 *
	 * @param array<string, mixed> $term_data Term data.
	 * @param array<string, mixed> $settings Settings.
	 * @param bool                 $is_selected Selected state.
	 * @param bool                 $is_disabled Disabled state.
	 * @param string               $shape Shape slug.
	 * @return array<int, string>
	 */
	protected function build_classes( array $term_data, array $settings, bool $is_selected, bool $is_disabled, string $shape ): array {
		$classes = array(
			'bpaswc-swatch-item',
			'bpaswc-swatch-item--' . $this->get_type(),
			'bpaswc-swatch-item--' . $shape,
		);

		$style = isset( $settings['selected_style'] ) ? (string) $settings['selected_style'] : 'border';
		if ( ! in_array( $style, array( 'border', 'checkmark', 'ring' ), true ) ) {
			$style = 'border';
		}
		$classes[] = 'bpaswc-swatch-item--style-' . $style;

		if ( $is_selected ) {
			$classes[] = 'bpaswc-swatch-item--selected';
		}

		if ( $is_disabled ) {
			$classes[] = 'bpaswc-swatch-item--disabled';
			$classes[] = 'bpaswc-swatch-item--out-of-stock';
		}

		/**
		 * Filter the CSS classes applied to an individual swatch.
		 *
		 * @param array<int, string>   $classes   Class list.
		 * @param array<string, mixed> $term_data Term data.
		 * @param string               $type      Swatch type slug.
		 */
		return (array) apply_filters( HookManager::FILTER_SWATCH_CLASSES, $classes, $term_data, $this->get_type() );
	}

	/**
	 * Build data-* attributes for the swatch button.
	 *
	 * @param array<string, mixed> $term_data Term data.
	 * @param string               $attribute Attribute name.
	 * @param bool                 $is_disabled Disabled state.
	 * @param bool                 $is_selected Selected state.
	 * @param string               $image_url Optional variation image url for loop swap.
	 * @return string
	 */
	protected function build_attributes( array $term_data, string $attribute, bool $is_disabled, bool $is_selected = false, string $image_url = '' ): string {
		$tooltip = ! empty( $term_data['tooltip'] ) ? $term_data['tooltip'] : ( $term_data['name'] ?? '' );

		$attributes = array(
			'role'               => 'button',
			'tabindex'           => $is_disabled ? '-1' : '0',
			'data-attribute'     => $attribute,
			'data-value'         => $term_data['slug'] ?? '',
			'data-term-id'       => (string) ( $term_data['term_id'] ?? '' ),
			'aria-label'         => $tooltip,
			'aria-pressed'       => $is_selected ? 'true' : 'false',
		);

		if ( $is_disabled ) {
			$attributes['aria-disabled'] = 'true';
		}

		if ( ! empty( $image_url ) ) {
			$attributes['data-image'] = $image_url;
		}

		$output = '';
		foreach ( $attributes as $name => $value ) {
			$output .= sprintf( ' %s="%s"', esc_attr( $name ), esc_attr( $value ) );
		}

		return $output;
	}

	/**
	 * Render the Material Design 3 state-layer overlay element.
	 *
	 * The overlay provides hover/focus/pressed feedback and hosts the JS ink
	 * ripple, keeping interaction feedback off the strike-through (::before)
	 * and selected-checkmark (::after) pseudos.
	 *
	 * @return string
	 */
	protected function render_state_layer(): string {
		return '<span class="bpaswc-swatch-item__state" aria-hidden="true"></span>';
	}

	/**
	 * Render tooltip markup if enabled.
	 *
	 * @param array<string, mixed> $term_data Term data.
	 * @param array<string, mixed> $settings Settings.
	 * @return string
	 */
	protected function render_tooltip( array $term_data, array $settings ): string {
		return Tooltip::render( $term_data, $settings );
	}
}
