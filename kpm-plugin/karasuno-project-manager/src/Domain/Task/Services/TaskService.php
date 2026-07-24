<?php
declare(strict_types=1);

namespace Karasuno\ProjectManager\Domain\Task\Services;

use Karasuno\ProjectManager\Domain\Task\Models\Task;
use Karasuno\ProjectManager\Domain\Task\Repositories\TaskRepositoryInterface;
use Karasuno\ProjectManager\Domain\Stage\Repositories\StageRepositoryInterface;

defined( 'ABSPATH' ) || exit;

/**
 * Class TaskService
 *
 * Handles creation, deletion, updating, and movement of tasks.
 *
 * @package Karasuno\ProjectManager\Domain\Task\Services
 */
class TaskService {
	/**
	 * Task repository instance.
	 *
	 * @var TaskRepositoryInterface
	 */
	protected TaskRepositoryInterface $taskRepository;

	/**
	 * Stage repository instance.
	 *
	 * @var StageRepositoryInterface
	 */
	protected StageRepositoryInterface $stageRepository;

	/**
	 * Constructor.
	 *
	 * @param TaskRepositoryInterface  $taskRepository  Task database operations contract.
	 * @param StageRepositoryInterface $stageRepository Stage database operations contract.
	 */
	public function __construct( TaskRepositoryInterface $taskRepository, StageRepositoryInterface $stageRepository ) {
		$this->taskRepository  = $taskRepository;
		$this->stageRepository = $stageRepository;
	}

	/**
	 * Create a new task.
	 *
	 * @param array $data       Task data values.
	 * @param int   $created_by WordPress User ID.
	 * @return Task
	 */
	public function createTask( array $data, int $created_by ): Task {
		$board_id = (int) $data['board_id'];
		$stage_id = (int) $data['stage_id'];

		$title = sanitize_text_field( $data['title'] );
		$slug  = sanitize_title( $title );

		// Calculate append position
		$max_pos        = 0;
		$tasks_in_stage = $this->taskRepository->allForStage( $stage_id );
		foreach ( $tasks_in_stage as $item ) {
			if ( $item->position > $max_pos ) {
				$max_pos = $item->position;
			}
		}

		$task = new Task();
		$task->fill(
			array(
				'title'       => $title,
				'slug'        => $slug,
				'board_id'    => $board_id,
				'stage_id'    => $stage_id,
				'type'        => isset( $data['type'] ) ? sanitize_text_field( $data['type'] ) : 'task',
				'priority'    => isset( $data['priority'] ) ? sanitize_text_field( $data['priority'] ) : 'medium',
				'status'      => isset( $data['status'] ) ? sanitize_text_field( $data['status'] ) : 'open',
				'position'    => $max_pos + 1000,
				'description' => isset( $data['description'] ) ? wp_kses_post( $data['description'] ) : '',
				'created_by'  => $created_by,
			)
		);

		if ( isset( $data['due_at'] ) ) {
			$task->due_at = sanitize_text_field( $data['due_at'] );
		}

		$this->taskRepository->save( $task );

		if ( isset( $data['assignee_ids'] ) && is_array( $data['assignee_ids'] ) ) {
			$this->syncAssignees( (int) $task->id, array_map( 'absint', $data['assignee_ids'] ) );
		}

		do_action( 'karasuno/task_created', $task );

		return $task;
	}

	/**
	 * Update an existing task.
	 *
	 * @param int   $id   Task ID.
	 * @param array $data Map of updated values.
	 * @return Task
	 */
	public function updateTask( int $id, array $data ): Task {
		$task = $this->taskRepository->findOrFail( $id );

		if ( isset( $data['title'] ) ) {
			$task->title = sanitize_text_field( $data['title'] );
			$task->slug  = sanitize_title( $task->title );
		}
		if ( isset( $data['description'] ) ) {
			$task->description = wp_kses_post( $data['description'] );
		}
		if ( isset( $data['priority'] ) ) {
			$task->priority = sanitize_text_field( $data['priority'] );
		}
		if ( isset( $data['status'] ) ) {
			$task->status = sanitize_text_field( $data['status'] );
		}
		if ( isset( $data['due_at'] ) ) {
			$task->due_at = sanitize_text_field( $data['due_at'] );
		}

		$this->taskRepository->save( $task );

		if ( isset( $data['assignee_ids'] ) && is_array( $data['assignee_ids'] ) ) {
			$this->syncAssignees( $id, array_map( 'absint', $data['assignee_ids'] ) );
		}

		do_action( 'karasuno/task_updated', $task );

		return $task;
	}

	/**
	 * Delete a task and associated memberships.
	 *
	 * @param int $id Task ID.
	 * @return bool
	 */
	public function deleteTask( int $id ): bool {
		$task   = $this->taskRepository->findOrFail( $id );
		$result = $this->taskRepository->delete( $task );

		if ( $result ) {
			global $wpdb;
			$wpdb->delete( $wpdb->prefix . 'kpm_task_members', array( 'task_id' => $id ) );

			do_action( 'karasuno/task_deleted', $id, (int) $task->board_id );
		}

		return $result;
	}

	/**
	 * Move task to a different stage or sort position.
	 *
	 * @param int $id          Task ID.
	 * @param int $to_stage_id Target Stage ID.
	 * @param int $position    New position sorting value.
	 * @return Task
	 */
	public function moveTask( int $id, int $to_stage_id, int $position ): Task {
		$task          = $this->taskRepository->findOrFail( $id );
		$from_stage_id = (int) $task->stage_id;

		$task->stage_id = $to_stage_id;
		$task->position = $position;
		$this->taskRepository->save( $task );

		do_action( 'karasuno/task_moved', $task, $from_stage_id, $to_stage_id );

		return $task;
	}

	/**
	 * Synchronize task assignees list.
	 *
	 * @param int   $task_id      Task ID.
	 * @param array $assignee_ids List of WP User IDs.
	 * @return void
	 */
	protected function syncAssignees( int $task_id, array $assignee_ids ): void {
		global $wpdb;
		$table = $wpdb->prefix . 'kpm_task_members';

		$wpdb->delete(
			$table,
			array(
				'task_id' => $task_id,
				'role'    => 'assignee',
			)
		);

		foreach ( $assignee_ids as $uid ) {
			$wpdb->insert(
				$table,
				array(
					'task_id'    => $task_id,
					'user_id'    => $uid,
					'role'       => 'assignee',
					'created_at' => current_time( 'mysql' ),
					'updated_at' => current_time( 'mysql' ),
				)
			);
		}
	}
}
