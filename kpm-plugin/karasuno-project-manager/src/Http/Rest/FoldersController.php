<?php
declare(strict_types=1);

namespace Karasuno\ProjectManager\Http\Rest;

use Karasuno\ProjectManager\Plugin;
use Karasuno\ProjectManager\Domain\Board\Models\Folder;

defined( 'ABSPATH' ) || exit;

/**
 * Class FoldersController
 *
 * REST Controller for Board Folders.
 *
 * @package Karasuno\ProjectManager\Http\Rest
 */
class FoldersController extends AbstractRestController {
	/**
	 * Register routes.
	 *
	 * @return void
	 */
	public function register_routes(): void {
		register_rest_route(
			$this->namespace,
			'/folders',
			[
				[
					'methods'             => \WP_REST_Server::READABLE,
					'callback'            => [ $this, 'getItems' ],
					'permission_callback' => [ $this, 'checkUserAuth' ],
				],
				[
					'methods'             => \WP_REST_Server::CREATABLE,
					'callback'            => [ $this, 'createItem' ],
					'permission_callback' => [ $this, 'checkProPermission' ],
				],
			]
		);

		register_rest_route(
			$this->namespace,
			'/folders/(?P<id>\d+)',
			[
				[
					'methods'             => \WP_REST_Server::DELETABLE,
					'callback'            => [ $this, 'deleteItem' ],
					'permission_callback' => [ $this, 'checkProPermission' ],
				],
			]
		);
	}

	/**
	 * Retrieve folders.
	 *
	 * @param \WP_REST_Request $request Request context.
	 * @return \WP_REST_Response
	 */
	public function getItems( \WP_REST_Request $request ): \WP_REST_Response {
		$license = Plugin::instance()->container()->get( 'license_manager' );
		if ( ! $license->isProActive() ) {
			return $this->respondSuccess( [] );
		}
		$folders = Folder::query()->orderBy( 'id', 'asc' )->get();
		return $this->respondSuccess( $folders );
	}


	/**
	 * Create folder.
	 *
	 * @param \WP_REST_Request $request Request context.
	 * @return \WP_REST_Response
	 */
	public function createItem( \WP_REST_Request $request ): \WP_REST_Response {
		$params  = $request->get_params();
		$title   = $params['title'] ?? '';
		$user_id = get_current_user_id();

		if ( empty( $title ) ) {
			return $this->respondError( 'missing_title', __( 'Folder title is required.', 'karasuno-project-manager' ), 400 );
		}

		$folder = new Folder();
		$folder->fill(
			[
				'title'      => sanitize_text_field( $title ),
				'created_by' => $user_id,
				'created_at' => current_time( 'mysql' ),
			]
		);
		$folder->save();

		return $this->respondSuccess( $folder, [], 201 );
	}

	/**
	 * Delete folder.
	 *
	 * @param \WP_REST_Request $request Request context.
	 * @return \WP_REST_Response
	 */
	public function deleteItem( \WP_REST_Request $request ): \WP_REST_Response {
		$id     = (int) $request->get_param( 'id' );
		$folder = Folder::find( $id );

		if ( ! $folder ) {
			return $this->respondError( 'not_found', __( 'Folder not found.', 'karasuno-project-manager' ), 404 );
		}

		global $wpdb;
		$wpdb->update(
			$wpdb->prefix . 'kpm_boards',
			[ 'folder_id' => null ],
			[ 'folder_id' => $id ]
		);

		$folder->delete();

		return $this->respondSuccess( [ 'success' => true ] );
	}

	/**
	 * Pro access check.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return bool|\WP_Error
	 */
	public function checkProPermission( \WP_REST_Request $request ) {
		$license = Plugin::instance()->container()->get( 'license_manager' );
		if ( ! $license->isProActive() ) {
			return new \WP_Error( 'pro_required', __( 'Folders requires a Pro license.', 'karasuno-project-manager' ), [ 'status' => 402 ] );
		}

		return $this->checkUserAuth( $request );
	}
}
