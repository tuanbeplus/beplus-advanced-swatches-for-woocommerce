<?php
/**
 * AssetLoader — enqueues frontend and admin compiled assets.
 *
 * @package BeplusAdvancedSwatchesForWoocommerce
 * @subpackage Core
 */

namespace BeplusAdvancedSwatchesForWoocommerce\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers and enqueues the built stylesheets/scripts and their localized data.
 */
class AssetLoader extends AbstractModule {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin' ) );
	}

	/**
	 * Enqueue front-end assets on WooCommerce contexts.
	 *
	 * @return void
	 */
	public function enqueue_frontend(): void {
		$settings = beplus_advanced_swatches_for_woocommerce_get_settings();

		// Swatches can surface on WooCommerce pages, in the product-loop block,
		// or anywhere the Product Swatches block is placed — so load on any
		// front-end view unless a site explicitly opts out.
		$is_wc_context = function_exists( 'is_woocommerce' )
			&& ( is_woocommerce() || is_cart() || is_checkout() || is_account_page() );

		// Swatches may be rendered anywhere (shortcode, block, custom template),
		// so assets load on every front-end request unless filtered out.
		$should_load = true;

		/**
		 * Filter whether front-end swatch assets should load on this request.
		 *
		 * @param bool $should_load  Whether to enqueue assets.
		 * @param bool $is_wc_context Whether the current request is a WC page.
		 */
		if ( ! apply_filters( 'beplus_advanced_swatches_for_woocommerce_load_frontend_assets', $should_load, $is_wc_context ) ) {
			return;
		}

		$style_path = $this->plugin_dir . 'assets/css/swatches.css';
		$script_asset = $this->plugin_dir . 'assets/js/swatches.asset.php';

		wp_enqueue_style(
			'bpaswc-swatches',
			$this->plugin_url . 'assets/css/swatches.css',
			array(),
			file_exists( $style_path ) ? (string) filemtime( $style_path ) : $this->version
		);

		$asset = file_exists( $script_asset ) ? include $script_asset : array(
			'dependencies' => array(),
			'version'      => $this->version,
		);

		$dependencies = isset( $asset['dependencies'] ) && is_array( $asset['dependencies'] )
			? $asset['dependencies']
			: array();
		$dependencies[] = 'jquery';

		if ( function_exists( 'is_product' ) && is_product() ) {
			$dependencies[] = 'wc-add-to-cart-variation';
		}

		wp_enqueue_script(
			'bpaswc-swatches',
			$this->plugin_url . 'assets/js/swatches.js',
			array_unique( $dependencies ),
			isset( $asset['version'] ) ? (string) $asset['version'] : $this->version,
			true
		);

		wp_localize_script( 'bpaswc-swatches', 'bpaswcData', $this->get_frontend_data( $settings ) );
	}

	/**
	 * Build the data payload passed to the frontend script.
	 *
	 * @param array<string, mixed> $settings Plugin settings.
	 * @return array<string, mixed>
	 */
	private function get_frontend_data( array $settings ): array {
		return array(
			'restUrl'         => esc_url_raw( rest_url( 'beplus-advanced-swatches-for-woocommerce/v1/' ) ),
			'ajaxUrl'         => esc_url_raw( admin_url( 'admin-ajax.php' ) ),
			'nonce'           => wp_create_nonce( 'wp_rest' ),
			'ajaxNonce'       => wp_create_nonce( 'bpaswc_frontend' ),
			'autoSelectFirst' => ! empty( $settings['auto_select_first'] ),
			'showClear'       => ! empty( $settings['show_clear_link'] ),
			'loopEnabled'     => ! empty( $settings['enable_loop'] ),
			'loopImageSwap'   => ! empty( $settings['loop_image_swap'] ),
			'tooltipEnabled'  => ! empty( $settings['tooltip_enabled'] ),
			'outOfStockStyle' => beplus_advanced_swatches_for_woocommerce_get_out_of_stock_style(),
			'i18n'            => array(
				'clear'        => __( 'Clear', 'beplus-advanced-swatches-for-woocommerce' ),
				'moreCount'    => isset( $settings['loop_more_text'] ) ? (string) $settings['loop_more_text'] : '+{count} more',
				'outOfStock'   => __( 'Out of stock', 'beplus-advanced-swatches-for-woocommerce' ),
				'selectOption' => __( 'Choose an option', 'beplus-advanced-swatches-for-woocommerce' ),
			),
		);
	}

	/**
	 * Enqueue admin assets on the plugin settings screen only.
	 *
	 * @param string $hook_suffix Current admin page hook suffix.
	 * @return void
	 */
	public function enqueue_admin( string $hook_suffix ): void {
		$screen   = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		$taxonomy = isset( $_REQUEST['taxonomy'] ) ? sanitize_key( wp_unslash( $_REQUEST['taxonomy'] ) ) : '';
		if ( $screen && ! empty( $screen->taxonomy ) ) {
			$taxonomy = $screen->taxonomy;
		}

		$is_settings_page = false !== strpos( $hook_suffix, 'beplus-advanced-swatches-for-woocommerce' );
		$is_term_page     = in_array( $hook_suffix, array( 'edit-tags.php', 'term.php' ), true ) && 0 === strpos( $taxonomy, 'pa_' );
		$is_product_page  = in_array( $hook_suffix, array( 'post.php', 'post-new.php' ), true ) && ( ! $screen || 'product' === $screen->post_type );

		$should_load = $is_settings_page || $is_term_page || $is_product_page;

		/**
		 * Filter whether the admin assets should load on the current screen.
		 *
		 * @param bool   $should_load Whether this is an admin screen that uses swatches assets.
		 * @param string $hook_suffix Current admin page hook.
		 */
		if ( ! apply_filters( 'beplus_advanced_swatches_for_woocommerce_load_admin_assets', $should_load, $hook_suffix ) ) {
			return;
		}

		$admin_style = $this->plugin_dir . 'admin/css/admin.css';

		// WordPress color picker powers every colour field on the settings screen.
		wp_enqueue_style( 'wp-color-picker' );

		wp_enqueue_style(
			'bpaswc-admin',
			$this->plugin_url . 'admin/css/admin.css',
			array( 'dashicons', 'wp-color-picker' ),
			file_exists( $admin_style ) ? (string) filemtime( $admin_style ) : $this->version
		);

		$settings_asset = $this->plugin_dir . 'admin/js/settings.asset.php';
		$asset          = file_exists( $settings_asset ) ? include $settings_asset : array(
			'dependencies' => array(),
			'version'      => $this->version,
		);

		$dependencies   = isset( $asset['dependencies'] ) && is_array( $asset['dependencies'] )
			? $asset['dependencies']
			: array();
		$dependencies[] = 'jquery';
		$dependencies[] = 'wp-color-picker';

		// The media modal powers swatch image uploads on product & attribute term screens.
		if ( $is_product_page || $is_term_page ) {
			wp_enqueue_media();
			$dependencies[] = 'media-editor';
		}

		wp_enqueue_script(
			'bpaswc-admin',
			$this->plugin_url . 'admin/js/settings.js',
			array_unique( $dependencies ),
			isset( $asset['version'] ) ? (string) $asset['version'] : $this->version,
			true
		);

		wp_localize_script(
			'bpaswc-admin',
			'bpaswcAdmin',
			array(
				'restUrl' => esc_url_raw( rest_url( 'beplus-advanced-swatches-for-woocommerce/v1/' ) ),
				'nonce'   => wp_create_nonce( 'wp_rest' ),
				'i18n'    => array(
					'saved'         => __( 'Settings saved.', 'beplus-advanced-swatches-for-woocommerce' ),
					'error'         => __( 'Something went wrong.', 'beplus-advanced-swatches-for-woocommerce' ),
					'chooseImage'   => __( 'Choose Swatch Image', 'beplus-advanced-swatches-for-woocommerce' ),
					'useImage'      => __( 'Use this image', 'beplus-advanced-swatches-for-woocommerce' ),
					'saving'        => __( 'Saving…', 'beplus-advanced-swatches-for-woocommerce' ),
					'swatchesSaved' => __( 'Swatches saved.', 'beplus-advanced-swatches-for-woocommerce' ),
					'invalidProduct' => __( 'Save the product once before syncing swatches.', 'beplus-advanced-swatches-for-woocommerce' ),
				),
			)
		);
	}
}
