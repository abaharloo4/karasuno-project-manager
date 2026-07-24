<?php
declare(strict_types=1);

namespace Karasuno\ProjectManager\Domain\Team\Services;

use Karasuno\ProjectManager\Domain\Team\Models\BoardMember;
use Karasuno\ProjectManager\Domain\Task\Models\Task;

defined( 'ABSPATH' ) || exit;

/**
 * Class PermissionService
 *
 * Central service checking authorization and permissions for boards and tasks based on site-level and board-level roles.
 *
 * @package Karasuno\ProjectManager\Domain\Team\Services
 */
class PermissionService {
	/**
	 * Check if user is a site-wide administrator.
	 *
	 * @param int $user_id WordPress User ID.
	 * @return bool
	 */
	public function isSiteAdmin( int $user_id ): bool {
		return user_can( $user_id, 'manage_options' );
	}

	/**
	 * Check if user has global portal access.
	 * Administrators always have access.
	 * Other WP users must be enabled in the 'kpm_portal_users' option array.
	 *
	 * @param int $user_id WordPress User ID.
	 * @return bool
	 */
	public function hasPortalAccess( int $user_id ): bool {
		if ( $user_id <= 0 ) {
			return false;
		}

		if ( $this->isSiteAdmin( $user_id ) ) {
			return true;
		}

		$allowed_option = get_option( 'kpm_portal_users', null );

		// If option has not been configured yet, allow logged in WP users by default
		if ( null === $allowed_option || false === $allowed_option ) {
			return true;
		}

		$allowed_ids = (array) $allowed_option;

		if ( empty( $allowed_ids ) ) {
			return false;
		}

		return in_array( $user_id, array_map( 'intval', $allowed_ids ), true );
	}

	/**
	 * Retrieve user's role on a specific board.
	 *
	 * @param int $user_id  WordPress User ID.
	 * @param int $board_id Board ID.
	 * @return string|null
	 */
	public function getBoardRole( int $user_id, int $board_id ): ?string {
		if ( $this->isSiteAdmin( $user_id ) ) {
			return 'admin';
		}

		$board = \Karasuno\ProjectManager\Domain\Board\Models\Board::find( $board_id );
		if ( $board && (int) $board->created_by === $user_id ) {
			return 'admin';
		}

		$membership = BoardMember::query()
			->where( 'board_id', $board_id )
			->where( 'user_id', $user_id )
			->first();

		if ( $membership ) {
			return $membership->role;
		}

		return null;
	}


	/**
	 * Check if user has access to a specific board.
	 *
	 * @param int $user_id  WordPress User ID.
	 * @param int $board_id Board ID.
	 * @return bool
	 */
	public function canAccessBoard( int $user_id, int $board_id ): bool {
		$role = $this->getBoardRole( $user_id, $board_id );
		return null !== $role;
	}

	/**
	 * Check if user has management permissions (admin/manager) on a specific board.
	 *
	 * @param int $user_id  WordPress User ID.
	 * @param int $board_id Board ID.
	 * @return bool
	 */
	public function canManageBoard( int $user_id, int $board_id ): bool {
		$role = $this->getBoardRole( $user_id, $board_id );
		return in_array( $role, array( 'admin', 'manager' ), true );
	}

	/**
	 * Check if user can view a specific task.
	 *
	 * @param int  $user_id WordPress User ID.
	 * @param Task $task    Task instance.
	 * @return bool
	 */
	public function canViewTask( int $user_id, Task $task ): bool {
		return $this->canAccessBoard( $user_id, (int) $task->board_id );
	}

	/**
	 * Check if user can edit a specific task (admin/manager/member).
	 *
	 * @param int  $user_id WordPress User ID.
	 * @param Task $task    Task instance.
	 * @return bool
	 */
	public function canEditTask( int $user_id, Task $task ): bool {
		$role = $this->getBoardRole( $user_id, (int) $task->board_id );
		if ( $this->isClient( $user_id ) ) {
			return in_array( $role, array( 'admin', 'manager', 'member' ), true ) && $this->isTaskAssignee( $user_id, (int) $task->id );
		}
		return in_array( $role, array( 'admin', 'manager', 'member' ), true );
	}

	/**
	 * Check if WP user is a client.
	 *
	 * @param int $user_id User ID.
	 * @return bool
	 */
	public function isClient( int $user_id ): bool {
		$user = get_userdata( $user_id );
		return $user && in_array( 'kpm_client', (array) $user->roles, true );
	}

	/**
	 * Check if user is task assignee.
	 *
	 * @param int $user_id User ID.
	 * @param int $task_id Task ID.
	 * @return bool
	 */
	protected function isTaskAssignee( int $user_id, int $task_id ): bool {
		global $wpdb;
		$table = $wpdb->prefix . 'kpm_task_members';
		$row   = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT id FROM {$table} WHERE task_id = %d AND user_id = %d AND role = 'assignee'", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$task_id,
				$user_id
			)
		);
		return null !== $row;
	}
}
