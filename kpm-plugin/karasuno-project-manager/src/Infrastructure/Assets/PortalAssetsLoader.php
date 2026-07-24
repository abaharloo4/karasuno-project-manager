<?php
declare(strict_types=1);

namespace Karasuno\ProjectManager\Infrastructure\Assets;

use Karasuno\ProjectManager\Plugin;

defined( 'ABSPATH' ) || exit;

/**
 * Class PortalAssetsLoader
 *
 * Checks context to conditionally load Vite-compiled portal JS/CSS assets on frontend pages.
 *
 * @package Karasuno\ProjectManager\Infrastructure\Assets
 */
class PortalAssetsLoader {
	/**
	 * Track if assets have been enqueued.
	 *
	 * @var bool
	 */
	protected bool $enqueued = false;

	/**
	 * Register actions.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'wp_enqueue_scripts', [ $this, 'maybeEnqueuePortal' ] );
	}

	/**
	 * Conditional enqueue hook.
	 *
	 * @return void
	 */
	public function maybeEnqueuePortal(): void {
		global $post;

		$has_shortcode = false;
		if ( is_a( $post, 'WP_Post' ) ) {
			if (
				has_shortcode( $post->post_content, 'karasuno_board' ) ||
				has_shortcode( $post->post_content, 'karasuno_dashboard' ) ||
				has_shortcode( $post->post_content, 'karasuno_my_tasks' )
			) {
				$has_shortcode = true;
			}
		}

		if ( $has_shortcode ) {
			$this->enqueue();
		}
	}

	/**
	 * Perform enqueue.
	 *
	 * @return void
	 */
	public function enqueue(): void {
		if ( $this->enqueued ) {
			return;
		}

		$loader = Plugin::instance()->container()->get( 'assets_loader' );
		$loader->enqueue( 'portal' );

		$this->enqueued = true;
	}
}
