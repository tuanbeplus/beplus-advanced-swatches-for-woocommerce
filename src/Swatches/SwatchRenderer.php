<?php
/**
 * SwatchRenderer — central engine that renders swatch markup with hooks.
 *
 * @package BeplusAdvancedSwatchesForWoocommerce
 * @subpackage Swatches
 */

namespace BeplusAdvancedSwatchesForWoocommerce\Swatches;

use BeplusAdvancedSwatchesForWoocommerce\Admin\AttributeConfig;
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
	 * Monotonic counter for unique group/label element ids within a request.
	 *
	 * @var int
	 */
	private static int $group_sequence = 0;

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

		// Display-only instances (the Product Swatches block and the
		// [beplus_product_swatches] shortcode) render a static preview: they
		// have no WooCommerce variations form to drive, so their swatches must
		// not pretend to select a variation.
		$display_only = ! empty( $overrides['display_only'] );
		$settings['display_only'] = $display_only;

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
				'product_id'   => $product_id,
				'context'      => $context,
				'data'         => $data,
				'before'       => $before,
				'groups'       => $groups,
				'after'        => $after,
				'settings'     => $settings,
				'display_only' => $display_only,
			)
		);
		$html = (string) ob_get_clean();

		// Defensive fallback if a theme removes/renames the wrapper template.
		if ( '' === trim( $html ) ) {
			$html = sprintf(
				'<div class="bpaswc-swatches bpaswc-swatches--%1$s%2$s" data-product-id="%3$d" data-context="%1$s"%4$s>%5$s%6$s%7$s</div>',
				esc_attr( $context ),
				$display_only ? ' bpaswc-swatches--display-only' : '',
				$product_id,
				$display_only ? ' data-bpaswc-display-only="1"' : '',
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

		// The "lazy load" setting only applies to catalogue (loop) imagery.
		// A single-product swatch is part of the main view, so never lazy-load
		// it. Force the flag off for every non-loop context (settings are a
		// local copy, so the caller's array is untouched).
		if ( 'loop' !== $context ) {
			$settings['loop_lazy_load'] = false;
		}

		// Loop has its own label toggle; override the global show_attribute_label
		// for loop context so each context can be controlled independently.
		if ( 'loop' === $context ) {
			$settings['show_attribute_label'] = ! empty( $settings['loop_show_label'] );
		}

		$attribute  = isset( $group['attribute_raw'] ) ? (string) $group['attribute_raw'] : '';
		$terms      = isset( $group['terms'] ) && is_array( $group['terms'] ) ? $group['terms'] : array();
		$size_style = $this->build_size_style( $group );

		// Group arrangement: the grid class + column custom properties. The
		// `+N more` badge (loop) is rendered inside `__items` too, so it is
		// allowed to span the whole row in grid mode.
		$group_layout = isset( $group['group_layout'] ) ? AttributeConfig::normalize_group_layout( (string) $group['group_layout'] ) : 'inline';
		$grid_columns = isset( $group['grid_columns'] ) ? absint( $group['grid_columns'] ) : 0;
		if ( $grid_columns < 2 ) {
			$grid_columns = min( 10, max( 2, absint( beplus_advanced_swatches_for_woocommerce_get_setting( 'grid_columns', 4 ) ) ) );
		}
		$layout_style = $this->build_layout_style( $group_layout, $grid_columns );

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

		$group_label = isset( $group['label'] ) ? trim( (string) $group['label'] ) : '';

		$label_html = '';
		$label_id   = '';
		if ( ! empty( $settings['show_attribute_label'] ) && '' !== $group_label ) {
			++self::$group_sequence;
			$label_id   = 'bpaswc-group-label-' . self::$group_sequence;
			$label_html = sprintf(
				'<span class="bpaswc-swatch-group__label" id="%s">%s</span>',
				esc_attr( $label_id ),
				esc_html( $group_label )
			);
		}

		$clear_html = '';
		if ( empty( $settings['display_only'] ) && ! empty( $settings['show_clear_link'] ) && 'single' === $context ) {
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
				'label_id'    => $label_id,
				'group_label' => $group_label,
				'items_html'  => $items_html,
				'clear_html'  => $clear_html,
				'more_html'   => $more_html,
				'settings'     => $settings,
				'context'      => $context,
				'size_style'   => $size_style,
				'group_layout' => $group_layout,
				'layout_style' => $layout_style,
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
			// `$renderer`, `$term`, `$group`, `$settings`, `$context`,
			// `$attribute`, `$is_selected`, `$is_disabled` and `$size_style` are
			// in scope for the override. `$renderer` is the resolved type
			// renderer so the template can reuse `build_classes()`,
			// `build_attributes()`, `tooltip_link()` and `render_tooltip()` —
			// the loop image-swap payload and the `aria-describedby` tooltip
			// link then cannot drift from the built-in markup.
			include $theme_template;
			$item = (string) ob_get_clean();
		} else {
			$item = $renderer->render( $term, $settings, $is_selected, $is_disabled, $attribute );
		}

		// Apply the per-attribute size override to whichever markup was
		// produced, so a theme's swatch-item.php override keeps the inline
		// custom properties too (previously only the default renderer did).
		$item = $this->apply_size_style( $item, $size_style );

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
	 * Inject a per-group size custom property into a swatch item's root element.
	 *
	 * Applies to both the built-in renderers and a theme's `swatch-item.php`
	 * override. When the root element already carries a `style` attribute the
	 * custom properties are merged into it instead of adding a duplicate
	 * attribute; otherwise a new `style` attribute is added.
	 *
	 * @param string $item       Rendered swatch item HTML.
	 * @param string $size_style CSS custom-property declarations, or '' to skip.
	 * @return string
	 */
	private function apply_size_style( string $item, string $size_style ): string {
		if ( '' === $size_style || '' === trim( $item ) ) {
			return $item;
		}

		$result = preg_replace_callback(
			'/^(\s*<[a-zA-Z][a-zA-Z0-9-]*)([^>]*?)(\s*\/?>)/s',
			static function ( array $matches ) use ( $size_style ): string {
				$attributes = $matches[2];

				if ( preg_match( '/style\s*=\s*(["\'])(.*?)\1/is', $attributes, $style_match ) ) {
					$merged     = rtrim( $style_match[2], " \t\n\r\0\x0B;" ) . ';' . $size_style;
					$attributes = str_replace(
						$style_match[0],
						'style="' . $merged . '"',
						$attributes
					);
				} else {
					$attributes .= ' style="' . esc_attr( $size_style ) . '"';
				}

				return $matches[1] . $attributes . $matches[3];
			},
			$item,
			1
		);

		return (string) $result;
	}

	/**
	 * Build an inline size style for a group, or an empty string to inherit global.
	 *
	 * Each dimension is optional: only the resolved ones are emitted, so an
	 * attribute that overrides just the width keeps the global height.
	 *
	 * @param array<string, mixed> $group Group data.
	 * @return string
	 */
	private function build_size_style( array $group ): string {
		$width  = isset( $group['size_width'] ) ? absint( $group['size_width'] ) : 0;
		$height = isset( $group['size_height'] ) ? absint( $group['size_height'] ) : 0;

		// Back-compat for a single-value `size` supplied by an external filter.
		if ( 0 === $width && 0 === $height && ! empty( $group['size'] ) ) {
			$width  = absint( $group['size'] );
			$height = $width;
		}

		$style = '';
		if ( $width > 0 ) {
			$style .= '--bpaswc-swatch-width:' . $width . 'px;';
		}
		if ( $height > 0 ) {
			$style .= '--bpaswc-swatch-height:' . $height . 'px;';
		}

		return $style;
	}

	/**
	 * Build the inline style for a group's grid arrangement, or '' for inline.
	 *
	 * Emits the column count as a custom property plus a mobile variant so the
	 * stylesheet never has to call `min()` inside `repeat()` (support for a
	 * calculation there is not universal). Narrow screens drop to at most
	 * 3 columns; 1 column would just look like the inline row.
	 *
	 * @param string $group_layout Resolved layout slug (inline|grid).
	 * @param int    $grid_columns Resolved column count (2–10).
	 * @return string CSS custom-property declarations.
	 */
	private function build_layout_style( string $group_layout, int $grid_columns ): string {
		if ( 'grid' !== $group_layout ) {
			return '';
		}

		$columns     = min( 10, max( 2, $grid_columns ) );
		$mobile_cols = min( 3, $columns );

		return sprintf(
			'--bpaswc-grid-cols:%1$d;--bpaswc-grid-cols-mobile:%2$d;',
			$columns,
			$mobile_cols
		);
	}
}
