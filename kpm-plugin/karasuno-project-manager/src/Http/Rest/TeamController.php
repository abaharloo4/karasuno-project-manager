<?php
declare(strict_types=1);

namespace Karasuno\ProjectManager\Http\Rest;

use Karasuno\ProjectManager\Plugin;
use Karasuno\ProjectManager\Domain\Team\Models\BoardMember;

defined( 'ABSPATH' ) || exit;

/**
 * Class TeamController
 *
 * REST Controller for managing board members.
 *
 * @package Karasuno\ProjectManager\Http\Rest
 */
class TeamController extends AbstractRestController {
	/**
	 * Register the routes.
	 *
	 * @return void
	 */
	public function register_routes(): void {
		register_rest_route(
			$this->namespace,
			'/boards/(?P<id>\d+)/members',
			array(
				array(
					'methods'             => \WP_REST_Server::READABLE,
					'callback'            => array( $this, 'getMembers' ),
					'permission_callback' => array( $this, 'checkReadPermission' ),
				),
				array(
					'methods'             => \WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'addMember' ),
					'permission_callback' => array( $this, 'checkWritePermission' ),
				),
			)
		);

		register_rest_route(
			$this->namespace,
			'/boards/(?P<id>\d+)/members/(?P<user_id>\d+)',
			array(
				array(
					'methods'             => \WP_REST_Server::DELETABLE,
					'callback'            => array( $this, 'removeMember' ),
					'permission_callback' => array( $this, 'checkWritePermission' ),
				),
			)
		);
	}

	/**
	 * Retrieve list of members assigned to a board.
	 *
	 * @param \WP_REST_Request $request Request context.
	 * @return \WP_REST_Response
	 */
	public function getMembers( \WP_REST_Request $request ): \WP_REST_Response {
		$board_id    = (int) $request->get_param( 'id' );
		$memberships = BoardMember::query()->where( 'board_id', $board_id )->get();

		$data = array();
		foreach ( $memberships as $membership ) {
			$user = get_userdata( (int) $membership->user_id );
			if ( $user ) {
				$data[] = array(
					'id'          => $user->ID,
					'username'    => $user->user_login,
					'email'       => $user->user_email,
					'displayName' => $user->display_name,
					'avatar'      => get_avatar_url( $user->ID ),
					'role'        => $membership->role,
				);
			}
		}

		return $this->respondSuccess( $data );
	}

	/**
	 * Assign a user to a board.
	 *
	 * @param \WP_REST_Request $request Request context.
	 * @return \WP_REST_Response
	 */
	public function addMember( \WP_REST_Request $request ): \WP_REST_Response {
		$board_id      = (int) $request->get_param( 'id' );
		$params        = $request->get_params();
		$email_or_user = $params['username_or_email'] ?? '';
		$role          = $params['role'] ?? 'member';

		if ( empty( $email_or_user ) ) {
			return $this->respondError( 'missing_user', __( 'Username or email is required.', 'karasuno-project-manager' ), 400 );
		}

		$user = null;
		if ( is_numeric( $email_or_user ) ) {
			$user = get_userdata( (int) $email_or_user );
		}
		if ( ! $user && is_email( $email_or_user ) ) {
			$user = get_user_by( 'email', $email_or_user );
		}
		if ( ! $user ) {
			$user = get_user_by( 'login', $email_or_user );
		}
		if ( ! $user ) {
			$user = get_user_by( 'slug', $email_or_user );
		}
		if ( ! $user ) {
			$searched = get_users( array( 'search' => '*' . esc_attr( $email_or_user ) . '*', 'number' => 1 ) );
			if ( ! empty( $searched ) ) {
				$user = $searched[0];
			}
		}

		if ( ! $user ) {
			return $this->respondError( 'user_not_found', __( 'User not found in WordPress.', 'karasuno-project-manager' ), 404 );
		}

		try {
			global $wpdb;
			$table = $wpdb->prefix . 'kpm_board_members';

			$exists = BoardMember::query()
				->where( 'board_id', $board_id )
				->where( 'user_id', $user->ID )
				->first();

			if ( $exists ) {
				$exists->role = $role;
				$exists->save();
				return $this->respondSuccess(
					array(
						'id'          => $user->ID,
						'username'    => $user->user_login,
						'email'       => $user->user_email,
						'displayName' => $user->display_name,
						'avatar'      => get_avatar_url( $user->ID ),
						'role'        => $role,
					)
				);
			}

			$wpdb->insert(
				$table,
				array(
					'board_id'   => $board_id,
					'user_id'    => $user->ID,
					'role'       => $role,
					'created_at' => current_time( 'mysql' ),
					'updated_at' => current_time( 'mysql' ),
				)
			);

			return $this->respondSuccess(
				array(
					'id'          => $user->ID,
					'username'    => $user->user_login,
					'email'       => $user->user_email,
					'displayName' => $user->display_name,
					'avatar'      => get_avatar_url( $user->ID ),
					'role'        => $role,
				),
				array(),
				201
			);
		} catch ( \Exception $e ) {
			return $this->respondError( 'add_failed', $e->getMessage(), 500 );
		}
	}

	/**
	 * Remove a user from a board.
	 *
	 * @param \WP_REST_Request $request Request context.
	 * @return \WP_REST_Response
	 */
	public function removeMember( \WP_REST_Request $request ): \WP_REST_Response {
		$board_id = (int) $request->get_param( 'id' );
		$user_id  = (int) $request->get_param( 'user_id' );

		$membership = BoardMember::query()
			->where( 'board_id', $board_id )
			->where( 'user_id', $user_id )
			->first();

		if ( ! $membership ) {
			return $this->respondError( 'not_member', __( 'User is not a member of this board.', 'karasuno-project-manager' ), 404 );
		}

		try {
			$membership->delete();
			return $this->respondSuccess( array( 'removed' => true ) );
		} catch ( \Exception $e ) {
			return $this->respondError( 'remove_failed', $e->getMessage(), 500 );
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
				__( 'You do not have permission to modify members of this board.', 'karasuno-project-manager' ),
				array( 'status' => 403 )
			);
		}

		return true;
	}
}
