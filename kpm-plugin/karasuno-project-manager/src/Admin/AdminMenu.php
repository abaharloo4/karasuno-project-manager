<?php
declare(strict_types=1);

namespace Karasuno\ProjectManager\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Class AdminMenu
 *
 * Registers the administration pages and handles asset enqueueing for the admin side.
 *
 * @package Karasuno\ProjectManager\Admin
 */
class AdminMenu {
	/**
	 * Asset loader instance.
	 *
	 * @var AssetsLoader
	 */
	protected AssetsLoader $assetsLoader;

	/**
	 * Constructor.
	 *
	 * @param AssetsLoader $assetsLoader The asset loader dependency.
	 */
	public function __construct( AssetsLoader $assetsLoader ) {
		$this->assetsLoader = $assetsLoader;
	}

	/**
	 * Register the admin menu page in WordPress.
	 *
	 * @return void
	 */
	public function registerMenu(): void {
		add_menu_page(
			__( 'Karasuno PM', 'karasuno-project-manager' ),
			__( 'Karasuno PM', 'karasuno-project-manager' ),
			'manage_options',
			'karasuno-project-manager',
			array( $this, 'renderPage' ),
			'dashicons-portfolio',
			30
		);

		add_submenu_page(
			'karasuno-project-manager',
			__( 'تنظیمات', 'karasuno-project-manager' ),
			__( 'تنظیمات', 'karasuno-project-manager' ),
			'manage_options',
			'karasuno-project-manager-settings',
			array( $this, 'renderPage' )
		);
	}

	/**
	 * Enqueue assets on KPM admin pages.
	 *
	 * @param string $hook_suffix The WP hook suffix.
	 * @return void
	 */
	public function enqueueAssets( string $hook_suffix ): void {
		if ( false === strpos( $hook_suffix, 'karasuno-project-manager' ) ) {
			return;
		}

		$this->assetsLoader->enqueue( 'admin' );
	}

	/**
	 * Render the placeholder page mounting React.
	 *
	 * @return void
	 */
	public function renderPage(): void {
		?>
		<div class="wrap">
			<div id="karasuno-app-root">
				<p><?php esc_html_e( 'Loading Karasuno Project Manager...', 'karasuno-project-manager' ); ?></p>
			</div>
		</div>
		<?php
	}
}
