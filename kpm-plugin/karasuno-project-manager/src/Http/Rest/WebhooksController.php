<?php
declare(strict_types=1);

namespace Karasuno\ProjectManager\Http\Rest;

use Karasuno\ProjectManager\Plugin;

defined( 'ABSPATH' ) || exit;

/**
 * Class WebhooksController
 *
 * REST Controller for Board Outgoing Webhooks.
 *
 * @package Karasuno\ProjectManager\Http\Rest
 */
class WebhooksController extends AbstractRestController {
	/**
	 * Register routes.
	 *
	 * @return void
	 */
	public function register_routes(): void {
		register_rest_route(
			$this->namespace,
			'/boards/(?P<id>\d+)/webhooks',
			[
				[
					'methods'             => \WP_REST_Server::READABLE,
					'callback'            => [ $this, 'getWebhooks' ],
					'permission_callback' => [ $this, 'checkProAndWritePermission' ],
				],
				[
					'methods'             => \WP_REST_Server::CREATABLE,
					'callback'            => [ $this, 'createWebhook' ],
					'permission_callback' => [ $this, 'checkProAndWritePermission' ],
				],
			]
		);

		register_rest_route(
			$this->namespace,
			'/webhooks/(?P<id>\d+)',
			[
				[
					'methods'             => \WP_REST_Server::DELETABLE,
					'callback'            => [ $this, 'deleteWebhook' ],
					'permission_callback' => [ $this, 'checkProDeletePermission' ],
				],
			]
		);
	}

	/**
	 * Get webhooks list.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function getWebhooks( \WP_REST_Request $request ): \WP_REST_Response {
		$board_id = (int) $request->get_param( 'id' );

		global $wpdb;
		$table = $wpdb->prefix . 'kpm_webhooks';
		$rows  = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE board_id = %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$board_id
			),
			ARRAY_A
		);

		return $this->respondSuccess( $rows );
	}

	/**
	 * Create webhook.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function createWebhook( \WP_REST_Request $request ): \WP_REST_Response {
		$board_id = (int) $request->get_param( 'id' );
		$params   = $request->get_params();
		$name     = $params['name'] ?? '';
		$url      = $params['url'] ?? '';
		$secret   = $params['secret'] ?? wp_generate_password( 24, false );
		$events   = $params['events'] ?? '*';

		if ( empty( $name ) || empty( $url ) ) {
			return $this->respondError( 'missing_fields', __( 'Name and URL are required.', 'karasuno-project-manager' ), 400 );
		}

		global $wpdb;
		$table = $wpdb->prefix . 'kpm_webhooks';
		$wpdb->insert(
			$table,
			[
				'board_id'   => $board_id,
				'name'       => sanitize_text_field( $name ),
				'url'        => esc_url_raw( $url ),
				'secret'     => sanitize_text_field( $secret ),
				'events'     => sanitize_text_field( $events ),
				'is_active'  => 1,
				'created_at' => current_time( 'mysql' ),
			]
		);

		$id      = $wpdb->insert_id;
		$webhook = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE id = %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$id
			),
			ARRAY_A
		);

		return $this->respondSuccess( $webhook, [], 201 );
	}

	/**
	 * Delete webhook.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function deleteWebhook( \WP_REST_Request $request ): \WP_REST_Response {
		$id = (int) $request->get_param( 'id' );

		global $wpdb;
		$table = $wpdb->prefix . 'kpm_webhooks';
		$wpdb->delete( $table, [ 'id' => $id ] );

		return $this->respondSuccess( [ 'success' => true ] );
	}

	/**
	 * Check Pro capacity.
	 *
	 * @param \WP_REST_Request $request Request context.
	 * @return bool|\WP_Error
	 */
	public function checkProAndWritePermission( \WP_REST_Request $request ) {
		$license = Plugin::instance()->container()->get( 'license_manager' );
		if ( ! $license->isProActive() ) {
			return new \WP_Error( 'pro_required', __( 'Webhooks require a Pro license.', 'karasuno-project-manager' ), [ 'status' => 402 ] );
		}

		$board_id = (int) $request->get_param( 'id' );
		$user_id  = get_current_user_id();
		$perms    = Plugin::instance()->container()->get( 'permission_service' );

		if ( ! $perms->canManageBoard( $user_id, $board_id ) ) {
			return new \WP_Error( 'rest_forbidden', __( 'Forbidden.', 'karasuno-project-manager' ), [ 'status' => 403 ] );
		}

		return true;
	}

	/**
	 * Check delete authorization.
	 *
	 * @param \WP_REST_Request $request Request context.
	 * @return bool|\WP_Error
	 */
	public function checkProDeletePermission( \WP_REST_Request $request ) {
		$license = Plugin::instance()->container()->get( 'license_manager' );
		if ( ! $license->isProActive() ) {
			return new \WP_Error( 'pro_required', __( 'Webhooks require a Pro license.', 'karasuno-project-manager' ), [ 'status' => 402 ] );
		}

		$id = (int) $request->get_param( 'id' );
		global $wpdb;
		$table   = $wpdb->prefix . 'kpm_webhooks';
		$webhook = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT board_id FROM {$table} WHERE id = %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$id
			)
		);

		if ( ! $webhook ) {
			return new \WP_Error( 'rest_not_found', __( 'Webhook not found.', 'karasuno-project-manager' ), [ 'status' => 404 ] );
		}

		$user_id = get_current_user_id();
		$perms   = Plugin::instance()->container()->get( 'permission_service' );

		if ( ! $perms->canManageBoard( $user_id, (int) $webhook->board_id ) ) {
			return new \WP_Error( 'rest_forbidden', __( 'Forbidden.', 'karasuno-project-manager' ), [ 'status' => 403 ] );
		}

		return true;
	}
}
