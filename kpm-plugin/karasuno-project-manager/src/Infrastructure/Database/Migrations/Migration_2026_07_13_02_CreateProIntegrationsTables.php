<?php
declare(strict_types=1);

namespace Karasuno\ProjectManager\Infrastructure\Database\Migrations;

defined( 'ABSPATH' ) || exit;

/**
 * Class Migration_2026_07_13_02_CreateProIntegrationsTables
 *
 * Runs database schema creation for webhook integration subscriptions.
 *
 * @package Karasuno\ProjectManager\Infrastructure\Database\Migrations
 */
class Migration_2026_07_13_02_CreateProIntegrationsTables {
	/**
	 * Run migration.
	 *
	 * @return void
	 */
	public function up(): void {
		global $wpdb;

		$charset_collate = $wpdb->get_charset_collate();

		// 1. kpm_webhooks
		$table_webhooks = $wpdb->prefix . 'kpm_webhooks';
		$sql_webhooks   = "CREATE TABLE {$table_webhooks} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			board_id bigint(20) unsigned NOT NULL,
			name varchar(255) NOT NULL,
			url varchar(255) NOT NULL,
			secret varchar(100) NOT NULL,
			events varchar(255) NOT NULL,
			is_active tinyint(1) NOT NULL DEFAULT 1,
			created_at datetime DEFAULT NULL,
			PRIMARY KEY  (id),
			KEY board_id (board_id)
		) {$charset_collate};";

		dbDelta( $sql_webhooks );
	}
}
