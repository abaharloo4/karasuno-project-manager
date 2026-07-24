<?php
declare(strict_types=1);

namespace Karasuno\ProjectManager\Http\Rest;

defined( 'ABSPATH' ) || exit;

/**
 * Class RestRouteRegistrar
 *
 * Central registration for all REST API endpoints.
 *
 * @package Karasuno\ProjectManager\Http\Rest
 */
class RestRouteRegistrar {
	/**
	 * List of REST controllers to register.
	 *
	 * @var array
	 */
	protected array $controllers = array(
		PingController::class,
		BoardsController::class,
		StagesController::class,
		TasksController::class,
		TeamController::class,
		CommentsController::class,
		NotificationsController::class,
		ActivityLogController::class,
		LicenseController::class,
		CustomFieldsController::class,
		FoldersController::class,
		TimeTrackingController::class,
		WebhooksController::class,
		SettingsController::class,
		ApiKeysController::class,
	);

	/**
	 * Register all routes from controllers list.
	 *
	 * @return void
	 */
	public function register(): void {
		foreach ( $this->controllers as $controller_class ) {
			if ( class_exists( $controller_class ) ) {
				$controller = new $controller_class();
				if ( method_exists( $controller, 'register_routes' ) ) {
					$controller->register_routes();
				}
			}
		}
	}
}
