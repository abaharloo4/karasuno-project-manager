<?php
declare(strict_types=1);

namespace Karasuno\ProjectManager\Infrastructure\Database;

defined( 'ABSPATH' ) || exit;

/**
 * Class Migrator
 *
 * Scans the database migrations directory and runs pending migrations based on the installed version.
 *
 * @package Karasuno\ProjectManager\Infrastructure\Database
 */
class Migrator {
	/**
	 * Run migrations that have not run yet.
	 *
	 * @return void
	 */
	public function run(): void {
		$current_version = (int) get_option( 'kpm_db_version', 0 );
		$migrations_dir  = KPM_PLUGIN_DIR . 'src/Infrastructure/Database/Migrations';

		if ( ! is_dir( $migrations_dir ) ) {
			return;
		}

		$files = glob( $migrations_dir . '/Migration_*.php' );
		if ( ! $files ) {
			return;
		}

		// Sort migration files chronologically
		sort( $files );

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$new_version = $current_version;

		foreach ( $files as $file ) {
			$filename = basename( $file, '.php' );

			// Expected format: Migration_YYYY_MM_DD_SS_Description
			// Example: Migration_2026_07_12_01_CreateBaseTables => version 2026071201
			if ( preg_match( '/Migration_(\d{4})_(\d{2})_(\d{2})_(\d{2})_/', $filename, $matches ) ) {
				$migration_version = (int) ( $matches[1] . $matches[2] . $matches[3] . $matches[4] );
			} else {
				continue;
			}

			if ( $migration_version > $current_version ) {
				require_once $file;

				$class_name = '\\Karasuno\\ProjectManager\\Infrastructure\\Database\\Migrations\\' . $filename;

				if ( class_exists( $class_name ) ) {
					$instance = new $class_name();
					if ( method_exists( $instance, 'up' ) ) {
						$instance->up();
					}
				}

				$new_version = $migration_version;
			}
		}

		if ( $new_version > $current_version ) {
			update_option( 'kpm_db_version', $new_version );
		}
	}
}
