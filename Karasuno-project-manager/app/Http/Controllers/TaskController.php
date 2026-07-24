<?php
namespace KarasunoProjectManager\App\Http\Controllers;

use KarasunoProjectManager\App\Services\SecurityService;

use DateTimeImmutable;
use KarasunoProjectManager\App\Models\Meta;
use KarasunoProjectManager\App\Models\Stage;
use KarasunoProjectManager\App\Models\Task;
use KarasunoProjectManager\App\Models\Board;
use KarasunoProjectManager\App\Models\TaskMeta;
use KarasunoProjectManager\App\Services\CommentService;
use KarasunoProjectManager\App\Services\Constant;
use KarasunoProjectManager\App\Services\Helper;
use KarasunoProjectManager\App\Services\StageService;
use KarasunoProjectManager\App\Services\TaskService;
use KarasunoProjectManager\App\Services\NotificationService;
use KarasunoProjectManager\App\Services\UploadService;
use KarasunoProjectManager\Framework\Http\Request\Request;
use KarasunoProjectManager\App\Services\PermissionManager;
use KarasunoProjectManager\App\Services\CacheService;
use KarasunoProjectManager\Framework\Support\Arr;
use KarasunoProjectManager\Framework\Support\Collection;
use KarasunoProjectManagerPro\App\Services\AttachmentService;
use FluentCrm\App\Models\Subscriber;

class TaskController extends Controller
{
    private TaskService $taskService;

    private NotificationService $notificationService;

    public function __construct(TaskService $taskService, NotificationService $notificationService)
    {

        parent::__construct();
        $this->taskService = $taskService;
        $this->notificationService = $notificationService;
    }

    /**
     * Get top tasks for boards
     * 
     * @return array
     */
    public function getTopTasksForBoards(): array
    {
        $userId = get_current_user_id();
        
        // Cache key based on user ID
        $cacheKey = CacheService::generateKey('top_tasks_boards', ['user_id' => $userId]);
        
        // Try to get from cache (5 minutes cache)
        return CacheService::remember($cacheKey, function () use ($userId) {
        $task_ids = PermissionManager::getTaskIdsWatchByUser($userId);
        $tasksArray = $this->taskService->getTasksForBoards(['overdue', 'upcoming'], 6, $task_ids);

        return [
            'data' => $tasksArray,
        ];
        }, Constant::CACHE_EXPIRATION_SHORT);
    }

    /**
     * Get tasks by board ID
     * 
     * @param int $board_id Board ID
     * @return array
     */
    public function getTasksByBoard(int $board_id): array
    {
        $board = Board::findOrFail($board_id);

        // Get stage IDs
        $stageIds = $this->getStageIdsByBoard($board_id);

        // Fetch tasks for the board
        $relations = ['assignees', 'labels', 'watchers', 'taskCustomFields', 'subtasks', 'subtaskGroup.subtasks', 'subtaskGroup.subtasks.assignees'];
        if (defined('KARASUNO_PROJECT_MANAGER_PRO')) {
            $relations[] = 'attachments';
        }
        $tasks = Task::with($relations)
            ->where('board_id', $board_id)
            ->whereNull('archived_at')
            ->whereNull('parent_id')
            ->whereIn('stage_id', $stageIds)
            ->orderBy('due_at', 'ASC')
            ->get();

        // Process each task
        $this->processTasks($tasks, $board);

        // Optimize vote statistics query for roadmap boards (prevent N+1)
        if ($board->type === 'roadmap' && $tasks->isNotEmpty()) {
            $taskIds = $tasks->pluck('id')->toArray();
            // Batch load vote statistics for all tasks at once (prevents N+1 query)
            $voteStatistics = $this->taskService->getBatchIdeaVoteStatistics($taskIds);
            foreach ($tasks as $task) {
                $task->vote_statistics = $voteStatistics[$task->id] ?? 0;
            }
        }

        // Convert tasks to arrays and ensure Pro fields are included
        $tasksArray = [];
        foreach ($tasks as $task) {
            $taskArray = $task->toArray();
            
            // Force Pro fields to be in the array
            if (defined('KARASUNO_PROJECT_MANAGER_PRO')) {
                // Get attachments value from task object
                $attachmentsValue = [];
                if (isset($task->attachments) && $task->attachments !== null) {
                    if (is_array($task->attachments)) {
                        $attachmentsValue = $task->attachments;
                    } elseif (is_object($task->attachments) && method_exists($task->attachments, 'toArray')) {
                        $attachmentsValue = $task->attachments->toArray();
                    }
                }
                $taskArray['attachments'] = is_array($attachmentsValue) ? $attachmentsValue : [];
                
                // Get time_tracks value from task object
                $timeTracksValue = [];
                if (isset($task->time_tracks) && $task->time_tracks !== null) {
                    if (is_array($task->time_tracks)) {
                        $timeTracksValue = $task->time_tracks;
                    } elseif (is_object($task->time_tracks)) {
                        $timeTracksValue = (array)$task->time_tracks;
                    } else {
                        $timeTracksValue = $task->time_tracks;
                    }
                }
                $taskArray['time_tracks'] = is_array($timeTracksValue) ? $timeTracksValue : [];
            }
            
            $tasksArray[] = $taskArray;
        }
        
        return [
            'tasks' => $tasksArray,
        ];
    }

    /**
     * Get tasks by board stage (optimized to prevent N+1 queries)
     * 
     * @param int $board_id Board ID
     * @return array
     */
    public function getTasksByBoardStage(int $board_id): array
    {
        try {
            $board = Board::findOrFail($board_id);

            // Get stage IDs
            $stageIds = $this->getStageIdsByBoard($board_id);

            if (empty($stageIds)) {
                return [
                    'tasks' => [],
                ];
            }

            // Fetch all tasks for all stages in a single query (prevents N+1)
            $relations = ['assignees', 'labels', 'watchers', 'taskCustomFields', 'stage', 'subtasks', 'subtaskGroup.subtasks', 'subtaskGroup.subtasks.assignees'];
            if (defined('KARASUNO_PROJECT_MANAGER_PRO')) {
                $relations[] = 'attachments';
            }
            $allTasks = Task::with($relations)
                    ->where('board_id', $board_id)
                ->whereIn('stage_id', $stageIds)
                    ->whereNull('archived_at')
                    ->whereNull('parent_id')
                ->orderBy('stage_id', 'ASC')
                    ->orderBy('position', 'ASC')
                    ->get();

            // Group tasks by stage_id to maintain stage order
            $tasksByStage = [];
            foreach ($allTasks as $task) {
                $stageId = $task->stage_id;
                if (!isset($tasksByStage[$stageId])) {
                    $tasksByStage[$stageId] = [];
                }
                // Limit per stage
                if (count($tasksByStage[$stageId]) < Constant::DEFAULT_TASKS_PER_PAGE) {
                    $tasksByStage[$stageId][] = $task;
                }
            }

            // Flatten tasks array maintaining stage order
            $tasks = [];
            foreach ($stageIds as $stageId) {
                if (isset($tasksByStage[$stageId])) {
                    $tasks = array_merge($tasks, $tasksByStage[$stageId]);
                }
            }

            // Process all tasks at once (more efficient)
            $taskCollection = Collection::make($tasks);
            $this->processTasks($taskCollection, $board);

            // Convert tasks to arrays and ensure Pro fields are included
            $tasksArray = [];
            foreach ($tasks as $task) {
                $taskArray = $task->toArray();
                
                // Force Pro fields to be in the array
                if (defined('KARASUNO_PROJECT_MANAGER_PRO')) {
                    // Get attachments value from task object
                    $attachmentsValue = [];
                    if (isset($task->attachments) && $task->attachments !== null) {
                        if (is_array($task->attachments)) {
                            $attachmentsValue = $task->attachments;
                        } elseif (is_object($task->attachments) && method_exists($task->attachments, 'toArray')) {
                            $attachmentsValue = $task->attachments->toArray();
                        }
                    }
                    $taskArray['attachments'] = is_array($attachmentsValue) ? $attachmentsValue : [];
                    
                    // Get time_tracks value from task object
                    $timeTracksValue = [];
                    if (isset($task->time_tracks) && $task->time_tracks !== null) {
                        if (is_array($task->time_tracks)) {
                            $timeTracksValue = $task->time_tracks;
                        } elseif (is_object($task->time_tracks)) {
                            $timeTracksValue = (array)$task->time_tracks;
                        } else {
                            $timeTracksValue = $task->time_tracks;
                        }
                    }
                    $taskArray['time_tracks'] = is_array($timeTracksValue) ? $timeTracksValue : [];
                }
                
                $tasksArray[] = $taskArray;
            }

            return [
                'tasks' => $tasksArray,
            ];
        } catch (\Exception $e) {
            return [
                'tasks' => [],
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Get Stage IDs by Board ID.
     *
     * @param int $board_id Board ID
     * @return array
     */
    private function getStageIdsByBoard(int $board_id): array
    {
        return Stage::where('board_id', $board_id)
            ->whereNull('archived_at')
            ->pluck('id')
            ->toArray();
    }

    /**
     * Process and append extra information for each task.
     * Optimized to prevent N+1 queries where possible.
     *
     * @param \Illuminate\Database\Eloquent\Collection $tasks Tasks collection
     * @param Board $board Board model
     * @return void
     */
    private function processTasks($tasks, Board $board): void
    {
        if ($tasks->isEmpty()) {
            return;
        }

        // Batch load notifications for all tasks to prevent N+1
        $taskIds = $tasks->pluck('id')->toArray();
        $notificationsByTask = $this->notificationService->getUnreadNotificationsForTasks($taskIds);

        foreach ($tasks as $task) {
            $task->isOverdue = $task->isOverdue();
            $task->isUpcoming = $task->upcoming();
            $task->contact = Helper::crm_contact($task->crm_contact_id); // Handle possible null contact
            $task->is_watching = $task->isWatching();
            
            // Convert collections to arrays for proper JSON serialization
            // Handle subtasks
            if (!isset($task->subtasks) || $task->subtasks === null) {
                $task->subtasks = [];
            } else {
                $task->subtasks = is_array($task->subtasks) ? $task->subtasks : $task->subtasks->toArray();
            }
            
            // Handle subtaskGroup/subtask_group - process nested relations
            // First check if relation is loaded
            if (!$task->relationLoaded('subtaskGroup') || !isset($task->subtaskGroup) || $task->subtaskGroup === null) {
                $task->subtaskGroup = [];
                $task->subtask_group = [];
            } else {
                $subtaskGroupCollection = $task->subtaskGroup;
                $subtaskGroupArray = [];
                
                // Check if it's a collection or array
                if (is_array($subtaskGroupCollection)) {
                    $subtaskGroupArray = $subtaskGroupCollection;
                } else {
                    // If it's a collection, iterate and convert
                    foreach ($subtaskGroupCollection as $group) {
                        $groupArray = is_array($group) ? $group : $group->toArray();
                        
                        // Process subtasks within each group
                        if (isset($group->subtasks) && $group->subtasks !== null) {
                            $subtasksArray = [];
                            $subtasksCollection = $group->subtasks;
                            
                            // Check if subtasks is a collection or array
                            if (is_array($subtasksCollection)) {
                                $subtasksArray = $subtasksCollection;
                            } else {
                                foreach ($subtasksCollection as $subtask) {
                                    $subtaskArray = is_array($subtask) ? $subtask : $subtask->toArray();
                                    
                                    // Sanitize assignees for each subtask
                                    if (isset($subtask->assignees) && $subtask->assignees !== null) {
                                        $subtaskAssignees = Helper::sanitizeUserCollections($subtask->assignees);
                                        $subtaskArray['assignees'] = is_array($subtaskAssignees) ? $subtaskAssignees : $subtaskAssignees->toArray();
                                    } else {
                                        $subtaskArray['assignees'] = [];
                                    }
                                    
                                    $subtasksArray[] = $subtaskArray;
                                }
                            }
                            $groupArray['subtasks'] = $subtasksArray;
                        } else {
                            $groupArray['subtasks'] = [];
                        }
                        
                        $subtaskGroupArray[] = $groupArray;
                    }
                }
                
                // Ensure it's always an array
                if (!is_array($subtaskGroupArray)) {
                    $subtaskGroupArray = [];
                }
                
                $task->subtaskGroup = $subtaskGroupArray;
                $task->subtask_group = $subtaskGroupArray;
            }
            
            // Handle labels
            if (!isset($task->labels) || $task->labels === null) {
                $task->labels = [];
            } else {
                $task->labels = is_array($task->labels) ? $task->labels : $task->labels->toArray();
            }
            
            // Handle assignees - sanitize first, then convert to array
            $assignees = Helper::sanitizeUserCollections($task->assignees);
            if (empty($assignees)) {
                $task->assignees = [];
            } else {
                $task->assignees = is_array($assignees) ? $assignees : $assignees->toArray();
            }
            
            // Handle watchers - sanitize first, then convert to array
            $watchers = Helper::sanitizeUserCollections($task->watchers);
            if (empty($watchers)) {
                $task->watchers = [];
            } else {
                $task->watchers = is_array($watchers) ? $watchers : $watchers->toArray();
            }
            
            // Always ensure attachments is an array if Pro is active
            if (defined('KARASUNO_PROJECT_MANAGER_PRO')) {
                if (!isset($task->attachments) || $task->attachments === null) {
                    $task->attachments = [];
                } else {
                    $task->attachments = is_array($task->attachments) ? $task->attachments : $task->attachments->toArray();
                }
                
                // Ensure time_tracks is always set (even if time tracking is disabled)
                if (!isset($task->time_tracks) || $task->time_tracks === null) {
                    $task->time_tracks = [];
                } elseif (!is_array($task->time_tracks)) {
                    $task->time_tracks = is_object($task->time_tracks) ? (array)$task->time_tracks : [];
                }
            }
            
            // Use batch-loaded notifications (prevents N+1 query)
            $task->notifications = $notificationsByTask[$task->id] ?? 0;

            // If the board type is 'roadmap', calculate popularity
            if ($board->type === 'roadmap') {
                $task->popular = $task->getPopularCount();
            }
            
            // Final safety check: ensure all array fields are arrays (not null/undefined)
            // This prevents JavaScript errors when accessing .length
            if (!is_array($task->subtasks)) {
                $task->subtasks = [];
            }
            if (!is_array($task->subtaskGroup)) {
                $task->subtaskGroup = [];
            }
            if (!is_array($task->subtask_group)) {
                $task->subtask_group = [];
            }
            if (!is_array($task->labels)) {
                $task->labels = [];
            }
            if (!is_array($task->assignees)) {
                $task->assignees = [];
            }
            if (!is_array($task->watchers)) {
                $task->watchers = [];
            }
            // Always ensure attachments and time_tracks are arrays if Pro is active
            if (defined('KARASUNO_PROJECT_MANAGER_PRO')) {
                if (!isset($task->attachments) || !is_array($task->attachments)) {
                    $task->attachments = [];
                }
                if (!isset($task->time_tracks) || !is_array($task->time_tracks)) {
                    $task->time_tracks = [];
                }
            }
        }
    }


    /**
     * Create a new task
     * 
     * @param Request $request HTTP request
     * @param int $board_id Board ID
     * @return \WP_REST_Response|array
     */
    public function create(Request $request, int $board_id)
    {
        $taskData = $this->taskSanitizeAndValidate($request->get('task'), [
            'title'          => 'required|string',
            'board_id'       => 'required|numeric',
            'stage_id'       => 'required|numeric',
            'priority'       => 'nullable|string',
            'crm_contact_id' => 'nullable|numeric',
            'is_template'    => 'string',
        ]);

        try {
            if ($taskData['board_id'] != $board_id) {
                throw new \Exception(__('Board id is not valid', 'karasuno-project-manager'));
            }

            $task = $this->taskService->createTask($taskData, $board_id);

            return $this->sendSuccess([
                'task'         => $task,
                'message'      => __('Task has been successfully created', 'karasuno-project-manager'),
                'updatedTasks' => $this->taskService->getLastOneMinuteUpdatedTasks($task->board_id)
            ], 201);
        } catch (\Exception $e) {
            return $this->sendError($e->getMessage(), 400);
        }
    }

    /**
     * Find a task by ID
     * 
     * @param int $board_id Board ID
     * @param int $task_id Task ID
     * @return array|\WP_REST_Response
     */
    public function find(int $board_id, int $task_id)
    {
        try {

            $stageService = new StageService();

            $task = Task::findOrFail($task_id);

            if (isset($task->parent_id)) {
                $task = Task::findOrFail($task->parent_id);
            }

            if(!$task) {
                throw new \Exception(__('Task not found', 'karasuno-project-manager'));
            }

            // Load all relations including nested relations for subtaskGroup
            $relations = [
                'board', 
                'stage', 
                'labels', 
                'assignees',
                'watchers',
                'taskCustomFields'
            ];
            if (defined('KARASUNO_PROJECT_MANAGER_PRO')) {
                $relations[] = 'attachments';
            }
            $task->load($relations);
            
            // Load subtasks separately to ensure it's loaded
            if (!$task->relationLoaded('subtasks')) {
                $task->load('subtasks');
            }
            
            // Load subtaskGroup with nested relations separately
            if (!$task->relationLoaded('subtaskGroup')) {
                $task->load(['subtaskGroup.subtasks', 'subtaskGroup.subtasks.assignees']);
            } else {
                // If already loaded, ensure nested relations are loaded
                foreach ($task->subtaskGroup as $group) {
                    if (!$group->relationLoaded('subtasks')) {
                        $group->load(['subtasks.assignees']);
                    }
                }
            }
            
            $task->assignees = Helper::sanitizeUserCollections($task->assignees);
            $task->watchers = Helper::sanitizeUserCollections($task->watchers);
            
            // Ensure all array/collection fields are always set (even if empty) and convert to array for JSON
            if (!isset($task->subtasks) || $task->subtasks === null) {
                $task->subtasks = [];
            } else {
                $task->subtasks = is_array($task->subtasks) ? $task->subtasks : $task->subtasks->toArray();
            }
            
            // Handle subtaskGroup/subtask_group - process nested relations
            // First check if relation is loaded
            if (!$task->relationLoaded('subtaskGroup') || !isset($task->subtaskGroup) || $task->subtaskGroup === null) {
                $task->subtaskGroup = [];
                $task->subtask_group = [];
            } else {
                $subtaskGroupCollection = $task->subtaskGroup;
                $subtaskGroupArray = [];
                
                // Check if it's a collection or array
                if (is_array($subtaskGroupCollection)) {
                    $subtaskGroupArray = $subtaskGroupCollection;
                } else {
                    // If it's a collection, iterate and convert
                    foreach ($subtaskGroupCollection as $group) {
                        $groupArray = is_array($group) ? $group : $group->toArray();
                        
                        // Process subtasks within each group
                        if (isset($group->subtasks) && $group->subtasks !== null) {
                            $subtasksArray = [];
                            $subtasksCollection = $group->subtasks;
                            
                            // Check if subtasks is a collection or array
                            if (is_array($subtasksCollection)) {
                                $subtasksArray = $subtasksCollection;
                            } else {
                                foreach ($subtasksCollection as $subtask) {
                                    $subtaskArray = is_array($subtask) ? $subtask : $subtask->toArray();
                                    
                                    // Sanitize assignees for each subtask
                                    if (isset($subtask->assignees) && $subtask->assignees !== null) {
                                        $subtaskAssignees = Helper::sanitizeUserCollections($subtask->assignees);
                                        $subtaskArray['assignees'] = is_array($subtaskAssignees) ? $subtaskAssignees : $subtaskAssignees->toArray();
                                    } else {
                                        $subtaskArray['assignees'] = [];
                                    }
                                    
                                    $subtasksArray[] = $subtaskArray;
                                }
                            }
                            $groupArray['subtasks'] = $subtasksArray;
                        } else {
                            $groupArray['subtasks'] = [];
                        }
                        
                        $subtaskGroupArray[] = $groupArray;
                    }
                }
                
                // Ensure it's always an array
                if (!is_array($subtaskGroupArray)) {
                    $subtaskGroupArray = [];
                }
                
                $task->subtaskGroup = $subtaskGroupArray;
                $task->subtask_group = $subtaskGroupArray;
            }
            
            if (!isset($task->labels) || $task->labels === null) {
                $task->labels = [];
            } else {
                $task->labels = is_array($task->labels) ? $task->labels : $task->labels->toArray();
            }
            
            // Handle assignees - sanitize first, then convert to array
            $assignees = Helper::sanitizeUserCollections($task->assignees);
            if (empty($assignees)) {
                $task->assignees = [];
            } else {
                $task->assignees = is_array($assignees) ? $assignees : $assignees->toArray();
            }
            
            // Handle watchers - sanitize first, then convert to array
            $watchers = Helper::sanitizeUserCollections($task->watchers);
            if (empty($watchers)) {
                $task->watchers = [];
            } else {
                $task->watchers = is_array($watchers) ? $watchers : $watchers->toArray();
            }
            
            if (defined('KARASUNO_PROJECT_MANAGER_PRO')) {
                if (!isset($task->attachments) || $task->attachments === null) {
                    $task->attachments = [];
                } else {
                    $task->attachments = is_array($task->attachments) ? $task->attachments : $task->attachments->toArray();
                }
            }
            
            // Ensure task_custom_fields is always an array
            if (isset($task->taskCustomFields)) {
                if (!is_array($task->taskCustomFields)) {
                    $task->taskCustomFields = is_array($task->taskCustomFields) ? $task->taskCustomFields : $task->taskCustomFields->toArray();
                }
                // Also set task_custom_fields for consistency
                $task->task_custom_fields = $task->taskCustomFields;
            } else {
                $task->taskCustomFields = [];
                $task->task_custom_fields = [];
            }

            $task->isOverdue = $task->isOverdue();
            $task->contact = Task::lead_contact($task->crm_contact_id);
            
            // Ensure board is loaded and stages is always an array/collection
            if (!$task->board) {
                $task->load('board');
            }
            if (!$task->board) {
                throw new \Exception(__('Board not found for this task', 'karasuno-project-manager'));
            }
            $stages = $stageService->stagesByBoardId($board_id);
            // Convert to array to ensure proper JSON serialization
            $stagesArray = ($stages && $stages->count() > 0) ? $stages->toArray() : [];
            
            // Set stages on board object - ensure it's set as an attribute
            $task->board->setAttribute('stages', $stagesArray);
            
            // Ensure stage is loaded
            if (!$task->stage) {
                $task->load('stage');
            }
            
            $task->is_watching = $this->notificationService->isCurrentUserObservingTask($task);

            $task = $this->taskService->loadNextStage($task);

            if ($task->type == 'roadmap') {
                $task->vote_statistics = $this->taskService->getIdeaVoteStatistics($task_id);
            }
            
            // Set time_tracks if Pro is active (similar to getAssociatedTasks)
            if (defined('KARASUNO_PROJECT_MANAGER_PRO')) {
                $modules = karasuno_project_manager_get_pref_settings();
                if (isset($modules['timeTracking']['enabled']) && $modules['timeTracking']['enabled'] == 'yes') {
                    $proTaskService = new \KarasunoProjectManagerPro\App\Services\ProTaskService();
                    $task->time_tracks = [
                        'tracks' => $proTaskService->getTaskTimeTrack($task->board_id, $task->id),
                        'estimated_minutes' => \KarasunoProjectManagerPro\App\Modules\TimeTracking\TimeTrackingHelper::getTaskEstimation($task->id)
                    ];
                } else {
                    // Ensure time_tracks is always an array even if time tracking is disabled
                    $task->time_tracks = [];
                }
            }

            // Ensure board->stages is included in JSON serialization
            $task->board->makeVisible('stages');
            
            // Final safety check: ensure all array fields are arrays (not null/undefined)
            // This prevents JavaScript errors when accessing .length
            if (!is_array($task->subtasks)) {
                $task->subtasks = [];
            }
            if (!is_array($task->subtaskGroup)) {
                $task->subtaskGroup = [];
            }
            if (!is_array($task->subtask_group)) {
                $task->subtask_group = [];
            }
            if (!is_array($task->labels)) {
                $task->labels = [];
            }
            if (!is_array($task->assignees)) {
                $task->assignees = [];
            }
            if (!is_array($task->watchers)) {
                $task->watchers = [];
            }
            if (!is_array($task->taskCustomFields)) {
                $task->taskCustomFields = [];
            }
            if (!is_array($task->task_custom_fields)) {
                $task->task_custom_fields = [];
            }
            // Always ensure attachments is an array if Pro is active
            if (defined('KARASUNO_PROJECT_MANAGER_PRO')) {
                if (!isset($task->attachments) || !is_array($task->attachments)) {
                    $task->attachments = [];
                }
            }
            
            // Ensure board.stages is always an array and visible
            if (!isset($task->board->stages) || !is_array($task->board->stages)) {
                $task->board->setAttribute('stages', []);
            }
            // Make sure stages is visible for JSON serialization
            $task->board->makeVisible('stages');
            // Also set it as a direct property to ensure it's serialized
            $task->board->stages = is_array($task->board->stages) ? $task->board->stages : [];
            
            // Ensure attachments is always visible and present in JSON if Pro is active
            if (defined('KARASUNO_PROJECT_MANAGER_PRO')) {
                // Make sure attachments is visible for JSON serialization
                $task->makeVisible('attachments');
                // Ensure it's set as a direct property
                if (!isset($task->attachments) || !is_array($task->attachments)) {
                    $task->attachments = [];
                }
                // Set it as attribute to ensure it's serialized
                $task->setAttribute('attachments', $task->attachments);
                // Also set it as a direct property to ensure it's serialized
                $task->attachments = is_array($task->attachments) ? $task->attachments : [];
                
                // Ensure time_tracks is always set (even if time tracking is disabled)
                if (!isset($task->time_tracks) || !is_array($task->time_tracks)) {
                    $task->time_tracks = [];
                }
                $task->makeVisible('time_tracks');
                $task->setAttribute('time_tracks', $task->time_tracks);
                // Also set it as a direct property to ensure it's serialized
                $task->time_tracks = is_array($task->time_tracks) ? $task->time_tracks : [];
            }
            
            // Ensure all Pro fields are properly set on the task object before serialization
            if (defined('KARASUNO_PROJECT_MANAGER_PRO')) {
                // Force attachments to be included in JSON serialization
                // Check if attachments relation is loaded
                if (!$task->relationLoaded('attachments')) {
                    $task->load('attachments');
                }
                if (!isset($task->attachments) || $task->attachments === null) {
                    $task->attachments = [];
                } else {
                    $task->attachments = is_array($task->attachments) ? $task->attachments : $task->attachments->toArray();
                }
                // Make sure attachments is visible and set as attribute
                $task->makeVisible('attachments');
                $task->setAttribute('attachments', $task->attachments);
                
                // Force time_tracks to be included in JSON serialization
                // Check if time_tracks is set on the task object
                if (!isset($task->time_tracks)) {
                    // If not set, check if time tracking is enabled and set it
                    $modules = karasuno_project_manager_get_pref_settings();
                    if (isset($modules['timeTracking']['enabled']) && $modules['timeTracking']['enabled'] == 'yes') {
                        $proTaskService = new \KarasunoProjectManagerPro\App\Services\ProTaskService();
                        $task->time_tracks = [
                            'tracks' => $proTaskService->getTaskTimeTrack($task->board_id, $task->id),
                            'estimated_minutes' => \KarasunoProjectManagerPro\App\Modules\TimeTracking\TimeTrackingHelper::getTaskEstimation($task->id)
                        ];
                    } else {
                        $task->time_tracks = [];
                    }
                }
                // Make sure time_tracks is visible and set as attribute
                $task->makeVisible('time_tracks');
                $task->setAttribute('time_tracks', $task->time_tracks);
            }
            
            // Convert task to array manually to ensure all fields are included
            $taskArray = $task->toArray();
            
            // CRITICAL: Force Pro fields to be in the array (override toArray() behavior)
            // We must do this AFTER toArray() because toArray() might not include these fields
            if (defined('KARASUNO_PROJECT_MANAGER_PRO')) {
                // Get attachments value from task object - ensure it's always an array
                $attachmentsValue = [];
                if (isset($task->attachments) && $task->attachments !== null) {
                    if (is_array($task->attachments)) {
                        $attachmentsValue = $task->attachments;
                    } elseif (is_object($task->attachments)) {
                        if (method_exists($task->attachments, 'toArray')) {
                            $attachmentsValue = $task->attachments->toArray();
                        } else {
                            $attachmentsValue = (array)$task->attachments;
                        }
                    }
                }
                // ALWAYS set in array - even if empty
                $taskArray['attachments'] = is_array($attachmentsValue) ? $attachmentsValue : [];
                
                // Get time_tracks value from task object - ensure it's always an array
                $timeTracksValue = [];
                if (isset($task->time_tracks) && $task->time_tracks !== null) {
                    if (is_array($task->time_tracks)) {
                        $timeTracksValue = $task->time_tracks;
                    } elseif (is_object($task->time_tracks)) {
                        $timeTracksValue = (array)$task->time_tracks;
                    } else {
                        $timeTracksValue = $task->time_tracks;
                    }
                }
                // ALWAYS set in array - even if empty
                $taskArray['time_tracks'] = is_array($timeTracksValue) ? $timeTracksValue : [];
            }
            
            // Create response with task array
            $response = [
                'task' => $taskArray
            ];
            
            // ABSOLUTE FINAL check: Ensure Pro fields are definitely in the response
            // This is a last resort - if they're still missing, force them to empty arrays
            if (defined('KARASUNO_PROJECT_MANAGER_PRO')) {
                // Use array_key_exists to check if key exists, even if value is null
                if (!array_key_exists('attachments', $response['task'])) {
                    $response['task']['attachments'] = [];
                } elseif (!is_array($response['task']['attachments'])) {
                    $response['task']['attachments'] = [];
                }
                
                if (!array_key_exists('time_tracks', $response['task'])) {
                    $response['task']['time_tracks'] = [];
                } elseif (!is_array($response['task']['time_tracks'])) {
                    $response['task']['time_tracks'] = [];
                }
            }
            
            return $response;

        } catch (\Exception $e ) {
            return $this->sendError($e->getMessage(), 400);
        }


    }

    /**
     * Get stage type information
     * 
     * @param Request $request HTTP request containing stage_id
     * @return array Stage information
     */
    public function getStageType(Request $request): array
    {
        $stage = Stage::findOrFail($request->stage_id);

        return [
            'stage' => $stage,
        ];
    }

    /**
     * Get activities for a task
     * 
     * @param Request $request HTTP request
     * @param int $board_id Board ID
     * @param int $task_id Task ID
     * @return array Activities list
     */
    public function getActivities(Request $request, int $board_id, int $task_id): array
    {
        $filter = $request->getSafe('filter');
        $per_page = Constant::DEFAULT_ACTIVITIES_PER_PAGE;

        return [
            'activities' => $this->taskService->getActivities($task_id, $per_page, $filter)
        ];

    }

    /**
     * Get archived tasks for a board
     * 
     * @param Request $request HTTP request
     * @param int $board_id Board ID
     * @return array Archived tasks list
     */
    public function getArchivedTasks(Request $request, int $board_id): array
    {
        $tasks = $this->taskService->getArchivedTasks($request->all(), $board_id);

        foreach ($tasks as $task) {
            $task->assignees = Helper::sanitizeUserCollections($task->assignees);
        }

        return [
            'tasks' => $tasks
        ];
    }

    /**
     * Update task properties
     * 
     * @param Request $request HTTP request containing property and value
     * @param int $board_id Board ID
     * @param int $task_id Task ID
     * @return array Updated task and related tasks
     */
    public function updateTaskProperties(Request $request, int $board_id, int $task_id): array
    {
        $col = $request->getSafe('property', 'sanitize_text_field');
        $value = $request->get('value');

        $validatedData = $this->updateTaskPropValidationAndSanitation($col, $value);
        $task = Task::with(['board', 'labels', 'assignees'])->findOrFail($task_id);

        if ($task->parent_id && !$task->board_id) {
            $task->board_id = $board_id;
            $task->save();
        }
        
        $task = $this->taskService->updateTaskProperty($col, $validatedData[$col], $task);
        $task->isOverdue = $task->isOverdue();
        $task->isUpcoming = $task->upcoming();
        $task->contact = Helper::crm_contact($task->crm_contact_id);
        $task->is_watching = $task->isWatching();
        $task->assignees = Helper::sanitizeUserCollections($task->assignees);

        if ($task->parent_id) {
           $task->subtask_group_id  = TaskMeta::where('task_id', $task->id)->where('key', Constant::SUBTASK_GROUP_CHILD)->value('value');
        }

        // A recent update to a task might impact other tasks on the board.
        $updatedTasks = $this->taskService->getLastOneMinuteUpdatedTasks($board_id);
        $taskExists = false;
        foreach ($updatedTasks as $index => $updatedTask) {
            if ($updatedTask->id === $task->id) {
                $updatedTasks[$index] = $task; // Replace the existing task
                $taskExists = true;
                break;
            }
        }

        if (!$taskExists) {
            $updatedTasks[] = $task;
        }

        return [
            'message'      => __('Task has been updated', 'karasuno-project-manager'),
            'task'         => $task,
            'updatedTasks' => $updatedTasks
        ];
    }

    /**
     * Update task dates (start date, due date, reminders)
     * 
     * @param Request $request HTTP request containing date information
     * @param int $board_id Board ID
     * @param int $task_id Task ID
     * @return array Updated task information
     */
    public function updateTaskDates(Request $request, int $board_id, int $task_id): array
    {
        $task = Task::findOrFail($task_id);

        $startAt = $request->getSafe('started_at', 'sanitize_text_field', NULL);
        $dueAt = $request->getSafe('due_at', 'sanitize_text_field', NULL);
        $reminderType = $request->getSafe('reminder_type', 'sanitize_text_field', NULL);
        $remindAt = $request->getSafe('remind_at', 'sanitize_text_field', NULL);

        if ($startAt && $dueAt) {
            if (strtotime($startAt) > strtotime($dueAt)) {
                $startAt = gmdate('Y-m-d 00:00:00', strtotime($dueAt));
            }
        }
        
        $task = $this->taskService->updateTaskProperty('started_at', $startAt, $task);
        $task = $this->taskService->updateTaskProperty('due_at', $dueAt, $task);

        // Handle task reminder for all tasks (both tasks and subtasks)
        $task = $this->taskService->updateTaskProperty('reminder_type', $reminderType, $task);
        $task = $this->taskService->updateTaskProperty('remind_at', $remindAt, $task);

        return [
            'task'         => $task,
            'message'      => __('Dates have been updated', 'karasuno-project-manager'),
            'updatedTasks' => $this->taskService->getLastOneMinuteUpdatedTasks($board_id),
        ];
    }

    /**
     * Update task cover photo
     * 
     * @param Request $request HTTP request containing thumbnail path
     * @param int $board_id Board ID
     * @param int $task_id Task ID
     * @return array Updated task information
     */
    public function updateTaskCoverPhoto(Request $request, int $board_id, int $task_id): array
    {
        $imagePath = $request->thumbnail;
        $task = $this->taskService->taskCoverPhotoUpdate($task_id, $imagePath);

        return [
            'message' => __('Task cover photo has been updated', 'karasuno-project-manager'),
            'task'    => $task,
        ];

    }

    /**
     * Update task status
     * 
     * @param Request $request HTTP request containing integration type
     * @param int $board_id Board ID
     * @param int $task_id Task ID
     * @return array Updated task information
     */
    public function taskStatusUpdate(Request $request, int $board_id, int $task_id): array
    {
        return [
            'message' => __('Task status has been updated', 'karasuno-project-manager'),
            'task'    => $this->taskService->taskStatusUpdate($task_id, $request->integrationType),
        ];
    }

    /**
     * Delete a task
     * 
     * @param int $board_id Board ID
     * @param int $task_id Task ID
     * @return array Updated tasks list and success message
     */
    public function deleteTask(int $board_id, int $task_id): array
    {
        $task = Task::findOrFail($task_id);
        $options = null;
        //if we need to do something before a task is deleted
        do_action('karasuno_project_manager/before_task_deleted', $task, $options);

        $this->taskService->deleteTask($task);

        return [
            'updatedTasks' => $this->taskService->getLastOneMinuteUpdatedTasks($board_id),
            'message'      => __('Task has been deleted', 'karasuno-project-manager'),
        ];
    }

    private function taskSanitizeAndValidate($data, array $rules = [])
    {
        $data = Helper::sanitizeTask($data);

        return $this->validate($data, $rules);
    }

    private function updateTaskPropValidationAndSanitation($col, $value)
    {
        $rules = [
            'title'             => 'required|string',
            'board_id'          => 'required',
            'parent_id'         => 'required',
            'crm_contact_id'    => 'nullable',
            'type'         => 'nullable|string',
            'status'            => 'nullable|string',
            'stage_id'          => 'required',
            'reminder_type'     => 'nullable|string',
            'priority'          => 'nullable|string',
            'lead_value'        => 'nullable|numeric|between:0,9999999.99',
            'remind_at'         => 'nullable|string',
            'scope'             => 'nullable|string',
            'source'            => 'nullable|string',
            'description'       => 'nullable|string',
            'due_at'            => 'nullable|string',
            'started_at'        => 'nullable|string',
            'start_at'          => 'nullable|string',
            'log_minutes'       => 'nullable|integer|unsigned',
            'last_completed'    => 'nullable|date',
            'assignees'         => 'nullable|integer',
            'archived_at'       => 'nullable|string',
            'is_watching'       => 'nullable',
            'is_template'       => 'string',
            'last_completed_at' => 'nullable',
            'settings'          => 'nullable|array',
        ];
        if (array_key_exists($col, $rules)) {
            $rule = $rules[$col];
            if ('assignees' == $col && is_array($value)) {
                $sanitizedAndValidatedValue = [];
                foreach ($value as $val) {
                    $sanitizeData = Helper::sanitizeTask([$col => $val]);
                    $validatedData = $this->validate($sanitizeData, [
                        $col => $rule,
                    ]);
                    array_push($sanitizedAndValidatedValue, $validatedData[$col]);
                }

                return [$col => $sanitizedAndValidatedValue];
            }
            $data = Helper::sanitizeTask([$col => $value]);

            return $this->validate($data, [
                $col => $rule,
            ]);
        }

        // If the column is not found in the rules array, throw an exception
        throw new \Exception(sprintf(__('Invalid property: %s', 'karasuno-project-manager'), $col));
    }

    /**
     * Get labels associated with a task
     * 
     * @param int $task_id Task ID
     * @return \WP_REST_Response Labels list
     */
    public function getLabelsByTask(int $task_id)
    {
        $labels = $this->taskService->getLabelsByTask($task_id);

        return $this->sendSuccess([
            'labels' => $labels,
        ], 200);
    }

    /**
     * Get stage information for a task
     * 
     * @param int $task_id Task ID
     * @return array Stage information
     */
    public function getStageByTask(int $task_id): array
    {
        $stage = $this->taskService->getStageByTask($task_id);

        return [
            'stage' => $stage,
        ];
    }

    /**
     * Assign current user to a task
     * 
     * @param int $board_id Board ID
     * @param int $task_id Task ID
     * @return array Updated task information
     */
    public function assignYourselfInTask(int $board_id, int $task_id): array
    {
        $task = $this->taskService->assignYourselfInTask($board_id, $task_id);
        $task->is_watching = $task->isWatching();

        return [
            'task' => $task,
        ];
    }

    /**
     * Remove current user from a task
     * 
     * @param int $board_id Board ID
     * @param int $task_id Task ID
     * @return array Updated task information
     */
    public function detachYourselfFromTask(int $board_id, int $task_id): array
    {
        $task = $this->taskService->detachYourselfFromTask($board_id, $task_id);
        $task->assignees = Helper::sanitizeUserCollections($task->assignees);
        $task->is_watching = $task->isWatching();

        return [
            'task' => $task,
        ];
    }

    private function taskMetaSanitizeAndValidate($data, array $rules = [])
    {
        $data = Helper::sanitizeTaskMeta($data);

        return $this->validate($data, $rules);
    }

    /**
     * Move task to the next stage
     * 
     * @param int $board_id Board ID
     * @param int $task_id Task ID
     * @return array Updated task information
     */
    public function moveTaskToNextStage(int $board_id, int $task_id): array
    {
        $task = $this->taskService->moveTaskToNextStage($task_id);

        return [
            'task' => $task
        ];
    }

    /**
     * @throws \Exception
     */
    public function moveTask(Request $request, $board_id, $task_id)
    {
        $task = Task::findOrFail($task_id);
        $oldStageId = $task->stage_id;
        $newStageId = $request->getSafe('newStageId', 'intval');
        $newIndex = $request->getSafe('newIndex', 'intval');
        $newBoardId = $request->getSafe('newBoardId', 'intval');

        if ((!is_numeric($newStageId) || $newStageId == 0)) {
            throw new \Exception(__('Invalid Stage', 'karasuno-project-manager'));
        }
//        if ((!is_numeric($newIndex) || $newIndex == 0)) {
//            throw new \Exception(__('Invalid Value', 'karasuno-project-manager'));
//        }
        if ($newBoardId) {
            if ((!is_numeric($newBoardId) || $newBoardId == 0)) {
                throw new \Exception(__('Invalid Board', 'karasuno-project-manager'));
            }
            $task = $this->taskService->changeBoardByTask($task, $newBoardId);
        }

        $task->stage_id = $newStageId;
        $task = $task->moveToNewPosition($newIndex);

        if ($oldStageId != $newStageId) {

            $this->taskService->manageDefaultAssignees($task, $newStageId);

            $defaultPosition = $task->stage->defaultTaskStatus();

            if ($defaultPosition == 'closed' && $task->status != 'closed') {
                $task = $task->close();
            }

//            do_action('karasuno_project_manager/task_moved_to_new_stage', $task, $oldStageId);

            do_action('karasuno_project_manager/task_stage_updated', $task, $oldStageId);

            $usersToSendEmail = $this->notificationService->filterAssigneeToSendEmail($task->id, Constant::BOARD_EMAIL_STAGE_CHANGE);
            $this->taskService->sendMailAfterTaskModify('stage_change', $usersToSendEmail, $task->id);
        }

        do_action('karasuno_project_manager/task_updated', $task, 'position');

        $updatedTasks = $this->taskService->getLastOneMinuteUpdatedTasks($task->board_id, $request->get('last_boards_updated'));

        return [
            'message'      => __('Task has been updated', 'karasuno-project-manager'),
            'task'         => $task,
            'updatedTasks' => $updatedTasks,
            'last_updated' => current_time('mysql')
        ];
    }

    /**
     * Get comments and activities for a task, merged into a single array, sorted by creation date, and paginated.
     *
     * @param Request $request The HTTP request instance.
     * @param int $board_id The ID of the board.
     * @param int $task_id The ID of the task.
     * @return \WP_REST_Response The response containing paginated comments and activities, total count, current page, and items per page.
     */
    public function getCommentsAndActivities( Request $request, $board_id, $task_id)
    {
        try {
            // Pagination parameters
            $page = $request->get('page', 1);
            $perPage = $request->get('per_page', Constant::DEFAULT_COMMENTS_PER_PAGE);
            $filter = $request->get('filter', 'newest'); // Filter for comments and activities

            $commentsAndActivities = $this->taskService->getCommentsAndActivities($task_id, $perPage, $page, $filter);
            // Return the response with the task, paginated comments and activities, total count, current page, and items per page
            return $this->sendSuccess([
                'comments_and_activities' => $commentsAndActivities,
            ]);
        } catch (\Exception $e) {
            return $this->sendError($e->getMessage(), 500);
        }
    }

    /**
     * Send email notification after stage change
     * 
     * @param array $usersToSendEmail Array of user IDs to send email to
     * @param int $taskId Task ID
     * @return void
     */
    public function sendMailAfterStageChange(array $usersToSendEmail, int $taskId): void
    {
        $current_user_id = get_current_user_id();

        /* this will run in background as soon as possible */
        /* sending Model or Model Instance won't work here */
        as_enqueue_async_action('karasuno_project_manager/one_time_schedule_send_email_for_stage_change', [$taskId, $usersToSendEmail, $current_user_id], 'karasuno-project-manager');
    }

    /**
     * Get tasks associated with a CRM contact
     * 
     * @param int $associated_id Associated CRM contact ID
     * @return array Associated tasks list
     */
    public function getAssociatedTasks(int $associated_id): array
    {
        return [
            'tasks' => $this->taskService->getAssociatedTasks($associated_id)
        ];
    }

    /**
     * @param Request $request
     * @param $board_id
     * @param $task_id
     * @return \WP_REST_Response
     */
    public function uploadMediaFileFromWpEditor(Request $request, $board_id, $task_id)
    {
        try {


            $file = Arr::get($request->files(), 'file')->toArray();
            (new \KarasunoProjectManager\App\Services\UploadService)->validateFile($file);

            $uploadInfo = UploadService::handleFileUpload( $request->files(), $board_id);

            $fileData = $uploadInfo[0];
            $fileUploadedData = $this->taskService->uploadMediaFileFromWpEditor($task_id, $fileData, Constant::TASK_DESCRIPTION);
            if(!!defined('KARASUNO_PROJECT_MANAGER_PRO_VERSION')) {
                $mediaData = (new AttachmentService())->processMediaData($fileData, $file);
                $fileUploadedData['driver'] = $mediaData['driver'];
                $fileUploadedData['file_path'] = $mediaData['file_path'];
                $fileUploadedData['full_url'] = $mediaData['full_url'];
                $fileUploadedData->save();
            }
            $fileUploadedData['public_url'] = (new CommentService())->createPublicUrl($fileUploadedData, $board_id);

            return $this->sendSuccess([
                'message' => __('Image has been uploaded', 'karasuno-project-manager'),
                'file' => $fileUploadedData
            ], 200);


        } catch (\Exception $e) {
            return $this->sendError($e->getMessage(), 400);
        }
    }

    /**
     * Create a task from an uploaded image
     * 
     * @param Request $request HTTP request containing image file
     * @param int $board_id Board ID
     * @return \WP_REST_Response Created task information
     */
    public function createTaskFromImage(Request $request, int $board_id)
    {
        $stageId = $request->getSafe('stage_id');
        $file = Arr::get($request->files(), 'file')->toArray();
        (new \KarasunoProjectManager\App\Services\UploadService)->validateFile($file);

        $uploadInfo = UploadService::handleFileUpload( $request->files(), $board_id);
        $task = $this->taskService->createTaskFromImage($board_id, $stageId, $uploadInfo, $file);
        return $this->sendSuccess([
            'task' => $task,
            'updatedTasks' => $this->taskService->getLastOneMinuteUpdatedTasks($board_id),
            'message' => __('Task has been created', 'karasuno-project-manager'),
        ], 200);

    }

    /**
     * Handle task cover image upload
     * 
     * @param Request $request HTTP request containing image file
     * @param int $board_id Board ID
     * @param int $task_id Task ID
     * @return \WP_REST_Response Upload result with public URL
     */
    public function handleTaskCoverImageUpload(Request $request, int $board_id, int $task_id)
    {
        try {

            $file = Arr::get($request->files(), 'file')->toArray();
            (new \KarasunoProjectManager\App\Services\UploadService)->validateFile($file);

            $uploadInfo = UploadService::handleFileUpload( $request->files(), $board_id);

            $fileData = $uploadInfo[0];
            $fileUploadedData = $this->taskService->uploadMediaFileFromWpEditor($task_id, $fileData, Constant::TASK_DESCRIPTION);
            if(!!defined('KARASUNO_PROJECT_MANAGER_PRO_VERSION')) {
                $mediaData = (new AttachmentService())->processMediaData($fileData, $file);
                $fileUploadedData['driver'] = $mediaData['driver'];
                $fileUploadedData['file_path'] = $mediaData['file_path'];
                $fileUploadedData['full_url'] = $mediaData['full_url'];
                $fileUploadedData->save();
            }

            $task = Task::find($task_id);
            $settings = $task->settings;
            $this->taskService->deleteTaskCoverImage($settings);
            $publicUrl = (new CommentService())->createPublicUrl($fileUploadedData, $board_id);

            $settings['cover'] = [
                'imageId' => $fileUploadedData['id'],
                'backgroundImage' => $publicUrl,
            ];
            $task->settings = $settings;
            $task->save();

            return $this->sendSuccess([
                'message' => __('Image has been uploaded', 'karasuno-project-manager'),
                'public_url' => $publicUrl
            ], 200);


        } catch (\Exception $e) {
            return $this->sendError($e->getMessage(), 400);
        }
    }
    /**
     * Remove task cover image
     * 
     * @param int $board_id Board ID
     * @param int $task_id Task ID
     * @return \WP_REST_Response Updated task information
     */
    public function removeTaskCover(int $board_id, int $task_id)
    {
        try {
            $task = Task::find($task_id);
            $settings = $task->settings;
            $this->taskService->deleteTaskCoverImage($settings);
            unset($settings['cover']);
            $task->settings = $settings;
            $task->save();
            return $this->sendSuccess([
                'task' => $task,
                'message' => __('Task Cover removed successfully', 'karasuno-project-manager'),
            ]);
        } catch (\Exception $e) {
            return $this->sendError($e->getMessage(), 400);
        }
    }

    /**
     * Get task tabs configuration
     */
    public function getTaskTabsConfig()
    {
        $default_config = [
            [
                'name'    => 'assigned',
                'label'   => __('Assigned', 'karasuno-project-manager'),
                'visible' => 'true',
                'order'   => 1
            ],
            [
                'name'    => 'upcoming',
                'label'   => __('Upcoming', 'karasuno-project-manager'),
                'visible' => 'true',
                'order'   => 2
            ],
            [
                'name'    => 'overdue',
                'label'   => __('Overdue', 'karasuno-project-manager'),
                'visible' => 'true',
                'order'   => 3
            ],
            [
                'name'    => 'mentioned',
                'label'   => __('Mentioned', 'karasuno-project-manager'),
                'visible' => 'true',
                'order'   => 4
            ],
            [
                'name'    => 'completed',
                'label'   => __('Completed', 'karasuno-project-manager'),
                'visible' => 'true',
                'order'   => 5
            ],
            [
                'name'    => 'others',
                'label'   => __('Others', 'karasuno-project-manager'),
                'visible' => 'true',
                'order'   => 6
            ]
        ];

        $existConfig = Meta::where('object_id', get_current_user_id())->where('key', Constant::KPM_TASK_TABS_CONFIG)->first();
        $config = $default_config;

        if ($existConfig && !empty($existConfig->value)) {
            $config = $existConfig->value;
            $existingNames = array_column($config, 'name');
            $missingTabs = [];
            foreach ($default_config as $defaultTab) {
                if (!in_array($defaultTab['name'], $existingNames)) {
                    $missingTabs[] = $defaultTab;
                }
            }
            
            if (!empty($missingTabs)) {
                $newConfig = [];
                $order = 1;
                $addedAssigned = false;
                foreach ($config as $tab) {
                    if ($tab['name'] === 'upcoming' && !$addedAssigned) {
                        $assignedTab = array_filter($missingTabs, fn($t) => $t['name'] === 'assigned');
                        if (!empty($assignedTab)) {
                            $assignedTab = reset($assignedTab);
                            $assignedTab['order'] = $order++;
                            $newConfig[] = $assignedTab;
                            $addedAssigned = true;
                        }
                    }
                    $tab['order'] = $order++;
                    $newConfig[] = $tab;
                }
                foreach ($missingTabs as $missingTab) {
                    if ($missingTab['name'] !== 'assigned') {
                        $missingTab['order'] = $order++;
                        $newConfig[] = $missingTab;
                    }
                }
                $config = $newConfig;
                $existConfig->value = $config;
                $existConfig->save();
            }
        }

        return $this->sendSuccess([
            'data' => $config
        ]);
    }

    /**
     * Save task tabs configuration
     */
    public function saveTaskTabsConfig(Request $request)
    {
        // Security: Verify nonce
        SecurityService::checkAjaxNonce('karasuno-project-manager');
        $config = $request->get('tabs');

        if (count(array_filter($config, fn($tab) => $tab['visible'] == 'true')) == 0) {
            return $this->sendError([
                'message' => __('At least one tab must be visible', 'karasuno-project-manager')
            ], 400);
        }

        if (empty($config) || !is_array($config)) {
            return $this->sendError([
                'message' => __('Invalid data format', 'karasuno-project-manager')
            ], 400);
        }
        $userId = get_current_user_id();

        $exit = Meta::where('object_id', $userId)->where('key', 'kpm_task_tabs_config')->first();

        if ($exit) {
            $exit->value = $config;
            $exit->save();
        } else {
            $exit = Meta::create([
                'object_id'   => $userId,
                'object_type' => 'option',
                'key'         => Constant::KPM_TASK_TABS_CONFIG,
                'value'       => $config
            ]);
        }
        $config = $exit->value;

        return $this->sendSuccess([
            'message' => __('Configuration saved successfully', 'karasuno-project-manager'),
            'config' => $config
        ]);
    }
    /**
     * Get CRM contacts associated with tasks in a board
     * 
     * @param int $board_id Board ID
     * @return \WP_REST_Response Associated contacts list
     */
    public function getAssociatedCrmContacts(int $board_id)
    {
        $contactsInTasks = Task::where('board_id', $board_id)
                                ->whereNotNull('crm_contact_id')
                                ->get();
        
        if ($contactsInTasks->isEmpty()) {
            return $this->sendSuccess([], 200);
        }
                        
        $contactIds = $contactsInTasks->pluck('crm_contact_id')
                                    ->unique()
                                    ->toArray();
                        
        $allContacts = Subscriber::whereIn('id', $contactIds)->get();
                        
         if ($allContacts->isEmpty()) {
            return $this->sendSuccess([], 200);
        }
                        
        $formattedContacts = [];
        foreach ($allContacts as $contact) {
            $name = trim($contact->first_name . ' ' . $contact->last_name);
                        
            $formattedContacts[] = [
                'id' => $contact->id,
                'display_name' => $name,
                'email' => $contact->email,
                'photo' => karasuno_project_manager_user_avatar($contact->user_email, $name),
                ];
            }
            if (!empty($formattedContacts)) {
                usort($formattedContacts, function ($a, $b) {
                return strcmp($a['display_name'], $b['display_name']);
            });
        }
                        
    return $this->sendSuccess($formattedContacts, 200);
    }
    
    /**
     * Clone a task with optional subtasks, labels, assignees, etc.
     * 
     * @param Request $request HTTP request containing clone options
     * @param int $board_id Board ID
     * @param int $task_id Task ID to clone
     * @return \WP_REST_Response Cloned task information
     */
    public function cloneTask(Request $request, int $board_id, int $task_id) 
    {
        $taskData = $this->taskSanitizeAndValidate($request->all(), [
            'title'          => 'required|string',
            'stage_id'       => 'required|numeric',
            'assignee'       => 'required',
            'subtask'        => 'required',
            'label'          => 'required',
            'attachment'     => 'required',
            'comment'        => 'required',
        ]);
        try {
            $taskData = karasuno_project_manager_string_to_bool($taskData);
            $clonedTask = $this->taskService->cloneTask($task_id, $taskData);

            return $this->sendSuccess([
                'message' => __('Task has been cloned successfully', 'karasuno-project-manager'),
                'task' => $clonedTask,
                'updatedTasks' => $this->taskService->getLastOneMinuteUpdatedTasks($clonedTask->board_id)
            ], 200);
        } catch (\Exception $e) {
            return $this->sendError($e->getMessage(), 400);
        }
    }
}
