<?php
/**
 * SettingsController — REST endpoint for reading/updating plugin settings.
 *
 * @package BeplusAdvancedSwatchesForWoocommerce
 * @subpackage REST
 */

namespace BeplusAdvancedSwatchesForWoocommerce\REST;

use BeplusAdvancedSwatchesForWoocommerce\Settings\SettingsRegistry;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin-only endpoint for the plugin settings array.
 */
class SettingsController extends \WP_REST_Controller {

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
	protected $rest_base = 'settings';

	/**
	 * Option key.
	 *
	 * @var string
	 */
	private string $option_key = 'beplus_advanced_swatches_for_woocommerce_settings';

	/**
	 * Register routes.
	 *
	 * @return void
	 */
	public function register_routes() {
		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base,
			array(
				array(
					'methods'             => \WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_settings' ),
					'permission_callback' => array( $this, 'permissions_check' ),
				),
				array(
					'methods'             => \WP_REST_Server::EDITABLE,
					'callback'            => array( $this, 'update_settings' ),
					'permission_callback' => array( $this, 'permissions_check' ),
				),
			)
		);
	}

	/**
	 * Capability check.
	 *
	 * @return bool
	 */
	public function permissions_check(): bool {
		return current_user_can( 'manage_woocommerce' );
	}

	/**
	 * Get merged settings.
	 *
	 * @return \WP_REST_Response
	 */
	public function get_settings(): \WP_REST_Response {
		return rest_ensure_response( beplus_advanced_swatches_for_woocommerce_get_settings() );
	}

	/**
	 * Update settings via the registry sanitizer.
	 *
	 * @param \WP_REST_Request $request Request object.
	 * @return \WP_REST_Response
	 */
	public function update_settings( $request ): \WP_REST_Response {
		$input = $request->get_json_params();
		if ( ! is_array( $input ) ) {
			$input = (array) $request->get_params();
		}

		$existing = beplus_advanced_swatches_for_woocommerce_get_settings();

		// Partial updates: merge onto the current values before sanitizing so
		// omitted keys/checkboxes keep their saved state instead of resetting.
		$merged = array_merge( $existing, $input );

		if ( isset( $input['colors'] ) && is_array( $input['colors'] ) ) {
			$merged['colors'] = array_merge(
				isset( $existing['colors'] ) && is_array( $existing['colors'] ) ? $existing['colors'] : array(),
				$input['colors']
			);
		}

		$registry = beplus_advanced_swatches_for_woocommerce_container()->get( SettingsRegistry::class );
		$clean    = $registry->sanitize_settings( $merged );

		update_option( $this->option_key, $clean );
		beplus_advanced_swatches_for_woocommerce_reset_settings_cache();

		return rest_ensure_response( beplus_advanced_swatches_for_woocommerce_get_settings() );
	}
}
