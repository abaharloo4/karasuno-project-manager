<?php
declare(strict_types=1);

namespace Karasuno\ProjectManager\Infrastructure\Database\Migrations;

defined( 'ABSPATH' ) || exit;

/**
 * Class Migration_2026_07_12_03_CreateCollaborationAndViewsTables
 *
 * Runs database schema creation for comments, activity logs, notifications, and recurring task schedules.
 *
 * @package Karasuno\ProjectManager\Infrastructure\Database\Migrations
 */
class Migration_2026_07_12_03_CreateCollaborationAndViewsTables {
	/**
	 * Run migration.
	 *
	 * @return void
	 */
	public function up(): void {
		global $wpdb;

		$charset_collate = $wpdb->get_charset_collate();

		// 1. kpm_comments
		$table_comments = $wpdb->prefix . 'kpm_comments';
		$sql_comments   = "CREATE TABLE {$table_comments} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			task_id bigint(20) unsigned NOT NULL,
			user_id bigint(20) unsigned NOT NULL,
			content text NOT NULL,
			created_at datetime DEFAULT NULL,
			updated_at datetime DEFAULT NULL,
			PRIMARY KEY  (id),
			KEY task_id (task_id),
			KEY user_id (user_id)
		) {$charset_collate};";

		// 2. kpm_activity_log
		$table_activity = $wpdb->prefix . 'kpm_activity_log';
		$sql_activity   = "CREATE TABLE {$table_activity} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			board_id bigint(20) unsigned NOT NULL,
			task_id bigint(20) unsigned DEFAULT NULL,
			user_id bigint(20) unsigned NOT NULL,
			action varchar(100) NOT NULL,
			details text DEFAULT NULL,
			created_at datetime DEFAULT NULL,
			PRIMARY KEY  (id),
			KEY board_id (board_id),
			KEY task_id (task_id)
		) {$charset_collate};";

		// 3. kpm_notifications
		$table_notif = $wpdb->prefix . 'kpm_notifications';
		$sql_notif   = "CREATE TABLE {$table_notif} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			user_id bigint(20) unsigned NOT NULL,
			sender_id bigint(20) unsigned NOT NULL,
			type varchar(50) NOT NULL,
			details text DEFAULT NULL,
			is_read tinyint(1) NOT NULL DEFAULT '0',
			created_at datetime DEFAULT NULL,
			PRIMARY KEY  (id),
			KEY user_id (user_id),
			KEY is_read (is_read)
		) {$charset_collate};";

		// 4. kpm_recurring_rules
		$table_recurring = $wpdb->prefix . 'kpm_recurring_rules';
		$sql_recurring   = "CREATE TABLE {$table_recurring} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			task_id bigint(20) unsigned NOT NULL,
			frequency varchar(50) NOT NULL DEFAULT 'weekly',
			interval_val int(11) NOT NULL DEFAULT '1',
			days_of_week varchar(100) DEFAULT NULL,
			end_date datetime DEFAULT NULL,
			next_run_at datetime DEFAULT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY task_id (task_id)
		) {$charset_collate};";

		dbDelta( $sql_comments );
		dbDelta( $sql_activity );
		dbDelta( $sql_notif );
		dbDelta( $sql_recurring );
	}
}
