<?php
declare(strict_types=1);

namespace Karasuno\ProjectManager\Http\Rest;

use Karasuno\ProjectManager\Plugin;
use Karasuno\ProjectManager\Domain\Task\Models\TimeLog;
use Karasuno\ProjectManager\Domain\Task\Models\Task;

defined( 'ABSPATH' ) || exit;

/**
 * Class TimeTrackingController
 *
 * REST Controller managing timer hooks and manual entries logs.
 *
 * @package Karasuno\ProjectManager\Http\Rest
 */
class TimeTrackingController extends AbstractRestController {
	/**
	 * Register routes.
	 *
	 * @return void
	 */
	public function register_routes(): void {
		register_rest_route(
			$this->namespace,
			'/tasks/(?P<id>\d+)/time/start',
			[
				[
					'methods'             => \WP_REST_Server::CREATABLE,
					'callback'            => [ $this, 'startTimer' ],
					'permission_callback' => [ $this, 'checkProAndTaskWritePermission' ],
				],
			]
		);

		register_rest_route(
			$this->namespace,
			'/tasks/(?P<id>\d+)/time/stop',
			[
				[
					'methods'             => \WP_REST_Server::CREATABLE,
					'callback'            => [ $this, 'stopTimer' ],
					'permission_callback' => [ $this, 'checkProAndTaskWritePermission' ],
				],
			]
		);

		register_rest_route(
			$this->namespace,
			'/tasks/(?P<id>\d+)/time/logs',
			[
				[
					'methods'             => \WP_REST_Server::READABLE,
					'callback'            => [ $this, 'getLogs' ],
					'permission_callback' => [ $this, 'checkProAndTaskReadPermission' ],
				],
				[
					'methods'             => \WP_REST_Server::CREATABLE,
					'callback'            => [ $this, 'logManual' ],
					'permission_callback' => [ $this, 'checkProAndTaskWritePermission' ],
				],
			]
		);

		register_rest_route(
			$this->namespace,
			'/reports/time/export',
			[
				[
					'methods'             => \WP_REST_Server::READABLE,
					'callback'            => [ $this, 'exportCsv' ],
					'permission_callback' => [ $this, 'checkProPermission' ],
				],
			]
		);
	}

	/**
	 * Start a live timer.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function startTimer( \WP_REST_Request $request ): \WP_REST_Response {
		$task_id = (int) $request->get_param( 'id' );
		$user_id = get_current_user_id();

		$service = Plugin::instance()->container()->get( 'time_tracking_service' );
		$log     = $service->startTimer( $task_id, $user_id );

		return $this->respondSuccess( $log );
	}

	/**
	 * Stop active task timer.
	 *
	 * @param \WP_REST_Request $request Request context.
	 * @return \WP_REST_Response
	 */
	public function stopTimer( \WP_REST_Request $request ): \WP_REST_Response {
		$task_id = (int) $request->get_param( 'id' );
		$user_id = get_current_user_id();

		$service = Plugin::instance()->container()->get( 'time_tracking_service' );
		$log     = $service->stopTimer( $task_id, $user_id );

		if ( ! $log ) {
			return $this->respondError( 'no_active_timer', __( 'No active timer found.', 'karasuno-project-manager' ), 400 );
		}

		return $this->respondSuccess( $log );
	}

	/**
	 * Get logs of task.
	 *
	 * @param \WP_REST_Request $request Request context.
	 * @return \WP_REST_Response
	 */
	public function getLogs( \WP_REST_Request $request ): \WP_REST_Response {
		$task_id = (int) $request->get_param( 'id' );
		$logs    = TimeLog::query()->where( 'task_id', $task_id )->orderBy( 'id', 'desc' )->get();

		$data = [];
		foreach ( $logs as $log ) {
			$user   = get_userdata( (int) $log->user_id );
			$data[] = [
				'id'          => $log->id,
				'start_time'  => $log->start_time,
				'end_time'    => $log->end_time,
				'duration'    => (int) $log->duration,
				'description' => $log->description,
				'user'        => $user ? [
					'id'          => $user->ID,
					'displayName' => $user->display_name,
					'avatar'      => get_avatar_url( $user->ID ),
				] : null,
			];
		}

		return $this->respondSuccess( $data );
	}

	/**
	 * Log manual entry.
	 *
	 * @param \WP_REST_Request $request Request context.
	 * @return \WP_REST_Response
	 */
	public function logManual( \WP_REST_Request $request ): \WP_REST_Response {
		$task_id     = (int) $request->get_param( 'id' );
		$user_id     = get_current_user_id();
		$params      = $request->get_params();
		$duration    = (int) ( $params['duration'] ?? 0 );
		$description = $params['description'] ?? '';

		if ( $duration <= 0 ) {
			return $this->respondError( 'invalid_duration', __( 'Duration must be greater than zero.', 'karasuno-project-manager' ), 400 );
		}

		$service = Plugin::instance()->container()->get( 'time_tracking_service' );
		$log     = $service->logManual( $task_id, $user_id, $duration, $description );

		return $this->respondSuccess( $log, [], 201 );
	}

	/**
	 * Export timelogs CSV.
	 *
	 * @param \WP_REST_Request $request Request context.
	 * @return void
	 */
	public function exportCsv( \WP_REST_Request $request ) {
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=time_report.csv' );

		$output = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		fputcsv( $output, [ 'Log ID', 'Task Title', 'Board ID', 'User', 'Duration (Seconds)', 'Description', 'Logged Date' ] );

		$logs = TimeLog::query()->orderBy( 'id', 'desc' )->get();
		foreach ( $logs as $log ) {
			$task = Task::find( (int) $log->task_id );
			$user = get_userdata( (int) $log->user_id );
			fputcsv( $output, [ // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fputcsv
				$log->id,
				$task ? $task->title : 'Unknown Task',
				$task ? $task->board_id : 'Unknown Board',
				$user ? $user->display_name : 'Unknown User',
				$log->duration,
				$log->description,
				$log->created_at,
			] );
		}

		fclose( $output ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		exit;
	}

	/**
	 * Check read permissions.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return bool|\WP_Error
	 */
	public function checkProAndTaskReadPermission( \WP_REST_Request $request ) {
		$license = Plugin::instance()->container()->get( 'license_manager' );
		if ( ! $license->isProActive() ) {
			return new \WP_Error( 'pro_required', __( 'Time Tracking requires a Pro license.', 'karasuno-project-manager' ), [ 'status' => 402 ] );
		}

		$task_id = (int) $request->get_param( 'id' );
		$task    = Task::find( $task_id );

		if ( ! $task ) {
			return new \WP_Error( 'rest_not_found', __( 'Task not found.', 'karasuno-project-manager' ), [ 'status' => 404 ] );
		}

		$user_id = get_current_user_id();
		$perms   = Plugin::instance()->container()->get( 'permission_service' );

		if ( ! $perms->canViewTask( $user_id, $task ) ) {
			return new \WP_Error( 'rest_forbidden', __( 'Forbidden.', 'karasuno-project-manager' ), [ 'status' => 403 ] );
		}

		return true;
	}

	/**
	 * Check task write permissions.
	 *
	 * @param \WP_REST_Request $request Request context.
	 * @return bool|\WP_Error
	 */
	public function checkProAndTaskWritePermission( \WP_REST_Request $request ) {
		$license = Plugin::instance()->container()->get( 'license_manager' );
		if ( ! $license->isProActive() ) {
			return new \WP_Error( 'pro_required', __( 'Time Tracking requires a Pro license.', 'karasuno-project-manager' ), [ 'status' => 402 ] );
		}

		$task_id = (int) $request->get_param( 'id' );
		$task    = Task::find( $task_id );

		if ( ! $task ) {
			return new \WP_Error( 'rest_not_found', __( 'Task not found.', 'karasuno-project-manager' ), [ 'status' => 404 ] );
		}

		$user_id = get_current_user_id();
		$perms   = Plugin::instance()->container()->get( 'permission_service' );

		if ( ! $perms->canEditTask( $user_id, $task ) ) {
			return new \WP_Error( 'rest_forbidden', __( 'Forbidden.', 'karasuno-project-manager' ), [ 'status' => 403 ] );
		}

		return true;
	}

	/**
	 * Check Pro capability.
	 *
	 * @param \WP_REST_Request $request Request context.
	 * @return bool|\WP_Error
	 */
	public function checkProPermission( \WP_REST_Request $request ) {
		$license = Plugin::instance()->container()->get( 'license_manager' );
		if ( ! $license->isProActive() ) {
			return new \WP_Error( 'pro_required', __( 'Pro features require an active license.', 'karasuno-project-manager' ), [ 'status' => 402 ] );
		}

		return $this->checkUserAuth( $request );
	}
}
