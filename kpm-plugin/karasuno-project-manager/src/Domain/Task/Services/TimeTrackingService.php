<?php
declare(strict_types=1);

namespace Karasuno\ProjectManager\Domain\Task\Services;

use Karasuno\ProjectManager\Domain\Task\Models\TimeLog;

defined( 'ABSPATH' ) || exit;

/**
 * Class TimeTrackingService
 *
 * Manages task timers and manual timelog records.
 *
 * @package Karasuno\ProjectManager\Domain\Task\Services
 */
class TimeTrackingService {
	/**
	 * Start a new timer for user on task.
	 *
	 * @param int $task_id Task ID.
	 * @param int $user_id WP User ID.
	 * @return TimeLog
	 */
	public function startTimer( int $task_id, int $user_id ): TimeLog {
		$this->stopActiveTimers( $user_id );

		$log = new TimeLog();
		$log->fill(
			[
				'task_id'    => $task_id,
				'user_id'    => $user_id,
				'start_time' => current_time( 'mysql' ),
				'created_at' => current_time( 'mysql' ),
			]
		);
		$log->save();

		return $log;
	}

	/**
	 * Stop active task timer.
	 *
	 * @param int $task_id Task ID.
	 * @param int $user_id User ID.
	 * @return TimeLog|null
	 */
	public function stopTimer( int $task_id, int $user_id ): ?TimeLog {
		$log = TimeLog::query()
			->where( 'task_id', $task_id )
			->where( 'user_id', $user_id )
			->whereNull( 'end_time' )
			->first();

		if ( ! $log ) {
			return null;
		}

		$end_time = current_time( 'mysql' );
		$start_ts = strtotime( $log->start_time );
		$end_ts   = strtotime( $end_time );
		$duration = max( 0, $end_ts - $start_ts );

		$log->fill(
			[
				'end_time' => $end_time,
				'duration' => $duration,
			]
		);
		$log->save();

		return $log;
	}

	/**
	 * Stops all active timers of a user.
	 *
	 * @param int $user_id User ID.
	 * @return void
	 */
	public function stopActiveTimers( int $user_id ): void {
		$logs = TimeLog::query()
			->where( 'user_id', $user_id )
			->whereNull( 'end_time' )
			->get();

		foreach ( $logs as $log ) {
			$end_time = current_time( 'mysql' );
			$start_ts = strtotime( $log->start_time );
			$end_ts   = strtotime( $end_time );
			$duration = max( 0, $end_ts - $start_ts );

			$log->fill(
				[
					'end_time' => $end_time,
					'duration' => $duration,
				]
			);
			$log->save();
		}
	}

	/**
	 * Log a manual work entry.
	 *
	 * @param int    $task_id     Task ID.
	 * @param int    $user_id     User ID.
	 * @param int    $duration    Time spent in seconds.
	 * @param string $description Optional summary.
	 * @return TimeLog
	 */
	public function logManual( int $task_id, int $user_id, int $duration, string $description ): TimeLog {
		$log = new TimeLog();
		$now = current_time( 'mysql' );
		$log->fill(
			[
				'task_id'     => $task_id,
				'user_id'     => $user_id,
				'start_time'  => $now,
				'end_time'    => $now,
				'duration'    => $duration,
				'description' => sanitize_text_field( $description ),
				'created_at'  => $now,
			]
		);
		$log->save();

		return $log;
	}
}
