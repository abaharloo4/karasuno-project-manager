<?php
declare(strict_types=1);

namespace Karasuno\ProjectManager\Http\Rest;

defined( 'ABSPATH' ) || exit;

/**
 * Class PingController
 *
 * Provides a testing ping endpoint.
 *
 * @package Karasuno\ProjectManager\Http\Rest
 */
class PingController extends AbstractRestController {
	/**
	 * Register the routes.
	 *
	 * @return void
	 */
	public function register_routes(): void {
		register_rest_route(
			$this->namespace,
			'/ping',
			array(
				array(
					'methods'             => \WP_REST_Server::READABLE,
					'callback'            => array( $this, 'ping' ),
					'permission_callback' => '__return_true',
				),
			)
		);
	}

	/**
	 * Simple ping response.
	 *
	 * @param \WP_REST_Request $request The REST request.
	 * @return \WP_REST_Response
	 */
	public function ping( \WP_REST_Request $request ): \WP_REST_Response {
		return $this->respondSuccess(
			array(
				'message' => 'pong',
				'time'    => current_time( 'mysql' ),
			)
		);
	}
}
