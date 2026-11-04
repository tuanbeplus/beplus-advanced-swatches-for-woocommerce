<?php
/**
 * Plugin bootstrap class.
 *
 * @package BeplusAdvancedSwatchesForWoocommerce
 * @subpackage Core
 */

namespace BeplusAdvancedSwatchesForWoocommerce\Core;

use BeplusAdvancedSwatchesForWoocommerce\Settings\SettingsRegistry;
use BeplusAdvancedSwatchesForWoocommerce\Blocks\BlockRegistry;
use BeplusAdvancedSwatchesForWoocommerce\Swatches\SwatchTypeRegistry;
use BeplusAdvancedSwatchesForWoocommerce\Swatches\SwatchRenderer;
use BeplusAdvancedSwatchesForWoocommerce\Swatches\SwatchDataProvider;
use BeplusAdvancedSwatchesForWoocommerce\Frontend\SingleProduct;
use BeplusAdvancedSwatchesForWoocommerce\Frontend\ProductLoop;
use BeplusAdvancedSwatchesForWoocommerce\Frontend\VariationHandler;
use BeplusAdvancedSwatchesForWoocommerce\Admin\TermMeta;
use BeplusAdvancedSwatchesForWoocommerce\Admin\AttributeConfig;
use BeplusAdvancedSwatchesForWoocommerce\Admin\ProductEditor;
use BeplusAdvancedSwatchesForWoocommerce\Styling\StylingModule;
use BeplusAdvancedSwatchesForWoocommerce\REST\SwatchController;
use BeplusAdvancedSwatchesForWoocommerce\REST\SettingsController;
use BeplusAdvancedSwatchesForWoocommerce\REST\ProductSwatchController;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Plugin {

	/**
	 * DI Container.
	 *
	 * @var Container
	 */
	private Container $container;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->container = new Container();
	}

	/**
	 * Get the DI container.
	 *
	 * @return Container
	 */
	public function get_container(): Container {
		return $this->container;
	}

	/**
	 * Boot the plugin.
	 *
	 * @return void
	 */
	public function boot(): void {
		$this->register_core_services();
		$this->register_services_from_filter();
		$this->boot_registered_modules();

		add_action( 'rest_api_init', array( $this, 'init_rest_controllers' ) );
		add_filter( 'block_categories_all', array( $this, 'register_block_category' ) );
	}

	/**
	 * Register services into DI container.
	 *
	 * @return void
	 */
	private function register_core_services(): void {
		$this->container->set( SettingsRegistry::class, function ( Container $c ) {
			return new SettingsRegistry( $c );
		} );

		$this->container->set( BlockRegistry::class, function ( Container $c ) {
			return new BlockRegistry( $c );
		} );

		$this->container->set( AssetLoader::class, function ( Container $c ) {
			return new AssetLoader( $c );
		} );

		$this->container->set( SwatchTypeRegistry::class, function ( Container $c ) {
			return new SwatchTypeRegistry( $c );
		} );

		$this->container->set( SwatchDataProvider::class, function ( Container $c ) {
			return new SwatchDataProvider( $c );
		} );

		$this->container->set( SwatchRenderer::class, function ( Container $c ) {
			return new SwatchRenderer( $c );
		} );

		$this->container->set( SingleProduct::class, function ( Container $c ) {
			return new SingleProduct( $c );
		} );

		$this->container->set( ProductLoop::class, function ( Container $c ) {
			return new ProductLoop( $c );
		} );

		$this->container->set( VariationHandler::class, function ( Container $c ) {
			return new VariationHandler( $c );
		} );

		$this->container->set( TermMeta::class, function ( Container $c ) {
			return new TermMeta( $c );
		} );

		$this->container->set( AttributeConfig::class, function ( Container $c ) {
			return new AttributeConfig( $c );
		} );

		$this->container->set( ProductEditor::class, function ( Container $c ) {
			return new ProductEditor( $c );
		} );

		$this->container->set( StylingModule::class, function ( Container $c ) {
			return new StylingModule( $c );
		} );
	}

	/**
	 * Allow third-party extensions to register custom services via filter.
	 *
	 * @return void
	 */
	private function register_services_from_filter(): void {
		$services = apply_filters( HookManager::SERVICES, array() );
		if ( is_array( $services ) && ! empty( $services ) ) {
			$this->container->register( $services );
		}
	}

	/**
	 * Instantiate and call register() on all registered modules.
	 *
	 * @return void
	 */
	private function boot_registered_modules(): void {
		$modules = array(
			SettingsRegistry::class,
			BlockRegistry::class,
			AssetLoader::class,
			SwatchTypeRegistry::class,
			SwatchDataProvider::class,
			SwatchRenderer::class,
			SingleProduct::class,
			ProductLoop::class,
			VariationHandler::class,
			TermMeta::class,
			AttributeConfig::class,
			ProductEditor::class,
			StylingModule::class,
		);

		foreach ( $modules as $module_class ) {
			if ( $this->container->has( $module_class ) ) {
				$module = $this->container->get( $module_class );
				if ( $module instanceof AbstractModule ) {
					$module->register();
				}
			}
		}
	}

	/**
	 * Initialize REST API controllers.
	 *
	 * @return void
	 */
	public function init_rest_controllers(): void {
		$swatch_controller = new SwatchController();
		$swatch_controller->register_routes();

		$settings_controller = new SettingsController();
		$settings_controller->register_routes();

		$product_swatch_controller = new ProductSwatchController();
		$product_swatch_controller->register_routes();
	}

	/**
	 * Register Gutenberg block category.
	 *
	 * @param array<int, array<string, mixed>> $categories Block categories.
	 * @return array<int, array<string, mixed>>
	 */
	public function register_block_category( array $categories ): array {
		$categories[] = array(
			'slug'  => 'beplus-advanced-swatches-for-woocommerce',
			'title' => __( 'Beplus Advanced Swatches for WooCommerce', 'beplus-advanced-swatches-for-woocommerce' ),
		);

		return $categories;
	}

	/**
	 * Plugin activation actions.
	 *
	 * @return void
	 */
	public function activate(): void {
		// Set default settings if none exist yet.
		if ( false === get_option( 'beplus_advanced_swatches_for_woocommerce_settings' ) ) {
			$defaults = beplus_advanced_swatches_for_woocommerce_get_settings();
			add_option( 'beplus_advanced_swatches_for_woocommerce_settings', $defaults, '', 'yes' );
		}
		flush_rewrite_rules();
	}

	/**
	 * Plugin deactivation actions.
	 *
	 * @return void
	 */
	public function deactivate(): void {
		flush_rewrite_rules();
	}
}
