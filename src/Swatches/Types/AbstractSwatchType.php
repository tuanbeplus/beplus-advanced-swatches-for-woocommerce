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
	 * Monotonic counter for unique tooltip element ids within a request.
	 *
	 * @var int
	 */
	private static int $tooltip_sequence = 0;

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
	 * Build data-* and ARIA attributes for the swatch button.
	 *
	 * @param array<string, mixed> $term_data Term data.
	 * @param string               $attribute Attribute name.
	 * @param bool                 $is_disabled Disabled state.
	 * @param bool                 $is_selected Selected state.
	 * @param string               $describedby Optional id of a tooltip that adds
	 *                                          information beyond the accessible name.
	 * @return string
	 */
	protected function build_attributes( array $term_data, string $attribute, bool $is_disabled, bool $is_selected = false, string $describedby = '' ): string {
		$attributes = array(
			'role'           => 'button',
			'tabindex'       => $is_disabled ? '-1' : '0',
			'data-attribute' => $attribute,
			'data-value'     => $term_data['slug'] ?? '',
			'data-term-id'   => (string) ( $term_data['term_id'] ?? '' ),
			'aria-label'     => $this->accessible_name( $term_data ),
			'aria-pressed'   => $is_selected ? 'true' : 'false',
		);

		if ( $is_disabled ) {
			$attributes['aria-disabled'] = 'true';
		}

		if ( '' !== $describedby ) {
			$attributes['aria-describedby'] = $describedby;
		}

		// Loop image swap payload. The card image is swapped client-side, so it
		// must carry what the theme's <img> needs to stay sharp and keep its
		// box: the `large` candidate (what `src` becomes), the full srcset for
		// responsive selection, and the attachment's intrinsic size so a theme
		// that relies on the media ratio can pin it.
		$variation_image = isset( $term_data['variation_image'] ) ? (string) $term_data['variation_image'] : '';
		if ( '' !== $variation_image ) {
			$attributes['data-image'] = $variation_image;

			$srcset = isset( $term_data['variation_srcset'] ) ? (string) $term_data['variation_srcset'] : '';
			if ( '' !== $srcset ) {
				$attributes['data-image-srcset'] = $srcset;
			}

			$large = isset( $term_data['variation_image_large'] ) ? (string) $term_data['variation_image_large'] : '';
			if ( '' !== $large ) {
				$attributes['data-image-large'] = $large;
			}

			$width  = isset( $term_data['variation_image_width'] ) ? (int) $term_data['variation_image_width'] : 0;
			$height = isset( $term_data['variation_image_height'] ) ? (int) $term_data['variation_image_height'] : 0;
			if ( $width > 0 && $height > 0 ) {
				$attributes['data-image-width']  = (string) $width;
				$attributes['data-image-height'] = (string) $height;
			}
		}

		$output = '';
		foreach ( $attributes as $name => $value ) {
			$output .= sprintf( ' %s="%s"', esc_attr( $name ), esc_attr( $value ) );
		}

		return $output;
	}

	/**
	 * The accessible name for a swatch (term name, falling back to the slug).
	 *
	 * Button / Label swatches can override their visible text; the custom label
	 * is what shoppers see, so it is also the accessible name (WCAG 2.5.3 —
	 * label in name). Other types ignore the label: their chip has no text.
	 *
	 * @param array<string, mixed> $term_data Term data.
	 * @return string
	 */
	protected function accessible_name( array $term_data ): string {
		if ( 'button' === $this->get_type() ) {
			$label = isset( $term_data['label'] ) ? trim( (string) $term_data['label'] ) : '';
			if ( '' !== $label ) {
				return $label;
			}
		}

		$name = isset( $term_data['name'] ) ? trim( (string) $term_data['name'] ) : '';

		if ( '' !== $name ) {
			return $name;
		}

		return isset( $term_data['slug'] ) ? (string) $term_data['slug'] : '';
	}

	/**
	 * The text a swatch's tooltip should display.
	 *
	 * Unavailable options get an availability suffix so a shopper who hovers a
	 * dimmed swatch learns *why* it cannot be bought (D-019). The suffix also
	 * makes the tooltip differ from the accessible name, so it is referenced
	 * via `aria-describedby` instead of being treated as decorative.
	 *
	 * @param array<string, mixed> $term_data Term data.
	 * @return string
	 */
	protected function tooltip_text( array $term_data ): string {
		$text = ! empty( $term_data['tooltip'] ) ? trim( (string) $term_data['tooltip'] ) : $this->accessible_name( $term_data );

		if ( empty( $term_data['disabled'] ) ) {
			return $text;
		}

		$stock = __( 'Out of stock', 'beplus-advanced-swatches-for-woocommerce' );

		return '' === $text ? $stock : sprintf(
			/* translators: 1: swatch name or custom tooltip, 2: availability label. */
			__( '%1$s – %2$s', 'beplus-advanced-swatches-for-woocommerce' ),
			$text,
			$stock
		);
	}

	/**
	 * Return the id of a tooltip that adds information beyond the accessible
	 * name, or an empty string when no such tooltip is rendered.
	 *
	 * A tooltip whose text merely repeats the swatch name is decorative (the
	 * name is already exposed via `aria-label`), so it is not referenced.
	 *
	 * @param array<string, mixed> $term_data Term data.
	 * @param array<string, mixed> $settings  Settings.
	 * @return string
	 */
	protected function tooltip_link( array $term_data, array $settings ): string {
		$text = $this->tooltip_text( $term_data );
		if ( '' === $text || $text === $this->accessible_name( $term_data ) ) {
			return '';
		}

		// Deliberately not gated on `tooltip_enabled`: an unavailable swatch
		// still needs its reason announced, so the tooltip stays in the DOM (and
		// in the accessibility tree) as a visually hidden `aria-describedby`
		// target. `Tooltip::render()` picks the presentation.
		return 'bpaswc-tooltip-' . ++self::$tooltip_sequence;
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
	 * @param string               $id Element id when the tooltip is referenced
	 *                                 via aria-describedby, else ''.
	 * @return string
	 */
	protected function render_tooltip( array $term_data, array $settings, string $id = '' ): string {
		$term_data['tooltip'] = $this->tooltip_text( $term_data );

		return Tooltip::render( $term_data, $settings, $id );
	}
}
