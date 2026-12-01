<?php
/**
 * SwatchController — REST endpoint exposing a product's swatch data.
 *
 * @package BeplusAdvancedSwatchesForWoocommerce
 * @subpackage REST
 */

namespace BeplusAdvancedSwatchesForWoocommerce\REST;

use BeplusAdvancedSwatchesForWoocommerce\Swatches\SwatchDataProvider;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Public read-only endpoint returning swatch data for a product.
 */
class SwatchController extends \WP_REST_Controller {

	/**
	 * REST namespace.
	 *
	 * @var string
	 */
	protected $namespace = 'beplus-advanced-swatches-for-woocommerce/v1';

	/**
	 * REST base.
	 *
	 * @var string
	 */
	protected $rest_base = 'swatches';

	/**
	 * Register routes.
	 *
	 * @return void
	 */
	public function register_routes() {
		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/(?P<product_id>[\d]+)',
			array(
				array(
					'methods'             => \WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_product_swatches' ),
					'permission_callback' => '__return_true',
					'args'                => array(
						'product_id' => array(
							'type'              => 'integer',
							'required'          => true,
							'sanitize_callback' => 'absint',
						),
						'context'    => array(
							'type'    => 'string',
							'default' => 'single',
							'enum'    => array( 'single', 'loop' ),
						),
					),
				),
			)
		);
	}

	/**
	 * Return swatch data for a product.
	 *
	 * @param \WP_REST_Request $request Request object.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_product_swatches( $request ) {
		$product_id = absint( $request->get_param( 'product_id' ) );
		$context    = (string) $request->get_param( 'context' );

		$product         = wc_get_product( $product_id );
		$is_published    = $product && ! in_array( $product->get_status(), array( 'trash', 'draft', 'pending', 'auto-draft' ), true );
		if ( ! $product || ! $is_published ) {
			return new \WP_Error(
				'bpaswc_invalid_product',
				__( 'Product not found.', 'beplus-advanced-swatches-for-woocommerce' ),
				array( 'status' => 404 )
			);
		}

		$provider = beplus_advanced_swatches_for_woocommerce_container()->get( SwatchDataProvider::class );
		$data     = $provider->get_product_swatch_data( $product_id, $context );

		return rest_ensure_response( $data );
	}
}
