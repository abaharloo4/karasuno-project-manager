<?php
declare(strict_types=1);

namespace Karasuno\ProjectManager\Domain\Task\Services;

use Karasuno\ProjectManager\Domain\Task\Models\ActivityLog;

defined( 'ABSPATH' ) || exit;

/**
 * Class ActivityLogService
 *
 * Handles recording board and task level activities.
 *
 * @package Karasuno\ProjectManager\Domain\Task\Services
 */
class ActivityLogService {
	/**
	 * Log a user action on a board or task.
	 *
	 * @param int      $board_id Board ID.
	 * @param int|null $task_id  Task ID (optional).
	 * @param int      $user_id  WP User ID performing action.
	 * @param string   $action   Action key descriptor.
	 * @param string   $details  Detail description log text.
	 * @return ActivityLog
	 */
	public function logActivity( int $board_id, ?int $task_id, int $user_id, string $action, string $details ): ActivityLog {
		$log = new ActivityLog();
		$log->fill( [
			'board_id'   => $board_id,
			'task_id'    => $task_id,
			'user_id'    => $user_id,
			'action'     => sanitize_text_field( $action ),
			'details'    => sanitize_textarea_field( $details ),
			'created_at' => current_time( 'mysql' ),
		] );

		$log->save();

		do_action( 'karasuno/activity_logged', $log );

		return $log;
	}
}
