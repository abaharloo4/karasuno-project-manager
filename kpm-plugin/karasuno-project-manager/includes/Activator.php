<?php
declare(strict_types=1);

namespace Karasuno\ProjectManager;

defined( 'ABSPATH' ) || exit;

/**
 * Class Activator
 *
 * Runs code during plugin activation hook (e.g., executing migrations).
 *
 * @package Karasuno\ProjectManager
 */
class Activator {
	/**
	 * Run tasks during activation (such as running migrations).
	 *
	 * @return void
	 */
	public static function activate(): void {
		// Run database migrations
		$migrator = new \Karasuno\ProjectManager\Infrastructure\Database\Migrator();
		$migrator->run();

		// Set default options if they don't exist
		if ( false === get_option( 'kpm_settings' ) ) {
			update_option(
				'kpm_settings',
				array(
					'default_lang' => 'fa',
					'timezone'     => 'Asia/Tehran',
				)
			);
		}

		// Schedule WP-Cron event
		if ( ! wp_next_scheduled( 'karasuno/cron_hourly_event' ) ) {
			wp_schedule_event( time(), 'hourly', 'karasuno/cron_hourly_event' );
		}
	}
}
