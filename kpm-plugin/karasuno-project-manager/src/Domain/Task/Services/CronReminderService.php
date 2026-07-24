<?php
declare(strict_types=1);

namespace Karasuno\ProjectManager\Domain\Task\Services;

use Karasuno\ProjectManager\Domain\Task\Models\Task;
use Karasuno\ProjectManager\Domain\Task\Models\RecurringRule;
use Karasuno\ProjectManager\Plugin;

defined( 'ABSPATH' ) || exit;

/**
 * Class CronReminderService
 *
 * Scans task due dates to emit alerts, and processes recurring task rules via WP-Cron.
 *
 * @package Karasuno\ProjectManager\Domain\Task\Services
 */
class CronReminderService {
	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function registerCronHooks(): void {
		add_action( 'karasuno/cron_hourly_event', [ $this, 'processRemindersAndRecurring' ] );
	}

	/**
	 * Process task reminders and recurrences.
	 *
	 * @return void
	 */
	public function processRemindersAndRecurring(): void {
		$this->processTaskReminders();
		$this->processRecurringTasks();
	}

	/**
	 * Scans for tasks due soon and notifies assignees.
	 *
	 * @return void
	 */
	protected function processTaskReminders(): void {
		$now      = current_time( 'mysql' );
		$tomorrow = date( 'Y-m-d H:i:s', strtotime( '+1 day', current_time( 'timestamp' ) ) );

		$tasks = Task::query()
			->where( 'status', 'open' )
			->where( 'due_at', '>=', $now )
			->where( 'due_at', '<=', $tomorrow )
			->get();

		$notif_service = Plugin::instance()->container()->get( 'notification_service' );

		foreach ( $tasks as $task ) {
			global $wpdb;
			$uids = $wpdb->get_col( $wpdb->prepare(
				"SELECT user_id FROM {$wpdb->prefix}kpm_task_members WHERE task_id = %d AND role = 'assignee'",
				$task->id
			) );

			foreach ( $uids as $uid ) {
				$notif_service->createNotification(
					(int) $uid,
					1, // System sender ID
					'reminder',
					[
						'task_id'    => $task->id,
						'task_title' => $task->title,
						'board_id'   => $task->board_id,
						'message'    => sprintf( __( 'Task reminder: "%s" is due soon!', 'karasuno-project-manager' ), $task->title ),
					]
				);
			}
		}
	}

	/**
	 * Scans for recurring task rules and triggers clones.
	 *
	 * @return void
	 */
	protected function processRecurringTasks(): void {
		$now   = current_time( 'mysql' );
		$rules = RecurringRule::query()
			->where( 'next_run_at', '<=', $now )
			->get();

		$task_service = Plugin::instance()->container()->get( 'task_service' );

		foreach ( $rules as $rule ) {
			$task = Task::find( (int) $rule->task_id );
			if ( ! $task ) {
				continue;
			}

			$task_data = [
				'board_id'    => $task->board_id,
				'stage_id'    => $task->stage_id,
				'title'       => $task->title,
				'description' => $task->description,
				'priority'    => $task->priority,
				'type'        => $task->type,
			];

			global $wpdb;
			$uids = $wpdb->get_col( $wpdb->prepare(
				"SELECT user_id FROM {$wpdb->prefix}kpm_task_members WHERE task_id = %d AND role = 'assignee'",
				$task->id
			) );
			$task_data['assignee_ids'] = array_map( 'intval', $uids );

			$task_service->createTask( $task_data, (int) $task->created_by );

			$next_time         = $this->calculateNextRun( $rule->frequency, (int) $rule->interval_val );
			$rule->next_run_at = $next_time;
			$rule->save();
		}
	}

	/**
	 * Calculate next run time.
	 *
	 * @param string $frequency Interval unit.
	 * @param int    $interval  Interval value.
	 * @return string
	 */
	protected function calculateNextRun( string $frequency, int $interval ): string {
		$ts = current_time( 'timestamp' );
		switch ( $frequency ) {
			case 'daily':
				$ts = strtotime( "+{$interval} days", $ts );
				break;
			case 'weekly':
				$ts = strtotime( "+{$interval} weeks", $ts );
				break;
			case 'monthly':
				$ts = strtotime( "+{$interval} months", $ts );
				break;
			default:
				$ts = strtotime( '+1 week', $ts );
		}
		return date( 'Y-m-d H:i:s', $ts );
	}
}
