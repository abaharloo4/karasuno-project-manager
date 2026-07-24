<?php
//if accessed directly exit
if (!defined('ABSPATH')) {
    exit;
}

/**
 * All registered action's handlers should be in app\Hooks\Handlers,
 * addAction is similar to add_action and addCustomAction is just a
 * wrapper over add_action which will add a prefix to the hook name
 * using the plugin slug to make it unique in all WordPress plugins,
 * ex: $app->addCustomAction('foo', ['FooHandler', 'handleFoo']) is
 * equivalent to add_action('slug-foo', ['FooHandler', 'handleFoo']).
 */

/**
 * @var $app KarasunoProjectManager\Framework\Foundation\Application
 */

/**
 * Helper function to create lazy-loaded handler closures
 * This prevents early class loading that causes namespace declaration errors
 */
if (!function_exists('karasuno_project_manager_lazy_handler')) {
    function karasuno_project_manager_lazy_handler($className, $methodName) {
        return function(...$args) use ($className, $methodName) {
            // Get application instance to use container for dependency injection
            $app = \KarasunoProjectManager\App\App::getInstance();
            
            // Use string class name to avoid early class loading
            $classString = is_string($className) ? $className : (is_object($className) ? get_class($className) : (string)$className);
            
            // Try to resolve from container first (supports dependency injection)
            try {
                $handler = $app->make($classString);
            } catch (\Exception $e) {
                // If container can't resolve (e.g., no dependencies), create directly
                $handler = new $classString();
            } catch (\Throwable $e) {
                // If container can't resolve (e.g., no dependencies), create directly
                $handler = new $classString();
            }
            
            return call_user_func_array([$handler, $methodName], $args);
        };
    }
}

/**
 * Helper function to convert handler string format to lazy-loaded closure
 * Converts 'Handler@method' format to lazy-loaded closure
 */
if (!function_exists('karasuno_project_manager_lazy_handler_string')) {
    function karasuno_project_manager_lazy_handler_string($handlerString, $handlerNamespace = 'KarasunoProjectManager\\App\\Hooks\\Handlers\\') {
        if (strpos($handlerString, '@') === false) {
            return $handlerString; // Not in Handler@method format, return as is
        }
        
        list($handlerClass, $method) = explode('@', $handlerString, 2);
        
        // Check if class name has namespace
        if (strpos($handlerClass, '\\') === false) {
            $fullClassName = $handlerNamespace . $handlerClass;
        } else {
            $fullClassName = $handlerClass;
        }
        
        return karasuno_project_manager_lazy_handler($fullClassName, $method);
    }
}

// Register AdminMenuHandler using class name string to avoid early loading
add_action('plugins_loaded', function() {
    (new \KarasunoProjectManager\App\Hooks\Handlers\AdminMenuHandler())->register();
}, 5);

// Use lazy loading for ActivityHandler to prevent early class loading
// Using string class names instead of ::class to avoid early class resolution
$activityHandlerClass = 'KarasunoProjectManager\App\Hooks\Handlers\ActivityHandler';

//$app->addCustomAction('task_prop_changed', karasuno_project_manager_lazy_handler($activityHandlerClass, 'logActivity'), 10, 3);
$app->addCustomAction('task_board_changed', karasuno_project_manager_lazy_handler($activityHandlerClass, 'logMoveTaskToAnotherBoardActivity'), 10, 2);
$app->addCustomAction('task_due_date_changed', karasuno_project_manager_lazy_handler($activityHandlerClass, 'logDueDateActivity'), 10, 2);
$app->addCustomAction('task_due_date_removed', karasuno_project_manager_lazy_handler($activityHandlerClass, 'logDueDateRemoveActivity'), 10, 1);
$app->addCustomAction('task_start_date_changed', karasuno_project_manager_lazy_handler($activityHandlerClass, 'logStartDateActivity'), 10, 2);

$app->addCustomAction('task_priority_changed', karasuno_project_manager_lazy_handler($activityHandlerClass, 'logPriorityChangeActivity'), 10, 2);
$app->addCustomAction('comment_created', karasuno_project_manager_lazy_handler($activityHandlerClass, 'logCommentCreateActivity'), 10, 1);
$app->addCustomAction('comment_updated', karasuno_project_manager_lazy_handler($activityHandlerClass, 'logCommentUpdateActivity'), 10, 2);
$app->addCustomAction('comment_deleted', karasuno_project_manager_lazy_handler($activityHandlerClass, 'logCommentDeleteActivity'), 10, 1);
$app->addCustomAction('subtask_added', karasuno_project_manager_lazy_handler($activityHandlerClass, 'logSubtaskAddedActivity'), 10, 2);
$app->addCustomAction('subtask_cloned', karasuno_project_manager_lazy_handler($activityHandlerClass, 'logSubtaskCloneActivity'), 10, 2);
$app->addCustomAction('subtask_group_created', karasuno_project_manager_lazy_handler($activityHandlerClass, 'logSubtaskGroupAddedActivity'), 10, 2);
$app->addCustomAction('subtask_deleted_activity', karasuno_project_manager_lazy_handler($activityHandlerClass, 'logSubtaskDeletedActivity'), 10, 2);
$app->addCustomAction('subtask_group_deleted_activity', karasuno_project_manager_lazy_handler($activityHandlerClass, 'logSubtaskGroupDeletedActivity'), 10, 2);
$app->addCustomAction('subtask_group_title_updated', karasuno_project_manager_lazy_handler($activityHandlerClass, 'logSubtaskGroupTitleUpdatedActivity'), 10, 2);
$app->addCustomAction('task_completed_activity', karasuno_project_manager_lazy_handler($activityHandlerClass, 'logTaskCompletedOrReopenActivity'), 10, 2);
$app->addCustomAction('task_stage_updated', karasuno_project_manager_lazy_handler($activityHandlerClass, 'logTaskStageUpdatedActivity'), 10, 2);
$app->addCustomAction('task_assignee_added', karasuno_project_manager_lazy_handler($activityHandlerClass, 'logAssigneeAddedActivity'), 10, 2);
$app->addCustomAction('task_assignee_removed', karasuno_project_manager_lazy_handler($activityHandlerClass, 'logAssigneeRemovedActivity'), 10, 2);
$app->addCustomAction('task_added_from_fluent_form', karasuno_project_manager_lazy_handler($activityHandlerClass, 'taskAddedFromFluentForms'), 10, 1);
$app->addCustomAction('repeat_task_created', karasuno_project_manager_lazy_handler($activityHandlerClass, 'logRepeatTaskCreatedActivity'), 10, 2);
$app->addCustomAction('repeat_task_set', karasuno_project_manager_lazy_handler($activityHandlerClass, 'logRepeatTaskSet'), 10, 1);
$app->addCustomAction('repeat_task_updated', karasuno_project_manager_lazy_handler($activityHandlerClass, 'logRepeatTaskUpdated'), 10, 1);
$app->addCustomAction('task_created', karasuno_project_manager_lazy_handler($activityHandlerClass, 'logTaskCreationActivity'), 10, 1);
$app->addCustomAction('task_content_updated', karasuno_project_manager_lazy_handler($activityHandlerClass, 'logTaskContentUpdatedActivity'), 10, 3);
$app->addCustomAction('task_deleted', karasuno_project_manager_lazy_handler_string('TaskHandler@taskDeleted'), 10, 1);
$app->addCustomAction('task_archived', karasuno_project_manager_lazy_handler($activityHandlerClass, 'taskArchived'), 10, 1);
//$app->addCustomAction('task_custom_field_changed', karasuno_project_manager_lazy_handler($activityHandlerClass, 'logCustomFieldActivity'), 10, 5); // commented for now, will implement later

$app->addCustomAction('board_created', karasuno_project_manager_lazy_handler_string('BoardHandler@boardCreated'), 10, 1);
$app->addCustomAction('before_board_deleted', karasuno_project_manager_lazy_handler_string('BoardHandler@beforeBoardDeleted'), 10, 2);
$app->addCustomAction('board_deleted', karasuno_project_manager_lazy_handler_string('BoardHandler@boardDeleted'), 10, 1);
$app->addCustomAction('board_updated', karasuno_project_manager_lazy_handler_string('BoardHandler@boardUpdated'), 10, 2);
$app->addCustomAction('stage_updated', karasuno_project_manager_lazy_handler_string('BoardHandler@boardStageUpdated'), 10, 3);
$app->addCustomAction('board_stage_moved', karasuno_project_manager_lazy_handler_string('BoardHandler@boardStageMoved'), 10, 2);
$app->addCustomAction('board_stage_added', karasuno_project_manager_lazy_handler_string('BoardHandler@boardStageAdded'), 10, 2);
$app->addCustomAction('stage_deleted', karasuno_project_manager_lazy_handler_string('BoardHandler@boardStageDeleted'), 10, 2);
$app->addCustomAction('stage_archived', karasuno_project_manager_lazy_handler_string('BoardHandler@boardStageArchived'), 10, 2);
$app->addCustomAction('board_stage_restored', karasuno_project_manager_lazy_handler_string('BoardHandler@boardArchivedStageRestore'), 10, 2);
$app->addCustomAction('task_created', karasuno_project_manager_lazy_handler_string('BoardHandler@taskCreatedOnBoard'), 10, 1);
$app->addCustomAction('before_task_deleted', karasuno_project_manager_lazy_handler_string('BoardHandler@beforeTaskDeleted'), 10, 2);
$app->addCustomAction('task_deleted', karasuno_project_manager_lazy_handler_string('BoardHandler@taskdeleted'), 10, 1);
$app->addCustomAction('task_moved_from_board', karasuno_project_manager_lazy_handler_string('BoardHandler@taskMovedFromBoard'), 10, 3);
$app->addCustomAction('task_moved_from_board', karasuno_project_manager_lazy_handler($activityHandlerClass, 'taskMovedFromBoard'), 10, 3);
$app->addCustomAction('task_archived', karasuno_project_manager_lazy_handler_string('BoardHandler@taskArchivedOnBoard'), 10, 1);
$app->addCustomAction('board_member_added', karasuno_project_manager_lazy_handler_string('BoardHandler@boardMemberAdded'), 10, 2);
$app->addCustomAction('board_viewer_added', karasuno_project_manager_lazy_handler_string('BoardHandler@boardViewerAdded'), 10, 2);
$app->addCustomAction('board_member_removed', karasuno_project_manager_lazy_handler_string('BoardHandler@boardMemberRemoved'), 10, 2);
$app->addCustomAction('board_admin_added', karasuno_project_manager_lazy_handler_string('BoardHandler@boardAdminAdded'), 10, 2);
$app->addCustomAction('board_admin_removed', karasuno_project_manager_lazy_handler_string('BoardHandler@boardAdminRemoved'), 10, 2);
$app->addCustomAction('associate_user_add_change_remove_activity', karasuno_project_manager_lazy_handler($activityHandlerClass, 'associateUserAddChangeRemoveActivity'), 10, 3);
$app->addCustomAction('task_assignee_leave', karasuno_project_manager_lazy_handler($activityHandlerClass, 'taskAssigneeLeave'), 10, 1);
$app->addCustomAction('task_assignee_join', karasuno_project_manager_lazy_handler($activityHandlerClass, 'taskAssigneeJoin'), 10, 1);
$app->addCustomAction('task_label', karasuno_project_manager_lazy_handler($activityHandlerClass, 'taskLabelActivity'), 10, 3);
$app->addCustomAction('label_manage_for_task_activity', karasuno_project_manager_lazy_handler($activityHandlerClass, 'labelManageForTaskActivity'), 10, 2);
$app->addCustomAction('board_label_created', karasuno_project_manager_lazy_handler_string('BoardHandler@boardLabelCreatedActivity'), 10, 1);
$app->addCustomAction('board_label_updated', karasuno_project_manager_lazy_handler_string('BoardHandler@boardLabelUpdatedActivity'), 10, 1);
$app->addCustomAction('board_label_deleted', karasuno_project_manager_lazy_handler_string('BoardHandler@boardLabelDeletedActivity'), 10, 1);
$app->addCustomAction('board_stages_reordered', karasuno_project_manager_lazy_handler_string('BoardHandler@boardStagesReOrdered'), 10, 2);
$app->addCustomAction('default_assignees_updated', karasuno_project_manager_lazy_handler_string('BoardHandler@defaultAssigneesUpdated'), 10, 2);

$app->addCustomAction('comment_created', karasuno_project_manager_lazy_handler_string('NotificationHandler@addCommentNotification'), 10, 1);
$app->addCustomAction('mention_comment_notification', karasuno_project_manager_lazy_handler_string('NotificationHandler@mentionInCommentNotification'), 10, 2);
$app->addCustomAction('subtask_added', karasuno_project_manager_lazy_handler_string('NotificationHandler@addSubtaskNotification'), 10, 2);
$app->addCustomAction('task_due_date_changed', karasuno_project_manager_lazy_handler_string('NotificationHandler@changeDueDateNotification'), 10, 2);
$app->addCustomAction('task_start_date_changed', karasuno_project_manager_lazy_handler_string('NotificationHandler@changeStartDateNotification'), 10, 2);
$app->addCustomAction('task_stage_updated', karasuno_project_manager_lazy_handler_string('NotificationHandler@changeStageNotification'), 10, 2);
$app->addCustomAction('task_priority_changed', karasuno_project_manager_lazy_handler_string('NotificationHandler@changePriorityNotification'), 10, 2);
$app->addCustomAction('task_archived', karasuno_project_manager_lazy_handler_string('NotificationHandler@taskArchiveNotification'), 10, 1);
$app->addCustomAction('task_content_updated', karasuno_project_manager_lazy_handler_string('NotificationHandler@changeTitleOrDescriptionNotification'), 10, 3);
//$app->addCustomAction('description_changed_notification', karasuno_project_manager_lazy_handler_string('NotificationHandler@changeDescriptionNotification'), 10, 1);
$app->addCustomAction('board_changed_notification', karasuno_project_manager_lazy_handler_string('NotificationHandler@changeBoardNotification'), 10, 2);
$app->addCustomAction('task_assignee_added', karasuno_project_manager_lazy_handler_string('NotificationHandler@assigneeAddedNotification'), 10, 2);
$app->addCustomAction('task_assignee_removed', karasuno_project_manager_lazy_handler_string('NotificationHandler@assigneeRemovedNotification'), 10, 2);

$app->addCustomAction('one_time_schedule_send_email_for_comment', karasuno_project_manager_lazy_handler_string('ScheduleHandler@sendEmailForComment'), 10, 3);
$app->addCustomAction('one_time_schedule_send_email_for_mention', karasuno_project_manager_lazy_handler_string('ScheduleHandler@sendEmailForMention'), 10, 3);
$app->addCustomAction('one_time_schedule_send_email_for_add_assignee', karasuno_project_manager_lazy_handler_string('ScheduleHandler@sendEmailForAddAssignee'), 10, 3);
$app->addCustomAction('one_time_schedule_send_email_for_remove_assignee', karasuno_project_manager_lazy_handler_string('ScheduleHandler@sendEmailForRemoveAssignee'), 10, 3);
$app->addCustomAction('one_time_schedule_send_email_for_stage_change', karasuno_project_manager_lazy_handler_string('ScheduleHandler@sendEmailForChangeStage'), 10, 3);

//Todo:: update handler
$app->addCustomAction('one_time_schedule_send_email_for_due_date_update', karasuno_project_manager_lazy_handler_string('ScheduleHandler@sendEmailForDueDateUpdate'), 10, 3);
$app->addCustomAction('one_time_schedule_send_email_for_task_archived', karasuno_project_manager_lazy_handler_string('ScheduleHandler@sendEmailForArchivedTask'), 10, 3);
$app->addCustomAction('one_time_schedule_send_email_for_removed_from_task', karasuno_project_manager_lazy_handler_string('ScheduleHandler@sendEmailForChangeStage'), 10, 3);

$app->addCustomAction('task_attachment_added', karasuno_project_manager_lazy_handler($activityHandlerClass, 'taskAttachmentAdded'), 10, 1);
$app->addCustomAction('task_attachment_deleted', karasuno_project_manager_lazy_handler($activityHandlerClass, 'taskAttachmentDeleted'), 10, 1);
$app->addCustomAction('task_attachment_deleted', karasuno_project_manager_lazy_handler_string('TaskHandler@taskAttachmentDeleted'), 10, 1);
$app->addAction('deleted_user', karasuno_project_manager_lazy_handler_string('BoardHandler@deleteUserRelatedData'), 10, 3);
$app->addAction('delete_attachment', karasuno_project_manager_lazy_handler_string('FileHandler@mediaFileDeleted'), 10, 1);

$app->addCustomAction('task_created', karasuno_project_manager_lazy_handler_string('TaskHandler@onTaskCreated'), 10, 1);
$app->addCustomAction('comment_created', karasuno_project_manager_lazy_handler_string('TaskHandler@onCommentCreated'), 10, 1);
$app->addCustomAction('assign_another_user', karasuno_project_manager_lazy_handler_string('TaskHandler@onAssignAnotherUser'), 10, 2);
$app->addCustomAction('board_background_updated', karasuno_project_manager_lazy_handler_string('BoardHandler@backgroundUpdated'), 10, 2);
$app->addCustomAction('task_cloned', karasuno_project_manager_lazy_handler_string('TaskHandler@taskCloned'), 10, 2);
$app->addCustomAction('task_cloned_activity', karasuno_project_manager_lazy_handler($activityHandlerClass, 'taskCloned'), 10, 2);

if (defined('WP_CLI') && WP_CLI) {
    \WP_CLI::add_command('karasuno_project_manager', '\KarasunoProjectManager\App\Hooks\Cli\Commands');
}


add_action('init', function () {
    if (!isset($_REQUEST['kpm'])) {
        return;
    }
});


/*
 * IMPORTANT
 * External Pages Handler
 * Each Request must have kpm=1 as a query parameter, then the plugin will handle the request.
 */
if(isset($_GET['kpm']) && \KarasunoProjectManager\App\Services\SecurityService::sanitizeRequest('kpm', 'int', 'GET') == 1) {

    // For viewing attachment
    $route = \KarasunoProjectManager\App\Services\SecurityService::sanitizeRequest('route', 'text', 'GET');
    if($route === 'task') {
        add_action('init', function() {
            // Use string class name to avoid early class loading
            $handlerClass = 'KarasunoProjectManagerPro\App\Hooks\Handlers\ExternalPages';
            $handler = new $handlerClass();
            $handler->handleTaskWebhook();
        });
    }

    if(isset($_GET['kpm_comment_image'])) {
        $kpmType = \KarasunoProjectManager\App\Services\SecurityService::sanitizeRequest('kpm_type', 'text', 'GET');
        if($kpmType === 'public_url') {
            add_action('init', function() {
                // Use string class name to avoid early class loading
                $handlerClass = 'KarasunoProjectManager\App\Hooks\Handlers\ExternalPages';
                $handler = new $handlerClass();
                $handler->view_uploaded_comment_image();
            });
        } else {
            add_action('init', function() {
                // Use string class name to avoid early class loading
                $handlerClass = 'KarasunoProjectManager\App\Hooks\Handlers\ExternalPages';
                $handler = new $handlerClass();
                $handler->view_comment_image();
            });
        }

    }

}

// Handle task attachment downloads (fbs=1&fbs_attachment=hash)
if(isset($_GET['fbs']) && \KarasunoProjectManager\App\Services\SecurityService::sanitizeRequest('fbs', 'int', 'GET') == 1 && isset($_GET['fbs_attachment'])) {
    add_action('init', function() {
        // Use string class name to avoid early class loading
        if (defined('KARASUNO_PROJECT_MANAGER_PRO_VERSION')) {
            $handlerClass = 'KarasunoProjectManagerPro\App\Hooks\Handlers\ExternalPages';
            $handler = new $handlerClass();
            $handler->view_attachment();
        }
    });
}

$redirect = \KarasunoProjectManager\App\Services\SecurityService::sanitizeRequest('redirect', 'text', 'GET');
if($redirect === 'to_task') {
    $taskId = \KarasunoProjectManager\App\Services\SecurityService::sanitizeRequest('taskId', 'int', 'GET');
    if ($taskId) {
        add_action('init', function() {
            // Use string class name to avoid early class loading
            $handlerClass = 'KarasunoProjectManager\App\Hooks\Handlers\ExternalPages';
            $handler = new $handlerClass();
            $handler->redirectToPage();
        });
    }
}