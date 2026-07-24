<?php
declare(strict_types=1);

namespace Karasuno\ProjectManager\Infrastructure\Database\Migrations;

defined( 'ABSPATH' ) || exit;

/**
 * Class Migration_2026_07_12_01_CreateBaseTables
 *
 * Runs database schema creation for boards, stages, tasks, labels, and task-labels tables.
 *
 * @package Karasuno\ProjectManager\Infrastructure\Database\Migrations
 */
class Migration_2026_07_12_01_CreateBaseTables {
	/**
	 * Run migration.
	 *
	 * @return void
	 */
	public function up(): void {
		global $wpdb;

		$charset_collate = $wpdb->get_charset_collate();

		// 1. kpm_boards
		$table_boards = $wpdb->prefix . 'kpm_boards';
		$sql_boards   = "CREATE TABLE {$table_boards} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			title varchar(255) NOT NULL,
			description text DEFAULT NULL,
			type varchar(50) NOT NULL DEFAULT 'to-do',
			currency varchar(10) DEFAULT NULL,
			background varchar(255) DEFAULT NULL,
			settings text DEFAULT NULL,
			folder_id bigint(20) unsigned DEFAULT NULL,
			created_by bigint(20) unsigned NOT NULL,
			archived_at datetime DEFAULT NULL,
			is_pinned tinyint(1) NOT NULL DEFAULT 0,
			position bigint(20) NOT NULL DEFAULT 0,
			created_at datetime DEFAULT NULL,
			updated_at datetime DEFAULT NULL,
			PRIMARY KEY  (id),
			KEY folder_id (folder_id),
			KEY created_by (created_by)
		) {$charset_collate};";

		// 2. kpm_stages
		$table_stages = $wpdb->prefix . 'kpm_stages';
		$sql_stages   = "CREATE TABLE {$table_stages} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			board_id bigint(20) unsigned NOT NULL,
			title varchar(255) NOT NULL,
			color varchar(50) DEFAULT NULL,
			position bigint(20) NOT NULL DEFAULT 0,
			is_default tinyint(1) NOT NULL DEFAULT 0,
			wip_limit int(11) DEFAULT NULL,
			background varchar(255) DEFAULT NULL,
			created_at datetime DEFAULT NULL,
			updated_at datetime DEFAULT NULL,
			PRIMARY KEY  (id),
			KEY board_id (board_id)
		) {$charset_collate};";

		// 3. kpm_tasks
		$table_tasks = $wpdb->prefix . 'kpm_tasks';
		$sql_tasks   = "CREATE TABLE {$table_tasks} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			title varchar(255) NOT NULL,
			slug varchar(255) NOT NULL,
			board_id bigint(20) unsigned NOT NULL,
			stage_id bigint(20) unsigned NOT NULL,
			parent_id bigint(20) unsigned DEFAULT NULL,
			subtask_group_id bigint(20) unsigned DEFAULT NULL,
			type varchar(50) NOT NULL DEFAULT 'task',
			priority varchar(50) NOT NULL DEFAULT 'medium',
			status varchar(50) NOT NULL DEFAULT 'open',
			due_at datetime DEFAULT NULL,
			started_at datetime DEFAULT NULL,
			remind_at datetime DEFAULT NULL,
			reminder_type varchar(50) DEFAULT NULL,
			position bigint(20) NOT NULL DEFAULT 0,
			description text DEFAULT NULL,
			crm_contact_id bigint(20) unsigned DEFAULT NULL,
			source varchar(100) DEFAULT NULL,
			settings text DEFAULT NULL,
			archived_at datetime DEFAULT NULL,
			created_by bigint(20) unsigned NOT NULL,
			created_at datetime DEFAULT NULL,
			updated_at datetime DEFAULT NULL,
			PRIMARY KEY  (id),
			KEY board_id (board_id),
			KEY stage_id (stage_id),
			KEY parent_id (parent_id),
			KEY subtask_group_id (subtask_group_id)
		) {$charset_collate};";

		// 4. kpm_labels
		$table_labels = $wpdb->prefix . 'kpm_labels';
		$sql_labels   = "CREATE TABLE {$table_labels} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			board_id bigint(20) unsigned NOT NULL,
			title varchar(255) NOT NULL,
			color varchar(50) NOT NULL,
			created_at datetime DEFAULT NULL,
			updated_at datetime DEFAULT NULL,
			PRIMARY KEY  (id),
			KEY board_id (board_id)
		) {$charset_collate};";

		// 5. kpm_task_labels
		$table_task_labels = $wpdb->prefix . 'kpm_task_labels';
		$sql_task_labels   = "CREATE TABLE {$table_task_labels} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			task_id bigint(20) unsigned NOT NULL,
			label_id bigint(20) unsigned NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY task_label (task_id,label_id),
			KEY task_id (task_id),
			KEY label_id (label_id)
		) {$charset_collate};";

		dbDelta( $sql_boards );
		dbDelta( $sql_stages );
		dbDelta( $sql_tasks );
		dbDelta( $sql_labels );
		dbDelta( $sql_task_labels );
	}
}
