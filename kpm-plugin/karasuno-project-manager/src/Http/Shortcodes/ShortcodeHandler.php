<?php
declare(strict_types=1);

namespace Karasuno\ProjectManager\Http\Shortcodes;

use Karasuno\ProjectManager\Plugin;

defined( 'ABSPATH' ) || exit;

/**
 * Class ShortcodeHandler
 *
 * Registers shortcodes used to embed board dashboard, specific board, or My Tasks on frontend.
 *
 * @package Karasuno\ProjectManager\Http\Shortcodes
 */
class ShortcodeHandler {
	/**
	 * Register shortcodes.
	 *
	 * @return void
	 */
	public function register(): void {
		add_shortcode( 'karasuno_board', [ $this, 'renderBoard' ] );
		add_shortcode( 'karasuno_dashboard', [ $this, 'renderDashboard' ] );
		add_shortcode( 'karasuno_my_tasks', [ $this, 'renderMyTasks' ] );
	}

	/**
	 * [karasuno_board id="X"]
	 *
	 * @param array|string $atts Attributes.
	 * @return string HTML output.
	 */
	public function renderBoard( $atts ): string {
		$args = shortcode_atts(
			[
				'id' => 0,
			],
			$atts
		);

		$board_id = (int) $args['id'];
		if ( $board_id <= 0 ) {
			return '<p>' . esc_html__( 'Invalid Board ID.', 'karasuno-project-manager' ) . '</p>';
		}

		$this->enqueueAssets();

		return sprintf(
			'<div id="karasuno-portal-root" class="kpm-portal-scope kpm-portal-fullscreen" data-view="board" data-board-id="%d" data-rest-url="%s" data-nonce="%s"></div>',
			$board_id,
			esc_attr( get_rest_url() ),
			esc_attr( wp_create_nonce( 'wp_rest' ) )
		);
	}

	/**
	 * [karasuno_dashboard]
	 *
	 * @return string HTML output.
	 */
	public function renderDashboard(): string {
		$this->enqueueAssets();
		return sprintf(
			'<div id="karasuno-portal-root" class="kpm-portal-scope kpm-portal-fullscreen" data-view="dashboard" data-rest-url="%s" data-nonce="%s"></div>',
			esc_attr( get_rest_url() ),
			esc_attr( wp_create_nonce( 'wp_rest' ) )
		);
	}

	/**
	 * [karasuno_my_tasks]
	 *
	 * @return string HTML output.
	 */
	public function renderMyTasks(): string {
		$this->enqueueAssets();
		return sprintf(
			'<div id="karasuno-portal-root" class="kpm-portal-scope kpm-portal-fullscreen" data-view="my-tasks" data-rest-url="%s" data-nonce="%s"></div>',
			esc_attr( get_rest_url() ),
			esc_attr( wp_create_nonce( 'wp_rest' ) )
		);
	}



	/**
	 * Trigger enqueuer.
	 *
	 * @return void
	 */
	protected function enqueueAssets(): void {
		$loader = Plugin::instance()->container()->get( 'portal_assets_loader' );
		$loader->enqueue();
	}
}
