<?php
declare(strict_types=1);

namespace Karasuno\ProjectManager\Http\Rest;

use Karasuno\ProjectManager\Plugin;
use Karasuno\ProjectManager\Domain\Stage\Models\Stage;

defined( 'ABSPATH' ) || exit;

/**
 * Class StagesController
 *
 * REST Controller for Stages (columns) operations.
 *
 * @package Karasuno\ProjectManager\Http\Rest
 */
class StagesController extends AbstractRestController {
	/**
	 * Register the routes.
	 *
	 * @return void
	 */
	public function register_routes(): void {
		register_rest_route(
			$this->namespace,
			'/boards/(?P<id>\d+)/stages',
			array(
				array(
					'methods'             => \WP_REST_Server::READABLE,
					'callback'            => array( $this, 'getItems' ),
					'permission_callback' => array( $this, 'checkReadPermission' ),
				),
				array(
					'methods'             => \WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'createItem' ),
					'permission_callback' => array( $this, 'checkWritePermission' ),
				),
			)
		);

		register_rest_route(
			$this->namespace,
			'/stages/(?P<id>\d+)',
			array(
				array(
					'methods'             => \WP_REST_Server::EDITABLE,
					'callback'            => array( $this, 'updateItem' ),
					'permission_callback' => array( $this, 'checkStageWritePermission' ),
				),
				array(
					'methods'             => \WP_REST_Server::DELETABLE,
					'callback'            => array( $this, 'deleteItem' ),
					'permission_callback' => array( $this, 'checkStageWritePermission' ),
				),
			)
		);

		register_rest_route(
			$this->namespace,
			'/stages/reorder',
			array(
				array(
					'methods'             => \WP_REST_Server::EDITABLE,
					'callback'            => array( $this, 'reorder' ),
					'permission_callback' => array( $this, 'checkUserAuth' ),
				),
			)
		);
	}

	/**
	 * Retrieve all stages belonging to a specific board.
	 *
	 * @param \WP_REST_Request $request Request context.
	 * @return \WP_REST_Response
	 */
	public function getItems( \WP_REST_Request $request ): \WP_REST_Response {
		$board_id = (int) $request->get_param( 'id' );
		$repo     = Plugin::instance()->container()->get( 'stage_repository' );
		$stages   = $repo->allForBoard( $board_id );
		return $this->respondSuccess( $stages->toArray() );
	}

	/**
	 * Create a new stage column.
	 *
	 * @param \WP_REST_Request $request Request context.
	 * @return \WP_REST_Response
	 */
	public function createItem( \WP_REST_Request $request ): \WP_REST_Response {
		$board_id = (int) $request->get_param( 'id' );
		$service  = Plugin::instance()->container()->get( 'stage_service' );

		$params = $request->get_params();
		if ( empty( $params['title'] ) ) {
			return $this->respondError( 'missing_title', __( 'Title is required.', 'karasuno-project-manager' ), 400 );
		}

		try {
			$stage = $service->createStage( $board_id, $params );
			return $this->respondSuccess( $stage->toArray(), array(), 201 );
		} catch ( \Exception $e ) {
			return $this->respondError( 'create_failed', $e->getMessage(), 500 );
		}
	}

	/**
	 * Update an existing stage.
	 *
	 * @param \WP_REST_Request $request Request context.
	 * @return \WP_REST_Response
	 */
	public function updateItem( \WP_REST_Request $request ): \WP_REST_Response {
		$id      = (int) $request->get_param( 'id' );
		$service = Plugin::instance()->container()->get( 'stage_service' );

		try {
			$stage = $service->updateStage( $id, $request->get_params() );
			return $this->respondSuccess( $stage->toArray() );
		} catch ( \Exception $e ) {
			return $this->respondError( 'update_failed', $e->getMessage(), 500 );
		}
	}

	/**
	 * Delete a stage.
	 *
	 * @param \WP_REST_Request $request Request context.
	 * @return \WP_REST_Response
	 */
	public function deleteItem( \WP_REST_Request $request ): \WP_REST_Response {
		$id      = (int) $request->get_param( 'id' );
		$service = Plugin::instance()->container()->get( 'stage_service' );

		try {
			$service->deleteStage( $id );
			return $this->respondSuccess( array( 'deleted' => true ) );
		} catch ( \Exception $e ) {
			return $this->respondError( 'delete_failed', $e->getMessage(), 500 );
		}
	}

	/**
	 * Reorder stages.
	 *
	 * @param \WP_REST_Request $request Request context.
	 * @return \WP_REST_Response
	 */
	public function reorder( \WP_REST_Request $request ): \WP_REST_Response {
		$params    = $request->get_params();
		$stage_ids = $params['stage_ids'] ?? array();

		if ( empty( $stage_ids ) || ! is_array( $stage_ids ) ) {
			return $this->respondError( 'invalid_data', __( 'Array of stage IDs is required.', 'karasuno-project-manager' ), 400 );
		}

		$first_id = (int) $stage_ids[0];
		$repo     = Plugin::instance()->container()->get( 'stage_repository' );
		$stage    = $repo->find( $first_id );

		if ( ! $stage ) {
			return $this->respondError( 'stage_not_found', __( 'Stage not found.', 'karasuno-project-manager' ), 404 );
		}

		$user_id = get_current_user_id();
		$perms   = Plugin::instance()->container()->get( 'permission_service' );

		if ( ! $perms->canManageBoard( $user_id, (int) $stage->board_id ) ) {
			return $this->respondError( 'rest_forbidden', __( 'Forbidden.', 'karasuno-project-manager' ), 403 );
		}

		$service = Plugin::instance()->container()->get( 'stage_service' );
		try {
			$service->reorderStages( array_map( 'absint', $stage_ids ) );
			return $this->respondSuccess( array( 'success' => true ) );
		} catch ( \Exception $e ) {
			return $this->respondError( 'reorder_failed', $e->getMessage(), 500 );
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
				__( 'You do not have permission to access this board.', 'karasuno-project-manager' ),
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

	/**
	 * Validate write permissions for specific stage actions.
	 *
	 * @param \WP_REST_Request $request Request context.
	 * @return bool|\WP_Error
	 */
	public function checkStageWritePermission( \WP_REST_Request $request ) {
		$auth = $this->checkUserAuth( $request );
		if ( is_wp_error( $auth ) ) {
			return $auth;
		}

		$stage_id = (int) $request->get_param( 'id' );
		$repo     = Plugin::instance()->container()->get( 'stage_repository' );
		$stage    = $repo->find( $stage_id );

		if ( ! $stage ) {
			return new \WP_Error(
				'rest_not_found',
				__( 'Stage not found.', 'karasuno-project-manager' ),
				array( 'status' => 404 )
			);
		}

		$user_id = get_current_user_id();
		$perms   = Plugin::instance()->container()->get( 'permission_service' );

		if ( ! $perms->canManageBoard( $user_id, (int) $stage->board_id ) ) {
			return new \WP_Error(
				'rest_forbidden',
				__( 'You do not have permission to modify this board.', 'karasuno-project-manager' ),
				array( 'status' => 403 )
			);
		}

		return true;
	}
}
