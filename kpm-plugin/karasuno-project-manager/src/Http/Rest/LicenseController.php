<?php
declare(strict_types=1);

namespace Karasuno\ProjectManager\Http\Rest;

use Karasuno\ProjectManager\Plugin;

defined( 'ABSPATH' ) || exit;

/**
 * Class LicenseController
 *
 * REST Controller managing licensing states.
 *
 * @package Karasuno\ProjectManager\Http\Rest
 */
class LicenseController extends AbstractRestController {
	/**
	 * Register routes.
	 *
	 * @return void
	 */
	public function register_routes(): void {
		register_rest_route(
			$this->namespace,
			'/license/status',
			[
				[
					'methods'             => \WP_REST_Server::READABLE,
					'callback'            => [ $this, 'getStatus' ],
					'permission_callback' => [ $this, 'checkUserAuth' ],
				],
			]
		);

		register_rest_route(
			$this->namespace,
			'/license/activate',
			[
				[
					'methods'             => \WP_REST_Server::CREATABLE,
					'callback'            => [ $this, 'activate' ],
					'permission_callback' => [ $this, 'checkAdminAuth' ],
				],
			]
		);
	}

	/**
	 * Get activation status.
	 *
	 * @param \WP_REST_Request $request Request context.
	 * @return \WP_REST_Response
	 */
	public function getStatus( \WP_REST_Request $request ): \WP_REST_Response {
		$license = Plugin::instance()->container()->get( 'license_manager' );
		return $this->respondSuccess(
			[
				'active' => $license->isProActive(),
				'key'    => $license->getLicenseKey(),
			]
		);
	}

	/**
	 * Activate key.
	 *
	 * @param \WP_REST_Request $request Request context.
	 * @return \WP_REST_Response
	 */
	public function activate( \WP_REST_Request $request ): \WP_REST_Response {
		$params = $request->get_params();
		$key    = $params['key'] ?? '';

		$license = Plugin::instance()->container()->get( 'license_manager' );
		$success = $license->activateLicense( $key );

		if ( ! $success ) {
			return $this->respondError( 'activation_failed', __( 'Invalid license key. Keys must start with "KPM-PRO-".', 'karasuno-project-manager' ), 400 );
		}

		return $this->respondSuccess( [ 'active' => true, 'key' => $key ] );
	}

	/**
	 * Admin check.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return bool|\WP_Error
	 */
	public function checkAdminAuth( \WP_REST_Request $request ) {
		$auth = $this->checkUserAuth( $request );
		if ( is_wp_error( $auth ) ) {
			return $auth;
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			return new \WP_Error( 'rest_forbidden', __( 'Forbidden.', 'karasuno-project-manager' ), [ 'status' => 403 ] );
		}

		return true;
	}
}
