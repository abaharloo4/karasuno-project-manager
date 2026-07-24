<?php
declare(strict_types=1);

namespace Karasuno\ProjectManager\Http\Rest;

use Karasuno\ProjectManager\Plugin;
use Karasuno\ProjectManager\Domain\Board\Models\CustomField;
use Karasuno\ProjectManager\Domain\Task\Models\Task;

defined( 'ABSPATH' ) || exit;

/**
 * Class CustomFieldsController
 *
 * REST Controller for Board Custom Fields.
 *
 * @package Karasuno\ProjectManager\Http\Rest
 */
class CustomFieldsController extends AbstractRestController {
	/**
	 * Register routes.
	 *
	 * @return void
	 */
	public function register_routes(): void {
		register_rest_route(
			$this->namespace,
			'/boards/(?P<id>\d+)/fields',
			[
				[
					'methods'             => \WP_REST_Server::READABLE,
					'callback'            => [ $this, 'getBoardFields' ],
					'permission_callback' => [ $this, 'checkUserAuth' ],
				],
				[
					'methods'             => \WP_REST_Server::CREATABLE,
					'callback'            => [ $this, 'createBoardField' ],
					'permission_callback' => [ $this, 'checkProAndWritePermission' ],
				],
			]
		);

		register_rest_route(
			$this->namespace,
			'/tasks/(?P<id>\d+)/field-values',
			[
				[
					'methods'             => \WP_REST_Server::READABLE,
					'callback'            => [ $this, 'getFieldValues' ],
					'permission_callback' => [ $this, 'checkUserAuth' ],
				],
				[
					'methods'             => \WP_REST_Server::CREATABLE,
					'callback'            => [ $this, 'saveFieldValues' ],
					'permission_callback' => [ $this, 'checkProAndTaskWritePermission' ],
				],
			]
		);
	}

	/**
	 * Retrieve custom fields definitions.
	 *
	 * @param \WP_REST_Request $request Request context.
	 * @return \WP_REST_Response
	 */
	public function getBoardFields( \WP_REST_Request $request ): \WP_REST_Response {
		$license = Plugin::instance()->container()->get( 'license_manager' );
		if ( ! $license->isProActive() ) {
			return $this->respondSuccess( [] );
		}

		$board_id = (int) $request->get_param( 'id' );
		$fields   = CustomField::query()->where( 'board_id', $board_id )->orderBy( 'position', 'asc' )->get();

		return $this->respondSuccess( $fields );
	}


	/**
	 * Add custom field definition.
	 *
	 * @param \WP_REST_Request $request Request context.
	 * @return \WP_REST_Response
	 */
	public function createBoardField( \WP_REST_Request $request ): \WP_REST_Response {
		$board_id = (int) $request->get_param( 'id' );
		$params   = $request->get_params();
		$name     = $params['name'] ?? '';
		$type     = $params['type'] ?? 'text';
		$options  = $params['options'] ?? '';

		if ( empty( $name ) ) {
			return $this->respondError( 'missing_name', __( 'Field name is required.', 'karasuno-project-manager' ), 400 );
		}

		$field = new CustomField();
		$field->fill(
			[
				'board_id' => $board_id,
				'name'     => sanitize_text_field( $name ),
				'type'     => sanitize_text_field( $type ),
				'options'  => maybe_serialize( $options ),
			]
		);
		$field->save();

		return $this->respondSuccess( $field, [], 201 );
	}

	/**
	 * Save custom field values on task.
	 *
	 * @param \WP_REST_Request $request Request context.
	 * @return \WP_REST_Response
	 */
	public function saveFieldValues( \WP_REST_Request $request ): \WP_REST_Response {
		$task_id = (int) $request->get_param( 'id' );
		$params  = $request->get_params();
		$values  = $params['values'] ?? [];

		global $wpdb;
		$table = $wpdb->prefix . 'kpm_custom_field_values';

		foreach ( $values as $field_id => $val ) {
			$field_id = (int) $field_id;
			$wpdb->delete(
				$table,
				[
					'task_id'  => $task_id,
					'field_id' => $field_id,
				]
			);

			if ( '' !== trim( (string) $val ) ) {
				$wpdb->insert(
					$table,
					[
						'task_id'  => $task_id,
						'field_id' => $field_id,
						'value'    => sanitize_textarea_field( $val ),
					]
				);
			}
		}

		return $this->respondSuccess( [ 'success' => true ] );
	}

	/**
	 * Retrieve custom field values on task.
	 *
	 * @param \WP_REST_Request $request Request context.
	 * @return \WP_REST_Response
	 */
	public function getFieldValues( \WP_REST_Request $request ): \WP_REST_Response {
		$license = Plugin::instance()->container()->get( 'license_manager' );
		if ( ! $license->isProActive() ) {
			return $this->respondSuccess( (object) [] );
		}

		$task_id = (int) $request->get_param( 'id' );


		global $wpdb;
		$table = $wpdb->prefix . 'kpm_custom_field_values';
		$rows  = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT field_id, value FROM {$table} WHERE task_id = %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$task_id
			),
			ARRAY_A
		);

		$data = [];
		foreach ( $rows as $row ) {
			$data[ (int) $row['field_id'] ] = $row['value'];
		}

		return $this->respondSuccess( $data );
	}

	/**
	 * Check read permission.
	 *
	 * @param \WP_REST_Request $request Request context.
	 * @return bool|\WP_Error
	 */
	public function checkProAndReadPermission( \WP_REST_Request $request ) {
		$license = Plugin::instance()->container()->get( 'license_manager' );
		if ( ! $license->isProActive() ) {
			return new \WP_Error( 'pro_required', __( 'Custom Fields requires a Pro license.', 'karasuno-project-manager' ), [ 'status' => 402 ] );
		}

		$board_id = (int) $request->get_param( 'id' );
		$user_id  = get_current_user_id();
		$perms    = Plugin::instance()->container()->get( 'permission_service' );

		if ( ! $perms->canAccessBoard( $user_id, $board_id ) ) {
			return new \WP_Error( 'rest_forbidden', __( 'Forbidden.', 'karasuno-project-manager' ), [ 'status' => 403 ] );
		}

		return true;
	}

	/**
	 * Check write permission.
	 *
	 * @param \WP_REST_Request $request Request context.
	 * @return bool|\WP_Error
	 */
	public function checkProAndWritePermission( \WP_REST_Request $request ) {
		$license = Plugin::instance()->container()->get( 'license_manager' );
		if ( ! $license->isProActive() ) {
			return new \WP_Error( 'pro_required', __( 'Custom Fields requires a Pro license.', 'karasuno-project-manager' ), [ 'status' => 402 ] );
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
	 * Check task write permission.
	 *
	 * @param \WP_REST_Request $request Request context.
	 * @return bool|\WP_Error
	 */
	public function checkProAndTaskWritePermission( \WP_REST_Request $request ) {
		$license = Plugin::instance()->container()->get( 'license_manager' );
		if ( ! $license->isProActive() ) {
			return new \WP_Error( 'pro_required', __( 'Custom Fields requires a Pro license.', 'karasuno-project-manager' ), [ 'status' => 402 ] );
		}

		$task_id = (int) $request->get_param( 'id' );
		$task    = Task::find( $task_id );

		if ( ! $task ) {
			return new \WP_Error( 'rest_not_found', __( 'Task not found.', 'karasuno-project-manager' ), [ 'status' => 404 ] );
		}

		$user_id = get_current_user_id();
		$perms   = Plugin::instance()->container()->get( 'permission_service' );

		if ( ! $perms->canEditTask( $user_id, $task ) ) {
			return new \WP_Error( 'rest_forbidden', __( 'Forbidden.', 'karasuno-project-manager' ), [ 'status' => 403 ] );
		}

		return true;
	}
}
