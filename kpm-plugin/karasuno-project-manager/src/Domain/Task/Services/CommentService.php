<?php
declare(strict_types=1);

namespace Karasuno\ProjectManager\Domain\Task\Services;

use Karasuno\ProjectManager\Domain\Task\Models\Comment;
use Karasuno\ProjectManager\Domain\Task\Models\Task;
use Karasuno\ProjectManager\Plugin;

defined( 'ABSPATH' ) || exit;

/**
 * Class CommentService
 *
 * Handles creation of task comments and processes @username mentions to trigger user alerts.
 *
 * @package Karasuno\ProjectManager\Domain\Task\Services
 */
class CommentService {
	/**
	 * Post a comment to a task, logging activity and parsing mentions.
	 *
	 * @param int    $task_id Task ID.
	 * @param int    $user_id Comment creator WP User ID.
	 * @param string $content HTML or plain-text comment content.
	 * @return Comment
	 */
	public function addComment( int $task_id, int $user_id, string $content ): Comment {
		$comment = new Comment();
		$comment->fill( [
			'task_id' => $task_id,
			'user_id' => $user_id,
			'content' => wp_kses_post( $content ),
		] );

		$comment->save();

		$task = Task::find( $task_id );
		if ( $task ) {
			$log_service = Plugin::instance()->container()->get( 'activity_log_service' );
			$log_service->logActivity(
				(int) $task->board_id,
				$task_id,
				$user_id,
				'comment_added',
				sprintf( __( 'Added a comment: "%s"', 'karasuno-project-manager' ), wp_strip_all_tags( $content ) )
			);

			$this->parseMentions( $content, $task, $user_id );
		}

		do_action( 'karasuno/comment_added', $comment );

		return $comment;
	}

	/**
	 * Parse mentions in comment body and generate alerts.
	 *
	 * @param string $content   Comment content.
	 * @param Task   $task      Task model.
	 * @param int    $sender_id Comment author WP User ID.
	 * @return void
	 */
	protected function parseMentions( string $content, Task $task, int $sender_id ): void {
		preg_match_all( '/@([a-zA-Z0-9_\-\.]+)/', $content, $matches );
		if ( empty( $matches[1] ) ) {
			return;
		}

		$usernames     = array_unique( $matches[1] );
		$notif_service = Plugin::instance()->container()->get( 'notification_service' );

		foreach ( $usernames as $username ) {
			$user = get_user_by( 'login', $username );
			if ( ! $user ) {
				continue;
			}

			$perms = Plugin::instance()->container()->get( 'permission_service' );
			if ( ! $perms->canAccessBoard( $user->ID, (int) $task->board_id ) ) {
				continue;
			}

			if ( $user->ID === $sender_id ) {
				continue;
			}

			$notif_service->createNotification(
				$user->ID,
				$sender_id,
				'mention',
				[
					'task_id'    => $task->id,
					'task_title' => $task->title,
					'board_id'   => $task->board_id,
					'message'    => sprintf( __( '%s mentioned you on task: %s', 'karasuno-project-manager' ), get_userdata( $sender_id )->display_name, $task->title ),
				]
			);
		}
	}
}
