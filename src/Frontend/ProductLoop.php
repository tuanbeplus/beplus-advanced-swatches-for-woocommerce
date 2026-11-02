<?php
/**
 * ProductLoop — renders swatches inside product loop items (shop/archive).
 *
 * @package BeplusAdvancedSwatchesForWoocommerce
 * @subpackage Frontend
 */

namespace BeplusAdvancedSwatchesForWoocommerce\Frontend;

use BeplusAdvancedSwatchesForWoocommerce\Core\AbstractModule;
use BeplusAdvancedSwatchesForWoocommerce\Core\HookManager;
use BeplusAdvancedSwatchesForWoocommerce\Swatches\SwatchRenderer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Injects swatch markup into product loop items at the configured position.
 */
class ProductLoop extends AbstractModule {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		if ( ! beplus_advanced_swatches_for_woocommerce_is_loop_enabled() ) {
			return;
		}

		$position = beplus_advanced_swatches_for_woocommerce_get_loop_position();

		/**
		 * Filter the resolved loop position.
		 *
		 * @param string $position Position slug.
		 */
		$position = (string) apply_filters( HookManager::FILTER_LOOP_POSITION, $position );

		$hook     = $this->get_hook_for_position( $position );
		$priority = $this->get_priority_for_position( $position );

		add_action( $hook, array( $this, 'render_loop_swatches' ), $priority );
	}

	/**
	 * Render swatches for the current loop product.
	 *
	 * @return void
	 */
	public function render_loop_swatches(): void {
		$product_id = get_the_ID();
		if ( ! $product_id ) {
			return;
		}

		$product = wc_get_product( $product_id );
		if ( ! $product || ! $product->is_type( 'variable' ) ) {
			return;
		}

		$renderer = $this->container->get( SwatchRenderer::class );
		$html     = $renderer->render_swatches( (int) $product_id, 'loop' );

		if ( '' === $html ) {
			return;
		}

		// Wrap in the loop partial so CSS/JS can target .bpaswc-loop-swatches.
		ob_start();
		beplus_advanced_swatches_for_woocommerce_get_template(
			'partials/loop-swatches.php',
			array(
				'product_id' => (int) $product_id,
				'html'       => $html,
			)
		);
		$wrapped = (string) ob_get_clean();

		if ( '' === trim( $wrapped ) ) {
			$wrapped = sprintf(
				'<div class="bpaswc-loop-swatches" data-product-id="%d">%s</div>',
				(int) $product_id,
				$html
			);
		}

		echo $wrapped; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped within the renderer/partial.
	}

	/**
	 * Map a position slug to a WooCommerce loop hook.
	 *
	 * @param string $position Position slug.
	 * @return string
	 */
	private function get_hook_for_position( string $position ): string {
		$map = array(
			'before_title'      => 'woocommerce_shop_loop_item_title',
			'after_title'       => 'woocommerce_shop_loop_item_title',
			'after_price'       => 'woocommerce_after_shop_loop_item_title',
			'after_rating'      => 'woocommerce_after_shop_loop_item_title',
			'after_add_to_cart' => 'woocommerce_after_shop_loop_item',
		);

		return $map[ $position ] ?? 'woocommerce_after_shop_loop_item_title';
	}

	/**
	 * Map a position slug to hook priority.
	 *
	 * @param string $position Position slug.
	 * @return int
	 */
	private function get_priority_for_position( string $position ): int {
		$map = array(
			'before_title'      => 5,
			'after_title'       => 15,
			'after_price'       => 15,
			'after_rating'      => 8,
			'after_add_to_cart' => 15,
		);

		return $map[ $position ] ?? 15;
	}
}
