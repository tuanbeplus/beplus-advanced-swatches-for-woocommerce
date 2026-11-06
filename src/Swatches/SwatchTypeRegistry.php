<?php
/**
 * SwatchTypeRegistry — registers and resolves swatch types.
 *
 * @package BeplusAdvancedSwatchesForWoocommerce
 * @subpackage Swatches
 */

namespace BeplusAdvancedSwatchesForWoocommerce\Swatches;

use BeplusAdvancedSwatchesForWoocommerce\Core\AbstractModule;
use BeplusAdvancedSwatchesForWoocommerce\Core\HookManager;
use BeplusAdvancedSwatchesForWoocommerce\Swatches\Types\ButtonSwatch;
use BeplusAdvancedSwatchesForWoocommerce\Swatches\Types\ColorSwatch;
use BeplusAdvancedSwatchesForWoocommerce\Swatches\Types\ImageSwatch;
use BeplusAdvancedSwatchesForWoocommerce\Swatches\Types\MultiColorSwatch;
use BeplusAdvancedSwatchesForWoocommerce\Swatches\Types\SelectSwatch;
use BeplusAdvancedSwatchesForWoocommerce\Swatches\Types\SwatchTypeInterface;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Holds the map of available swatch type renderers.
 */
class SwatchTypeRegistry extends AbstractModule {

	/**
	 * Registered type instances keyed by slug.
	 *
	 * @var array<string, SwatchTypeInterface>
	 */
	private array $types = array();

	/**
	 * Whether default types have already been seeded.
	 *
	 * @var bool
	 */
	private bool $initialized = false;

	/**
	 * Register default types and allow third parties to extend the registry.
	 *
	 * @return void
	 */
	public function register(): void {
		$this->ensure_initialized();
	}

	/**
	 * Seed default types once, then apply the extension filter.
	 *
	 * @return void
	 */
	private function ensure_initialized(): void {
		if ( $this->initialized ) {
			return;
		}

		$this->register_default_types();

		/**
		 * Filter the collection of swatch type renderers.
		 *
		 * @param array<string, SwatchTypeInterface> $types Map of slug => renderer.
		 */
		$filtered = apply_filters( HookManager::SWATCH_TYPES, $this->types );

		if ( is_array( $filtered ) ) {
			$this->types = array();
			foreach ( $filtered as $type ) {
				if ( $type instanceof SwatchTypeInterface ) {
					$this->add_type( $type );
				}
			}
		}

		$this->initialized = true;
	}

	/**
	 * Register the built-in swatch types.
	 *
	 * @return void
	 */
	private function register_default_types(): void {
		$this->add_type( new SelectSwatch() );
		$this->add_type( new ColorSwatch() );
		$this->add_type( new MultiColorSwatch() );
		$this->add_type( new ImageSwatch() );
		$this->add_type( new ButtonSwatch() );
	}

	/**
	 * Add a single swatch type renderer.
	 *
	 * @param SwatchTypeInterface $type Renderer instance.
	 * @return void
	 */
	public function add_type( SwatchTypeInterface $type ): void {
		$this->types[ $type->get_type() ] = $type;
	}

	/**
	 * Retrieve a swatch type renderer by slug.
	 *
	 * Falls back to the select renderer when an unknown type is requested.
	 *
	 * @param string $slug Type slug.
	 * @return SwatchTypeInterface|null
	 */
	public function get_type( string $slug ): ?SwatchTypeInterface {
		$this->ensure_initialized();

		if ( isset( $this->types[ $slug ] ) ) {
			return $this->types[ $slug ];
		}

		return $this->types['select'] ?? null;
	}

	/**
	 * Whether a type slug exists.
	 *
	 * @param string $slug Type slug.
	 * @return bool
	 */
	public function has_type( string $slug ): bool {
		$this->ensure_initialized();

		return isset( $this->types[ $slug ] );
	}

	/**
	 * Get the full map of slug => renderer.
	 *
	 * @return array<string, SwatchTypeInterface>
	 */
	public function get_all_types(): array {
		$this->ensure_initialized();

		return $this->types;
	}

	/**
	 * Get a slug => label map suitable for admin <select> controls.
	 *
	 * @return array<string, string>
	 */
	public function get_type_choices(): array {
		$choices = array();

		foreach ( $this->get_all_types() as $slug => $type ) {
			$choices[ $slug ] = $type->get_label();
		}

		return $choices;
	}
}
