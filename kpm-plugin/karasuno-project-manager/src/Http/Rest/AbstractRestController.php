<?php
declare(strict_types=1);

namespace Karasuno\ProjectManager\Http\Rest;

defined( 'ABSPATH' ) || exit;

/**
 * Class AbstractRestController
 *
 * Base controller for the Karasuno REST API. Defines standard namespace, responses, and authorization hooks.
 *
 * @package Karasuno\ProjectManager\Http\Rest
 */
abstract class AbstractRestController extends \WP_REST_Controller {
	/**
	 * REST namespace for the plugin.
	 *
	 * @var string
	 */
	protected $namespace = 'karasuno/v1';

	/**
	 * Send standard JSON success response.
	 *
	 * @param mixed $data   Data to return.
	 * @param array $meta   Metadata (like pagination details).
	 * @param int   $status HTTP status code.
	 * @return \WP_REST_Response
	 */
	protected function respondSuccess( $data, array $meta = array(), int $status = 200 ): \WP_REST_Response {
		$response = array(
			'success' => true,
			'data'    => $data,
		);

		if ( ! empty( $meta ) ) {
			$response['meta'] = $meta;
		}

		return new \WP_REST_Response( $response, $status );
	}

	/**
	 * Send standard JSON error response.
	 *
	 * @param string $code    Unique error code.
	 * @param string $message User friendly message.
	 * @param int    $status  HTTP status code.
	 * @return \WP_REST_Response
	 */
	protected function respondError( string $code, string $message, int $status = 400 ): \WP_REST_Response {
		return new \WP_REST_Response(
			array(
				'success' => false,
				'code'    => $code,
				'message' => $message,
			),
			$status
		);
	}

	/**
	 * Default check for current user authentication.
	 *
	 * @param \WP_REST_Request $request Request instance.
	 * @return bool|\WP_Error
	 */
	public function checkUserAuth( \WP_REST_Request $request ) {
		if ( ! is_user_logged_in() ) {
			return new \WP_Error(
				'rest_not_logged_in',
				__( 'You are not logged in.', 'karasuno-project-manager' ),
				array( 'status' => 401 )
			);
		}

		$user_id = get_current_user_id();
		/** @var \Karasuno\ProjectManager\Domain\Team\Services\PermissionService $perms */
		$perms   = \Karasuno\ProjectManager\Plugin::instance()->container()->get( 'permission_service' );

		if ( ! $perms->hasPortalAccess( $user_id ) ) {
			return new \WP_Error(
				'rest_forbidden',
				__( 'You do not have permission to access tasks.', 'karasuno-project-manager' ),
				array( 'status' => 403 )
			);
		}

		return true;
	}

}
