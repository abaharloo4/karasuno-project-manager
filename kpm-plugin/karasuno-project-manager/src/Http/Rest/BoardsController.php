<?php
declare(strict_types=1);

namespace Karasuno\ProjectManager\Http\Rest;

use Karasuno\ProjectManager\Plugin;
use Karasuno\ProjectManager\Domain\Board\Models\Board;

defined( 'ABSPATH' ) || exit;

/**
 * Class BoardsController
 *
 * REST Controller for Boards operations.
 *
 * @package Karasuno\ProjectManager\Http\Rest
 */
class BoardsController extends AbstractRestController {
	/**
	 * Register the routes.
	 *
	 * @return void
	 */
	public function register_routes(): void {
		register_rest_route(
			$this->namespace,
			'/boards',
			array(
				array(
					'methods'             => \WP_REST_Server::READABLE,
					'callback'            => array( $this, 'getItems' ),
					'permission_callback' => array( $this, 'checkUserAuth' ),
				),
				array(
					'methods'             => \WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'createItem' ),
					'permission_callback' => array( $this, 'checkUserAuth' ),
				),
			)
		);

		register_rest_route(
			$this->namespace,
			'/boards/(?P<id>\d+)',
			array(
				array(
					'methods'             => \WP_REST_Server::READABLE,
					'callback'            => array( $this, 'getItem' ),
					'permission_callback' => array( $this, 'checkReadPermission' ),
				),
				array(
					'methods'             => \WP_REST_Server::EDITABLE,
					'callback'            => array( $this, 'updateItem' ),
					'permission_callback' => array( $this, 'checkWritePermission' ),
				),
				array(
					'methods'             => \WP_REST_Server::DELETABLE,
					'callback'            => array( $this, 'deleteItem' ),
					'permission_callback' => array( $this, 'checkWritePermission' ),
				),
			)
		);
	}

	/**
	 * Retrieve user boards list.
	 *
	 * @param \WP_REST_Request $request Request context.
	 * @return \WP_REST_Response
	 */
	public function getItems( \WP_REST_Request $request ): \WP_REST_Response {
		$user_id = get_current_user_id();
		$repo    = Plugin::instance()->container()->get( 'board_repository' );
		$boards  = $repo->allForUser( $user_id );
		return $this->respondSuccess( $boards->toArray() );
	}

	/**
	 * Create a new board.
	 *
	 * @param \WP_REST_Request $request Request context.
	 * @return \WP_REST_Response
	 */
	public function createItem( \WP_REST_Request $request ): \WP_REST_Response {
		$user_id = get_current_user_id();
		$service = Plugin::instance()->container()->get( 'board_service' );

		$params = $request->get_params();
		if ( empty( $params['title'] ) ) {
			return $this->respondError( 'missing_title', __( 'Title is required.', 'karasuno-project-manager' ), 400 );
		}

		try {
			$board = $service->createBoard( $params, $user_id );

			// Register creator as board admin
			global $wpdb;
			$wpdb->insert(
				$wpdb->prefix . 'kpm_board_members',
				array(
					'board_id'   => $board->id,
					'user_id'    => $user_id,
					'role'       => 'admin',
					'created_at' => current_time( 'mysql' ),
					'updated_at' => current_time( 'mysql' ),
				)
			);

			return $this->respondSuccess( $board->toArray(), array(), 201 );
		} catch ( \Exception $e ) {
			return $this->respondError( 'create_failed', $e->getMessage(), 500 );
		}
	}

	/**
	 * Retrieve a single board details including seeded stages and tasks.
	 *
	 * @param \WP_REST_Request $request Request context.
	 * @return \WP_REST_Response
	 */
	public function getItem( \WP_REST_Request $request ): \WP_REST_Response {
		$id   = (int) $request->get_param( 'id' );
		$repo = Plugin::instance()->container()->get( 'board_repository' );

		try {
			$board = $repo->findOrFail( $id );
			$data  = $board->toArray();

			$stages         = $board->stages;
			$data['stages'] = array();
			foreach ( $stages as $stage ) {
				$stage_data          = $stage->toArray();
				$stage_data['tasks'] = $stage->tasks->toArray();
				$data['stages'][]    = $stage_data;
			}

			return $this->respondSuccess( $data );
		} catch ( \Exception $e ) {
			return $this->respondError( 'not_found', $e->getMessage(), 404 );
		}
	}

	/**
	 * Update an existing board.
	 *
	 * @param \WP_REST_Request $request Request context.
	 * @return \WP_REST_Response
	 */
	public function updateItem( \WP_REST_Request $request ): \WP_REST_Response {
		$id      = (int) $request->get_param( 'id' );
		$service = Plugin::instance()->container()->get( 'board_service' );

		try {
			$board = $service->updateBoard( $id, $request->get_params() );
			return $this->respondSuccess( $board->toArray() );
		} catch ( \Exception $e ) {
			return $this->respondError( 'update_failed', $e->getMessage(), 500 );
		}
	}

	/**
	 * Delete a board.
	 *
	 * @param \WP_REST_Request $request Request context.
	 * @return \WP_REST_Response
	 */
	public function deleteItem( \WP_REST_Request $request ): \WP_REST_Response {
		$id      = (int) $request->get_param( 'id' );
		$service = Plugin::instance()->container()->get( 'board_service' );

		try {
			$service->deleteBoard( $id );
			return $this->respondSuccess( array( 'deleted' => true ) );
		} catch ( \Exception $e ) {
			return $this->respondError( 'delete_failed', $e->getMessage(), 500 );
		}
	}

	/**
	 * Validate read permissions on a board.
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
			return new \WP_Error(
				'rest_forbidden',
				__( 'You do not have permission to view this board.', 'karasuno-project-manager' ),
				array( 'status' => 403 )
			);
		}

		return true;
	}

	/**
	 * Validate write permissions on a board.
	 *
	 * @param \WP_REST_Request $request Request context.
	 * @return bool|\WP_Error
	 */
	public function checkWritePermission( \WP_REST_Request $request ) {
		$auth = $this->checkUserAuth( $request );
		if ( is_wp_error( $auth ) ) {
			return $auth;
		}

		$board_id = (int) $request->get_param( 'id' );
		$user_id  = get_current_user_id();
		$perms    = Plugin::instance()->container()->get( 'permission_service' );

		if ( ! $perms->canManageBoard( $user_id, $board_id ) ) {
			return new \WP_Error(
				'rest_forbidden',
				__( 'You do not have permission to modify this board.', 'karasuno-project-manager' ),
				array( 'status' => 403 )
			);
		}

		return true;
	}
}
