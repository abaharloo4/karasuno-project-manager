<?php
declare(strict_types=1);

namespace Karasuno\ProjectManager\Infrastructure\Integrations;

defined( 'ABSPATH' ) || exit;

/**
 * Class ElementorBoardWidget
 */
class ElementorBoardWidget extends \Elementor\Widget_Base {
	/**
	 * Get widget name identifier.
	 *
	 * @return string
	 */
	public function get_name(): string {
		return 'kpm_board';
	}

	/**
	 * Get widget title label.
	 *
	 * @return string
	 */
	public function get_title(): string {
		return esc_html__( 'Karasuno Board', 'karasuno-project-manager' );
	}

	/**
	 * Get widget panel icon.
	 *
	 * @return string
	 */
	public function get_icon(): string {
		return 'eicon-table';
	}

	/**
	 * Get category.
	 *
	 * @return array
	 */
	public function get_categories(): array {
		return [ 'karasuno-pm' ];
	}

	/**
	 * Register visual settings controls.
	 *
	 * @return void
	 */
	protected function register_controls(): void {
		$this->start_controls_section(
			'content_section',
			[
				'label' => esc_html__( 'Settings', 'karasuno-project-manager' ),
				'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
			]
		);

		$this->add_control(
			'board_id',
			[
				'label'   => esc_html__( 'Board ID', 'karasuno-project-manager' ),
				'type'    => \Elementor\Controls_Manager::NUMBER,
				'default' => 0,
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Render widget frontend.
	 *
	 * @return void
	 */
	protected function render(): void {
		$settings = $this->get_settings_for_display();
		$board_id = (int) $settings['board_id'];

		if ( $board_id <= 0 ) {
			echo '<p>' . esc_html__( 'Please select a valid Board ID.', 'karasuno-project-manager' ) . '</p>';
			return;
		}

		\Karasuno\ProjectManager\Plugin::instance()->container()->get( 'portal_assets_loader' )->enqueue();

		printf(
			'<div id="karasuno-portal-root" class="kpm-portal-scope" data-view="board" data-board-id="%d"></div>',
			$board_id
		);
	}
}

/**
 * Class ElementorDashboardWidget
 */
class ElementorDashboardWidget extends \Elementor\Widget_Base {
	/**
	 * Get widget name.
	 *
	 * @return string
	 */
	public function get_name(): string {
		return 'kpm_dashboard';
	}

	/**
	 * Get title.
	 *
	 * @return string
	 */
	public function get_title(): string {
		return esc_html__( 'Karasuno Dashboard', 'karasuno-project-manager' );
	}

	/**
	 * Get icon.
	 *
	 * @return string
	 */
	public function get_icon(): string {
		return 'eicon-folder';
	}

	/**
	 * Get categories.
	 *
	 * @return array
	 */
	public function get_categories(): array {
		return [ 'karasuno-pm' ];
	}

	/**
	 * Render.
	 *
	 * @return void
	 */
	protected function render(): void {
		\Karasuno\ProjectManager\Plugin::instance()->container()->get( 'portal_assets_loader' )->enqueue();
		echo '<div id="karasuno-portal-root" class="kpm-portal-scope" data-view="dashboard"></div>';
	}
}

/**
 * Class ElementorMyTasksWidget
 */
class ElementorMyTasksWidget extends \Elementor\Widget_Base {
	/**
	 * Get widget name.
	 *
	 * @return string
	 */
	public function get_name(): string {
		return 'kpm_my_tasks';
	}

	/**
	 * Get title.
	 *
	 * @return string
	 */
	public function get_title(): string {
		return esc_html__( 'Karasuno My Tasks', 'karasuno-project-manager' );
	}

	/**
	 * Get icon.
	 *
	 * @return string
	 */
	public function get_icon(): string {
		return 'eicon-document';
	}

	/**
	 * Get categories.
	 *
	 * @return array
	 */
	public function get_categories(): array {
		return [ 'karasuno-pm' ];
	}

	/**
	 * Render.
	 *
	 * @return void
	 */
	protected function render(): void {
		\Karasuno\ProjectManager\Plugin::instance()->container()->get( 'portal_assets_loader' )->enqueue();
		echo '<div id="karasuno-portal-root" class="kpm-portal-scope" data-view="my-tasks"></div>';
	}
}
