<?php

namespace KarasunoProjectManager\App\Http\Controllers;

use KarasunoProjectManager\App\Services\SecurityService;

use KarasunoProjectManager\App\Models\Attachment;
use KarasunoProjectManager\App\Models\Meta;
use KarasunoProjectManager\App\Models\Relation;
use KarasunoProjectManager\App\Models\Task;
use KarasunoProjectManager\App\Models\User;
use KarasunoProjectManager\App\Models\Board;
use KarasunoProjectManager\App\Services\CommentService;
use KarasunoProjectManager\App\Services\Constant;
use KarasunoProjectManager\App\Services\Helper;
use KarasunoProjectManager\App\Models\Stage;
use KarasunoProjectManager\App\Services\StageService;
use KarasunoProjectManager\App\Services\TaskService;
use KarasunoProjectManager\App\Services\BoardService;
use KarasunoProjectManager\App\Services\UploadService;
use KarasunoProjectManager\Framework\Http\Request\Request;
use KarasunoProjectManager\App\Services\PermissionManager;
use KarasunoProjectManager\App\Services\CacheService;
use KarasunoProjectManager\App\Hooks\Handlers\BoardHandler;
use KarasunoProjectManager\App\Hooks\Handlers\BoardMenuHandler;
use KarasunoProjectManager\App\Services\LabelService;
use KarasunoProjectManager\Framework\Support\Arr;
use KarasunoProjectManager\Framework\Support\Collection;
use KarasunoProjectManagerPro\App\Services\AttachmentService;
use KarasunoProjectManagerPro\App\Services\CustomFieldService;
use KarasunoProjectManagerPro\App\Services\ProHelper;
use KarasunoProjectManagerPro\App\Services\RemoteUrlParser;
use FluentCrm\App\Models\Subscriber;

class BoardController extends Controller
{
    private $boardService;
    private $taskService;
    private $stageService;
    private $labelService;

    public function __construct(
        BoardService $boardService,
        TaskService  $taskService,
        StageService $stageService,
        LabelService $labelService
    )
    {
        parent::__construct();
        $this->boardService = $boardService;
        $this->taskService = $taskService;
        $this->stageService = $stageService;
        $this->labelService = $labelService;
    }

    public function getBoards(Request $request)
    {
        // Note: Security is handled by AuthPolicy permission callback for REST API
        $per_page = $request->getSafe('per_page', 'intval', Constant::DEFAULT_PER_PAGE);
        $userId = get_current_user_id();
        $type = $request->getSafe('type', 'sanitize_text_field', 'to-do');

        $order   = $request->getSafe('order', 'sanitize_text_field', 'created_at');
        $orderBy = $request->getSafe('orderBy', 'sanitize_text_field', 'DESC');
        $searchInput = $request->getSafe('searchInput', 'sanitize_text_field');

        $option = $request->getSafe('option', 'sanitize_text_field');
        $folderId = $request->getSafe('fid', 'intval'); // Get folder ID from request

        // Generate cache key based on request parameters
        $cacheParams = [
            'user_id' => $userId,
            'type' => $type,
            'order' => $order,
            'orderBy' => $orderBy,
            'search' => $searchInput,
            'option' => $option,
            'folder_id' => $folderId,
            'per_page' => $per_page,
        ];
        $cacheKey = CacheService::generateKey('boards_list', $cacheParams);
        
        // Don't cache if search is active (results change frequently)
        if (!empty($searchInput)) {
            return $this->fetchBoards($request, $per_page, $userId, $type, $order, $orderBy, $searchInput, $option, $folderId);
        }
        
        // Cache for 2 minutes
        return CacheService::remember($cacheKey, function () use ($request, $per_page, $userId, $type, $order, $orderBy, $searchInput, $option, $folderId) {
            return $this->fetchBoards($request, $per_page, $userId, $type, $order, $orderBy, $searchInput, $option, $folderId);
        }, Constant::CACHE_EXPIRATION_SHORT);
    }

    /**
     * Fetch boards from database
     * 
     * @param Request $request HTTP request
     * @param int $per_page Items per page
     * @param int $userId User ID
     * @param string $type Board type
     * @param string $order Order field
     * @param string $orderBy Order direction
     * @param string $searchInput Search term
     * @param string $option Option (archived, etc)
     * @param int|null $folderId Folder ID
     * @return \WP_REST_Response
     */
    private function fetchBoards(Request $request, int $per_page, int $userId, string $type, string $order, string $orderBy, string $searchInput, string $option, ?int $folderId)
    {

        // Initialize the query based on archive status
        if ($option == 'archived') {
            $relatedBoardsQuery = Board::whereNotNull('archived_at')->where('type', 'to-do')->byAccessUser($userId);
        } else {
            $relatedBoardsQuery = Board::whereNull('archived_at')->where('type', 'to-do')->byAccessUser($userId);
        }

        // If folder ID is provided, filter boards by folder
        if ($folderId && defined('KARASUNO_PROJECT_MANAGER_PRO')) {
            $boardIds = ProHelper::getBoardIdsByFolder($folderId);
            $relatedBoardsQuery = $relatedBoardsQuery->whereIn('id', $boardIds);
        }

        // Add search functionality
        if (!empty($searchInput)) {
            $relatedBoardsQuery = $relatedBoardsQuery->where('title', 'like', '%' . $searchInput . '%');
        }

        $relatedBoards = $relatedBoardsQuery->orderBy($order, $orderBy)
                                            ->withCount('completedTasks')
                                            ->with('stages', 'users')
                                            ->paginate($per_page);

        foreach ($relatedBoards as $relatedBoard) {
            $relatedBoard->users = Helper::sanitizeUserCollections($relatedBoard->users);
            $relatedBoard->is_pinned = $this->boardService->isPinned($relatedBoard->id);
        }

        $response = [
            'boards' => $relatedBoards
        ];

        // Include folder mapping if pro version is available - ALWAYS include for consistency
        if (defined('KARASUNO_PROJECT_MANAGER_PRO')) {
            $response['folder_mapping'] = $this->getBoardFolderMapping($userId);
            if ($folderId) {
                $response['current_folder'] = $this->getCurrentFolderInfo($folderId);
            }
        } else {
            // Include empty folder mapping for consistency
            $response['folder_mapping'] = [];
        }

        return $this->sendSuccess($response);
    }

    /**
     * Get folder mapping for boards
     */
    private function getBoardFolderMapping($userId)
    {
        if (!defined('KARASUNO_PROJECT_MANAGER_PRO')) {
            return [];
        }

        $folderService = new \KarasunoProjectManagerPro\App\Services\FolderService();
        $folders = $folderService->getFolders($userId);

        $mapping = [];
        foreach ($folders as $folder) {
            $mapping[$folder->id] = [
                'id' => $folder->id,
                'title' => $folder->title,
                'board_ids' => $folder->boards ? $folder->boards->pluck('id')->toArray() : []
            ];
        }

        return $mapping;
    }

    /**
     * Get current folder information
     */
    private function getCurrentFolderInfo($folderId)
    {
        if (!defined('KARASUNO_PROJECT_MANAGER_PRO')) {
            return null;
        }

        $folderService = new \KarasunoProjectManagerPro\App\Services\FolderService();
        $folder = $folderService->getFolderById($folderId);

        if (!$folder) {
            return null;
        }

        return [
            'id' => $folder->id,
            'title' => $folder->title,
            'board_count' => $folder->boards ? $folder->boards->count() : 0
        ];
    }

    /**
     * Get the list of boards and their associated stages for the current user.
     *
     * @param \KarasunoProjectManager\Framework\Http\Request\Request $request
     * @return \WP_REST_Response
     */
    public function getBoardsList(Request $request)
    {
        // Note: Security is handled by AuthPolicy permission callback for REST API
        $userId = get_current_user_id();

        // Query to fetch boards that are not archived and accessible by the user
        $relatedBoardsQuery = Board::whereNull('archived_at')->where('type', 'to-do')->byAccessUser($userId);

        $relatedBoards = $relatedBoardsQuery->with('stages')->get();

        // Fetch the stages associated with the boards
        $stages = Stage::whereIn('board_id', $relatedBoards->pluck('id'))->where('archived_at', null)->get();

        return $this->sendSuccess([
            'boards' => $relatedBoards,
            'all_stages' => $stages,
        ], 200);
    }
    public function getOnlyBoardsByUser(Request $request)
    {
        // Security: Verify nonce
        SecurityService::checkAjaxNonce('karasuno-project-manager');
        try {
            $userId = get_current_user_id();

            $searchInput = $request->getSafe('searchInput', 'sanitize_text_field');

            $relatedBoardsQuery = Board::whereNull('archived_at')->where('type', 'to-do')->byAccessUser($userId);

            if (!empty($searchInput)) {
                $relatedBoardsQuery = $relatedBoardsQuery->where('title', 'like', '%' . $searchInput . '%');
            }

            $relatedBoards = $relatedBoardsQuery->orderBy('created_at', 'DESC')->get();

            return $this->sendSuccess([
                'boards' => $relatedBoards
            ], 200);
        } catch (\Exception $e) {
            return $this->sendError($e->getMessage(), 404);
        }
    }

    public function getRecentBoards()
    {
        $boards = $this->boardService->getRecentBoards();

        if (!$boards || $boards->isEmpty()) {
            $boards = Board::where('type', 'to-do')->byAccessUser(get_current_user_id())
                ->limit(4)
                ->withCount('completedTasks')
                ->with(['stages', 'users'])
                ->get();
        }

        foreach ($boards as $board) {
            $board->users = Helper::sanitizeUserCollections($board->users);
            $board->is_pinned = $this->boardService->isPinned($board->id);
        }

        return [
            'boards' => $boards,
        ];
    }

    /*
     * TODO: Refactor this method , remove this
     */
    public function getBoardsByType($type)
    {
        $boards = $this->boardService->getBoardsByType($type);

        return $this->sendSuccess([
            'boards' => $boards,
        ], 200);
    }

    public function createFirstBoard(Request $request)
    {
        // Security: Verify nonce
        SecurityService::checkAjaxNonce('karasuno-project-manager');
        $boardData = $this->boardSanitizeAndValidate($request->get('board'), [
            'title'          => 'required|string',
            'description'    => 'nullable',
            'type'           => 'required|string',
            'currency'       => 'nullable|string',
            'crm_contact_id' => 'nullable|numeric',
        ]);

        $postStages = $request->get('stages');
        $stageData = array();
        foreach ($postStages as $stage) {
            $temp = $this->stageSanitizeAndValidate($stage, [
                'title' => 'required|string',
            ]);
            $stageData[] = $temp;
        }

        $taskData = null;
        if ($request->get('task')) {
            $taskData = $this->taskSanitizeAndValidate($request->get('task'), [
                'title' => 'required|string',
            ]);
        }

        $board = $this->boardService->createBoard($boardData);
        $this->labelService->createDefaultLabel($board->id);
        $type = ucfirst($boardData['type']);
        $stage = $this->stageService->createStages($board, $stageData);

        if ($taskData) {
            $taskData['board_id'] = $board->id;
            $taskData['stage_id'] = $stage->id;
            $this->taskService->createTask($taskData, $board->id);
        }

        do_action('karasuno_project_manager/board_created', $board);

        return [
            'message' => __('Board has been created', 'karasuno-project-manager'),
            'board'   => $board,
        ];
    }

    public function skipOnboarding(Request $request)
    {
        // Security: Verify nonce
        SecurityService::checkAjaxNonce('karasuno-project-manager');
        $onboarding = Meta::where('key', Constant::KPM_ONBOARDING)->first();
        if($onboarding && $onboarding->value == 'no'){
            $onboarding->value = 'yes' ;
            $onboarding->save();
        }

        return [
            'message' => __('Onboarding skipped successfully', 'karasuno-project-manager'),
        ];
    }

    public function create(Request $request)
    {
        // Security: Verify nonce
        SecurityService::checkAjaxNonce('karasuno-project-manager');
        $boardData = $this->boardSanitizeAndValidate($request->get('board'), [
            'title'          => 'required|string',
            'description'    => 'nullable',
            'type'           => 'required|string',
            'currency'       => 'nullable|string',
            'crm_contact_id' => 'nullable|numeric',
            'folder_id'      => 'nullable',
        ]);

        try {
            $board = $this->boardService->createBoard($boardData);
            $this->labelService->createDefaultLabel($board->id);
            $type = ucfirst($boardData['type']);

            if (isset($boardData['type']) && $boardData['type'] == 'roadmap') {
                $this->stageService->createRoadmapStages($board, $request->get('stages'));
            } else {
                $this->stageService->createDefaultStages($board);
            }

            // if board is created from crm contact
            if (isset($boardData['crm_contact_id'])) {
                $this->boardService->updateAssociateMember($boardData['crm_contact_id'], $board->id);
            }

            do_action('karasuno_project_manager/board_created', $board);


            if(defined('KARASUNO_PROJECT_MANAGER_PRO')) {
                if ($request->get('folder_id')) {
                    // do sanitize folder ID
                    $folderId = $request->get('folder_id');
                    (new \KarasunoProjectManagerPro\App\Services\FolderService())->addBoardToFolder($folderId, [$board->id]);
                }
            }

            $message = __('Board has been created successfully', 'karasuno-project-manager');

            return $this->sendSuccess([
                'message' => $message,
                'board'   => $board,
            ], 201);
        } catch (\Exception $e) {
            return $this->sendError($e->getMessage(), 400);
        }
    }

    public function getArchivedStage(Request $request, $board_id)
    {
        try {
            $pagination = $request->getSafe('noPagination', 'boolval', false);
            $per_page = $request->getSafe('per_page', 'intval', 30);
            $page = $request->getSafe('page', 'intval', 1);

            if ($pagination) {
                $stages = Stage::where('board_id', $board_id)
                    ->whereNotNull('archived_at')
                    ->orderBy('created_at', 'DESC')
                    ->get();
            } else {
                $stages = Stage::where('board_id', $board_id)
                    ->whereNotNull('archived_at')
                    ->orderBy('created_at', 'DESC')
                    ->paginate($per_page, ['*'], 'page', $page);
            }

            return $this->sendSuccess([
                'stages' => $stages,
            ], 200);
        } catch (\Exception $e) {
            return $this->sendError($e->getMessage(), 404);
        }
    }

    public function find($board_id)
    {
        try {
        $board = Board::findOrFail($board_id);
        $board->background = maybe_unserialize($board->background);
        $board->createdOn = $board->created_at->format('Y-m-d');

        $board->load(['users', 'stages', 'labels', 'owner']);

            if (defined('KARASUNO_PROJECT_MANAGER_PRO')){
            $customFiledPositionMeta = $board->getMetaByKey('custom_field_positions');
            if(!$customFiledPositionMeta) {
                (new CustomFieldService())->reIndexCustomFieldPositions($board_id);
                $board->updateMeta('custom_field_positions', 'yes');
            }
            
            $board->load(['customFields']);
        }

        $this->boardService->updateRecentBoards($board_id);

        $board->labelColor = Constant::TRELLO_COLOR_MAP;
        $board->labelColorText = Constant::TEXT_COLOR_MAP;

        $board->users = Helper::sanitizeUserCollections($board->users);
        $board->owner = Helper::sanitizeUserCollections($board->owner);

        $board->is_pinned = $this->boardService->isPinned($board->id);

        $board = apply_filters('karasuno_project_manager/board_find', $board);

        // Get stages into a temporary variable to avoid indirect modification issues
        $stages = isset($board->stages) ? $board->stages : null;
        
        // Ensure stages is always an array
        if ($stages === null) {
            $stages = [];
        } elseif (is_object($stages) && method_exists($stages, 'toArray')) {
            $stages = $stages->toArray();
        } elseif (!is_array($stages)) {
            $stages = [];
        }
        
        // Normalize stages: convert all stage objects to arrays and ensure tasks is always an array
        if (is_array($stages)) {
            $normalizedStages = [];
            foreach ($stages as $stage) {
                if (is_object($stage)) {
                    $stageArray = method_exists($stage, 'toArray') ? $stage->toArray() : (array) $stage;
                    if (!isset($stageArray['tasks']) || !is_array($stageArray['tasks'])) {
                        $stageArray['tasks'] = [];
                    }
                    $normalizedStages[] = $stageArray;
                } elseif (is_array($stage)) {
                    if (!isset($stage['tasks']) || !is_array($stage['tasks'])) {
                        $stage['tasks'] = [];
                    }
                    $normalizedStages[] = $stage;
                }
            }
            $stages = $normalizedStages;
        }
        
        // Assign normalized stages back to board
        $board->stages = $stages;

        // Final normalization: Convert board to array and ensure all nested structures are arrays
        // This is critical for Vue.js reactivity and .length property access
        $normalizedBoard = $this->normalizeBoardForJson($board);
        
        // Triple-check: ensure stages and tasks are arrays in the final response
        // This is the last line of defense before JSON serialization
        // CRITICAL: Vue.js expects stages to always be an array, never undefined or null
        if (!isset($normalizedBoard['stages']) || !is_array($normalizedBoard['stages'])) {
            $normalizedBoard['stages'] = [];
        }
        
        // Ensure each stage has tasks as array (Vue.js .map() and .filter() require arrays)
        $finalStages = [];
        if (is_array($normalizedBoard['stages'])) {
            foreach ($normalizedBoard['stages'] as $stage) {
                // Convert stage to array if it's an object
                $finalStage = is_array($stage) ? $stage : (array) $stage;
                
                // CRITICAL: tasks must always be an array for Vue.js .length access
                if (!isset($finalStage['tasks']) || !is_array($finalStage['tasks'])) {
                    $finalStage['tasks'] = [];
                }
                
                // Ensure stage has required properties
                if (!isset($finalStage['id'])) {
                    $finalStage['id'] = 0;
                }
                if (!isset($finalStage['position'])) {
                    $finalStage['position'] = 0;
                }
                
                $finalStages[] = $finalStage;
            }
        }
        $normalizedBoard['stages'] = $finalStages;
        
        $boardData = [
            'board' => $normalizedBoard
        ];
        
        return $this->sendSuccess($boardData);
        } catch (\Exception $e) {
            // Log error for debugging
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('BoardController::find error: ' . $e->getMessage());
                error_log('Stack trace: ' . $e->getTraceAsString());
            }
            
            return $this->sendError([
                'message' => __('Failed to load board. Please try again.', 'karasuno-project-manager'),
                'error' => WP_DEBUG ? $e->getMessage() : null
            ], 500);
        }
    }

    /**
     * Normalize board object/array to ensure all nested structures are arrays
     * This prevents "Cannot read properties of undefined (reading 'length')" errors in Vue.js
     * 
     * @param mixed $board Board object or array
     * @return array Normalized board array
     */
    private function normalizeBoardForJson($board)
    {
        // Convert board to array if it's an object
        if (is_object($board)) {
            // Try toArray first, then fallback to array cast
            if (method_exists($board, 'toArray')) {
                $boardArray = $board->toArray();
            } else {
                // Use json_encode/decode to properly serialize nested objects
                // Handle circular references by using JSON_INVALID_UTF8_IGNORE flag
                $json = @json_encode($board, JSON_INVALID_UTF8_IGNORE | JSON_UNESCAPED_UNICODE);
                if ($json === false) {
                    // If json_encode fails (circular reference), use array cast
                    $boardArray = (array) $board;
                } else {
                    $boardArray = json_decode($json, true);
                if (!is_array($boardArray)) {
                    $boardArray = (array) $board;
                    }
                }
            }
        } else {
            $boardArray = (array) $board;
        }
        
        // Ensure stages is always an array (critical for Vue.js .length access)
        if (!isset($boardArray['stages']) || !is_array($boardArray['stages'])) {
            $boardArray['stages'] = [];
        }
        
        // Normalize each stage to ensure tasks is always an array
        $normalizedStages = [];
        if (is_array($boardArray['stages'])) {
            foreach ($boardArray['stages'] as $stage) {
                // Convert stage to array
                if (is_object($stage)) {
                    if (method_exists($stage, 'toArray')) {
                        $stageArray = $stage->toArray();
                    } else {
                        $stageArray = json_decode(json_encode($stage), true);
                        if (!is_array($stageArray)) {
                            $stageArray = (array) $stage;
                        }
                    }
                } else {
                    $stageArray = (array) $stage;
                }
                
                // Ensure tasks is always an array (critical for Vue.js .length access)
                if (!isset($stageArray['tasks']) || !is_array($stageArray['tasks'])) {
                    $stageArray['tasks'] = [];
                }
                
                // Ensure all other required properties are initialized
                if (!isset($stageArray['id'])) {
                    $stageArray['id'] = 0;
                }
                
                $normalizedStages[] = $stageArray;
            }
        }
        
        $boardArray['stages'] = $normalizedStages;
        
        // Final safety check: ensure board has all required array properties
        if (!isset($boardArray['labels']) || !is_array($boardArray['labels'])) {
            $boardArray['labels'] = [];
        }
        if (!isset($boardArray['users']) || !is_array($boardArray['users'])) {
            $boardArray['users'] = [];
        }
        
        return $boardArray;
    }

    public function update(Request $request, $board_id)
    {
        $boardData = $this->boardSanitizeAndValidate($request->only(['title', 'description']), [
            'title'       => 'required|string',
            'description' => 'nullable|string',
        ]);

        $board = Board::findOrFail($board_id);

        $oldBoard = clone $board;
        $board->fill($boardData);
        $board->save();

        do_action('karasuno_project_manager/board_updated', $board, $oldBoard);

        return [
            'message' => __('Board has been updated', 'karasuno-project-manager'),
            'board'   => $board,
            'stages'  => $board->stages()->get(),  
        ];
    }

    public function archiveStage($board_id, $stage_id)
    {
        try {
            $stage = Stage::findOrFail($stage_id);
            $board = Board::findOrFail($stage->board_id);

            $updatedStage = $this->boardService->archiveStage($board->id, $stage);

            return $this->sendSuccess([
                'updatedStage' => $updatedStage,
                'message'      => __('Stage has been archived', 'karasuno-project-manager'),
            ], 200);
        } catch (\Exception $e) {
            return $this->sendError($e->getMessage(), 400);
        }
    }

    public function restoreStage($board_id, $stage_id)
    {
        try {
            $stage = Stage::findOrFail($stage_id);
            $board = Board::findOrFail($board_id);

            $updatedStage = $this->boardService->restoreStage($board->id, $stage);

            return $this->sendSuccess([
                'success' => true,
                'updatedStage' => $updatedStage,
                'message' => __('Stage has been restored', 'karasuno-project-manager')
            ], 200);
        } catch (\Exception $e) {
            return $this->sendError($e->getMessage(), 400);
        }
    }


    public function repositionStages(Request $request, $board_id)
    {
        $incomingList = $request->get('list');
        try {
            $this->boardService->repositionStages($board_id, $incomingList);
            return $this->sendSuccess([
                'message'       => __('Stages Reordered', 'karasuno-project-manager'),
                'updatedStages' => $this->stageService->getLastOneMinuteUpdatedStages($board_id)
            ], 200);
        } catch (\Exception $e) {
            return $this->sendError($e->getMessage(), 400);
        }
    }

    public function getAssigneesByBoard($board_id)
    {
        return $this->sendSuccess([
            'data' => $this->boardService->getAssigneesByBoard($board_id),
        ], 200);
    }

    public function delete($board_id)
    {
        try {
            if (!PermissionManager::isAdmin()) {
                throw new \Exception('You do not have permission to delete this board', 400);
            }
            $this->boardService->deleteBoard($board_id);

            return $this->sendSuccess([
                'message' => __('Board has been deleted', 'karasuno-project-manager'),
            ], 200);
        } catch (\Exception $e) {
            return $this->sendError($e->getMessage(), 400);
        }
    }

    public function getCurrencies()
    {
        return BoardHandler::getCurrencies();
    }

    public function getActivities(Request $request, $board_id)
    {
        try {
            $activities = $this->boardService->getActivities($board_id, $request->all());
            return $this->sendSuccess([
                'activities' => $activities,
            ], 200);
        } catch (\Exception $e) {
            return $this->sendError($e->getMessage(), 404);
        }
    }

    /**
     * Get all attachments from all tasks in a board
     *
     * @param int $board_id
     * @return \WP_REST_Response
     */
    public function getBoardAttachments($board_id)
    {
        try {
            if (!defined('KARASUNO_PROJECT_MANAGER_PRO')) {
                return $this->sendSuccess([
                    'attachments' => []
                ], 200);
            }

            // Get all tasks in the board
            $tasks = Task::where('board_id', $board_id)
                ->whereNull('archived_at')
                ->with('attachments')
                ->get();

            $allAttachments = [];
            foreach ($tasks as $task) {
                if ($task->attachments && is_array($task->attachments)) {
                    foreach ($task->attachments as $attachment) {
                        $attachment['task_id'] = $task->id;
                        $attachment['task_title'] = $task->title;
                        $allAttachments[] = $attachment;
                    }
                }
            }

            return $this->sendSuccess([
                'attachments' => $allAttachments,
                'total' => count($allAttachments)
            ], 200);
        } catch (\Exception $e) {
            return $this->sendError($e->getMessage(), 400);
        }
    }

    /*
     * TODO: Refactor this method - for Masiur
     */
    public function getBoardUsers($board_id)
    {
        $board = Board::findOrFail($board_id);

        $boardObjects = Relation::where('object_type', 'board_user')
            ->where('object_id', $board_id)
            ->get()->keyBy('foreign_id');

        $superAdminIds = Meta::query()->where('object_type', Constant::KARASUNO_PROJECT_MANAGER_ADMIN)
            ->get()->pluck('object_id')->toArray();

        $userIds = $boardObjects->pluck('foreign_id')->toArray();

        $coreUsers = [];
        if ($userIds) {
            // Get the users who are in the board (members and managers
            $coreUsers = get_users([
                'include' => $userIds
            ]);
        }

        $formattedUsers = [];

        foreach ($coreUsers as $user) {
            $name = trim($user->first_name . ' ' . $user->last_name);
            if (!$name) {
                $name = $user->display_name;
            }

            $boardRelation = $boardObjects[$user->ID] ?? null;


            $formattedUsers[] = [
                'ID'           => $user->ID,
                'display_name' => $name,
                'user_login'   => $user->user_login,
                'email'        => $user->user_email,
                'photo'        => karasuno_project_manager_user_avatar($user->user_email, $name),
                'role'         => $this->boardUserRole($boardRelation),
                'is_super'     => in_array($user->ID, $superAdminIds),
                'is_wpadmin'   => $user->has_cap('manage_options')
            ];
        }

        // order formatted users by display_name
        usort($formattedUsers, function ($a, $b) {
            return strcmp($a['display_name'], $b['display_name']);
        });

        $returnData = [
            'users'         => Helper::sanitizeUsersArray($formattedUsers, $board_id),
            'global_admins' => []
        ];

        if (!PermissionManager::isAdmin(get_current_user_id())) {
            return $returnData;
        }

        /*
         * These are the rest of the admin users who are not in the board
         */
        $adminUserIds = Meta::query()->where('object_type', Constant::KARASUNO_PROJECT_MANAGER_ADMIN)
            ->whereNotIn('object_id', $userIds)
            ->get()
            ->pluck('object_id')
            ->toArray();

        if ($adminUserIds) {
            $adminUsers = get_users([
                'include' => $adminUserIds,
            ]);

            $formattedAdminUsers = [];

            foreach ($adminUsers as $user) {
                $name = trim($user->first_name . ' ' . $user->last_name);
                if (!$name) {
                    $name = $user->display_name;
                }

                $formattedAdminUsers[] = [
                    'ID'           => $user->ID,
                    'display_name' => $name,
                    'email'        => $user->user_email,
                    'photo'        => karasuno_project_manager_user_avatar($user->user_email, $name),
                    'role'         => 'admin',
                    'is_super'     => in_array($user->ID, $superAdminIds),
                    'is_wpadmin'   => $user->has_cap('manage_options')
                ];
            }

            // order formatted users by display_name
            usort($formattedAdminUsers, function ($a, $b) {
                return strcmp($a['display_name'], $b['display_name']);
            });

            $returnData['global_admins'] = Helper::sanitizeUsersArray($formattedAdminUsers, $board_id);
        }

        return $this->sendSuccess($returnData, 200);
    }


    public function removeUserFromBoard($board_id, $userId)
    {
        $this->boardService->removeUserFromBoard($board_id, $userId);

        if (!PermissionManager::isAdmin($userId)) {
            $this->boardService->removeFromRecentlyOpened($board_id, $userId);
        }

        return [
            'message' => __('Member removed successfully', 'karasuno-project-manager'),
        ];
    }

    public function addMembersInBoard(Request $request, $board_id)
    {
        $memberId = $request->getSafe('memberId');
        $isViewerOnly = $request->getSafe('isViewerOnly');
        $member = $this->boardService->addMembersInBoard($board_id, $memberId, $isViewerOnly);
        if (!$member) {
            return $this->sendError([
                'message' => __('User already a member', 'karasuno-project-manager'),
            ], 304);
        }


        return [
            'message' => __('Member added successfully', 'karasuno-project-manager'),
            'member'  => Helper::sanitizeUserCollections($member)
        ];
    }

    private function boardSanitizeAndValidate($data, array $rules = [])
    {
        $data = Helper::sanitizeBoard($data);

        return $this->validate($data, $rules);
    }

    private function stageSanitizeAndValidate($data, array $rules = [])
    {
        $data = Helper::sanitizeStage($data);

        return $this->validate($data, $rules);
    }

    private function taskSanitizeAndValidate($data, array $rules = [])
    {
        $data = Helper::sanitizeTask($data);

        return $this->validate($data, $rules);
    }

    public function searchBoards(Request $request)
    {
        // Security: Verify nonce
        SecurityService::checkAjaxNonce('karasuno-project-manager');
        $per_page = $request->getSafe('per_page', 'intval', 10);
        $search_input = $request->getSafe('searchInput', 'sanitize_text_field', '');
        $type = $request->getSafe('type', 'sanitize_text_field', 'to-do');

        $currentUserId = get_current_user_id();

        if (PermissionManager::isAdmin($currentUserId)) {
            $boards = Board::query()->where('type', $type)
                ->where('title', 'like', '%' . $search_input . '%')
                ->with('stages', 'tasks', 'users')
                ->paginate($per_page);

            foreach ($boards as $board) {
                $board->users = Helper::sanitizeUserCollections($board->users);
            }

        } else {
            $currentUser = User::find($currentUserId);
            $boards = $currentUser->boards()->where('type', $type)->where('title', 'like', '%' . $search_input . '%')->paginate($per_page);
        }

        return [
            'boards' => $boards,
        ];
    }

    public function getUsersOfBoards()
    {
        $userBoards = $this->boardService->getUsersOfBoards();

        return $this->sendSuccess([
            'userBoards' => $userBoards,
        ], 200);
    }



    /**
     * Refactor this code form me - Masiur
     * change stage settings is_public for roadmap user and admin view
     * @param $board_id
     * @param $stage_id
     * @return
     */
    public function changeStageView($board_id, $stage_id)
    {
        try {
            $stage = Stage::findOrFail($stage_id);
            $message = __('The stage is made public!', 'karasuno-project-manager');
            $settings = $stage->settings;

            if (isset($settings['is_public'])) {
                if ($settings['is_public']) {
                    $settings['is_public'] = false;
                    $message = __('The stage is made admin only!', 'karasuno-project-manager');
                } else {
                    $settings['is_public'] = true;
                }
            } else {
                $settings['is_public'] = true;
            }

            $stage->settings = $settings;
            $stage->save();
            return $this->sendSuccess([
                'message' => $message,
                'stage'   => $stage
            ]);
        } catch (\Exception $e) {
            return $this->sendError($e->getMessage(), 400);
        }
    }


    /**
     * Set board background image or color
     * @param \KarasunoProjectManager\Framework\Http\Request\Request $request
     * @return
     */
    public function setBoardBackground(Request $request, $board_id)
    {
        // sanitize and validate image_url
        if ($request->image_url) {
            $backgroundData = $this->boardSanitizeAndValidate($request->all(), [
                "id"        => 'required',
                'image_url' => 'required|string|url',
            ]);
        }

        // sanitize and validate color
        if ($request->color) {
            $backgroundData = $this->boardSanitizeAndValidate($request->all(), [
                "id"    => 'required',
                'color' => 'required',
            ]);
        }

        try {
            if (!$board_id) {
                $errorMessage = __('Board id is required', 'karasuno-project-manager');
                throw new \Exception($errorMessage, 400);
            }

            return $this->sendSuccess([
                'message'    => __('Background updated successfully', 'karasuno-project-manager'),
                'background' => $this->boardService->setBoardBackground($backgroundData, $board_id),
            ]);
        } catch (\Exception $e) {
            return $this->sendError($e->getMessage(), 400);
        }
    }


    /**
     * Summary of getStageTaskAvailablePositions
     * @param mixed $board_id
     * @param mixed $stage_slug
     * @return $availablePositions as an array
     * @throws \Exception
     */
    public function getStageTaskAvailablePositions($board_id, $stage_id)
    {
        try {
            if ($board_id && $stage_id) {
                $availablePositions = $this->boardService->getStageTaskAvailablePositions($board_id, $stage_id);
                return $this->sendSuccess([
                    'availablePositions' => $availablePositions
                ], 200);
            } else {
                $message = '';
                if (!$board_id) {
                    $message = 'Board id ';
                }
                if (!$stage_id) {
                    $message = 'Stage ';
                }
                throw new \Exception($message . 'is required', 400);
            }
        } catch (\Exception $e) {
            return $this->sendError($e->getMessage(), 400);
        }
    }

    public function getAssociateCrmContacts($board_id)
    {
        try {
            $contactAssociatedTasks = Task::with('board')->where('board_id', $board_id)
                ->whereNotNull('crm_contact_id')
                ->get();

            $formattedContacts = Collection::make($contactAssociatedTasks)
                ->groupBy('crm_contact_id')
                ->map(function ($tasks, $contactId) {
                    $subscriber = Subscriber::find($contactId);
                    if (!$subscriber) {
                        return null; // Skip if subscriber not found
                    }

                    return [
                        'name'           => $subscriber->first_name . ' ' . $subscriber->last_name,
                        'photo'          => $subscriber->photo,
                        'email'          => $subscriber->email,
                        'crm_contact_id' => $contactId,
                        'id'             => $contactId,
                        'tasks'          => $tasks,
                    ];
                })
                ->filter()->toArray();


            return $this->sendSuccess([
                'associatedContacts' => $formattedContacts
            ], 200);
        } catch (\Exception $e) {
            return $this->sendError($e->getMessage(), 404);
        }
    }

    public function updateAssociateCrmContact(Request $request, $board_id)
    {
        $value = $request->getSafe('value');
        $this->boardService->updateAssociateMember($value, $board_id);

        return $this->sendSuccess([
            'message' => __('Associated Crm Member has been updated', 'karasuno-project-manager'),
        ], 200);
    }

    public function hasDataChanged($board_id)
    {
        return $this->boardService->hasDataChanged($board_id);
    }

    public function createStage(Request $request, $board_id)
    {
        $stageData = $this->stageSanitizeAndValidate($request->all(), [
            'title' => 'required|string',
            'position' => 'nullable|numeric'
        ]);

        $board = Board::find($board_id);
        $stage = $this->stageService->createStage($stageData, $board_id);

        do_action('karasuno_project_manager/board_stage_added', $board, $stage);

        $updatedStates = (new StageService())->getLastOneMinuteUpdatedStages($board_id);

        return [
            'updatedStages' => $updatedStates,
            'message'       => __('stage has been created', 'karasuno-project-manager'),
        ];
    }

    public function moveAllTasks(Request $request, $board_id)
    {
        $oldStageId = $request->getSafe('oldStageId', 'intval');
        $newStageId = $request->getSafe('newStageId', 'intval');

        if (!$oldStageId || !$newStageId) {
            return $this->sendError(__('Invalid stage IDs provided', 'karasuno-project-manager'), 400);
        }

        // Verify stages exist and belong to the board
        $oldStage = Stage::where('id', $oldStageId)->where('board_id', $board_id)->first();
        $newStage = Stage::where('id', $newStageId)->where('board_id', $board_id)->first();

        if (!$oldStage || !$newStage) {
            return $this->sendError(__('One or both stages do not exist or do not belong to this board', 'karasuno-project-manager'), 400);
        }

        $updates = $this->stageService->moveAllTasks($oldStageId, $newStageId, $board_id);

        return [
            'message'      => __('Tasks have been moved', 'karasuno-project-manager'),
            'updatedTasks' => $updates,
        ];

    }

    public function archiveAllTasksInStage($board_id, $stage_id)
    {
        $updates = $this->stageService->archiveAllTasksInStage($stage_id);
        return [
            'message'      => __('Tasks have been archived', 'karasuno-project-manager'),
            'updatedTasks' => $updates,
        ];
    }

    public function getAssociatedBoards(Request $request, $associated_id)
    {
        $associatedBoards = $this->boardService->getAssociatedBoards($associated_id);
        return [
            'boards' => $associatedBoards,
        ];
    }

    public function duplicateBoard(Request $request, $board_id)
    {
        $boardData = $this->taskSanitizeAndValidate($request->get('board'), [
            'title' => 'required|string'
        ]);

        $boardData['source_board_id'] = $board_id;

        $isWithLabels = $request->getSafe('isWithLabels');
        $isWithTasks = $request->getSafe('isWithTasks');
        $isWithTemplates = $request->getSafe('isWithTemplates');

        try {
            if(!PermissionManager::isAdmin()) {
                $errorMessage = __('You do not have permission to duplicate board', 'karasuno-project-manager');
                throw new \Exception($errorMessage, 400);
            }
            //create board
            $newBoard = $this->boardService->copyBoard($boardData);

            //label copy
            $labelMap = [];

            if ($isWithLabels == 'yes') {
                $labelMap = $this->labelService->copyLabelsOfBoard($board_id, $newBoard);
            }

            //stage copy
            $stageMapForCopyingTask = $this->stageService->copyStagesOfBoard($newBoard, $board_id, $isWithTemplates);

            //copy tasks of selected stages
            if ($isWithTasks == 'yes') {
                $this->taskService->copyTasks($board_id, $stageMapForCopyingTask, $newBoard, $labelMap,$isWithTemplates);
            }

            return $this->sendSuccess([
                'board' => $newBoard,
            ], 200);
        } catch (\Exception $e) {
            return $this->sendError($e->getMessage(), 400);
        }
    }

    public function importFromBoard(Request $request, $board_id)
    {
        $selectedStages = $request->getSafe('selectedStages');
        $position = $request->getSafe('position');

        try {
            $this->stageService->importStagesFromBoard($board_id, $selectedStages, $position);

            return $this->sendSuccess([
                'message' => __('Import successfully', 'karasuno-project-manager'),
            ], 200);

        } catch (\Exception $e) {
            return $this->sendError($e->getMessage(), 400);
        }
    }

    public function getBoardDefaultBackgroundColors()
    {
        return [
            'solidColors' => Constant::BOARD_BACKGROUND_DEFAULT_SOLID_COLORS,
            'gradients'   => Constant::BOARD_BACKGROUND_DEFAULT_GRADIENT_COLORS
        ];
    }

    /*
     * TODO: For Masiur - I will update this later
     */
    public function updateBoardProperties(Request $request, $board_id)
    {
        $enable_stage_change_email = $request->getSafe('enable_stage_change_email');

        $board = Board::findOrFail($board_id);

        $board->updateMeta('enable_stage_change_email', $enable_stage_change_email);

        $board = $board->fresh();

        return [
            'message' => __('Board has been updated', 'karasuno-project-manager'),
            'board'   => apply_filters('karasuno_project_manager/board_find', $board)
        ];
    }

    public function archiveBoard($board_id)
    {
        try {
            $board = $this->boardService->archiveBoard($board_id);

            return [
                'board' => $board,
                'message' => __('Board has been archived successfully!', 'karasuno-project-manager')
            ];
        } catch (\Exception $e) {
            return $this->sendError($e->getMessage(), 400);
        }
    }

    public function restoreBoard($board_id)
    {
        try {
            $board = $this->boardService->restoreBoard($board_id);

            return [
                'board' => $board,
                'message' => __('Board has been restored successfully!', 'karasuno-project-manager')
            ];
        } catch (\Exception $e) {
            return $this->sendError($e->getMessage(), 400);
        }
    }

    private function boardUserRole($boardRelation)
    {
        return $boardRelation && Arr::get($boardRelation->settings, 'is_admin')
            ? 'manager'
            : ($boardRelation && Arr::has($boardRelation->settings, 'is_viewer_only') && Arr::get($boardRelation->settings, 'is_viewer_only')
            ? 'viewer'
            : 'member');
    }
    public function uploadBoardBackground(Request $request,$board_id)
    {
        $file = Arr::get($request->files(), 'file')->toArray();
        (new \KarasunoProjectManager\App\Services\UploadService)->validateFile($file);

        $uploadInfo = UploadService::handleFileUpload( $request->files(), $board_id);

        $fileData = $uploadInfo[0];
        $initialDataData = [
            'type' => 'url',
            'url' => '',
            'name' => '',
            'size' => 0,
        ];

        $attachData = array_merge($initialDataData, $fileData);
        $UrlMeta = [];
        if($attachData['type'] == 'url') {
            $UrlMeta = RemoteUrlParser::parse($attachData['url']);
        }
        $uid = wp_generate_uuid4();
        $fileUploadedData = new Attachment();
        $fileUploadedData->object_id = $board_id;
        $fileUploadedData->object_type = Constant::BOARD_BACKGROUND_IMAGE;
        $fileUploadedData->attachment_type = $attachData['type'];
        $fileUploadedData->title = (new TaskService())->setTitle($attachData['type'], $attachData['name'], $UrlMeta);
        $fileUploadedData->file_path = $attachData['type'] != 'url' ?  $attachData['file'] : null;
        $fileUploadedData->full_url = esc_url($attachData['url']);
        $fileUploadedData->file_size = $attachData['size'];
        $fileUploadedData->settings = $attachData['type'] == 'url' ? [
            'meta' => $UrlMeta
        ] : '';
        $fileUploadedData->driver = 'local';
        $fileUploadedData->file_hash = md5($uid . mt_rand(0, 1000));
        $fileUploadedData->save();
        if(!!defined('KARASUNO_PROJECT_MANAGER_PRO_VERSION')) {
            $mediaData = (new AttachmentService())->processMediaData($fileData, $file);
            $fileUploadedData['driver'] = $mediaData['driver'];
            $fileUploadedData['file_path'] = $mediaData['file_path'];
            $fileUploadedData['full_url'] = $mediaData['full_url'];
            $fileUploadedData->save();
        }

        $board = Board::find($board_id);
        $oldBackground = $board->background;
        $publicUrl = (new CommentService())->createPublicUrl($fileUploadedData, $board_id);
        $background = [
            'color' => null,
            'id' => $fileUploadedData->id,
            'image_url' => $publicUrl,
            'is_image' => true,
        ];
        $board->background = $background;
        $board->save();
        do_action('karasuno_project_manager/board_background_updated', $board_id, $oldBackground);

        return $this->sendSuccess([
            'message'    => __('Background updated successfully', 'karasuno-project-manager'),
            'background' => $board->background,
        ]);
    }

    public function getPinnedBoards()
    {
        $pinnedBoards = $this->boardService->getPinnedBoards();

        return $this->sendSuccess([
            'pinnedBoards' => $pinnedBoards,
        ], 200);
    }

    public function pinBoard($boardId)
    {
        $this->boardService->pinBoard($boardId);

        return $this->sendSuccess([
            'message' => __('The Board has been pinned', 'karasuno-project-manager'),
        ], 200);
    }

    public function unpinBoard($boardId)
    {
        $remove = $this->boardService->unpinBoard($boardId);

        if (!$remove) {
            return $this->sendError([
                'message' => __('Board is not pinned', 'karasuno-project-manager'),
            ], 400);
        }

        return $this->sendSuccess([
            'message' => __('Board is removed from pinned boards', 'karasuno-project-manager'),
        ], 200);
    }

    public function getBoardFolder($board_id)
    {
        try {
            $folder = $this->boardService->getBoardFolder($board_id);
            return $this->sendSuccess([
                'folder' => $folder,
            ], 200);
        } catch (\Exception $e) {
            return $this->sendError($e->getMessage(), 400);
        }
    }

    public function getBoardMenuItems($board_id)
    {
        try {
            $menuItems = (new BoardMenuHandler())->getMenuItems($board_id);
            
            return $this->sendSuccess([
                'menu_items' => $menuItems
            ], 200);
        } catch (\Exception $e) {
            return $this->sendError($e->getMessage(), 500);
        }
    }

}
