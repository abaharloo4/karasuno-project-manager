<?php

/**
 * @var $app KarasunoProjectManagerPro\App\Core\Application
 */

use KarasunoProjectManagerPro\App\Hooks\Handlers\DataExporter;
use KarasunoProjectManagerPro\App\Hooks\Handlers\InvitationHandler;
use KarasunoProjectManagerPro\App\Hooks\Handlers\ProScheduleHandler;

// Ensure $app is available
if (!isset($app) || !$app) {
    return;
}

(new \KarasunoProjectManagerPro\App\Hooks\Handlers\FrontendRenderer())->register();
(new \KarasunoProjectManagerPro\App\Hooks\Handlers\SingleBoardShortCodeHandler())->register();

$app->addAction('admin_post_myform', 'InvitationHandler@processInvitation', 10, 0);
$app->addAction('admin_post_nopriv_myform', 'InvitationHandler@processInvitation', 10, 0);
$app->addAction('wp_ajax_karasuno_project_manager_export_timesheet', 'KarasunoProjectManagerPro\App\Hooks\Handlers\DataExporter@exportTimeSheet', 10, 0);

/* 
 * Begin Webhook Related Actions
 */

(new \KarasunoProjectManagerPro\App\Hooks\Handlers\OutWebhookHandler())->ListenWebhookActions();

$app->addAction('karasuno_project_manager/async_task_created_webhook', 'OutWebhookHandler@handleWebhookRequest', 10, 3);
$app->addAction('karasuno_project_manager/async_task_completed_webhook', 'OutWebhookHandler@handleWebhookRequest', 10, 3);
$app->addAction('karasuno_project_manager/async_task_stage_updated_webhook', 'OutWebhookHandler@handleWebhookRequest', 10, 3);
$app->addAction('karasuno_project_manager/async_comment_created_webhook', 'OutWebhookHandler@handleWebhookRequest', 10, 3);
$app->addAction('karasuno_project_manager/async_task_assignee_added_webhook', 'OutWebhookHandler@handleWebhookRequest', 10, 3);
$app->addAction('karasuno_project_manager/async_task_archived_webhook', 'OutWebhookHandler@handleWebhookRequest', 10, 3);

/*
 *  End Webhook Related Actions
 */

$app->addAction('karasuno_project_manager/five_minutes_scheduler', [ProScheduleHandler::class, 'fiveMinutesScheduler'], 10, 0);
$app->addAction('karasuno_project_manager/hourly_scheduler', 'ProScheduleHandler@hourlyScheduler', 10, 0);
$app->addAction('karasuno_project_manager/daily_scheduler', 'ProScheduleHandler@dailyScheduler', 10, 0);
$app->addAction('karasuno_project_manager/daily_task_reminder', 'ProScheduleHandler@dailyTaskSummaryMail', 10, 0);
// Fluent Roadmap installation action has been removed
$app->addFilter('karasuno_project_manager/repeat_task', 'KarasunoProjectManagerPro\App\Hooks\Handlers\ProTaskHandler@repeatTask', 10, 1);
$app->addAction('karasuno_project_manager/repeat_task_scheduler', 'KarasunoProjectManagerPro\App\Hooks\Handlers\ProScheduleHandler@repeatTasks', 10, 0);
$app->addAction('karasuno_project_manager/recurring_task_disabled', 'KarasunoProjectManagerPro\App\Hooks\Handlers\ProScheduleHandler@clearRepeatTaskScheduler', 10, 0);

$app->addAction('karasuno_project_manager/task_reminder_scheduler_for_rest', [ProScheduleHandler::class, 'processTaskReminders'], 10, 0);

$app->addAction('wp_ajax_karasuno_project_manager_export_csv', 'KarasunoProjectManagerPro\App\Hooks\Handlers\DataExporter@exportBoardInCsv', 10, 0);
$app->addAction('wp_ajax_karasuno_project_manager_export_csv_file_download', 'KarasunoProjectManagerPro\App\Hooks\Handlers\DataExporter@downloadBoardCsvFile', 10, 0);
$app->addAction('wp_ajax_karasuno_project_manager_export_csv_status', [DataExporter::class, 'exportCsvStatus']);
$app->addAction('karasuno_project_manager_prepare_csv_export_file', [DataExporter::class, 'prepareCsvExportFile'], 10, 4);

$app->addAction('karasuno_project_manager/send_invitation', [InvitationHandler::class, 'sendInvitationViaEmail'], 10, 3);


$app->addAction('wp_ajax_karasuno_project_manager_export_json', 'KarasunoProjectManagerPro\App\Hooks\Handlers\DataExporter@exportBoardInJson', 10, 0);
$app->addAction('wp_ajax_karasuno_project_manager_export_json_file_download', 'KarasunoProjectManagerPro\App\Hooks\Handlers\DataExporter@downloadBoardJsonFile', 10, 0);
$app->addAction('wp_ajax_karasuno_project_manager_export_json_status', [DataExporter::class, 'exportJsonStatus']);
$app->addAction('karasuno_project_manager/prepare_json_export_file', [DataExporter::class, 'prepareJsonExportFile'], 10, 4);

$app->addAction('karasuno_project_manager/task_moved_update_time_tracking', 'KarasunoProjectManagerPro\App\Hooks\Handlers\ProTaskHandler@handleTaskBoardMoveAndUpdateTimeTracking', 10, 1);

/*
 * IMPORTANT
 * External Pages Handler
 * Each Request must have kpm=1 as a query parameter, then the plugin will handle the request.
 */

if(isset($_GET['kpm']) && $_GET['kpm'] == 1) {

    // For viewing attachment
    if(isset($_GET['kpm_attachment'])) {
        add_action('init', function() {
            (new \KarasunoProjectManagerPro\App\Hooks\Handlers\ExternalPages())->view_attachment();
        });
    }

    // Form page for invited user to join the board
    if(isset($_GET['invitation']) && $_GET['invitation'] == 'board') {
        add_action('init', function () {
            (new \KarasunoProjectManagerPro\App\Hooks\Handlers\ExternalPages())->boardMemberInvitation();
        });
    }
}

