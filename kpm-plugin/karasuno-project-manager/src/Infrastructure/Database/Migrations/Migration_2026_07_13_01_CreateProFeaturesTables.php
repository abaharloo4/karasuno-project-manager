<?php
declare(strict_types=1);

namespace Karasuno\ProjectManager\Infrastructure\Database\Migrations;

defined( 'ABSPATH' ) || exit;

/**
 * Class Migration_2026_07_13_01_CreateProFeaturesTables
 *
 * Runs database schema creation for folders, custom fields, custom field values, and time logs.
 *
 * @package Karasuno\ProjectManager\Infrastructure\Database\Migrations
 */
class Migration_2026_07_13_01_CreateProFeaturesTables {
	/**
	 * Run migration.
	 *
	 * @return void
	 */
	public function up(): void {
		global $wpdb;

		$charset_collate = $wpdb->get_charset_collate();

		// 1. kpm_folders
		$table_folders = $wpdb->prefix . 'kpm_folders';
		$sql_folders   = "CREATE TABLE {$table_folders} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			title varchar(255) NOT NULL,
			created_by bigint(20) unsigned NOT NULL,
			created_at datetime DEFAULT NULL,
			PRIMARY KEY  (id),
			KEY created_by (created_by)
		) {$charset_collate};";

		// 2. kpm_custom_fields
		$table_fields = $wpdb->prefix . 'kpm_custom_fields';
		$sql_fields   = "CREATE TABLE {$table_fields} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			board_id bigint(20) unsigned NOT NULL,
			name varchar(255) NOT NULL,
			type varchar(50) NOT NULL DEFAULT 'text',
			options text DEFAULT NULL,
			position bigint(20) NOT NULL DEFAULT 0,
			PRIMARY KEY  (id),
			KEY board_id (board_id)
		) {$charset_collate};";

		// 3. kpm_custom_field_values
		$table_values = $wpdb->prefix . 'kpm_custom_field_values';
		$sql_values   = "CREATE TABLE {$table_values} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			task_id bigint(20) unsigned NOT NULL,
			field_id bigint(20) unsigned NOT NULL,
			value text DEFAULT NULL,
			PRIMARY KEY  (id),
			KEY task_id (task_id),
			KEY field_id (field_id)
		) {$charset_collate};";

		// 4. kpm_time_logs
		$table_timelogs = $wpdb->prefix . 'kpm_time_logs';
		$sql_timelogs   = "CREATE TABLE {$table_timelogs} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			task_id bigint(20) unsigned NOT NULL,
			user_id bigint(20) unsigned NOT NULL,
			start_time datetime DEFAULT NULL,
			end_time datetime DEFAULT NULL,
			duration int(11) NOT NULL DEFAULT 0,
			description text DEFAULT NULL,
			created_at datetime DEFAULT NULL,
			PRIMARY KEY  (id),
			KEY task_id (task_id),
			KEY user_id (user_id)
		) {$charset_collate};";

		dbDelta( $sql_folders );
		dbDelta( $sql_fields );
		dbDelta( $sql_values );
		dbDelta( $sql_timelogs );
	}
}
