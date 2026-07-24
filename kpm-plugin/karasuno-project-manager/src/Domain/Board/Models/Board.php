<?php
declare(strict_types=1);

namespace Karasuno\ProjectManager\Domain\Board\Models;

use Karasuno\ProjectManager\Infrastructure\Database\ORM\Model;
use Karasuno\ProjectManager\Domain\Stage\Models\Stage;
use Karasuno\ProjectManager\Domain\Task\Models\Task;

defined( 'ABSPATH' ) || exit;

/**
 * Class Board
 *
 * Board domain model mapping to kpm_boards database table.
 *
 * @package Karasuno\ProjectManager\Domain\Board\Models
 */
class Board extends Model {
	/**
	 * Database table name.
	 *
	 * @var string
	 */
	protected string $table = 'kpm_boards';

	/**
	 * Retrieve stages belonging to this board.
	 *
	 * @return \Karasuno\ProjectManager\Infrastructure\Database\ORM\Builder
	 */
	public function stages() {
		return $this->hasMany( Stage::class, 'board_id' )->orderBy( 'position', 'asc' );
	}

	/**
	 * Retrieve tasks belonging to this board.
	 *
	 * @return \Karasuno\ProjectManager\Infrastructure\Database\ORM\Builder
	 */
	public function tasks() {
		return $this->hasMany( Task::class, 'board_id' );
	}
}
