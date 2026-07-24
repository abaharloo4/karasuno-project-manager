<?php
declare(strict_types=1);

namespace Karasuno\ProjectManager\Infrastructure\Database\ORM;

defined( 'ABSPATH' ) || exit;

/**
 * Class Collection
 *
 * Array wrapper to collect Model objects and handle mapping and serialization tasks.
 *
 * @package Karasuno\ProjectManager\Infrastructure\Database\ORM
 */
class Collection implements \ArrayAccess, \IteratorAggregate, \Countable {
	/**
	 * Array of items.
	 *
	 * @var array
	 */
	protected array $items = array();

	/**
	 * Constructor.
	 *
	 * @param array $items Array of items.
	 */
	public function __construct( array $items = array() ) {
		$this->items = $items;
	}

	/**
	 * Retrieve all raw items.
	 *
	 * @return array
	 */
	public function all(): array {
		return $this->items;
	}

	/**
	 * Retrieve total items count.
	 *
	 * @return int
	 */
	public function count(): int {
		return count( $this->items );
	}

	/**
	 * Serialize collection items to array recursively.
	 *
	 * @return array
	 */
	public function toArray(): array {
		return array_map(
			function ( $item ) {
				if ( $item instanceof Model ) {
						return $item->toArray();
				}
				return $item;
			},
			$this->items
		);
	}

	/**
	 * OffsetExists implementation.
	 *
	 * @param mixed $offset Array offset.
	 * @return bool
	 */
	public function offsetExists( $offset ): bool {
		return isset( $this->items[ $offset ] );
	}

	/**
	 * OffsetGet implementation.
	 *
	 * @param mixed $offset Array offset.
	 * @return mixed
	 */
	#[\ReturnTypeWillChange]
	public function offsetGet( $offset ) {
		return $this->items[ $offset ] ?? null;
	}

	/**
	 * OffsetSet implementation.
	 *
	 * @param mixed $offset Array offset.
	 * @param mixed $value  Array value.
	 * @return void
	 */
	public function offsetSet( $offset, $value ): void {
		if ( is_null( $offset ) ) {
			$this->items[] = $value;
		} else {
			$this->items[ $offset ] = $value;
		}
	}

	/**
	 * OffsetUnset implementation.
	 *
	 * @param mixed $offset Array offset.
	 * @return void
	 */
	public function offsetUnset( $offset ): void {
		unset( $this->items[ $offset ] );
	}

	/**
	 * Retrieve iterator for loops.
	 *
	 * @return \Traversable
	 */
	public function getIterator(): \Traversable {
		return new \ArrayIterator( $this->items );
	}
}
