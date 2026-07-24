<?php
declare(strict_types=1);

namespace Karasuno\ProjectManager\Http\Rest;

use Karasuno\ProjectManager\Plugin;
use Karasuno\ProjectManager\Domain\Task\Models\ActivityLog;

defined( 'ABSPATH' ) || exit;

/**
 * Class ActivityLogController
 *
 * REST Controller for Board Activity Feeds.
 *
 * @package Karasuno\ProjectManager\Http\Rest
 */
class ActivityLogController extends AbstractRestController {
	/**
	 * Register routes.
	 *
	 * @return void
	 */
	public function register_routes(): void {
		register_rest_route( $this->namespace, '/boards/(?P<id>\d+)/activity', [
			[
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => [ $this, 'getItems' ],
				'permission_callback' => [ $this, 'checkReadPermission' ],
			],
		] );
	}

	/**
	 * Retrieve activity logs list.
	 *
	 * @param \WP_REST_Request $request Request context.
	 * @return \WP_REST_Response
	 */
	public function getItems( \WP_REST_Request $request ): \WP_REST_Response {
		$board_id = (int) $request->get_param( 'id' );
		$logs     = ActivityLog::query()
			->where( 'board_id', $board_id )
			->orderBy( 'id', 'desc' )
			->limit( 100 )
			->get();

		$data = [];
		foreach ( $logs as $log ) {
			$user   = get_userdata( (int) $log->user_id );
			$data[] = [
				'id'         => $log->id,
				'task_id'    => $log->task_id,
				'action'     => $log->action,
				'details'    => $log->details,
				'created_at' => $log->created_at,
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
	 * Validate read permission.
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
			return new \WP_Error( 'rest_forbidden', __( 'Forbidden.', 'karasuno-project-manager' ), [ 'status' => 403 ] );
		}

		return true;
	}
}
