<?php
declare(strict_types=1);

namespace Karasuno\ProjectManager\Domain\Task\Models;

use Karasuno\ProjectManager\Infrastructure\Database\ORM\Model;
use Karasuno\ProjectManager\Domain\Board\Models\Board;
use Karasuno\ProjectManager\Domain\Stage\Models\Stage;

defined( 'ABSPATH' ) || exit;

/**
 * Class Task
 *
 * Task domain model mapping to kpm_tasks database table.
 *
 * @package Karasuno\ProjectManager\Domain\Task\Models
 */
class Task extends Model {
	/**
	 * Database table name.
	 *
	 * @var string
	 */
	protected string $table = 'kpm_tasks';

	/**
	 * Retrieve the board this task belongs to.
	 *
	 * @return Board|null
	 */
	public function board() {
		return $this->belongsTo( Board::class, 'board_id' );
	}

	/**
	 * Retrieve the stage this task currently belongs to.
	 *
	 * @return Stage|null
	 */
	public function stage() {
		return $this->belongsTo( Stage::class, 'stage_id' );
	}

	/**
	 * Retrieve child subtasks.
	 *
	 * @return \Karasuno\ProjectManager\Infrastructure\Database\ORM\Builder
	 */
	public function subtasks() {
		return $this->hasMany( self::class, 'parent_id' )->orderBy( 'position', 'asc' );
	}

	/**
	 * Retrieve assignees and watchers linked to this task.
	 *
	 * @return \Karasuno\ProjectManager\Infrastructure\Database\ORM\Builder
	 */
	public function members() {
		return $this->hasMany( TaskMember::class, 'task_id' );
	}
}
