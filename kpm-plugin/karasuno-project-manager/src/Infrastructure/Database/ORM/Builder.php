<?php
declare(strict_types=1);

namespace Karasuno\ProjectManager\Infrastructure\Database\ORM;

defined( 'ABSPATH' ) || exit;

/**
 * Class Builder
 *
 * Query builder for the ORM, abstracting raw $wpdb queries into simple fluent method chains.
 *
 * @package Karasuno\ProjectManager\Infrastructure\Database\ORM
 */
class Builder {
	/**
	 * Target model instance.
	 *
	 * @var Model
	 */
	protected Model $model;

	/**
	 * List of where conditions.
	 *
	 * @var array
	 */
	protected array $wheres = array();

	/**
	 * List of order by clauses.
	 *
	 * @var array
	 */
	protected array $orders = array();

	/**
	 * Limit constraint.
	 *
	 * @var int|null
	 */
	protected ?int $limitValue = null;

	/**
	 * Offset constraint.
	 *
	 * @var int|null
	 */
	protected ?int $offsetValue = null;

	/**
	 * List of relations to eager load.
	 *
	 * @var array
	 */
	protected array $withRelations = array();

	/**
	 * Constructor.
	 *
	 * @param Model $model The model instance.
	 */
	public function __construct( Model $model ) {
		$this->model = $model;
	}

	/**
	 * Add a basic where clause to the query.
	 *
	 * @param string       $column   Table column.
	 * @param string|mixed $operator Operator or value if 2 arguments provided.
	 * @param mixed        $value    Filter value.
	 * @return self
	 */
	public function where( string $column, $operator, $value = null ): self {
		if ( func_num_args() === 2 ) {
			$value    = $operator;
			$operator = '=';
		}

		$this->wheres[] = array(
			'type'     => 'basic',
			'column'   => $this->sanitizeColumn( $column ),
			'operator' => $operator,
			'value'    => $value,
		);

		return $this;
	}

	/**
	 * Add a where in clause to the query.
	 *
	 * @param string $column Table column.
	 * @param array  $values List of filter values.
	 * @return self
	 */
	public function whereIn( string $column, array $values ): self {
		if ( empty( $values ) ) {
			$this->wheres[] = array(
				'type' => 'raw',
				'sql'  => '1=0',
			);
			return $this;
		}

		$this->wheres[] = array(
			'type'   => 'in',
			'column' => $this->sanitizeColumn( $column ),
			'values' => $values,
		);

		return $this;
	}

	/**
	 * Add a where null clause.
	 *
	 * @param string $column Table column.
	 * @return self
	 */
	public function whereNull( string $column ): self {
		$this->wheres[] = array(
			'type'   => 'null',
			'column' => $this->sanitizeColumn( $column ),
		);
		return $this;
	}

	/**
	 * Add a where not null clause.
	 *
	 * @param string $column Table column.
	 * @return self
	 */
	public function whereNotNull( string $column ): self {
		$this->wheres[] = array(
			'type'   => 'not_null',
			'column' => $this->sanitizeColumn( $column ),
		);
		return $this;
	}

	/**
	 * Add order by sorting constraint.
	 *
	 * @param string $column    Table column.
	 * @param string $direction Sort direction (asc/desc).
	 * @return self
	 */
	public function orderBy( string $column, string $direction = 'asc' ): self {
		$direction      = strtolower( $direction ) === 'desc' ? 'DESC' : 'ASC';
		$this->orders[] = array(
			'column'    => $this->sanitizeColumn( $column ),
			'direction' => $direction,
		);
		return $this;
	}

	/**
	 * Add limit constraint.
	 *
	 * @param int $value Limit count.
	 * @return self
	 */
	public function limit( int $value ): self {
		$this->limitValue = $value;
		return $this;
	}

	/**
	 * Add offset constraint.
	 *
	 * @param int $value Offset count.
	 * @return self
	 */
	public function offset( int $value ): self {
		$this->offsetValue = $value;
		return $this;
	}

	/**
	 * Set relations to load.
	 *
	 * @param array $relations List of relations.
	 * @return self
	 */
	public function with( array $relations ): self {
		$this->withRelations = array_merge( $this->withRelations, $relations );
		return $this;
	}

	/**
	 * Run query and retrieve collection of models.
	 *
	 * @return Collection
	 */
	public function get(): Collection {
		global $wpdb;
		$query   = $this->toSql();
		$results = $wpdb->get_results( $query, ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared

		$models = array();
		if ( $results ) {
			$class = get_class( $this->model );
			foreach ( $results as $row ) {
				$model = new $class();
				$model->setRawAttributes( $row, true );
				$model->setExists( true );
				$models[] = $model;
			}
		}

		return new Collection( $models );
	}

	/**
	 * Retrieve the first model matching filters.
	 *
	 * @return Model|null
	 */
	public function first(): ?Model {
		$this->limit( 1 );
		$collection = $this->get();
		return $collection->count() > 0 ? $collection[0] : null;
	}

	/**
	 * Run a count query matching filters.
	 *
	 * @return int
	 */
	public function count(): int {
		global $wpdb;
		$table = $wpdb->prefix . $this->model->getTable();
		$sql   = "SELECT COUNT(*) FROM {$table}";

		if ( ! empty( $this->wheres ) ) {
			$sql .= ' WHERE ' . $this->compileWheres();
		}

		return (int) $wpdb->get_var( $sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}

	/**
	 * Paginate query results.
	 *
	 * @param int $perPage Total items per page.
	 * @param int $page    Current active page.
	 * @return array
	 */
	public function paginate( int $perPage = 20, int $page = 1 ): array {
		$total  = $this->count();
		$offset = ( $page - 1 ) * $perPage;

		$this->limit( $perPage )->offset( $offset );
		$items = $this->get();

		return array(
			'items' => $items,
			'meta'  => array(
				'pagination' => array(
					'total'        => $total,
					'per_page'     => $perPage,
					'current_page' => $page,
					'last_page'    => (int) ceil( $total / $perPage ),
				),
			),
		);
	}

	/**
	 * Build SQL query string.
	 *
	 * @return string
	 */
	protected function toSql(): string {
		global $wpdb;
		$table = $wpdb->prefix . $this->model->getTable();
		$sql   = "SELECT * FROM {$table}";

		if ( ! empty( $this->wheres ) ) {
			$sql .= ' WHERE ' . $this->compileWheres();
		}

		if ( ! empty( $this->orders ) ) {
			$order_parts = array();
			foreach ( $this->orders as $order ) {
				$order_parts[] = "{$order['column']} {$order['direction']}";
			}
			$sql .= ' ORDER BY ' . implode( ', ', $order_parts );
		}

		if ( null !== $this->limitValue ) {
			$sql .= " LIMIT {$this->limitValue}";
			if ( null !== $this->offsetValue ) {
				$sql .= " OFFSET {$this->offsetValue}";
			}
		}

		return $sql;
	}

	/**
	 * Compile wheres array into SQL string.
	 *
	 * @return string
	 */
	protected function compileWheres(): string {
		global $wpdb;
		$parts = array();

		foreach ( $this->wheres as $where ) {
			if ( $where['type'] === 'raw' ) {
				$parts[] = $where['sql'];
			} elseif ( $where['type'] === 'basic' ) {
				$col = $where['column'];
				$op  = $where['operator'];
				$val = $where['value'];

				if ( is_int( $val ) ) {
					$parts[] = $wpdb->prepare( "{$col} {$op} %d", $val ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				} elseif ( is_float( $val ) ) {
					$parts[] = $wpdb->prepare( "{$col} {$op} %f", $val ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				} else {
					$parts[] = $wpdb->prepare( "{$col} {$op} %s", (string) $val ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				}
			} elseif ( $where['type'] === 'in' ) {
				$col     = $where['column'];
				$vals    = $where['values'];
				$format  = implode( ',', array_fill( 0, count( $vals ), is_int( $vals[0] ) ? '%d' : '%s' ) );
				$parts[] = $wpdb->prepare( "{$col} IN ({$format})", ...$vals ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			} elseif ( $where['type'] === 'null' ) {
				$parts[] = "{$where['column']} IS NULL";
			} elseif ( $where['type'] === 'not_null' ) {
				$parts[] = "{$where['column']} IS NOT NULL";
			}
		}

		return implode( ' AND ', $parts );
	}

	/**
	 * Sanitize column names for SQL safety.
	 *
	 * @param string $column Table column name.
	 * @return string
	 */
	protected function sanitizeColumn( string $column ): string {
		return '`' . preg_replace( '/[^a-zA-Z0-9_]/', '', $column ) . '`';
	}
}
