<?php
declare(strict_types=1);

namespace Karasuno\ProjectManager\Infrastructure\Security;

defined( 'ABSPATH' ) || exit;

/**
 * Class ApiKeyAuthentication
 *
 * Implements token-based Bearer authentication for Karasuno's REST API endpoints.
 *
 * @package Karasuno\ProjectManager\Infrastructure\Security
 */
class ApiKeyAuthentication {
	/**
	 * Register auth hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		add_filter( 'determine_current_user', [ $this, 'authenticate' ], 15 );
	}

	/**
	 * Authenticate REST request via Bearer token.
	 *
	 * @param int|bool $user Current user ID or false.
	 * @return int|bool
	 */
	public function authenticate( $user ) {
		// Only run for REST requests.
		if ( ! defined( 'REST_REQUEST' ) || ! REST_REQUEST ) {
			return $user;
		}

		$header = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
		if ( empty( $header ) && function_exists( 'apache_request_headers' ) ) {
			$headers = apache_request_headers();
			$header  = $headers['Authorization'] ?? $headers['authorization'] ?? '';
		}

		if ( empty( $header ) || 0 !== strpos( $header, 'Bearer ' ) ) {
			return $user;
		}

		$token = substr( $header, 7 );
		if ( 0 !== strpos( $token, 'kpm_api_' ) ) {
			return $user;
		}

		$keys = get_option( 'kpm_api_keys', [] );
		foreach ( $keys as $key_data ) {
			if ( hash_equals( $key_data['key'], $token ) ) {
				$user_id = (int) $key_data['user_id'];
				if ( get_userdata( $user_id ) ) {
					return $user_id;
				}
			}
		}

		return $user;
	}
}
