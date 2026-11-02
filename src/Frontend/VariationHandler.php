<?php
/**
 * VariationHandler — supports swatch/variation syncing for WooCommerce.
 *
 * @package BeplusAdvancedSwatchesForWoocommerce
 * @subpackage Frontend
 */

namespace BeplusAdvancedSwatchesForWoocommerce\Frontend;

use BeplusAdvancedSwatchesForWoocommerce\Core\AbstractModule;
use BeplusAdvancedSwatchesForWoocommerce\Core\HookManager;
use BeplusAdvancedSwatchesForWoocommerce\Swatches\SwatchDataProvider;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Provides variation availability data and JSON payloads for the frontend JS.
 *
 * The heavy lifting (clicking a swatch, triggering WooCommerce's own
 * `found_variation` event, etc.) is performed client-side; this class prepares
 * the server-side data and exposes a lightweight availability endpoint.
 */
class VariationHandler extends AbstractModule {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'wp_ajax_bpaswc_get_variation_availability', array( $this, 'ajax_get_availability' ) );
		add_action( 'wp_ajax_nopriv_bpaswc_get_variation_availability', array( $this, 'ajax_get_availability' ) );
	}

	/**
	 * Build the variation matrix for a product.
	 *
	 * Returns a map of variation ID => attributes + availability so the
	 * frontend can disable unavailable combinations.
	 *
	 * @param int $product_id Product ID.
	 * @return array<string, mixed>
	 */
	public function get_variation_matrix( int $product_id ): array {
		$product = wc_get_product( $product_id );
		if ( ! $product || ! $product->is_type( 'variable' ) ) {
			return array();
		}

		$matrix = array();

		foreach ( $product->get_children() as $child_id ) {
			$variation = wc_get_product( $child_id );
			if ( ! $variation instanceof \WC_Product_Variation ) {
				continue;
			}

			$matrix[ $child_id ] = array(
				'attributes'  => $variation->get_variation_attributes(),
				'is_in_stock' => $variation->is_in_stock(),
				'is_purchasable' => $variation->is_purchasable(),
				'image_id'    => (int) $variation->get_image_id(),
			);
		}

		/**
		 * Filter the variation matrix returned for swatch syncing.
		 *
		 * @param array<string, mixed> $matrix     Variation matrix.
		 * @param int                  $product_id Product ID.
		 */
		return (array) apply_filters( HookManager::FILTER_SWATCH_DATA, $matrix, $product_id, 'variation_matrix' );
	}

	/**
	 * AJAX: return availability for a given product/attribute combination.
	 *
	 * @return void
	 */
	public function ajax_get_availability(): void {
		check_ajax_referer( 'bpaswc_frontend', 'nonce' );

		$product_id = isset( $_POST['product_id'] ) ? absint( wp_unslash( $_POST['product_id'] ) ) : 0;
		if ( ! $product_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid product.', 'beplus-advanced-swatches-for-woocommerce' ) ), 400 );
		}

		$matrix = $this->get_variation_matrix( $product_id );

		wp_send_json_success( array( 'variations' => $matrix ) );
	}
}
