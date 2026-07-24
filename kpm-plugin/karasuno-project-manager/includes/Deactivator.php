<?php
declare(strict_types=1);

namespace Karasuno\ProjectManager;

defined( 'ABSPATH' ) || exit;

/**
 * Class Deactivator
 *
 * Runs code during deactivation hook.
 *
 * @package Karasuno\ProjectManager
 */
class Deactivator {
	/**
	 * Run tasks during deactivation.
	 *
	 * @return void
	 */
	public static function deactivate(): void {
		wp_clear_scheduled_hook( 'karasuno/cron_hourly_event' );
		flush_rewrite_rules();
	}
}
