<?php
/**
 * SwatchRenderer — central engine that renders swatch markup with hooks.
 *
 * @package BeplusAdvancedSwatchesForWoocommerce
 * @subpackage Swatches
 */

namespace BeplusAdvancedSwatchesForWoocommerce\Swatches;

use BeplusAdvancedSwatchesForWoocommerce\Core\AbstractModule;
use BeplusAdvancedSwatchesForWoocommerce\Core\HookManager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders swatch groups and items, firing all layout hooks.
 */
class SwatchRenderer extends AbstractModule {

	/**
	 * Register hooks (none — invoked by frontend integrators).
	 *
	 * @return void
	 */
	public function register(): void {
		// Renderer is invoked by SingleProduct / ProductLoop / REST / Block.
	}

	/**
	 * Render the full swatch wrapper for a product.
	 *
	 * @param int                  $product_id Product ID.
	 * @param string               $context    'single' or 'loop'.
	 * @param array<string, mixed> $overrides  Optional per-instance setting overrides (e.g. block attributes).
	 * @return string
	 */
	public function render_swatches( int $product_id, string $context = 'single', array $overrides = array() ): string {
		if ( ! function_exists( 'wc_get_product' ) ) {
			return '';
		}

		$provider = $this->container->get( SwatchDataProvider::class );
		$data     = $provider->get_product_swatch_data( $product_id, $context );

		if ( empty( $data['groups'] ) ) {
			return '';
		}

		$settings = beplus_advanced_swatches_for_woocommerce_get_settings();

		// Per-instance overrides (used by the Product Swatches block).
		if ( array_key_exists( 'show_attribute_label', $overrides ) ) {
			$settings['show_attribute_label'] = (bool) $overrides['show_attribute_label'];
		}
		if ( array_key_exists( 'tooltip_enabled', $overrides ) ) {
			$settings['tooltip_enabled'] = (bool) $overrides['tooltip_enabled'];
		}

		$groups = '';

		ob_start();
		do_action( HookManager::ACTION_BEFORE_SWATCHES, $product_id, $context, $data );
		$before = ob_get_clean();

		foreach ( $data['groups'] as $group ) {
			$groups .= $this->render_group( $group, $settings, $context );
		}

		ob_start();
		do_action( HookManager::ACTION_AFTER_SWATCHES, $product_id, $context, $data );
		$after = ob_get_clean();

		ob_start();
		beplus_advanced_swatches_for_woocommerce_get_template(
			'swatch-wrapper.php',
			array(
				'product_id' => $product_id,
				'context'    => $context,
				'data'       => $data,
				'before'     => $before,
				'groups'     => $groups,
				'after'      => $after,
				'settings'   => $settings,
			)
		);
		$html = (string) ob_get_clean();

		// Defensive fallback if a theme removes/renames the wrapper template.
		if ( '' === trim( $html ) ) {
			$html = sprintf(
				'<div class="bpaswc-swatches bpaswc-swatches--%1$s" data-product-id="%2$d" data-context="%1$s">%3$s%4$s%5$s</div>',
				esc_attr( $context ),
				$product_id,
				$before,
				$groups,
				$after
			);
		}

		/**
		 * Filter the wrapper markup around all swatch groups.
		 *
		 * @param string               $html       Wrapper HTML.
		 * @param int                  $product_id Product ID.
		 * @param string               $context    Render context.
		 * @param array<string, mixed> $data       Swatch data payload.
		 */
		return (string) apply_filters( HookManager::FILTER_SWATCH_WRAPPER, $html, $product_id, $context, $data );
	}

	/**
	 * Render a single swatch group (one attribute).
	 *
	 * @param array<string, mixed> $group    Group data.
	 * @param array<string, mixed> $settings Plugin settings.
	 * @param string               $context  Render context.
	 * @return string
	 */
	public function render_group( array $group, array $settings, string $context = 'single' ): string {
		$type     = isset( $group['type'] ) ? (string) $group['type'] : 'select';
		$registry = $this->container->get( SwatchTypeRegistry::class );
		$renderer = $registry->get_type( $type );

		if ( ! $renderer ) {
			return '';
		}

		$attribute  = isset( $group['attribute_raw'] ) ? (string) $group['attribute_raw'] : '';
		$terms      = isset( $group['terms'] ) && is_array( $group['terms'] ) ? $group['terms'] : array();
		$size_style = $this->build_size_style( $group );

		$hidden_count = 0;
		$limit        = isset( $settings['loop_swatch_limit'] ) ? absint( $settings['loop_swatch_limit'] ) : 0;

		if ( 'loop' === $context && $limit > 0 && count( $terms ) > $limit ) {
			$hidden_count = count( $terms ) - $limit;
			$terms        = array_slice( $terms, 0, $limit );
		}

		ob_start();
		do_action( HookManager::ACTION_BEFORE_SWATCH_GROUP, $group, $settings, $context );

		if ( 'select' === $type ) {
			if ( 'loop' === $context ) {
				// A native dropdown is not usable in a product card, so render
				// the same options as compact button swatches instead.
				$button_renderer = $registry->get_type( 'button' );
				$items_html      = '';
				if ( $button_renderer ) {
					foreach ( $terms as $term ) {
						$items_html .= $this->render_item( $button_renderer, $term, $group, $settings, $context );
					}
				}
			} else {
				// Select renders as one group-level control; use the trimmed
				// term list so the loop limit is respected consistently.
				$group['terms'] = $terms;
				$items_html     = $renderer->render( $group, $settings, false, false, $attribute );
			}
		} else {
			$items_html = '';
			foreach ( $terms as $term ) {
				$items_html .= $this->render_item( $renderer, $term, $group, $settings, $context );
			}
		}

		$label_html = '';
		if ( ! empty( $settings['show_attribute_label'] ) && ! empty( $group['label'] ) ) {
			$label_html = sprintf(
				'<span class="bpaswc-swatch-group__label">%s</span>',
				esc_html( $group['label'] )
			);
		}

		$clear_html = '';
		if ( ! empty( $settings['show_clear_link'] ) && 'single' === $context ) {
			$clear_html = sprintf(
				'<a href="#" class="bpaswc-swatch-clear" data-attribute="%s" role="button">%s</a>',
				esc_attr( $attribute ),
				esc_html__( 'Clear', 'beplus-advanced-swatches-for-woocommerce' )
			);
		}

		$more_html = '';
		if ( $hidden_count > 0 ) {
			$template  = isset( $settings['loop_more_text'] ) ? (string) $settings['loop_more_text'] : '';
			$more_html = sprintf(
				'<span class="bpaswc-swatch-more">%s</span>',
				esc_html( str_replace( '{count}', (string) $hidden_count, $template ) )
			);
		}

		$template = beplus_advanced_swatches_for_woocommerce_locate_template( 'swatch-group.php' );
		if ( $template ) {
			$args = array(
				'group'       => $group,
				'type'        => $type,
				'attribute'   => $attribute,
				'label_html'  => $label_html,
				'items_html'  => $items_html,
				'clear_html'  => $clear_html,
				'more_html'   => $more_html,
				'settings'    => $settings,
				'context'     => $context,
				'size_style'  => $size_style,
			);
			include $template;
		}

		do_action( HookManager::ACTION_AFTER_SWATCH_GROUP, $group, $settings, $context );
		$html = ob_get_clean();

		/**
		 * Filter a rendered swatch group.
		 *
		 * @param string               $html     Group HTML.
		 * @param array<string, mixed> $group    Group data.
		 * @param array<string, mixed> $settings Plugin settings.
		 * @param string               $context  Render context.
		 */
		return (string) apply_filters( HookManager::FILTER_SWATCH_GROUP, $html, $group, $settings, $context );
	}

	/**
	 * Render a single swatch item with hooks.
	 *
	 * @param Types\SwatchTypeInterface $renderer Type renderer.
	 * @param array<string, mixed>      $term     Term data.
	 * @param array<string, mixed>      $group    Group data.
	 * @param array<string, mixed>      $settings Plugin settings.
	 * @param string                    $context  Render context.
	 * @return string
	 */
	private function render_item( Types\SwatchTypeInterface $renderer, array $term, array $group, array $settings, string $context ): string {
		$attribute   = isset( $group['attribute_raw'] ) ? (string) $group['attribute_raw'] : '';
		$is_selected = ! empty( $term['selected'] );
		$is_disabled = ! empty( $term['disabled'] );
		$size_style  = $this->build_size_style( $group );

		ob_start();
		do_action( HookManager::ACTION_BEFORE_SWATCH_ITEM, $term, $group, $settings, $context );
		do_action( HookManager::ACTION_BEFORE_TOOLTIP, $term, $settings, $context );

		$theme_template = beplus_advanced_swatches_for_woocommerce_locate_theme_template( 'swatch-item.php' );
		if ( '' !== $theme_template ) {
			$type = isset( $group['type'] ) ? (string) $group['type'] : $renderer->get_type();
			ob_start();
			include $theme_template;
			$item = (string) ob_get_clean();
		} else {
			$item = $renderer->render( $term, $settings, $is_selected, $is_disabled, $attribute );

			// Apply a per-attribute size override via an inline custom property so the
			// whole group (including tooltip positioning) scales consistently.
			if ( '' !== $size_style ) {
				$item = preg_replace( '/^<span(\s|>)/', '<span style="' . esc_attr( $size_style ) . '"$1', $item, 1 );
			}
		}

		/**
		 * Filter an individual swatch item HTML.
		 *
		 * @param string               $item     Swatch item HTML.
		 * @param array<string, mixed> $term     Term data.
		 * @param array<string, mixed> $group    Group data.
		 * @param array<string, mixed> $settings Plugin settings.
		 * @param string               $context  Render context.
		 */
		$item = (string) apply_filters( HookManager::FILTER_SWATCH_HTML, $item, $term, $group, $settings, $context );

		echo $item; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the type renderer.

		do_action( HookManager::ACTION_AFTER_TOOLTIP, $term, $settings, $context );
		do_action( HookManager::ACTION_AFTER_SWATCH_ITEM, $term, $group, $settings, $context );

		return (string) ob_get_clean();
	}

	/**
	 * Build an inline size style for a group, or an empty string to inherit global.
	 *
	 * @param array<string, mixed> $group Group data.
	 * @return string
	 */
	private function build_size_style( array $group ): string {
		$size = isset( $group['size'] ) ? absint( $group['size'] ) : 0;
		if ( $size < 12 || $size > 120 ) {
			return '';
		}
		return '--bpaswc-swatch-width:' . $size . 'px;--bpaswc-swatch-height:' . $size . 'px;';
	}
}
