<?php
declare(strict_types=1);

namespace Karasuno\ProjectManager\Http\Rest;

use Karasuno\ProjectManager\Plugin;
use Karasuno\ProjectManager\Domain\Task\Models\Comment;
use Karasuno\ProjectManager\Domain\Task\Models\Task;

defined( 'ABSPATH' ) || exit;

/**
 * Class CommentsController
 *
 * REST Controller for Task Comments operations.
 *
 * @package Karasuno\ProjectManager\Http\Rest
 */
class CommentsController extends AbstractRestController {
	/**
	 * Register routes.
	 *
	 * @return void
	 */
	public function register_routes(): void {
		register_rest_route( $this->namespace, '/tasks/(?P<id>\d+)/comments', [
			[
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => [ $this, 'getItems' ],
				'permission_callback' => [ $this, 'checkReadPermission' ],
			],
			[
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => [ $this, 'createItem' ],
				'permission_callback' => [ $this, 'checkWritePermission' ],
			],
		] );

		register_rest_route( $this->namespace, '/comments/(?P<id>\d+)', [
			[
				'methods'             => \WP_REST_Server::DELETABLE,
				'callback'            => [ $this, 'deleteItem' ],
				'permission_callback' => [ $this, 'checkCommentWritePermission' ],
			],
		] );
	}

	/**
	 * Retrieve all comments for a task.
	 *
	 * @param \WP_REST_Request $request Request context.
	 * @return \WP_REST_Response
	 */
	public function getItems( \WP_REST_Request $request ): \WP_REST_Response {
		$task_id  = (int) $request->get_param( 'id' );
		$comments = Comment::query()->where( 'task_id', $task_id )->orderBy( 'id', 'asc' )->get();

		$data = [];
		foreach ( $comments as $comment ) {
			$user   = get_userdata( (int) $comment->user_id );
			$data[] = [
				'id'         => $comment->id,
				'task_id'    => $comment->task_id,
				'content'    => $comment->content,
				'created_at' => $comment->created_at,
				'user'       => $user ? [
					'id'          => $user->ID,
					'displayName' => $user->display_name,
					'avatar'      => get_avatar_url( $user->ID ),
				] : null,
			];
		}

		return $this->respondSuccess( $data );
	}

	/**
	 * Post a comment.
	 *
	 * @param \WP_REST_Request $request Request context.
	 * @return \WP_REST_Response
	 */
	public function createItem( \WP_REST_Request $request ): \WP_REST_Response {
		$task_id = (int) $request->get_param( 'id' );
		$user_id = get_current_user_id();
		$service = Plugin::instance()->container()->get( 'comment_service' );

		$params  = $request->get_params();
		$content = $params['content'] ?? '';

		if ( empty( $content ) ) {
			return $this->respondError( 'missing_content', __( 'Content is required.', 'karasuno-project-manager' ), 400 );
		}

		try {
			$comment = $service->addComment( $task_id, $user_id, $content );
			$user    = get_userdata( $user_id );

			return $this->respondSuccess( [
				'id'         => $comment->id,
				'task_id'    => $comment->task_id,
				'content'    => $comment->content,
				'created_at' => $comment->created_at,
				'user'       => $user ? [
					'id'          => $user->ID,
					'displayName' => $user->display_name,
					'avatar'      => get_avatar_url( $user->ID ),
				] : null,
			], [], 201 );
		} catch ( \Exception $e ) {
			return $this->respondError( 'create_failed', $e->getMessage(), 500 );
		}
	}

	/**
	 * Delete a comment.
	 *
	 * @param \WP_REST_Request $request Request context.
	 * @return \WP_REST_Response
	 */
	public function deleteItem( \WP_REST_Request $request ): \WP_REST_Response {
		$id      = (int) $request->get_param( 'id' );
		$comment = Comment::find( $id );

		if ( ! $comment ) {
			return $this->respondError( 'not_found', __( 'Comment not found.', 'karasuno-project-manager' ), 404 );
		}

		try {
			$comment->delete();
			return $this->respondSuccess( [ 'deleted' => true ] );
		} catch ( \Exception $e ) {
			return $this->respondError( 'delete_failed', $e->getMessage(), 500 );
		}
	}

	/**
	 * Check read permissions.
	 *
	 * @param \WP_REST_Request $request Request context.
	 * @return bool|\WP_Error
	 */
	public function checkReadPermission( \WP_REST_Request $request ) {
		$auth = $this->checkUserAuth( $request );
		if ( is_wp_error( $auth ) ) {
			return $auth;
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
	 * Check write permissions.
	 *
	 * @param \WP_REST_Request $request Request context.
	 * @return bool|\WP_Error
	 */
	public function checkWritePermission( \WP_REST_Request $request ) {
		$auth = $this->checkUserAuth( $request );
		if ( is_wp_error( $auth ) ) {
			return $auth;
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
	 * Check delete permissions.
	 *
	 * @param \WP_REST_Request $request Request context.
	 * @return bool|\WP_Error
	 */
	public function checkCommentWritePermission( \WP_REST_Request $request ) {
		$auth = $this->checkUserAuth( $request );
		if ( is_wp_error( $auth ) ) {
			return $auth;
		}

		$id      = (int) $request->get_param( 'id' );
		$comment = Comment::find( $id );

		if ( ! $comment ) {
			return new \WP_Error( 'rest_not_found', __( 'Comment not found.', 'karasuno-project-manager' ), [ 'status' => 404 ] );
		}

		$user_id = get_current_user_id();
		if ( (int) $comment->user_id === $user_id ) {
			return true;
		}

		$task = Task::find( (int) $comment->task_id );
		if ( $task ) {
			$perms = Plugin::instance()->container()->get( 'permission_service' );
			if ( $perms->canManageBoard( $user_id, (int) $task->board_id ) ) {
				return true;
			}
		}

		return new \WP_Error( 'rest_forbidden', __( 'Forbidden.', 'karasuno-project-manager' ), [ 'status' => 403 ] );
	}
}
