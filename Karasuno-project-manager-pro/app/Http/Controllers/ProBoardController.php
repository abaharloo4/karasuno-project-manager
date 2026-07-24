<?php

namespace KarasunoProjectManagerPro\App\Http\Controllers;

use KarasunoProjectManager\App\Models\Board;
use KarasunoProjectManager\App\Models\Meta;
use KarasunoProjectManager\App\Models\Stage;
use KarasunoProjectManager\App\Models\User;
use KarasunoProjectManager\App\Services\BoardService;
use KarasunoProjectManager\App\Services\Constant;
use KarasunoProjectManager\App\Services\StageService;
use KarasunoProjectManager\App\Services\Helper;
use KarasunoProjectManager\App\Services\LabelService;
use KarasunoProjectManager\App\Services\PermissionManager;
use KarasunoProjectManager\App\Services\TaskService;
use KarasunoProjectManager\Framework\Http\Request\Request;
use KarasunoProjectManager\Framework\Support\Arr;
use KarasunoProjectManagerPro\App\Services\CustomFieldService;
use KarasunoProjectManagerPro\App\Services\ProTaskService;

class ProBoardController extends Controller
{
    public function createBoard(Request $request)
    {
        $boardData = $this->boardSanitizeAndValidate($request->get('board'), [
            'title'       => 'required|string',
            'description' => 'nullable',
            'type'        => 'required|string',
            'currency'    => 'required|string',
            'slug'        => 'required|string',
        ]);

        $boardService = new BoardService();
        $stageService = new StageService();

        try {
            $board = $boardService->createBoard($boardData);
            (new LabelService())->createDefaultLabel($board->id);
            $type = ucfirst($boardData['type']);

            if (isset($boardData['is_roadmap']) && $boardData['is_roadmap'] == 'yes') {
                $stageService->createRoadmapStages($board, $boardData['stages']);
            } else {
                $stageService->createDefaultStages($board);
            }

            do_action('karasuno_project_manager/board_created', $board);

            // translators: This placeholder is for the type of board (e.g., "project" or "task").
            $message = sprintf(__('%s board has been created', 'karasuno-project-manager-pro'), esc_html($type));

            return $this->sendSuccess([
                'message' => $message,
                'board'   => $board,
            ]);

        } catch (\Exception $e) {
            return $this->sendError($e->getMessage(), 400);
        }
    }


    private function boardSanitizeAndValidate($data, array $rules = [])
    {
        $data = Helper::sanitizeBoard($data);

        return $this->validate($data, $rules);
    }

    public function sendInvitationToBoard(Request $request, $board_id)
    {
        $data = $this->validate($request->all(), [
            'email'  => 'required|email'
        ]);

        if (!PermissionManager::isBoardManager($board_id)) {
            return $this->sendError(__('You do not have permission to invite users to this board.', 'karasuno-project-manager-pro'), 403);
        }

        $boardService = new BoardService();

        try {
            $user = $boardService->sendInvitationToBoard($board_id, $data['email']);

            if ($user) {
                return $this->sendError([
                    'message' => __('Already a wordpress member', 'karasuno-project-manager-pro'),
                ], 304);
            }

            return $this->sendSuccess([
                'message' => __('Invitation sent successfully!', 'karasuno-project-manager-pro'),
            ], 200);
        } catch (\Exception $e) {
            return $this->sendError($e->getMessage(), 404);
        }
    }

    public function getInvitations($board_id)
    {
        try {
            $boardService = new BoardService();

            $invitations = $boardService->getInvitations($board_id);

            return $this->sendSuccess([
                'invitations' => $invitations
            ], 200);
        } catch (\Exception $e) {
            return $this->sendError($e->getMessage(), 404);
        }
    }

    public function deleteInvitation($board_id, $invitation_id)
    {
        try {
            $boardService = new BoardService();

            $boardService->deleteInvitation($invitation_id);

            return $this->sendSuccess([
                'message' => __('Invitation deleted successfully!', 'karasuno-project-manager-pro'),
            ], 200);
        } catch (\Exception $e) {
            return $this->sendError($e->getMessage(), 404);
        }
    }

    public function updateStageTemplate($board_id, $stage_id)
    {
        try{
            $stageService = new StageService();

            $stage = $stageService->updateStageTemplate($stage_id);

            return $this->sendSuccess([
                'stage' => $stage,
                'message'      => __('Stage updated successfully', 'karasuno-project-manager-pro'),
            ], 200);

        } catch (\Exception $e) {
            return $this->sendError($e->getMessage(), 400);
        }
    }

    public function getTemplateStages(Request $request)
    {
        try {
            $stageService = new StageService();

            $userId   = get_current_user_id();
            $templateStages = [];

            if (PermissionManager::isAdmin($userId)) {
                $relatedBoardsQuery = Board::query()->where('type', 'to-do')->pluck('id');
                $relatedStages = Stage::whereIn('board_id', $relatedBoardsQuery)->with('board')->get();
                foreach ($relatedStages as $stage)
                {
                    $isThisStageTemplate = Arr::get($stage->settings, 'is_template', false);
                    if($isThisStageTemplate) {
                        $templateStages[] = $stage;
                    }
                }
            } else {
                $currentUser = User::find($userId);
                $relatedBoardsQuery = $currentUser->whichBoards->pluck('id');
                $relatedStages = Stage::whereIn('board_id', $relatedBoardsQuery)->with('board')->get();
                foreach ($relatedStages as $stage)
                {
                    $isThisStageTemplate = Arr::get($stage->settings, 'is_template', false);
                    if($isThisStageTemplate){
                        $templateStages[] = $stage;
                    }
                }
            }

            return $this->sendSuccess([
                'stages' => $templateStages,
            ], 200);
        } catch (\Exception $e) {
            return $this->sendError($e->getMessage(), 404);
        }
    }
    public function getDefaultBoardImages($board_id = null)
    {
        try {
            return $this->sendSuccess((new ProTaskService())->getDefaultBoardImages());
        } catch (\Exception $e) {
            return $this->sendError($e->getMessage(), 400);
        }
    }

    public function downloadDefaultBoardImages(Request $request, $board_id)
    {
        try {
            $imageData = $request->getSafe('imageData');
            return $this->sendSuccess((new ProTaskService())->downloadDefaultBoardImages($imageData));
        } catch (\Exception $e) {
            return $this->sendError($e->getMessage(), 400);
        }
    }

    public function getTemplateTasks()
    {
        try {
            return $this->sendSuccess((new ProTaskService())->getTemplateTasks());
        } catch (\Exception $e) {
            return $this->sendError($e->getMessage(), 400);
        }
    }

    public function createFromTemplate(Request $request, $board_id, $task_id)
    {
        $taskData = $this->taskSanitizeAndValidate($request->all(), [
            'title'          => 'required|string',
            'board_id'       => 'required|numeric',
            'stage_id'       => 'required|numeric',
            'assignee'       => 'required',
            'subtask'        => 'required',
            'label'          => 'required',
            'attachment'     => 'required',
        ]);
        try {
            $task = (new ProTaskService())->createFromTemplate($task_id, $taskData);

            return $this->sendSuccess([
                'task'         => $task,
                'message'      => __('Task has been successfully created', 'karasuno-project-manager-pro'),
                'updatedTasks' => (new TaskService())->getLastOneMinuteUpdatedTasks($task->board_id)
            ], 201);
        } catch (\Exception $e) {
            return $this->sendError($e->getMessage(), 400);
        }
    }

    public function setDefaultAssignees(Request $request, $board_id, $stage_id)
    {
        $assigneeIds = $request->get('assigneeIds');
        try{
            $stageService = new StageService();

            $stage = $stageService->setDefaultAssignees($stage_id, $assigneeIds);

            if ($stage) {
                $taskService = new TaskService();
                $taskService->setDefaultAssigneesToEveryTasks($stage);
            }

            return $this->sendSuccess([
                'stage' => $stage,
                'message'      => __('Stage updated successfully', 'karasuno-project-manager-pro'),
            ], 200);
        } catch (\Exception $e) {
            return $this->sendError($e->getMessage(), 400);
        }
    }

    private function taskSanitizeAndValidate($data, array $rules = [])
    {
        $data = Helper::sanitizeTask($data);

        return $this->validate($data, $rules);
    }
}
