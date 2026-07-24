<?php
declare(strict_types=1);

namespace Karasuno\ProjectManager;

defined( 'ABSPATH' ) || exit;

/**
 * Class Plugin
 *
 * The main Singleton plugin class. Boots core services, registers hooks, and handles container configuration.
 *
 * @package Karasuno\ProjectManager
 */
class Plugin {
	/**
	 * Singleton instance of the plugin.
	 *
	 * @var self|null
	 */
	protected static ?self $instance = null;

	/**
	 * Dependency injection container.
	 *
	 * @var Container
	 */
	protected Container $container;

	/**
	 * Retrieve singleton instance.
	 *
	 * @return self
	 */
	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor. Initializes container and services.
	 */
	protected function __construct() {
		$this->container = new Container();
		$this->bootstrap();
	}

	/**
	 * Retrieve the DI container.
	 *
	 * @return Container
	 */
	public function container(): Container {
		return $this->container;
	}

	/**
	 * Bind core services and registers WordPress hooks.
	 */
	protected function bootstrap(): void {
		// Bind services to container
		$this->container->singleton(
			'migrator',
			function () {
				return new \Karasuno\ProjectManager\Infrastructure\Database\Migrator();
			}
		);

		$this->container->singleton(
			'assets_loader',
			function () {
				return new \Karasuno\ProjectManager\Admin\AssetsLoader();
			}
		);

		$this->container->singleton(
			'admin_menu',
			function ( $c ) {
				return new \Karasuno\ProjectManager\Admin\AdminMenu( $c->get( 'assets_loader' ) );
			}
		);

		$this->container->singleton(
			'board_repository',
			function () {
				return new \Karasuno\ProjectManager\Infrastructure\Repositories\WpdbBoardRepository();
			}
		);

		$this->container->singleton(
			'stage_repository',
			function () {
				return new \Karasuno\ProjectManager\Infrastructure\Repositories\WpdbStageRepository();
			}
		);

		$this->container->singleton(
			'task_repository',
			function () {
				return new \Karasuno\ProjectManager\Infrastructure\Repositories\WpdbTaskRepository();
			}
		);

		$this->container->singleton(
			'permission_service',
			function () {
				return new \Karasuno\ProjectManager\Domain\Team\Services\PermissionService();
			}
		);

		$this->container->singleton(
			'stage_service',
			function ( $c ) {
				return new \Karasuno\ProjectManager\Domain\Stage\Services\StageService( $c->get( 'stage_repository' ) );
			}
		);

		$this->container->singleton(
			'board_service',
			function ( $c ) {
				return new \Karasuno\ProjectManager\Domain\Board\Services\BoardService(
					$c->get( 'board_repository' ),
					$c->get( 'stage_service' )
				);
			}
		);

		$this->container->singleton(
			'task_service',
			function ( $c ) {
				return new \Karasuno\ProjectManager\Domain\Task\Services\TaskService(
					$c->get( 'task_repository' ),
					$c->get( 'stage_repository' )
				);
			}
		);

		$this->container->singleton(
			'comment_service',
			function () {
				return new \Karasuno\ProjectManager\Domain\Task\Services\CommentService();
			}
		);

		$this->container->singleton(
			'activity_log_service',
			function () {
				return new \Karasuno\ProjectManager\Domain\Task\Services\ActivityLogService();
			}
		);

		$this->container->singleton(
			'notification_service',
			function () {
				return new \Karasuno\ProjectManager\Domain\Team\Services\NotificationService();
			}
		);

		$this->container->singleton(
			'cron_reminder_service',
			function () {
				return new \Karasuno\ProjectManager\Domain\Task\Services\CronReminderService();
			}
		);

		$this->container->singleton(
			'license_manager',
			function () {
				return new \Karasuno\ProjectManager\Domain\License\Services\LicenseManager();
			}
		);

		$this->container->singleton(
			'time_tracking_service',
			function () {
				return new \Karasuno\ProjectManager\Domain\Task\Services\TimeTrackingService();
			}
		);

		$this->container->singleton(
			'webhook_service',
			function () {
				return new \Karasuno\ProjectManager\Domain\Integration\Services\WebhookService();
			}
		);

		$this->container->singleton(
			'portal_assets_loader',
			function () {
				return new \Karasuno\ProjectManager\Infrastructure\Assets\PortalAssetsLoader();
			}
		);

		$this->container->singleton(
			'shortcode_handler',
			function () {
				return new \Karasuno\ProjectManager\Http\Shortcodes\ShortcodeHandler();
			}
		);

		$this->container->singleton(
			'elementor_integration',
			function () {
				return new \Karasuno\ProjectManager\Infrastructure\Integrations\ElementorIntegration();
			}
		);

		$this->container->singleton(
			'fluent_crm_integration',
			function () {
				return new \Karasuno\ProjectManager\Infrastructure\Integrations\FluentCrmIntegration();
			}
		);

		$this->container->singleton(
			'fluent_forms_integration',
			function () {
				return new \Karasuno\ProjectManager\Infrastructure\Integrations\FluentFormsIntegration();
			}
		);

		$this->container->singleton(
			'api_key_auth',
			function () {
				return new \Karasuno\ProjectManager\Infrastructure\Security\ApiKeyAuthentication();
			}
		);

		$this->container->singleton(
			'rest_registrar',
			function () {
				return new \Karasuno\ProjectManager\Http\Rest\RestRouteRegistrar();
			}
		);

		// Register hooks
		add_action( 'init', array( $this, 'loadTextdomain' ) );
		add_action( 'rest_api_init', array( $this, 'registerRestRoutes' ) );
		add_filter( 'script_loader_tag', array( $this, 'filterScriptLoaderTag' ), 10, 3 );

		$this->container->get( 'webhook_service' )->registerHooks();
		$this->container->get( 'portal_assets_loader' )->register();
		$this->container->get( 'shortcode_handler' )->register();
		$this->container->get( 'fluent_crm_integration' )->register();
		$this->container->get( 'fluent_forms_integration' )->register();
		$this->container->get( 'api_key_auth' )->register();

		add_action(
			'plugins_loaded',
			function () {
				if ( class_exists( '\Elementor\Plugin' ) ) {
					$this->container->get( 'elementor_integration' )->register();
				}
			},
			20
		);

		// Register WP-Cron hooks
		$this->container->get( 'cron_reminder_service' )->registerCronHooks();

		if ( is_admin() ) {
			add_action( 'admin_menu', array( $this->container->get( 'admin_menu' ), 'registerMenu' ) );
			add_action( 'admin_enqueue_scripts', array( $this->container->get( 'admin_menu' ), 'enqueueAssets' ) );
		}
	}

	/**
	 * Load translation files.
	 */
	public function loadTextdomain(): void {
		load_plugin_textdomain(
			'karasuno-project-manager',
			false,
			dirname( plugin_basename( KPM_PLUGIN_FILE ) ) . '/languages/'
		);
	}

	/**
	 * Registers REST API routes.
	 */
	public function registerRestRoutes(): void {
		/** @var \Karasuno\ProjectManager\Http\Rest\RestRouteRegistrar $registrar */
		$registrar = $this->container->get( 'rest_registrar' );
		$registrar->register();
	}

	/**
	 * Filter script loader tag to add type="module" for Vite script tags.
	 *
	 * @param string $tag    The <script> tag.
	 * @param string $handle The script's registered handle.
	 * @param string $src    The script's source URL.
	 * @return string
	 */
	public function filterScriptLoaderTag( string $tag, string $handle, string $src ): string {
		if ( strpos( $handle, 'kpm-' ) === 0 ) {
			return '<script type="module" src="' . esc_url( $src ) . '" id="' . esc_attr( $handle ) . '-js"></script>';
		}
		return $tag;
	}
}
