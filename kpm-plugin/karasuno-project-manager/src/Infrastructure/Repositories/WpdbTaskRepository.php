<?php
declare(strict_types=1);

namespace Karasuno\ProjectManager\Infrastructure\Repositories;

use Karasuno\ProjectManager\Domain\Task\Repositories\TaskRepositoryInterface;
use Karasuno\ProjectManager\Domain\Task\Models\Task;
use Karasuno\ProjectManager\Infrastructure\Database\ORM\Collection;

defined( 'ABSPATH' ) || exit;

/**
 * Class WpdbTaskRepository
 *
 * concrete Repository for Task database operations using $wpdb ORM.
 *
 * @package Karasuno\ProjectManager\Infrastructure\Repositories
 */
class WpdbTaskRepository implements TaskRepositoryInterface {
	/**
	 * Find a task by ID.
	 *
	 * @param int $id Task ID.
	 * @return Task|null
	 */
	public function find( int $id ): ?Task {
		return Task::find( $id );
	}

	/**
	 * Find a task or throw an exception.
	 *
	 * @param int $id Task ID.
	 * @return Task
	 * @throws \Exception When task not found.
	 */
	public function findOrFail( int $id ): Task {
		return Task::findOrFail( $id );
	}

	/**
	 * Retrieve all tasks belonging to a specific board.
	 *
	 * @param int $board_id Board ID.
	 * @return Collection
	 */
	public function allForBoard( int $board_id ): Collection {
		return Task::query()
			->where( 'board_id', $board_id )
			->orderBy( 'position', 'asc' )
			->get();
	}

	/**
	 * Retrieve all tasks currently inside a specific stage.
	 *
	 * @param int $stage_id Stage ID.
	 * @return Collection
	 */
	public function allForStage( int $stage_id ): Collection {
		return Task::query()
			->where( 'stage_id', $stage_id )
			->orderBy( 'position', 'asc' )
			->get();
	}

	/**
	 * Save the task record.
	 *
	 * @param Task $task Task instance.
	 * @return bool
	 */
	public function save( Task $task ): bool {
		return $task->save();
	}

	/**
	 * Delete the task record.
	 *
	 * @param Task $task Task instance.
	 * @return bool
	 */
	public function delete( Task $task ): bool {
		return $task->delete();
	}
}
