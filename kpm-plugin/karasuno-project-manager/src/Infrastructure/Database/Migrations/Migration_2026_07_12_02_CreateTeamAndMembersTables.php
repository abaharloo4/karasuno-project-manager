<?php
declare(strict_types=1);

namespace Karasuno\ProjectManager\Infrastructure\Database\Migrations;

defined( 'ABSPATH' ) || exit;

/**
 * Class Migration_2026_07_12_02_CreateTeamAndMembersTables
 *
 * Runs database schema creation for board members and task members tables.
 *
 * @package Karasuno\ProjectManager\Infrastructure\Database\Migrations
 */
class Migration_2026_07_12_02_CreateTeamAndMembersTables {
	/**
	 * Run migration.
	 *
	 * @return void
	 */
	public function up(): void {
		global $wpdb;

		$charset_collate = $wpdb->get_charset_collate();

		// 1. kpm_board_members
		$table_board_members = $wpdb->prefix . 'kpm_board_members';
		$sql_board_members   = "CREATE TABLE {$table_board_members} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			board_id bigint(20) unsigned NOT NULL,
			user_id bigint(20) unsigned NOT NULL,
			role varchar(50) NOT NULL DEFAULT 'member',
			created_at datetime DEFAULT NULL,
			updated_at datetime DEFAULT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY board_user (board_id,user_id),
			KEY board_id (board_id),
			KEY user_id (user_id)
		) {$charset_collate};";

		// 2. kpm_task_members
		$table_task_members = $wpdb->prefix . 'kpm_task_members';
		$sql_task_members   = "CREATE TABLE {$table_task_members} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			task_id bigint(20) unsigned NOT NULL,
			user_id bigint(20) unsigned NOT NULL,
			role varchar(50) NOT NULL DEFAULT 'assignee',
			created_at datetime DEFAULT NULL,
			updated_at datetime DEFAULT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY task_user_role (task_id,user_id,role),
			KEY task_id (task_id),
			KEY user_id (user_id)
		) {$charset_collate};";

		dbDelta( $sql_board_members );
		dbDelta( $sql_task_members );
	}
}
