<?php
declare(strict_types=1);

namespace Karasuno\ProjectManager\Http\Rest;

defined( 'ABSPATH' ) || exit;

/**
 * Class ApiKeysController
 *
 * REST Controller managing API keys registry.
 *
 * @package Karasuno\ProjectManager\Http\Rest
 */
class ApiKeysController extends AbstractRestController {
	/**
	 * Register routes.
	 *
	 * @return void
	 */
	public function register_routes(): void {
		register_rest_route(
			$this->namespace,
			'/settings/keys',
			[
				[
					'methods'             => \WP_REST_Server::READABLE,
					'callback'            => [ $this, 'getKeys' ],
					'permission_callback' => [ $this, 'checkPermission' ],
				],
				[
					'methods'             => \WP_REST_Server::CREATABLE,
					'callback'            => [ $this, 'createKey' ],
					'permission_callback' => [ $this, 'checkPermission' ],
				],
			]
		);

		register_rest_route(
			$this->namespace,
			'/settings/keys/(?P<id>[a-zA-Z0-9_-]+)',
			[
				'methods'             => \WP_REST_Server::DELETABLE,
				'callback'            => [ $this, 'deleteKey' ],
				'permission_callback' => [ $this, 'checkPermission' ],
			]
		);
	}

	/**
	 * Check capabilities.
	 *
	 * @return bool
	 */
	public function checkPermission(): bool {
		return current_user_can( 'manage_options' );
	}

	/**
	 * Retrieve keys list.
	 *
	 * @return \WP_REST_Response
	 */
	public function getKeys(): \WP_REST_Response {
		$keys   = get_option( 'kpm_api_keys', [] );
		$masked = [];
		foreach ( $keys as $k ) {
			$masked[] = [
				'id'         => $k['id'],
				'name'       => $k['name'],
				'key_masked' => substr( (string) $k['key'], 0, 12 ) . '...',
				'created_at' => $k['created_at'],
			];
		}
		return new \WP_REST_Response( $masked );
	}

	/**
	 * Create API key.
	 *
	 * @param \WP_REST_Request $request REST Request.
	 * @return \WP_REST_Response
	 */
	public function createKey( \WP_REST_Request $request ): \WP_REST_Response {
		$name = sanitize_text_field( $request->get_param( 'name' ) ?? 'API Key' );
		$keys = get_option( 'kpm_api_keys', [] );

		$new_key = 'kpm_api_' . wp_generate_password( 32, false );
		$key_id  = wp_generate_uuid4();

		$keys[] = [
			'id'         => $key_id,
			'name'       => $name,
			'key'        => $new_key,
			'user_id'    => get_current_user_id(),
			'created_at' => current_time( 'mysql' ),
		];

		update_option( 'kpm_api_keys', $keys );

		return new \WP_REST_Response(
			[
				'success' => true,
				'key'     => [
					'id'         => $key_id,
					'name'       => $name,
					'key'        => $new_key,
					'created_at' => current_time( 'mysql' ),
				],
			]
		);
	}

	/**
	 * Delete API key.
	 *
	 * @param \WP_REST_Request $request REST Request.
	 * @return \WP_REST_Response
	 */
	public function deleteKey( \WP_REST_Request $request ): \WP_REST_Response {
		$id   = $request->get_param( 'id' );
		$keys = get_option( 'kpm_api_keys', [] );

		$filtered = array_filter(
			$keys,
			function ( $k ) use ( $id ) {
				return $k['id'] !== $id;
			}
		);

		update_option( 'kpm_api_keys', array_values( $filtered ) );
		return new \WP_REST_Response( [ 'success' => true ] );
	}
}
