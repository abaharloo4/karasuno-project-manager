<?php
declare(strict_types=1);

namespace Karasuno\ProjectManager\Http\Rest;

use Karasuno\ProjectManager\Plugin;
use Karasuno\ProjectManager\Domain\Team\Models\Notification;

defined( 'ABSPATH' ) || exit;

/**
 * Class NotificationsController
 *
 * REST Controller for User Notifications.
 *
 * @package Karasuno\ProjectManager\Http\Rest
 */
class NotificationsController extends AbstractRestController {
	/**
	 * Register routes.
	 *
	 * @return void
	 */
	public function register_routes(): void {
		register_rest_route( $this->namespace, '/notifications', [
			[
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => [ $this, 'getItems' ],
				'permission_callback' => [ $this, 'checkUserAuth' ],
			],
			[
				'methods'             => \WP_REST_Server::EDITABLE,
				'callback'            => [ $this, 'markRead' ],
				'permission_callback' => [ $this, 'checkUserAuth' ],
			],
		] );
	}

	/**
	 * Retrieve notifications for current user.
	 *
	 * @param \WP_REST_Request $request Request context.
	 * @return \WP_REST_Response
	 */
	public function getItems( \WP_REST_Request $request ): \WP_REST_Response {
		$user_id       = get_current_user_id();
		$notifications = Notification::query()
			->where( 'user_id', $user_id )
			->orderBy( 'id', 'desc' )
			->limit( 50 )
			->get();

		$data = [];
		foreach ( $notifications as $notif ) {
			$sender  = get_userdata( (int) $notif->sender_id );
			$details = maybe_unserialize( $notif->details );

			$data[] = [
				'id'         => $notif->id,
				'type'       => $notif->type,
				'is_read'    => (int) $notif->is_read,
				'created_at' => $notif->created_at,
				'details'    => $details,
				'sender'     => $sender ? [
					'id'          => $sender->ID,
					'displayName' => $sender->display_name,
					'avatar'      => get_avatar_url( $sender->ID ),
				] : null,
			];
		}

		return $this->respondSuccess( $data );
	}

	/**
	 * Mark notifications as read.
	 *
	 * @param \WP_REST_Request $request Request context.
	 * @return \WP_REST_Response
	 */
	public function markRead( \WP_REST_Request $request ): \WP_REST_Response {
		$user_id = get_current_user_id();
		$params  = $request->get_params();
		$ids     = $params['notification_ids'] ?? [];

		global $wpdb;
		$table = $wpdb->prefix . 'kpm_notifications';

		if ( empty( $ids ) ) {
			$wpdb->update( $table, [ 'is_read' => 1 ], [ 'user_id' => $user_id ] );
		} else {
			$format = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
			$wpdb->query( $wpdb->prepare(
				"UPDATE {$table} SET is_read = 1 WHERE user_id = %d AND id IN ({$format})", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$user_id,
				...$ids
			) );
		}

		return $this->respondSuccess( [ 'success' => true ] );
	}
}
