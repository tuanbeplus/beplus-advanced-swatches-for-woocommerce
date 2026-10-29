<?php
/**
 * AbstractModule base class for all modules.
 *
 * @package BeplusAdvancedSwatchesForWoocommerce
 * @subpackage Core
 */

namespace BeplusAdvancedSwatchesForWoocommerce\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

abstract class AbstractModule {

	/**
	 * Service container.
	 *
	 * @var Container
	 */
	protected Container $container;

	/**
	 * Plugin version.
	 *
	 * @var string
	 */
	protected string $version;

	/**
	 * Plugin directory path.
	 *
	 * @var string
	 */
	protected string $plugin_dir;

	/**
	 * Plugin URL.
	 *
	 * @var string
	 */
	protected string $plugin_url;

	/**
	 * Constructor.
	 *
	 * @param Container $container DI container.
	 */
	public function __construct( Container $container ) {
		$this->container  = $container;
		$this->version    = BEPLUS_ADVANCED_SWATCHES_FOR_WOOCOMMERCE_VERSION;
		$this->plugin_dir = BEPLUS_ADVANCED_SWATCHES_FOR_WOOCOMMERCE_PLUGIN_DIR;
		$this->plugin_url = BEPLUS_ADVANCED_SWATCHES_FOR_WOOCOMMERCE_PLUGIN_URL;
	}

	/**
	 * Register hooks, listeners, and filters.
	 *
	 * @return void
	 */
	abstract public function register(): void;
}
