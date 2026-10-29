<?php
/**
 * Lightweight PSR-11 style dependency injection container.
 *
 * @package BeplusAdvancedSwatchesForWoocommerce
 * @subpackage Core
 */

namespace BeplusAdvancedSwatchesForWoocommerce\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Container {

	/**
	 * Service definitions.
	 *
	 * @var array<string, mixed>
	 */
	private array $definitions = array();

	/**
	 * Resolved instances.
	 *
	 * @var array<string, object>
	 */
	private array $instances = array();

	/**
	 * Register a service definition.
	 *
	 * @param string $id Service identifier / class name.
	 * @param mixed  $value Factory closure, instance, or class name.
	 * @return void
	 */
	public function set( string $id, $value ): void {
		$this->definitions[ $id ] = $value;
	}

	/**
	 * Check if service is registered.
	 *
	 * @param string $id Service identifier.
	 * @return bool
	 */
	public function has( string $id ): bool {
		return isset( $this->instances[ $id ] ) || isset( $this->definitions[ $id ] ) || class_exists( $id );
	}

	/**
	 * Get service instance.
	 *
	 * @param string $id Service identifier / class name.
	 * @return object
	 */
	public function get( string $id ): object {
		if ( isset( $this->instances[ $id ] ) ) {
			return $this->instances[ $id ];
		}

		if ( ! isset( $this->definitions[ $id ] ) ) {
			if ( class_exists( $id ) ) {
				$instance                = new $id( $this );
				$this->instances[ $id ] = $instance;
				return $instance;
			}
			throw new \InvalidArgumentException( sprintf( 'Service %s is not registered.', esc_html( $id ) ) );
		}

		$def = $this->definitions[ $id ];
		if ( is_callable( $def ) ) {
			$instance = $def( $this );
		} elseif ( is_object( $def ) ) {
			$instance = $def;
		} else {
			$instance = new $def( $this );
		}

		$this->instances[ $id ] = $instance;
		return $instance;
	}

	/**
	 * Bulk register definitions.
	 *
	 * @param array<string, mixed> $services Services map.
	 * @return void
	 */
	public function register( array $services ): void {
		foreach ( $services as $id => $service ) {
			$this->set( $id, $service );
		}
	}
}
