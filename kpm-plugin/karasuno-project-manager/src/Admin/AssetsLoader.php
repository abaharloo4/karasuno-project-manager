<?php
declare(strict_types=1);

namespace Karasuno\ProjectManager\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Class AssetsLoader
 *
 * Handles enqueuing of CSS and JS assets for both development (Vite server) and production (dist files).
 *
 * @package Karasuno\ProjectManager\Admin
 */
class AssetsLoader {
	/**
	 * Enqueue assets for a given app.
	 *
	 * @param string $app Name of the app, e.g. 'admin' or 'portal'.
	 * @return void
	 */
	public function enqueue( string $app ): void {
		// Check if we are running in Vite dev server mode
		if ( defined( 'KPM_DEV' ) && KPM_DEV ) {
			$this->enqueueDev( $app );
			return;
		}

		$this->enqueueProd( $app );
	}

	/**
	 * Enqueue assets from Vite dev server.
	 *
	 * @param string $app App handle name.
	 * @return void
	 */
	protected function enqueueDev( string $app ): void {
		$port = 5173;
		$url  = "http://localhost:{$port}";

		// Enqueue Vite client
		wp_enqueue_script(
			'kpm-vite-client',
			"{$url}/@vite/client",
			array(),
			KPM_VERSION,
			true
		);

		// Enqueue index file
		wp_enqueue_script(
			"kpm-{$app}",
			"{$url}/frontend/apps/{$app}/src/index.tsx",
			array( 'kpm-vite-client' ),
			KPM_VERSION,
			true
		);

		// Inject configuration
		$this->injectConfig( "kpm-{$app}" );
	}

	/**
	 * Enqueue compiled production assets.
	 *
	 * @param string $app App handle name.
	 * @return void
	 */
	protected function enqueueProd( string $app ): void {
		$dist_dir = KPM_PLUGIN_DIR . "assets/dist/{$app}/";
		$dist_url = KPM_PLUGIN_URL . "assets/dist/{$app}/";
		$manifest = $dist_dir . 'manifest.json';

		if ( ! file_exists( $manifest ) ) {
			return;
		}

		$data = json_decode( file_get_contents( $manifest ), true );
		if ( ! $data ) {
			return;
		}

		$entry = isset( $data['index.html'] ) ? $data['index.html'] : null;
		if ( ! $entry && isset( $data['src/index.tsx'] ) ) {
			$entry = $data['src/index.tsx'];
		}

		if ( ! $entry ) {
			return;
		}

		// Enqueue main JS file
		$js_file = $entry['file'];
		wp_enqueue_script(
			"kpm-{$app}",
			$dist_url . $js_file,
			array(),
			KPM_VERSION,
			true
		);

		// Enqueue CSS files if any
		if ( isset( $entry['css'] ) && is_array( $entry['css'] ) ) {
			foreach ( $entry['css'] as $index => $css_file ) {
				wp_enqueue_style(
					"kpm-{$app}-css-{$index}",
					$dist_url . $css_file,
					array(),
					KPM_VERSION
				);
			}
		}

		// Inject config
		$this->injectConfig( "kpm-{$app}" );
	}

	/**
	 * Inject initial configuration to React app via inline script.
	 *
	 * @param string $handle Script handle.
	 * @return void
	 */
	protected function injectConfig( string $handle ): void {
		$user          = wp_get_current_user();
		$allowed_ids   = get_option( 'kpm_portal_users', [] );
		if ( ! is_array( $allowed_ids ) ) {
			$allowed_ids = [];
		}
		$is_admin      = current_user_can( 'manage_options' );
		$is_portal_user = ( $user->ID > 0 ) && ( $is_admin || in_array( (int) $user->ID, $allowed_ids, true ) );

		$config = array(
			'version'      => KPM_VERSION,
			'restUrl'      => esc_url_raw( get_rest_url() ),
			'nonce'        => wp_create_nonce( 'wp_rest' ),
			'currentUser'  => $this->getCurrentUserData(),
			'locale'       => determine_locale(),
			'isRtl'        => is_rtl(),
			'loginUrl'     => wp_login_url( get_permalink() ),
			'isPortalUser' => $is_portal_user,
		);

		wp_add_inline_script(
			$handle,
			'window.KarasunoConfig = ' . wp_json_encode( $config ) . '; ' .
			'window.wpApiSettings = { root: "' . esc_url_raw( get_rest_url() ) . '", nonce: "' . wp_create_nonce( 'wp_rest' ) . '" };',
			'before'
		);
	}

	/**
	 * Retrieve current user data for React hydration.
	 *
	 * @return array
	 */
	protected function getCurrentUserData(): array {
		$user = wp_get_current_user();
		if ( ! $user || 0 === $user->ID ) {
			return array();
		}

		return array(
			'id'          => $user->ID,
			'username'    => $user->user_login,
			'email'       => $user->user_email,
			'displayName' => $user->display_name,
			'avatar'      => get_avatar_url( $user->ID ),
		);
	}
}
