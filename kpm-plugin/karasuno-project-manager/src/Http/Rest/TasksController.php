<?php
declare(strict_types=1);

namespace Karasuno\ProjectManager\Http\Rest;

use Karasuno\ProjectManager\Plugin;
use Karasuno\ProjectManager\Domain\Task\Models\Task;

defined( 'ABSPATH' ) || exit;

/**
 * Class TasksController
 *
 * REST Controller for Task operations.
 *
 * @package Karasuno\ProjectManager\Http\Rest
 */
class TasksController extends AbstractRestController {
	/**
	 * Register the routes.
	 *
	 * @return void
	 */
	public function register_routes(): void {
		register_rest_route(
			$this->namespace,
			'/boards/(?P<id>\d+)/tasks',
			array(
				array(
					'methods'             => \WP_REST_Server::READABLE,
					'callback'            => array( $this, 'getItems' ),
					'permission_callback' => array( $this, 'checkReadPermission' ),
				),
			)
		);

		register_rest_route(
			$this->namespace,
			'/tasks',
			array(
				array(
					'methods'             => \WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'createItem' ),
					'permission_callback' => array( $this, 'checkCreatePermission' ),
				),
			)
		);

		register_rest_route(
			$this->namespace,
			'/tasks/(?P<id>\d+)',
			array(
				array(
					'methods'             => \WP_REST_Server::EDITABLE,
					'callback'            => array( $this, 'updateItem' ),
					'permission_callback' => array( $this, 'checkWritePermission' ),
				),
				array(
					'methods'             => \WP_REST_Server::DELETABLE,
					'callback'            => array( $this, 'deleteItem' ),
					'permission_callback' => array( $this, 'checkWritePermission' ),
				),
			)
		);

		register_rest_route(
			$this->namespace,
			'/tasks/(?P<id>\d+)/move',
			array(
				array(
					'methods'             => \WP_REST_Server::EDITABLE,
					'callback'            => array( $this, 'move' ),
					'permission_callback' => array( $this, 'checkWritePermission' ),
				),
			)
		);

		register_rest_route(
			$this->namespace,
			'/tasks/my-tasks',
			array(
				array(
					'methods'             => \WP_REST_Server::READABLE,
					'callback'            => array( $this, 'getMyTasks' ),
					'permission_callback' => array( $this, 'checkUserAuth' ),
				),
			)
		);

		register_rest_route(
			$this->namespace,
			'/boards/(?P<id>\d+)/tasks/export',
			array(
				array(
					'methods'             => \WP_REST_Server::READABLE,
					'callback'            => array( $this, 'exportTasks' ),
					'permission_callback' => array( $this, 'checkReadPermissionForBoard' ),
				),
			)
		);

		register_rest_route(
			$this->namespace,
			'/boards/(?P<id>\d+)/tasks/import',
			array(
				array(
					'methods'             => \WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'importTasks' ),
					'permission_callback' => array( $this, 'checkManagePermissionForBoard' ),
				),
			)
		);
	}

	/**
	 * Retrieve board tasks list.
	 *
	 * @param \WP_REST_Request $request Request context.
	 * @return \WP_REST_Response
	 */
	public function getItems( \WP_REST_Request $request ): \WP_REST_Response {
		$board_id = (int) $request->get_param( 'id' );
		$repo     = Plugin::instance()->container()->get( 'task_repository' );
		$tasks    = $repo->allForBoard( $board_id );

		$data = array();
		foreach ( $tasks as $task ) {
			$task_data                 = $task->toArray();
			$task_data['assignee_ids'] = $this->getAssigneeIds( (int) $task->id );
			$data[]                    = $task_data;
		}

		return $this->respondSuccess( $data );
	}

	/**
	 * Create a new task.
	 *
	 * @param \WP_REST_Request $request Request context.
	 * @return \WP_REST_Response
	 */
	public function createItem( \WP_REST_Request $request ): \WP_REST_Response {
		$user_id = get_current_user_id();
		$service = Plugin::instance()->container()->get( 'task_service' );

		$params = $request->get_params();
		if ( empty( $params['title'] ) ) {
			return $this->respondError( 'missing_title', __( 'Title is required.', 'karasuno-project-manager' ), 400 );
		}
		if ( empty( $params['board_id'] ) ) {
			return $this->respondError( 'missing_board', __( 'Board ID is required.', 'karasuno-project-manager' ), 400 );
		}
		if ( empty( $params['stage_id'] ) ) {
			return $this->respondError( 'missing_stage', __( 'Stage ID is required.', 'karasuno-project-manager' ), 400 );
		}

		try {
			$task = $service->createTask( $params, $user_id );

			$task_data                 = $task->toArray();
			$task_data['assignee_ids'] = $this->getAssigneeIds( (int) $task->id );

			return $this->respondSuccess( $task_data, array(), 201 );
		} catch ( \Exception $e ) {
			return $this->respondError( 'create_failed', $e->getMessage(), 500 );
		}
	}

	/**
	 * Update an existing task.
	 *
	 * @param \WP_REST_Request $request Request context.
	 * @return \WP_REST_Response
	 */
	public function updateItem( \WP_REST_Request $request ): \WP_REST_Response {
		$id      = (int) $request->get_param( 'id' );
		$service = Plugin::instance()->container()->get( 'task_service' );

		try {
			$task = $service->updateTask( $id, $request->get_params() );

			$task_data                 = $task->toArray();
			$task_data['assignee_ids'] = $this->getAssigneeIds( (int) $task->id );

			return $this->respondSuccess( $task_data );
		} catch ( \Exception $e ) {
			return $this->respondError( 'update_failed', $e->getMessage(), 500 );
		}
	}

	/**
	 * Delete a task.
	 *
	 * @param \WP_REST_Request $request Request context.
	 * @return \WP_REST_Response
	 */
	public function deleteItem( \WP_REST_Request $request ): \WP_REST_Response {
		$id      = (int) $request->get_param( 'id' );
		$service = Plugin::instance()->container()->get( 'task_service' );

		try {
			$service->deleteTask( $id );
			return $this->respondSuccess( array( 'deleted' => true ) );
		} catch ( \Exception $e ) {
			return $this->respondError( 'delete_failed', $e->getMessage(), 500 );
		}
	}

	/**
	 * Move task to another stage or reorder.
	 *
	 * @param \WP_REST_Request $request Request context.
	 * @return \WP_REST_Response
	 */
	public function move( \WP_REST_Request $request ): \WP_REST_Response {
		$id          = (int) $request->get_param( 'id' );
		$params      = $request->get_params();
		$to_stage_id = (int) ( $params['to_stage_id'] ?? 0 );
		$position    = (int) ( $params['position'] ?? 0 );

		if ( ! $to_stage_id ) {
			return $this->respondError( 'missing_stage', __( 'Target stage ID is required.', 'karasuno-project-manager' ), 400 );
		}

		$service = Plugin::instance()->container()->get( 'task_service' );
		try {
			$task = $service->moveTask( $id, $to_stage_id, $position );

			$task_data                 = $task->toArray();
			$task_data['assignee_ids'] = $this->getAssigneeIds( (int) $task->id );

			return $this->respondSuccess( $task_data );
		} catch ( \Exception $e ) {
			return $this->respondError( 'move_failed', $e->getMessage(), 500 );
		}
	}

	/**
	 * Retrieve assignees list for a task.
	 *
	 * @param int $task_id Task ID.
	 * @return array
	 */
	protected function getAssigneeIds( int $task_id ): array {
		global $wpdb;
		$results = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT user_id FROM {$wpdb->prefix}kpm_task_members WHERE task_id = %d AND role = 'assignee'",
				$task_id
			)
		);
		return array_map( 'intval', $results );
	}

	/**
	 * Validate read permissions on board tasks.
	 *
	 * @param \WP_REST_Request $request Request context.
	 * @return bool|\WP_Error
	 */
	public function checkReadPermission( \WP_REST_Request $request ) {
		$auth = $this->checkUserAuth( $request );
		if ( is_wp_error( $auth ) ) {
			return $auth;
		}

		$board_id = (int) $request->get_param( 'id' );
		$user_id  = get_current_user_id();
		$perms    = Plugin::instance()->container()->get( 'permission_service' );

		if ( ! $perms->canAccessBoard( $user_id, $board_id ) ) {
			return new \WP_Error(
				'rest_forbidden',
				__( 'You do not have permission to view tasks on this board.', 'karasuno-project-manager' ),
				array( 'status' => 403 )
			);
		}

		return true;
	}

	/**
	 * Validate create permissions.
	 *
	 * @param \WP_REST_Request $request Request context.
	 * @return bool|\WP_Error
	 */
	public function checkCreatePermission( \WP_REST_Request $request ) {
		$auth = $this->checkUserAuth( $request );
		if ( is_wp_error( $auth ) ) {
			return $auth;
		}

		$params   = $request->get_params();
		$board_id = (int) ( $params['board_id'] ?? 0 );
		$user_id  = get_current_user_id();
		$perms    = Plugin::instance()->container()->get( 'permission_service' );

		if ( ! $perms->canAccessBoard( $user_id, $board_id ) ) {
			return new \WP_Error(
				'rest_forbidden',
				__( 'You do not have permission to create tasks on this board.', 'karasuno-project-manager' ),
				array( 'status' => 403 )
			);
		}

		return true;
	}

	/**
	 * Validate modify permissions.
	 *
	 * @param \WP_REST_Request $request Request context.
	 * @return bool|\WP_Error
	 */
	public function checkWritePermission( \WP_REST_Request $request ) {
		$auth = $this->checkUserAuth( $request );
		if ( is_wp_error( $auth ) ) {
			return $auth;
		}

		$id   = (int) $request->get_param( 'id' );
		$repo = Plugin::instance()->container()->get( 'task_repository' );
		$task = $repo->find( $id );

		if ( ! $task ) {
			return new \WP_Error(
				'rest_not_found',
				__( 'Task not found.', 'karasuno-project-manager' ),
				array( 'status' => 404 )
			);
		}

		$user_id = get_current_user_id();
		$perms   = Plugin::instance()->container()->get( 'permission_service' );

		if ( ! $perms->canEditTask( $user_id, $task ) ) {
			return new \WP_Error(
				'rest_forbidden',
				__( 'You do not have permission to modify this task.', 'karasuno-project-manager' ),
				array( 'status' => 403 )
			);
		}

		return true;
	}

	/**
	 * Retrieve all tasks assigned to the current user.
	 *
	 * @param \WP_REST_Request $request Request context.
	 * @return \WP_REST_Response
	 */
	public function getMyTasks( \WP_REST_Request $request ): \WP_REST_Response {
		$user_id = get_current_user_id();

		global $wpdb;
		$task_ids = $wpdb->get_col( $wpdb->prepare(
			"SELECT task_id FROM {$wpdb->prefix}kpm_task_members WHERE user_id = %d AND role = 'assignee'",
			$user_id
		) );

		if ( empty( $task_ids ) ) {
			return $this->respondSuccess( array() );
		}

		$ids   = array_map( 'intval', $task_ids );
		$tasks = Task::query()
			->whereIn( 'id', $ids )
			->get();

		$data = array();
		foreach ( $tasks as $task ) {
			$task_data                 = $task->toArray();
			$task_data['assignee_ids'] = $this->getAssigneeIds( (int) $task->id );
			$data[]                    = $task_data;
		}

		return $this->respondSuccess( $data );
	}

	/**
	 * Export board tasks to CSV.
	 *
	 * @param \WP_REST_Request $request Request context.
	 * @return void
	 */
	public function exportTasks( \WP_REST_Request $request ) {
		$board_id = (int) $request->get_param( 'id' );
		$tasks    = Task::query()->where( 'board_id', $board_id)->orderBy( 'position', 'asc' )->get();

		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=board_tasks_export.csv' );

		$output = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		fputcsv( $output, array( 'Title', 'Description', 'Priority', 'Status', 'Due Date' ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fputcsv

		foreach ( $tasks as $task ) {
			fputcsv( $output, array( // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fputcsv
				$task->title,
				$task->description,
				$task->priority,
				$task->status,
				$task->due_at,
			) );
		}

		fclose( $output ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		exit;
	}

	/**
	 * Import board tasks from CSV file.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function importTasks( \WP_REST_Request $request ): \WP_REST_Response {
		$board_id = (int) $request->get_param( 'id' );
		$files    = $request->get_file_params();

		if ( empty( $files['file'] ) || empty( $files['file']['tmp_name'] ) ) {
			return $this->respondError( 'missing_file', __( 'No CSV file uploaded.', 'karasuno-project-manager' ), 400 );
		}

		$file_path = $files['file']['tmp_name'];
		$handle    = fopen( $file_path, 'r' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		if ( ! $handle ) {
			return $this->respondError( 'read_error', __( 'Failed to open uploaded file.', 'karasuno-project-manager' ), 400 );
		}

		$header = fgetcsv( $handle ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fgetcsv
		if ( ! $header ) {
			fclose( $handle ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
			return $this->respondError( 'empty_csv', __( 'CSV file is empty.', 'karasuno-project-manager' ), 400 );
		}

		$stages_repo = Plugin::instance()->container()->get( 'stage_repository' );
		$stages      = $stages_repo->allForBoard( $board_id );
		if ( empty( $stages ) ) {
			fclose( $handle ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
			return $this->respondError( 'no_stages', __( 'No stages exist on this board to import tasks into.', 'karasuno-project-manager' ), 400 );
		}

		$default_stage_id = (int) $stages[0]->id;
		foreach ( $stages as $stg ) {
			if ( $stg->is_default ) {
				$default_stage_id = (int) $stg->id;
				break;
			}
		}

		$task_service = Plugin::instance()->container()->get( 'task_service' );
		$user_id      = get_current_user_id();
		$imported     = 0;

		while ( ( $row = fgetcsv( $handle ) ) !== false ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fgetcsv
			$title = $row[0] ?? '';
			if ( empty( trim( $title ) ) ) {
				continue;
			}

			$desc     = $row[1] ?? '';
			$priority = $row[2] ?? 'medium';
			$status   = $row[3] ?? 'open';
			$due_at   = $row[4] ?? null;

			$task_service->createTask(
				array(
					'board_id'    => $board_id,
					'stage_id'    => $default_stage_id,
					'title'       => $title,
					'description' => $desc,
					'priority'    => in_array( $priority, array( 'low', 'medium', 'high' ), true ) ? $priority : 'medium',
					'status'      => in_array( $status, array( 'open', 'closed' ), true ) ? $status : 'open',
					'due_at'      => $due_at,
				),
				$user_id
			);

			$imported++;
		}

		fclose( $handle ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose

		return $this->respondSuccess(
			array(
				'imported' => $imported,
			)
		);
	}

	/**
	 * Check read capability.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return bool|\WP_Error
	 */
	public function checkReadPermissionForBoard( \WP_REST_Request $request ) {
		$auth = $this->checkUserAuth( $request );
		if ( is_wp_error( $auth ) ) {
			return $auth;
		}

		$board_id = (int) $request->get_param( 'id' );
		$user_id  = get_current_user_id();
		$perms    = Plugin::instance()->container()->get( 'permission_service' );

		if ( ! $perms->canAccessBoard( $user_id, $board_id ) ) {
			return new \WP_Error(
				'rest_forbidden',
				__( 'You do not have permission to access this board.', 'karasuno-project-manager' ),
				array( 'status' => 403 )
			);
		}

		return true;
	}

	/**
	 * Check manage capability.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return bool|\WP_Error
	 */
	public function checkManagePermissionForBoard( \WP_REST_Request $request ) {
		$auth = $this->checkUserAuth( $request );
		if ( is_wp_error( $auth ) ) {
			return $auth;
		}

		$board_id = (int) $request->get_param( 'id' );
		$user_id  = get_current_user_id();
		$perms    = Plugin::instance()->container()->get( 'permission_service' );

		if ( ! $perms->canManageBoard( $user_id, $board_id ) ) {
			return new \WP_Error(
				'rest_forbidden',
				__( 'You do not have permission to manage this board.', 'karasuno-project-manager' ),
				array( 'status' => 403 )
			);
		}
		return true;
	}
}
