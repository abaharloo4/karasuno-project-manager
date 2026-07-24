<?php
declare(strict_types=1);

namespace Karasuno\ProjectManager\Domain\Stage\Models;

use Karasuno\ProjectManager\Infrastructure\Database\ORM\Model;
use Karasuno\ProjectManager\Domain\Board\Models\Board;
use Karasuno\ProjectManager\Domain\Task\Models\Task;

defined( 'ABSPATH' ) || exit;

/**
 * Class Stage
 *
 * Stage domain model mapping to kpm_stages database table. Represents Kanban columns.
 *
 * @package Karasuno\ProjectManager\Domain\Stage\Models
 */
class Stage extends Model {
	/**
	 * Database table name.
	 *
	 * @var string
	 */
	protected string $table = 'kpm_stages';

	/**
	 * Retrieve the board this stage belongs to.
	 *
	 * @return Board|null
	 */
	public function board() {
		return $this->belongsTo( Board::class, 'board_id' );
	}

	/**
	 * Retrieve tasks currently inside this stage.
	 *
	 * @return \Karasuno\ProjectManager\Infrastructure\Database\ORM\Builder
	 */
	public function tasks() {
		return $this->hasMany( Task::class, 'stage_id' )->orderBy( 'position', 'asc' );
	}
}
