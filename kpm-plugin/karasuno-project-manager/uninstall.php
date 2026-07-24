<?php
/**
 * Fired when the plugin is uninstalled.
 */

// If uninstall not called from WordPress, exit.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// Clean up plugin options
delete_option( 'kpm_db_version' );
delete_option( 'kpm_license_key' );
delete_option( 'kpm_settings' );

// Clean up custom tables
global $wpdb;
$tables = array(
	'kpm_boards',
	'kpm_stages',
	'kpm_tasks',
	'kpm_labels',
	'kpm_task_labels',
	'kpm_comments',
	'kpm_comment_mentions',
	'kpm_attachments',
	'kpm_activities',
	'kpm_notifications',
	'kpm_task_members',
	'kpm_subtask_groups',
	'kpm_board_members',
	'kpm_folders',
	'kpm_folder_boards',
	'kpm_custom_fields',
	'kpm_custom_field_values',
	'kpm_time_tracks',
	'kpm_webhooks',
	'kpm_task_templates',
	'kpm_stage_templates',
	'kpm_api_keys',
	'kpm_task_repeat_meta',
	'kpm_settings',
	'kpm_user_preferences',
);

foreach ( $tables as $table ) {
	$table_name = $wpdb->prefix . $table;
	$wpdb->query( "DROP TABLE IF EXISTS {$table_name}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
}
