<?php

namespace KarasunoProjectManagerPro\App\Modules\TimeTracking\Controllers;

use KarasunoProjectManager\App\Models\Task;
use KarasunoProjectManager\Framework\Http\Request\Request;
use KarasunoProjectManagerPro\App\Modules\TimeTracking\Model\TimeTrack;
use KarasunoProjectManagerPro\App\Modules\TimeTracking\TimeTrackingHelper;
use KarasunoProjectManagerPro\App\Services\ProTaskService;
use KarasunoProjectManager\Framework\Support\DateTime;

class TimeTrackController extends \KarasunoProjectManager\App\Http\Controllers\Controller
{
    public function getTracks(Request $request, $boardId, $taskId)
    {

        $tracks = (new ProTaskService())->getTaskTimeTrack($boardId, $taskId);

        return [
            'tracks'            => $tracks,
            'estimated_minutes' => TimeTrackingHelper::getTaskEstimation($taskId)
        ];
    }

    public function updateTimeEstimation(Request $request, $boardId, $taskId)
    {
        $task = Task::findOrFail($taskId);
        $task->updateMeta('_estimated_minutes', (int)$request->get('estimated_minutes'));

        return [
            'message' => __('Estimated time has been updated', 'karasuno-project-manager-pro')
        ];
    }

    public function deleteTrack($boardId, $taskId, $trackId)
    {
        $activeTrack = TimeTrack::where('board_id', $boardId)
            ->where('task_id', $taskId)
            ->find($trackId);

        if (!$activeTrack) {
            return $this->sendError([
                'success' => false,
                'message' => __('Time track not found', 'karasuno-project-manager-pro'),
            ], 422);
        }

        try {
            $activeTrack->delete();
            return $this->sendSuccess([
                'success' => true,
                'message' => __('Selected time track has been deleted', 'karasuno-project-manager-pro'),
            ]);
        } catch (\Exception $e) {
            return $this->sendError($e->getMessage(), 400);
        }
    }

    public function manualCommitTrack(Request $request, $boardId, $taskId)
    {
        $task = Task::findOrFail($taskId);

        $this->validate($request->all(), [
            'billable_minutes' => 'required|numeric|min:1',
            'message'          => 'string',
            'started_at'       => 'string'
        ]);

        $totalMinutes = (int)$request->get('billable_minutes');
        $message = $request->getSafe('message', 'wp_kses_post');
        $taskDate = $request->getSafe('completed_at', 'sanitize_text_field', NULL);

        if ($taskDate) {
            // Clean the extra timezone details
            $cleanedDate = preg_replace('/\s\([^)]+\)$/', '', $taskDate);
            $dateTime = new DateTime($cleanedDate);
            $finalFormattedDate = $dateTime->format('Y-m-d H:i:s');
        }

        if ($totalMinutes <= 0) {
            return $this->sendError([
                'message' => __('Please provide valid hours and minutes', 'karasuno-project-manager-pro')
            ]);
        }

        $data = [
            'status'           => 'commited',
            'completed_at'     => $finalFormattedDate,
            'billable_minutes' => $totalMinutes,
            'working_minutes'  => $totalMinutes,
            'message'          => $message,
            'user_id'          => get_current_user_id(),
            'board_id'         => $boardId,
            'is_manual'        => 1,
            'task_id'          => $taskId
        ];

        $track = TimeTrack::create($data);

        $track->load('user');

        return [
            'track'   => $track,
            'message' => __('You have successfully submitted your working time', 'karasuno-project-manager-pro')
        ];
    }

    public function updateCommitTrack(Request $request, $boardId, $taskId, $trackId)
    {
        $this->validate($request->all(), [
            'billable_minutes' => 'required|numeric|min:1',
            'message'          => 'string',
            'started_at'       => 'string'
        ]);

        $totalMinutes = (int)$request->get('billable_minutes');
        $message = $request->getSafe('message', 'wp_kses_post');
        $taskDate = $request->getSafe('completed_at', 'sanitize_text_field', NULL);

        if ($taskDate) {
            // Clean the extra timezone details
            $cleanedDate = preg_replace('/\s\([^)]+\)$/', '', $taskDate);
            $dateTime = new DateTime($cleanedDate);
            $finalFormattedDate = $dateTime->format('Y-m-d H:i:s');
        }

        try {
            $track = TimeTrack::where('board_id', $boardId)
                ->where('task_id', $taskId)
                ->findOrFail($trackId);

            $track->completed_at = $finalFormattedDate;
            $track->message = $message;
            $track->billable_minutes = $totalMinutes;
            $track->working_minutes  = $totalMinutes;
            $track->save();

            return $this->sendSuccess([
                'success' => true,
                'message' => __('Selected Time-track has been updated', 'karasuno-project-manager-pro'),
            ]);
        } catch (\Exception $e) {
            return $this->sendError($e->getMessage(), 400);
        }
    }
}
