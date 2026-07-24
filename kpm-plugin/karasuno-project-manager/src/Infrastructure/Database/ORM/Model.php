<?php
declare(strict_types=1);

namespace Karasuno\ProjectManager\Infrastructure\Database\ORM;

defined( 'ABSPATH' ) || exit;

/**
 * Class Model
 *
 * Base ActiveRecord-like model representing a single database table record.
 * Handles automatic schema querying, updates, deletes, and simple relations.
 *
 * @package Karasuno\ProjectManager\Infrastructure\Database\ORM
 */
abstract class Model {
	/**
	 * Custom table name.
	 *
	 * @var string
	 */
	protected string $table = '';

	/**
	 * Table primary key field name.
	 *
	 * @var string
	 */
	protected string $primaryKey = 'id';

	/**
	 * Model attributes map.
	 *
	 * @var array
	 */
	protected array $attributes = array();

	/**
	 * Model original attributes map (for dirty tracking).
	 *
	 * @var array
	 */
	protected array $original = array();

	/**
	 * Loaded relationships container.
	 *
	 * @var array
	 */
	protected array $relations = array();

	/**
	 * Flag checking if model exists in DB.
	 *
	 * @var bool
	 */
	protected bool $exists = false;

	/**
	 * Flag to auto-update created_at and updated_at fields.
	 *
	 * @var bool
	 */
	public bool $timestamps = true;

	/**
	 * Constructor.
	 *
	 * @param array $attributes Attribute values.
	 */
	public function __construct( array $attributes = array() ) {
		$this->fill( $attributes );
	}

	/**
	 * Fill the model with attributes.
	 *
	 * @param array $attributes Map of attributes.
	 * @return self
	 */
	public function fill( array $attributes ): self {
		foreach ( $attributes as $key => $value ) {
			$this->attributes[ $key ] = $value;
		}
		return $this;
	}

	/**
	 * Start a query builder context for this model.
	 *
	 * @return Builder
	 */
	public static function query(): Builder {
		$instance = new static();
		return new Builder( $instance );
	}

	/**
	 * Retrieve corresponding table name.
	 *
	 * @return string
	 */
	public function getTable(): string {
		if ( empty( $this->table ) ) {
			$class = basename( str_replace( '\\', '/', get_class( $this ) ) );
			return strtolower( $class ) . 's';
		}
		return $this->table;
	}

	/**
	 * Retrieve primary key field name.
	 *
	 * @return string
	 */
	public function getPrimaryKey(): string {
		return $this->primaryKey;
	}

	/**
	 * Check if the model exists in the database.
	 *
	 * @return bool
	 */
	public function exists(): bool {
		return $this->exists;
	}

	/**
	 * Set the exists status and sync original attributes.
	 *
	 * @param bool $exists Exist flag status.
	 * @return self
	 */
	public function setExists( bool $exists ): self {
		$this->exists = $exists;
		if ( $exists ) {
			$this->original = $this->attributes;
		}
		return $this;
	}

	/**
	 * Retrieve model attribute map.
	 *
	 * @return array
	 */
	public function getAttributes(): array {
		return $this->attributes;
	}

	/**
	 * Set raw attributes.
	 *
	 * @param array $attributes Attributes mapping.
	 * @param bool  $sync       Sync original attributes flag.
	 * @return self
	 */
	public function setRawAttributes( array $attributes, bool $sync = false ): self {
		$this->attributes = $attributes;
		if ( $sync ) {
			$this->original = $attributes;
		}
		return $this;
	}

	/**
	 * Magic getter to retrieve attributes or dynamically load relations.
	 *
	 * @param string $key Property key.
	 * @return mixed
	 */
	public function __get( string $key ) {
		if ( array_key_exists( $key, $this->attributes ) ) {
			return $this->attributes[ $key ];
		}

		if ( method_exists( $this, $key ) ) {
			if ( ! isset( $this->relations[ $key ] ) ) {
				$relation = $this->$key();
				if ( $relation instanceof Builder ) {
					$this->relations[ $key ] = $relation->get();
				} else {
					$this->relations[ $key ] = $relation;
				}
			}
			return $this->relations[ $key ];
		}

		return null;
	}

	/**
	 * Magic setter to map values to attributes array.
	 *
	 * @param string $key   Property key.
	 * @param mixed  $value Property value.
	 * @return void
	 */
	public function __set( string $key, $value ): void {
		$this->attributes[ $key ] = $value;
	}

	/**
	 * Magic isset check.
	 *
	 * @param string $key Property key.
	 * @return bool
	 */
	public function __isset( string $key ): bool {
		return isset( $this->attributes[ $key ] ) || method_exists( $this, $key );
	}

	/**
	 * Find a single record by ID.
	 *
	 * @param mixed $id Primary key value.
	 * @return static|null
	 */
	public static function find( $id ): ?self {
		return static::query()->where( ( new static() )->getPrimaryKey(), $id )->first();
	}

	/**
	 * Find a single record or throw exception if not found.
	 *
	 * @param mixed $id Primary key value.
	 * @return static
	 * @throws \Exception When record not found.
	 */
	public static function findOrFail( $id ): self {
		$model = static::find( $id );
		if ( ! $model ) {
			throw new \Exception( 'Model not found: ' . get_called_class() . " with ID {$id}" );
		}
		return $model;
	}

	/**
	 * Create and persist a new model instance.
	 *
	 * @param array $attributes Attributes mapping.
	 * @return static
	 */
	public static function create( array $attributes = array() ): self {
		$model = new static( $attributes );
		$model->save();
		return $model;
	}

	/**
	 * Persist the model changes to the database.
	 *
	 * @return bool
	 */
	public function save(): bool {
		global $wpdb;
		$table = $wpdb->prefix . $this->getTable();

		if ( $this->timestamps ) {
			$now = current_time( 'mysql' );
			if ( ! $this->exists() ) {
				if ( ! isset( $this->attributes['created_at'] ) ) {
					$this->attributes['created_at'] = $now;
				}
			}
			$this->attributes['updated_at'] = $now;
		}

		if ( $this->exists() ) {
			$pk = $this->getPrimaryKey();
			$id = $this->attributes[ $pk ];

			$data = array();
			foreach ( $this->attributes as $key => $value ) {
				if ( $key === $pk ) {
					continue;
				}
				if ( ! array_key_exists( $key, $this->original ) || $this->original[ $key ] !== $value ) {
					$data[ $key ] = $value;
				}
			}

			if ( empty( $data ) ) {
				return true;
			}

			$result = $wpdb->update( $table, $data, array( $pk => $id ) );
			if ( false === $result ) {
				return false;
			}
			$this->original = $this->attributes;
			return true;
		} else {
			$result = $wpdb->insert( $table, $this->attributes );
			if ( false === $result ) {
				return false;
			}
			$pk = $this->getPrimaryKey();
			if ( ! isset( $this->attributes[ $pk ] ) ) {
				$this->attributes[ $pk ] = $wpdb->insert_id;
			}
			$this->exists   = true;
			$this->original = $this->attributes;
			return true;
		}
	}

	/**
	 * Delete this record from the database.
	 *
	 * @return bool
	 */
	public function delete(): bool {
		if ( ! $this->exists() ) {
			return false;
		}

		global $wpdb;
		$table  = $wpdb->prefix . $this->getTable();
		$pk     = $this->getPrimaryKey();
		$result = $wpdb->delete( $table, array( $pk => $this->attributes[ $pk ] ) );

		if ( false === $result ) {
			return false;
		}

		$this->exists = false;
		return true;
	}

	/**
	 * Convert model attributes and loaded relations to a simple array.
	 *
	 * @return array
	 */
	public function toArray(): array {
		$array = $this->attributes;
		foreach ( $this->relations as $key => $value ) {
			if ( $value instanceof Collection ) {
				$array[ $key ] = $value->toArray();
			} elseif ( $value instanceof Model ) {
				$array[ $key ] = $value->toArray();
			} else {
				$array[ $key ] = $value;
			}
		}
		return $array;
	}

	/**
	 * Define a one-to-many relationship.
	 *
	 * @param string $related_class Fully qualified related class name.
	 * @param string $foreign_key   Foreign key field on the related table.
	 * @param string $local_key     Local key field to match against.
	 * @return Builder
	 */
	protected function hasMany( string $related_class, string $foreign_key, string $local_key = 'id' ): Builder {
		/** @var Model $related */
		$related = new $related_class();
		return $related::query()->where( $foreign_key, $this->attributes[ $local_key ] );
	}

	/**
	 * Define an inverse one-to-one or one-to-many relationship.
	 *
	 * @param string $related_class Fully qualified related class name.
	 * @param string $foreign_key   Foreign key field on the current table.
	 * @param string $owner_key     Owner key field on the related table.
	 * @return Model|null
	 */
	protected function belongsTo( string $related_class, string $foreign_key, string $owner_key = 'id' ): ?Model {
		/** @var Model $related */
		$related = new $related_class();
		if ( ! isset( $this->attributes[ $foreign_key ] ) ) {
			return null;
		}
		return $related::query()->where( $owner_key, $this->attributes[ $foreign_key ] )->first();
	}
}
