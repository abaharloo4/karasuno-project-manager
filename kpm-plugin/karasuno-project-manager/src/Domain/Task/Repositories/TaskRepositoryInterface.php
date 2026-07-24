<?php
declare(strict_types=1);

namespace Karasuno\ProjectManager\Domain\Task\Repositories;

use Karasuno\ProjectManager\Domain\Task\Models\Task;
use Karasuno\ProjectManager\Infrastructure\Database\ORM\Collection;

defined( 'ABSPATH' ) || exit;

/**
 * Interface TaskRepositoryInterface
 *
 * Contract for Task data operations.
 *
 * @package Karasuno\ProjectManager\Domain\Task\Repositories
 */
interface TaskRepositoryInterface {
	/**
	 * Find a task by ID.
	 *
	 * @param int $id Task ID.
	 * @return Task|null
	 */
	public function find( int $id ): ?Task;

	/**
	 * Find a task or throw an exception.
	 *
	 * @param int $id Task ID.
	 * @return Task
	 * @throws \Exception When task is not found.
	 */
	public function findOrFail( int $id ): Task;

	/**
	 * Retrieve all tasks belonging to a specific board.
	 *
	 * @param int $board_id Board ID.
	 * @return Collection
	 */
	public function allForBoard( int $board_id ): Collection;

	/**
	 * Retrieve all tasks currently inside a specific stage.
	 *
	 * @param int $stage_id Stage ID.
	 * @return Collection
	 */
	public function allForStage( int $stage_id ): Collection;

	/**
	 * Save the task record.
	 *
	 * @param Task $task Task instance.
	 * @return bool
	 */
	public function save( Task $task ): bool;

	/**
	 * Delete the task record.
	 *
	 * @param Task $task Task instance.
	 * @return bool
	 */
	public function delete( Task $task ): bool;
}
