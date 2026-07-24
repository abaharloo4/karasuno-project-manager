<?php
declare(strict_types=1);

namespace Karasuno\ProjectManager;

defined( 'ABSPATH' ) || exit;

/**
 * Class Container
 *
 * A simple dependency injection container to manage service bindings and singletons.
 *
 * @package Karasuno\ProjectManager
 */
class Container {
	/**
	 * Map of registered services.
	 *
	 * @var array
	 */
	protected array $bindings = array();

	/**
	 * Map of resolved singleton instances.
	 *
	 * @var array
	 */
	protected array $instances = array();

	/**
	 * Register a service binding.
	 *
	 * @param string   $key
	 * @param callable $resolver
	 * @return void
	 */
	public function bind( string $key, callable $resolver ): void {
		$this->bindings[ $key ] = $resolver;
	}

	/**
	 * Register a singleton binding.
	 *
	 * @param string   $key
	 * @param callable $resolver
	 * @return void
	 */
	public function singleton( string $key, callable $resolver ): void {
		$this->bindings[ $key ] = function ( $container ) use ( $resolver ) {
			static $instance;
			if ( null === $instance ) {
				$instance = $resolver( $container );
			}
			return $instance;
		};
	}

	/**
	 * Resolve a service.
	 *
	 * @param string $key
	 * @return mixed
	 * @throws \Exception When service is not bound.
	 */
	public function get( string $key ) {
		if ( isset( $this->instances[ $key ] ) ) {
			return $this->instances[ $key ];
		}

		if ( ! isset( $this->bindings[ $key ] ) ) {
			throw new \Exception( "Service not found in container: {$key}" );
		}

		$resolved = $this->bindings[ $key ]( $this );

		$this->instances[ $key ] = $resolved;

		return $resolved;
	}
}
