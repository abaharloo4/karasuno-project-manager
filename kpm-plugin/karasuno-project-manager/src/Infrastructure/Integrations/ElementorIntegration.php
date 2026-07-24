<?php
declare(strict_types=1);

namespace Karasuno\ProjectManager\Infrastructure\Integrations;

defined( 'ABSPATH' ) || exit;

/**
 * Class ElementorIntegration
 *
 * Hooks into Elementor widgets registry to export Karasuno views into drag-and-drop page templates.
 *
 * @package Karasuno\ProjectManager\Infrastructure\Integrations
 */
class ElementorIntegration {
	/**
	 * Register hooks if Elementor is active.
	 *
	 * @return void
	 */
	public function register(): void {
		if ( ! class_exists( '\Elementor\Plugin' ) ) {
			return;
		}

		add_action( 'elementor/elements/categories_registered', [ $this, 'registerCategory' ] );
		add_action( 'elementor/widgets/register', [ $this, 'registerWidgets' ] );
	}

	/**
	 * Add custom Elementor category.
	 *
	 * @param mixed $elements_manager Elements manager.
	 * @return void
	 */
	public function registerCategory( $elements_manager ): void {
		$elements_manager->add_category(
			'karasuno-pm',
			[
				'title' => esc_html__( 'Karasuno Project Manager', 'karasuno-project-manager' ),
				'icon'  => 'fa fa-plug',
			]
		);
	}

	/**
	 * Register widgets.
	 *
	 * @param mixed $widgets_manager Widgets manager.
	 * @return void
	 */
	public function registerWidgets( $widgets_manager ): void {
		// Lazy-load classes extending \Elementor\Widget_Base to prevent PHP parse errors before Elementor fully boots.
		require_once __DIR__ . '/ElementorWidgets.php';

		$widgets_manager->register( new ElementorBoardWidget() );
		$widgets_manager->register( new ElementorDashboardWidget() );
		$widgets_manager->register( new ElementorMyTasksWidget() );
	}
}
