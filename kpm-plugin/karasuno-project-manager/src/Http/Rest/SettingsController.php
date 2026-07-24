<?php
declare(strict_types=1);

namespace Karasuno\ProjectManager\Http\Rest;

defined( 'ABSPATH' ) || exit;

/**
 * Class SettingsController
 *
 * Serves settings management, connection testing and old table migrations.
 *
 * @package Karasuno\ProjectManager\Http\Rest
 */
class SettingsController extends AbstractRestController {
	/**
	 * Register routes.
	 *
	 * @return void
	 */
	public function register_routes(): void {
		register_rest_route(
			$this->namespace,
			'/settings',
			[
				[
					'methods'             => \WP_REST_Server::READABLE,
					'callback'            => [ $this, 'getSettings' ],
					'permission_callback' => [ $this, 'checkPermission' ],
				],
				[
					'methods'             => \WP_REST_Server::CREATABLE,
					'callback'            => [ $this, 'updateSettings' ],
					'permission_callback' => [ $this, 'checkPermission' ],
				],
			]
		);

		register_rest_route(
			$this->namespace,
			'/settings/test-smtp',
			[
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => [ $this, 'testSmtp' ],
				'permission_callback' => [ $this, 'checkPermission' ],
			]
		);

		register_rest_route(
			$this->namespace,
			'/settings/test-storage',
			[
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => [ $this, 'testStorage' ],
				'permission_callback' => [ $this, 'checkPermission' ],
			]
		);

		register_rest_route(
			$this->namespace,
			'/settings/users',
			[
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => [ $this, 'getUsers' ],
				'permission_callback' => [ $this, 'checkPermission' ],
			]
		);

		register_rest_route(
			$this->namespace,
			'/settings/portal-users',
			[
				[
					'methods'             => \WP_REST_Server::READABLE,
					'callback'            => [ $this, 'getPortalUsers' ],
					'permission_callback' => [ $this, 'checkPermission' ],
				],
				[
					'methods'             => \WP_REST_Server::CREATABLE,
					'callback'            => [ $this, 'updatePortalUsers' ],
					'permission_callback' => [ $this, 'checkPermission' ],
				],
			]
		);

		register_rest_route(
			$this->namespace,
			'/auth/me',
			[
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => [ $this, 'getAuthStatus' ],
				'permission_callback' => '__return_true',
			]
		);

		register_rest_route(
			$this->namespace,
			'/auth/login',
			[
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => [ $this, 'loginUser' ],
				'permission_callback' => '__return_true',
			]
		);

		register_rest_route(
			$this->namespace,
			'/auth/logout',
			[
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => [ $this, 'logoutUser' ],
				'permission_callback' => '__return_true',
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
	 * Retrieve settings.
	 *
	 * @return \WP_REST_Response
	 */
	public function getSettings(): \WP_REST_Response {
		$settings = get_option( 'kpm_settings', [] );
		$defaults = [
			'language'        => 'fa',
			'date_format'     => 'Y-m-d',
			'timezone'        => 'Asia/Tehran',
			'smtp_host'       => '',
			'smtp_port'       => 25,
			'smtp_username'   => '',
			'smtp_password'   => '',
			'smtp_encryption' => '',
			'smtp_from_email' => '',
			'smtp_from_name'  => '',
			'storage_type'    => 'local',
			's3_key'          => '',
			's3_secret'       => '',
			's3_region'       => '',
			's3_bucket'       => '',
			's3_endpoint'     => '',
		];

		$settings = array_merge( $defaults, $settings );
		return $this->respondSuccess( $settings );
	}

	/**
	 * Update settings.
	 *
	 * @param \WP_REST_Request $request REST Request.
	 * @return \WP_REST_Response
	 */
	public function updateSettings( \WP_REST_Request $request ): \WP_REST_Response {
		$params   = $request->get_params();
		$settings = get_option( 'kpm_settings', [] );

		$keys = [
			'language',
			'date_format',
			'timezone',
			'smtp_host',
			'smtp_port',
			'smtp_username',
			'smtp_password',
			'smtp_encryption',
			'smtp_from_email',
			'smtp_from_name',
			'storage_type',
			's3_key',
			's3_secret',
			's3_region',
			's3_bucket',
			's3_endpoint',
		];

		foreach ( $keys as $key ) {
			if ( isset( $params[ $key ] ) ) {
				$settings[ $key ] = sanitize_text_field( (string) $params[ $key ] );
			}
		}

		update_option( 'kpm_settings', $settings );
		return $this->respondSuccess( [ 'updated' => true ] );
	}

	/**
	 * Test SMTP settings.
	 *
	 * @param \WP_REST_Request $request REST Request.
	 * @return \WP_REST_Response
	 */
	public function testSmtp( \WP_REST_Request $request ): \WP_REST_Response {
		$params = $request->get_params();
		$to     = sanitize_email( $params['to'] ?? '' );
		if ( ! is_email( $to ) ) {
			return $this->respondError( 'invalid_email', 'Invalid email address.', 400 );
		}


		$host       = sanitize_text_field( $params['smtp_host'] ?? '' );
		$port       = (int) ( $params['smtp_port'] ?? 25 );
		$username   = sanitize_text_field( $params['smtp_username'] ?? '' );
		$password   = sanitize_text_field( $params['smtp_password'] ?? '' );
		$encryption = sanitize_text_field( $params['smtp_encryption'] ?? '' );
		$from_email = sanitize_email( $params['smtp_from_email'] ?? '' );
		$from_name  = sanitize_text_field( $params['smtp_from_name'] ?? '' );

		$override_smtp = function ( $phpmailer ) use ( $host, $port, $username, $password, $encryption, $from_email, $from_name ) {
			$phpmailer->isSMTP();
			$phpmailer->Host       = $host;
			$phpmailer->Port       = $port;
			$phpmailer->SMTPAuth   = ! empty( $username );
			$phpmailer->Username   = $username;
			$phpmailer->Password   = $password;
			$phpmailer->SMTPSecure = $encryption;
			if ( is_email( $from_email ) ) {
				$phpmailer->From = $from_email;
			}
			if ( ! empty( $from_name ) ) {
				$phpmailer->FromName = $from_name;
			}
		};

		add_action( 'phpmailer_init', $override_smtp );
		$sent = wp_mail( $to, 'Karasuno PM SMTP Test', 'If you received this email, SMTP settings are working!' );
		remove_action( 'phpmailer_init', $override_smtp );

		if ( $sent ) {
			return new \WP_REST_Response( [ 'success' => true, 'message' => 'Test email sent successfully.' ] );
		}

		return new \WP_REST_Response( [ 'success' => false, 'message' => 'Failed to send email. Please check credentials.' ], 500 );
	}

	/**
	 * Test cloud storage connection.
	 *
	 * @param \WP_REST_Request $request REST Request.
	 * @return \WP_REST_Response
	 */
	public function testStorage( \WP_REST_Request $request ): \WP_REST_Response {
		$params = $request->get_params();
		$type   = sanitize_text_field( $params['storage_type'] ?? 'local' );

		try {
			if ( 's3' === $type ) {
				$config = [
					'key'      => sanitize_text_field( $params['s3_key'] ?? '' ),
					'secret'   => sanitize_text_field( $params['s3_secret'] ?? '' ),
					'region'   => sanitize_text_field( $params['s3_region'] ?? '' ),
					'bucket'   => sanitize_text_field( $params['s3_bucket'] ?? '' ),
					'endpoint' => sanitize_text_field( $params['s3_endpoint'] ?? '' ),
				];
				$driver = new \Karasuno\ProjectManager\Infrastructure\Storage\S3StorageDriver( $config );
			} else {
				$driver = new \Karasuno\ProjectManager\Infrastructure\Storage\LocalStorageDriver();
			}

			$filename = 'kpm-test-' . time() . '.txt';
			$url      = $driver->upload( $filename, 'Testing storage driver integration', 'text/plain' );

			if ( $url ) {
				$driver->delete( $filename );
				return new \WP_REST_Response( [ 'success' => true, 'message' => 'Connection validated successfully.' ] );
			}

			return new \WP_REST_Response( [ 'success' => false, 'message' => 'Upload failed.' ], 400 );
		} catch ( \Exception $e ) {
			return new \WP_REST_Response( [ 'success' => false, 'message' => $e->getMessage() ], 500 );
		}
	}

	/**
	 * Migration handler.
	 *
	 * @return \WP_REST_Response
	 */
	public function migrateData(): \WP_REST_Response {
		global $wpdb;

		$tables = [
			'boards' => [ 'old' => 'fbs_boards', 'new' => 'kpm_boards' ],
			'stages' => [ 'old' => 'fbs_stages', 'new' => 'kpm_stages' ],
			'tasks'  => [ 'old' => 'fbs_tasks', 'new' => 'kpm_tasks' ],
		];

		$migrated = 0;

		foreach ( $tables as $type => $mapping ) {
			$old_table = $wpdb->prefix . $mapping['old'];
			$new_table = $wpdb->prefix . $mapping['new'];

			// PHPCS ignore statement below is safe because table names are hardcoded mappings.
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			if ( $wpdb->get_var( "SHOW TABLES LIKE '{$old_table}'" ) !== $old_table ) {
				continue;
			}

			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$rows = $wpdb->get_results( "SELECT * FROM {$old_table}", ARRAY_A );
			foreach ( $rows as $row ) {
				$exists = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$new_table} WHERE id = %d", (int) $row['id'] ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				if ( ! $exists ) {
					if ( 'boards' === $type ) {
						$inserted = $wpdb->insert(
							$new_table,
							[
								'id'         => $row['id'],
								'name'       => $row['name'],
								'created_at' => $row['created_at'] ?? current_time( 'mysql' ),
								'updated_at' => $row['updated_at'] ?? current_time( 'mysql' ),
							]
						);
					} elseif ( 'stages' === $type ) {
						$inserted = $wpdb->insert(
							$new_table,
							[
								'id'         => $row['id'],
								'board_id'   => $row['board_id'],
								'title'      => $row['title'],
								'position'   => $row['position'],
								'created_at' => $row['created_at'] ?? current_time( 'mysql' ),
								'updated_at' => $row['updated_at'] ?? current_time( 'mysql' ),
							]
						);
					} elseif ( 'tasks' === $type ) {
						$inserted = $wpdb->insert(
							$new_table,
							[
								'id'          => $row['id'],
								'board_id'    => $row['board_id'],
								'stage_id'    => $row['stage_id'],
								'title'       => $row['title'],
								'description' => $row['description'],
								'position'    => $row['position'],
								'due_date'    => $row['due_date'],
								'created_at'  => $row['created_at'] ?? current_time( 'mysql' ),
								'updated_at'  => $row['updated_at'] ?? current_time( 'mysql' ),
							]
						);
					}

					if ( isset( $inserted ) && $inserted ) {
						$migrated++;
					}
				}
			}
		}

		return new \WP_REST_Response( [ 'success' => true, 'migrated_count' => $migrated ] );
	}

	/**
	 * Retrieve all global users.
	 *
	 * @return \WP_REST_Response
	 */
	public function getUsers(): \WP_REST_Response {
		$users = get_users(
			[
				'number'  => 0,
				'orderby' => 'display_name',
				'order'   => 'ASC',
			]
		);
		$data  = [];
		foreach ( $users as $u ) {
			$data[] = [
				'id'          => (int) $u->ID,
				'username'    => $u->user_login,
				'email'       => $u->user_email,
				'displayName' => $u->display_name ? $u->display_name : $u->user_login,
				'avatar'      => get_avatar_url( $u->ID ),
				'roles'       => array_values( (array) $u->roles ),
				'isAdmin'     => user_can( $u->ID, 'manage_options' ),
			];
		}
		return $this->respondSuccess( $data );
	}

	/**
	 * Retrieve portal-allowed user IDs along with their info.
	 *
	 * @return \WP_REST_Response
	 */
	public function getPortalUsers(): \WP_REST_Response {
		$allowed_ids = get_option( 'kpm_portal_users', [] );
		if ( ! is_array( $allowed_ids ) ) {
			$allowed_ids = [];
		}

		$all_users = get_users(
			[
				'number'  => 0,
				'orderby' => 'display_name',
				'order'   => 'ASC',
			]
		);

		$data = [];
		foreach ( $all_users as $u ) {
			$is_admin = user_can( $u->ID, 'manage_options' );
			$data[]   = [
				'id'          => (int) $u->ID,
				'username'    => $u->user_login,
				'email'       => $u->user_email,
				'displayName' => $u->display_name ? $u->display_name : $u->user_login,
				'avatar'      => get_avatar_url( $u->ID ),
				'roles'       => array_values( (array) $u->roles ),
				'isAdmin'     => $is_admin,
				'allowed'     => $is_admin || in_array( (int) $u->ID, array_map( 'intval', $allowed_ids ), true ),
			];
		}

		return $this->respondSuccess( $data );
	}

	/**
	 * Update portal-allowed user IDs.
	 *
	 * @param \WP_REST_Request $request REST request.
	 * @return \WP_REST_Response
	 */
	public function updatePortalUsers( \WP_REST_Request $request ): \WP_REST_Response {
		$user_ids = $request->get_param( 'user_ids' );
		if ( ! is_array( $user_ids ) ) {
			return $this->respondError(
				'invalid_user_ids',
				'user_ids must be an array.',
				400
			);
		}

		$clean_ids = array_map( 'intval', $user_ids );
		$clean_ids = array_filter( $clean_ids, function ( $id ) {
			return $id > 0;
		} );
		$clean_ids = array_values( array_unique( $clean_ids ) );

		update_option( 'kpm_portal_users', $clean_ids );

		return $this->respondSuccess( [ 'user_ids' => $clean_ids ] );
	}

	/**
	 * Check auth status for portal gate.
	 * Public endpoint — no permission required.
	 *
	 * @return \WP_REST_Response
	 */
	public function getAuthStatus(): \WP_REST_Response {
		$user = wp_get_current_user();

		if ( 0 === $user->ID ) {
			return $this->respondSuccess( [
				'loggedIn'     => false,
				'isPortalUser' => false,
			] );
		}

		$allowed_ids = get_option( 'kpm_portal_users', [] );
		if ( ! is_array( $allowed_ids ) ) {
			$allowed_ids = [];
		}

		// Admins always have access
		$is_admin      = current_user_can( 'manage_options' );
		$is_portal_user = $is_admin || in_array( (int) $user->ID, array_map( 'intval', $allowed_ids ), true );

		return $this->respondSuccess( [
			'loggedIn'     => true,
			'isPortalUser' => $is_portal_user,
			'user'         => [
				'id'          => $user->ID,
				'username'    => $user->user_login,
				'displayName' => $user->display_name ? $user->display_name : $user->user_login,
				'email'       => $user->user_email,
				'avatar'      => get_avatar_url( $user->ID ),
			],
		] );
	}


	/**
	 * Perform in-app WP authentication.
	 *
	 * @param \WP_REST_Request $request REST request.
	 * @return \WP_REST_Response
	 */
	public function loginUser( \WP_REST_Request $request ): \WP_REST_Response {
		$params   = $request->get_params();
		$username = trim( (string) ( $params['username'] ?? '' ) );
		$password = (string) ( $params['password'] ?? '' );
		$remember = ! empty( $params['remember'] );

		if ( empty( $username ) || empty( $password ) ) {
			return $this->respondError(
				'invalid_params',
				__( 'نام کاربری (یا ایمیل) و رمز عبور الزامی است.', 'karasuno-project-manager' ),
				400
			);
		}

		$creds = [
			'user_login'    => $username,
			'user_password' => $password,
			'remember'      => $remember,
		];

		$user = wp_signon( $creds, is_ssl() );

		if ( is_wp_error( $user ) ) {
			return $this->respondError(
				'auth_failed',
				__( 'نام کاربری یا رمز عبور اشتباه است.', 'karasuno-project-manager' ),
				401
			);
		}

		wp_set_current_user( $user->ID );
		wp_set_auth_cookie( $user->ID, $remember );

		/** @var \Karasuno\ProjectManager\Domain\Team\Services\PermissionService $perms */
		$perms          = \Karasuno\ProjectManager\Plugin::instance()->container()->get( 'permission_service' );
		$is_portal_user = $perms->hasPortalAccess( $user->ID );

		return $this->respondSuccess( [
			'loggedIn'     => true,
			'isPortalUser' => $is_portal_user,
			'user'         => [
				'id'          => $user->ID,
				'username'    => $user->user_login,
				'displayName' => $user->display_name ? $user->display_name : $user->user_login,
				'email'       => $user->user_email,
				'avatar'      => get_avatar_url( $user->ID ),
			],
			'nonce'        => wp_create_nonce( 'wp_rest' ),
		] );
	}

	/**
	 * Perform in-app WP logout.
	 *
	 * @return \WP_REST_Response
	 */
	public function logoutUser(): \WP_REST_Response {
		wp_logout();
		return $this->respondSuccess( [ 'loggedOut' => true ] );
	}
}

