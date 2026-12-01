<?php
/**
 * AssetLoader — enqueues frontend and admin compiled assets.
 *
 * @package BeplusAdvancedSwatchesForWoocommerce
 * @subpackage Core
 */

namespace BeplusAdvancedSwatchesForWoocommerce\Core;

use BeplusAdvancedSwatchesForWoocommerce\Admin\SwatchOverview;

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

		// Swatches render on WooCommerce product/shop views, wherever the
		// Product Swatches block appears, and wherever the shortcode is used.
		$is_wc_context = $this->is_wc_context();
		$should_load   = $is_wc_context || $this->content_embeds_swatches() || $this->block_template_embeds_swatches();

		/**
		 * Filter whether front-end swatch assets should load on this request.
		 *
		 * Sites that render swatches through a path this check cannot detect
		 * (page builders, custom PHP templates, widgets) can return true here.
		 *
		 * @param bool $should_load  Whether to enqueue assets.
		 * @param bool $is_wc_context Whether the current request is a WC product/shop view.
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
	 * Whether the current request is a WooCommerce product/shop view.
	 *
	 * @return bool
	 */
	private function is_wc_context(): bool {
		if ( ! function_exists( 'is_woocommerce' ) ) {
			return false;
		}

		return is_woocommerce() || ( function_exists( 'is_product' ) && is_product() );
	}

	/**
	 * Whether the queried post embeds swatches via the shortcode, our block, or
	 * a WooCommerce block that can render products (and thus loop swatches).
	 *
	 * @return bool
	 */
	private function content_embeds_swatches(): bool {
		if ( ! is_singular() ) {
			return false;
		}

		$post = get_post();
		if ( ! $post instanceof \WP_Post ) {
			return false;
		}

		$content = (string) $post->post_content;

		if ( $this->markup_embeds_swatches( $content ) ) {
			return true;
		}

		// Page builders (Elementor, Beaver Builder, Divi, …) store their layout
		// as post meta, not in post_content. Detect the most common widgets that
		// render a WooCommerce product loop.
		return $this->page_builder_embeds_products( $post->ID );
	}

	/**
	 * Whether a page-builder layout stored in post meta contains a widget that
	 * renders a WooCommerce product loop (Elementor, Beaver Builder, Divi).
	 *
	 * Only the meta keys that actually store rendered widget data are checked;
	 * the string search is intentionally broad — a false positive just loads
	 * a few extra KB of CSS/JS, while a false negative silently breaks the loop.
	 *
	 * @param int $post_id Post ID.
	 * @return bool
	 */
	private function page_builder_embeds_products( int $post_id ): bool {
		// Elementor stores its data in _elementor_data as a JSON string.
		$elementor_data = get_post_meta( $post_id, '_elementor_data', true );
		if ( is_string( $elementor_data ) && '' !== $elementor_data ) {
			// Look for any widget type that renders WooCommerce products.
			if ( preg_match( '/"widgetType"\s*:\s*"woocommerce-(?:products|archive-products|product-related|product-upsell|product-data-tabs|cart|checkout)[^"]*"/', $elementor_data ) ) {
				return true;
			}
		}

		// Beaver Builder stores its data in _fl_builder_data (serialised).
		$bb_data = get_post_meta( $post_id, '_fl_builder_data', true );
		if ( ! empty( $bb_data ) ) {
			$serialised = maybe_serialize( $bb_data );
			if ( is_string( $serialised ) && false !== strpos( $serialised, 'woo' ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Whether the active block-theme template renders swatches.
	 *
	 * Block themes supply layout via templates rather than post content, so a
	 * front page containing a Products/Query block would otherwise be missed.
	 *
	 * @return bool
	 */
	private function block_template_embeds_swatches(): bool {
		$content = isset( $GLOBALS['_wp_current_template_content'] ) ? (string) $GLOBALS['_wp_current_template_content'] : '';
		if ( '' === trim( $content ) ) {
			return false;
		}

		return $this->markup_embeds_swatches( $content );
	}

	/**
	 * Whether a block-markup string contains the shortcode, our block, or any
	 * WooCommerce block.
	 *
	 * @param string $content Block/shortcode markup.
	 * @return bool
	 */
	private function markup_embeds_swatches( string $content ): bool {
		if ( '' === trim( $content ) ) {
			return false;
		}

		if ( has_shortcode( $content, 'beplus_product_swatches' ) ) {
			return true;
		}

		if ( ! function_exists( 'parse_blocks' ) ) {
			return false;
		}

		return $this->blocks_render_swatches( parse_blocks( $content ) );
	}

	/**
	 * Recursively detect swatch-rendering blocks.
	 *
	 * Any `woocommerce/*` block is treated as swatch-relevant: the plugin's loop
	 * hooks fire inside WooCommerce product loops, and the single-product block
	 * renders the variation form our integration swaps.
	 *
	 * @param array<int, array<string, mixed>> $blocks Parsed blocks.
	 * @return bool
	 */
	private function blocks_render_swatches( array $blocks ): bool {
		foreach ( $blocks as $block ) {
			$name = isset( $block['blockName'] ) ? (string) $block['blockName'] : '';

			if ( 'beplus-advanced-swatches/product-swatches' === $name ) {
				return true;
			}

			if ( '' !== $name && 0 === strpos( $name, 'woocommerce/' ) ) {
				return true;
			}

			if ( ! empty( $block['innerBlocks'] ) && $this->blocks_render_swatches( (array) $block['innerBlocks'] ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Build the data payload passed to the frontend script.
	 *
	 * Only what the front-end script actually consumes is localized; WooCommerce
	 * owns variation resolution, so no REST/AJAX endpoints or nonces are needed
	 * here.
	 *
	 * @param array<string, mixed> $settings Plugin settings.
	 * @return array<string, mixed>
	 */
	private function get_frontend_data( array $settings ): array {
		return array(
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
				'unavailable'  => __( 'Unavailable with this selection', 'beplus-advanced-swatches-for-woocommerce' ),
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
		$is_overview_page = 'woocommerce_page_' . SwatchOverview::PAGE_SLUG === $hook_suffix;
		$is_term_page     = in_array( $hook_suffix, array( 'edit-tags.php', 'term.php' ), true ) && 0 === strpos( $taxonomy, 'pa_' );
		$is_product_page  = in_array( $hook_suffix, array( 'post.php', 'post-new.php' ), true ) && $screen && 'product' === $screen->post_type;
		// Products → Attributes (add/edit). Needs the script for the
		// "Multi-Color Layout only when type = multicolor" toggle.
		$is_attribute_page = 'product_page_product_attributes' === $hook_suffix;

		$should_load = $is_settings_page || $is_overview_page || $is_term_page || $is_product_page || $is_attribute_page;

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
					// Tools tab (export / import).
					'copied'          => __( 'Copied to clipboard.', 'beplus-advanced-swatches-for-woocommerce' ),
					'copyFailed'      => __( 'Could not copy automatically — select the JSON and copy it manually.', 'beplus-advanced-swatches-for-woocommerce' ),
					'importEmpty'     => __( 'Paste the settings JSON or choose a file first.', 'beplus-advanced-swatches-for-woocommerce' ),
					'importInvalid'   => __( 'That is not valid JSON.', 'beplus-advanced-swatches-for-woocommerce' ),
					'importNotObject' => __( 'The JSON must be a settings object, not an array or a single value.', 'beplus-advanced-swatches-for-woocommerce' ),
					'importConfirm'   => __( 'Import these settings? The current global settings will be replaced.', 'beplus-advanced-swatches-for-woocommerce' ),
					'importing'       => __( 'Importing…', 'beplus-advanced-swatches-for-woocommerce' ),
					'importDone'      => __( 'Settings imported.', 'beplus-advanced-swatches-for-woocommerce' ),
					'importIgnored'   => __( 'Ignored unknown keys:', 'beplus-advanced-swatches-for-woocommerce' ),
					'importFailed'    => __( 'Import failed.', 'beplus-advanced-swatches-for-woocommerce' ),
				),
			)
		);
	}
}
