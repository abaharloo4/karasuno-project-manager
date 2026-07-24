<?php
//if accessed directly exit
if(!defined( 'ABSPATH' ))  exit;

// Start output buffering to prevent any output before namespace declarations
if (!ob_get_level()) {
    ob_start();
}

/**
 * All registered filter's handlers should be in app\Hooks\Handlers,
 * addFilter is similar to add_filter and addCustomFilter is just a
 * wrapper over add_filter which will add a prefix to the hook name
 * using the plugin slug to make it unique in all WordPress plugins,
 * ex: $app->addCustomFilter('foo', ['FooHandler', 'handleFoo']) is
 * equivalent to add_filter('slug-foo', ['FooHandler', 'handleFoo']).
 */

/**
 * @var $app KarasunoProjectManager\Framework\Foundation\Application
 */
$app->addCustomFilter('ajax_options_task_assignees', karasuno_project_manager_lazy_handler_string('TaskHandler@searchAssignees'), 10, 3);
$app->addCustomFilter('ajax_options_non_board_wordpress_users', karasuno_project_manager_lazy_handler_string('TaskHandler@searchNonBoardWordpressUsers'), 10, 3);
$app->addCustomFilter('ajax_options_crm_contacts', karasuno_project_manager_lazy_handler_string('TaskHandler@searchContact'), 10, 3);
$app->addCustomFilter('task_attachment_file_upload', karasuno_project_manager_lazy_handler_string('FileHandler@handleUpload'), 10, 1);
$app->addCustomFilter('wp_editor_media_file_upload', karasuno_project_manager_lazy_handler_string('FileHandler@handleMediaFileUpload'), 10, 1);