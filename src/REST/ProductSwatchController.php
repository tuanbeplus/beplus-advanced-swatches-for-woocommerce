<?php
/**
 * ProductSwatchController — REST endpoints for the per-product swatch config.
 *
 * Powers the product data "Swatches" tab: a GET that returns the freshly
 * rendered panel (used to refresh after the Attributes tab is saved) and a
 * POST that persists the per-attribute swatch settings without a full product
 * Update.
 *
 * @package BeplusAdvancedSwatchesForWoocommerce
 * @subpackage REST
 */

namespace BeplusAdvancedSwatchesForWoocommerce\REST;

use BeplusAdvancedSwatchesForWoocommerce\Admin\ProductEditor;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin-only endpoint writing the per-product swatch configuration.
 */
class ProductSwatchController extends \WP_REST_Controller {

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
	protected $rest_base = 'product-swatches';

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
					'permission_callback' => array( $this, 'can_edit_product' ),
					'args'                => array(
						'product_id' => array(
							'type'              => 'integer',
							'required'          => true,
							'sanitize_callback' => 'absint',
						),
					),
				),
				array(
					'methods'             => \WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'save_product_swatches' ),
					'permission_callback' => array( $this, 'can_edit_product' ),
					'args'                => array(
						'product_id' => array(
							'type'              => 'integer',
							'required'          => true,
							'sanitize_callback' => 'absint',
						),
						'attributes' => array(
							'description' => __( 'Per-attribute swatch configuration keyed by attribute name.', 'beplus-advanced-swatches-for-woocommerce' ),
							'default'     => array(),
						),
					),
				),
			)
		);
	}

	/**
	 * Get the container-managed product editor.
	 *
	 * @return ProductEditor|\WP_Error
	 */
	protected function get_editor() {
		$editor = beplus_advanced_swatches_for_woocommerce_container()->get( ProductEditor::class );
		if ( ! $editor instanceof ProductEditor ) {
			return new \WP_Error(
				'bpaswc_editor_unavailable',
				__( 'Swatch editor is unavailable.', 'beplus-advanced-swatches-for-woocommerce' ),
				array( 'status' => 500 )
			);
		}

		return $editor;
	}

	/**
	 * Ensure the current user may edit the target product.
	 *
	 * @param \WP_REST_Request $request Request object.
	 * @return bool|\WP_Error
	 */
	public function can_edit_product( $request ) {
		$product_id = absint( $request->get_param( 'product_id' ) );

		if ( ! $product_id ) {
			return new \WP_Error(
				'bpaswc_invalid_product',
				__( 'Invalid product.', 'beplus-advanced-swatches-for-woocommerce' ),
				array( 'status' => 400 )
			);
		}

		if ( ! current_user_can( 'edit_product', $product_id ) ) {
			return new \WP_Error(
				'bpaswc_forbidden',
				__( 'You are not allowed to edit this product.', 'beplus-advanced-swatches-for-woocommerce' ),
				array( 'status' => rest_authorization_required_code() )
			);
		}

		return true;
	}

	/**
	 * Return the freshly rendered Swatches panel for a product.
	 *
	 * @param \WP_REST_Request $request Request object.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_product_swatches( $request ) {
		$product_id = absint( $request->get_param( 'product_id' ) );

		$editor = $this->get_editor();
		if ( is_wp_error( $editor ) ) {
			return $editor;
		}

		return rest_ensure_response(
			array(
				'html' => $editor->get_panel_html( $product_id ),
			)
		);
	}

	/**
	 * Persist the swatch configuration for a product.
	 *
	 * @param \WP_REST_Request $request Request object.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function save_product_swatches( $request ) {
		$product_id = absint( $request->get_param( 'product_id' ) );
		$raw_attrs  = $request->get_param( 'attributes' );

		if ( ! is_array( $raw_attrs ) ) {
			$raw_attrs = array();
		}

		$editor = $this->get_editor();
		if ( is_wp_error( $editor ) ) {
			return $editor;
		}

		$config = $editor->persist_swatch_config( $product_id, $raw_attrs );

		return rest_ensure_response(
			array(
				'saved'  => true,
				'config' => $config,
			)
		);
	}
}
