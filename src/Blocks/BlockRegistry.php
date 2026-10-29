<?php
/**
 * BlockRegistry — auto-discovers and registers Gutenberg blocks.
 *
 * @package BeplusAdvancedSwatchesForWoocommerce
 * @subpackage Blocks
 */

namespace BeplusAdvancedSwatchesForWoocommerce\Blocks;

use BeplusAdvancedSwatchesForWoocommerce\Core\AbstractModule;
use BeplusAdvancedSwatchesForWoocommerce\Core\HookManager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Scans the blocks/ directory for block.json manifests and registers them.
 */
class BlockRegistry extends AbstractModule {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'register_blocks' ) );
	}

	/**
	 * Register every block found in the blocks/ directory.
	 *
	 * @return void
	 */
	public function register_blocks(): void {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}

		$manifests = glob( $this->plugin_dir . 'blocks/*/block.json' );

		if ( is_array( $manifests ) ) {
			foreach ( $manifests as $manifest ) {
				register_block_type( dirname( $manifest ) );
			}
		}

		/**
		 * Fires after the built-in blocks are registered.
		 *
		 * Third parties may register additional blocks here.
		 *
		 * @param BlockRegistry $registry This registry instance.
		 */
		do_action( HookManager::BLOCKS, $this );
	}
}
