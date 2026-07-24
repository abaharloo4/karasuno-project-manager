<?php
declare(strict_types=1);

namespace Karasuno\ProjectManager\Domain\Integration\Services;

defined( 'ABSPATH' ) || exit;

/**
 * Class WebhookService
 *
 * Manages outgoing HMAC-signed webhooks triggered by board events.
 *
 * @package Karasuno\ProjectManager\Domain\Integration\Services
 */
class WebhookService {
	/**
	 * Register actions.
	 *
	 * @return void
	 */
	public function registerHooks(): void {
		add_action( 'karasuno/task_created', [ $this, 'handleTaskCreated' ] );
		add_action( 'karasuno/task_moved', [ $this, 'handleTaskMoved' ], 10, 3 );
		add_action( 'karasuno/task_deleted', [ $this, 'handleTaskDeleted' ], 10, 2 );
	}

	/**
	 * Callback for task creation.
	 *
	 * @param mixed $task Task model.
	 * @return void
	 */
	public function handleTaskCreated( $task ): void {
		$this->dispatch( (int) $task->board_id, 'task_created', $task->toArray() );
	}

	/**
	 * Callback for task movement.
	 *
	 * @param mixed $task Task model.
	 * @param int   $from_stage_id Starting stage.
	 * @param int   $to_stage_id Target stage.
	 * @return void
	 */
	public function handleTaskMoved( $task, $from_stage_id, $to_stage_id ): void {
		$this->dispatch(
			(int) $task->board_id,
			'task_moved',
			[
				'task'          => $task->toArray(),
				'from_stage_id' => $from_stage_id,
				'to_stage_id'   => $to_stage_id,
			]
		);
	}

	/**
	 * Callback for task deletion.
	 *
	 * @param int $task_id Task ID.
	 * @param int $board_id Board ID.
	 * @return void
	 */
	public function handleTaskDeleted( $task_id, $board_id = 0 ): void {
		if ( $board_id > 0 ) {
			$this->dispatch(
				(int) $board_id,
				'task_deleted',
				[
					'task_id' => $task_id,
				]
			);
		}
	}

	/**
	 * Sign and POST webhook dispatch payload.
	 *
	 * @param int    $board_id Board ID.
	 * @param string $event Action code.
	 * @param array  $data Payload.
	 * @return void
	 */
	public function dispatch( int $board_id, string $event, array $data ): void {
		global $wpdb;
		$table = $wpdb->prefix . 'kpm_webhooks';
		$hooks = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT url, secret, events FROM {$table} WHERE board_id = %d AND is_active = 1", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$board_id
			),
			ARRAY_A
		);

		if ( empty( $hooks ) ) {
			return;
		}

		$payload = [
			'event'     => $event,
			'timestamp' => current_time( 'timestamp' ),
			'data'      => $data,
		];

		$payload_json = wp_json_encode( $payload );

		foreach ( $hooks as $hook ) {
			$events = explode( ',', $hook['events'] );
			if ( ! in_array( $event, $events, true ) && ! in_array( '*', $events, true ) ) {
				continue;
			}

			$signature = hash_hmac( 'sha256', $payload_json, $hook['secret'] );

			wp_remote_post(
				$hook['url'],
				[
					'method'      => 'POST',
					'timeout'     => 5,
					'redirection' => 5,
					'httpversion' => '1.0',
					'blocking'    => false,
					'headers'     => [
						'Content-Type'    => 'application/json',
						'X-KPM-Signature' => $signature,
					],
					'body'        => $payload_json,
				]
			);
		}
	}
}
