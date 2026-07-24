<?php

namespace KarasunoProjectManagerPro\App\Http\Controllers;

use KarasunoProjectManager\App\Models\Task;
use KarasunoProjectManager\App\Services\Constant;
use KarasunoProjectManager\App\Services\Helper;
use KarasunoProjectManager\App\Services\PermissionManager;
use KarasunoProjectManager\App\Services\Libs\FileSystem;
use KarasunoProjectManager\App\Services\UploadService;
use KarasunoProjectManager\Framework\Http\Request\Request;
use KarasunoProjectManager\Framework\Support\Arr;
use KarasunoProjectManagerPro\App\Models\TaskAttachment;
use KarasunoProjectManagerPro\App\Services\AttachmentService;

class AttachmentController extends Controller
{

    protected $attachmentService;
    public function __construct(AttachmentService $attachmentService)
    {
        parent::__construct();
        $this->attachmentService = $attachmentService;
    }

    public function deleteTaskAttachment($task_id, $attachment_id)
    {
        try {
            return $this->sendSuccess([
                'message'     => __('Task attachment has been deleted', 'karasuno-project-manager-pro'),
                'attachments' => $this->attachmentService->deleteTaskAttachment($task_id, $attachment_id),
            ], 200);
        } catch (\Exception $e) {
            return $this->sendError($e->getMessage(), 404);
        }
    }

    public function updateTaskAttachment($task_id, $attachment_id, Request $request)
    {
        $attachMentData = $this->taskAttachmentSanitizeAndValidate($request->all(), [
            'title' => 'required|string',
        ]);
        try {
            return $this->sendSuccess([
                'message'    => __('Task attachment has been updated', 'karasuno-project-manager-pro'),
                'attachment' => $this->attachmentService->updateTaskAttachment($attachment_id, $attachMentData['title']),
            ], 200);
        } catch (\Exception $e) {
            return $this->sendError($e->getMessage(), 404);
        }
    }

    public function getAttachments($board_id, $task_id)
    {
        try {
            $task = Task::find($task_id);
            return $this->sendSuccess([
                'attachments' => $task->attachments
            ]);
        } catch (\Exception $e) {
            return $this->sendError($e->getMessage(), 400);
        }
    }

    public function addTaskAttachment(Request $request, $task_id)
    {
        $attachmentData = $this->taskAttachmentSanitizeAndValidate($request->all(), [
            'title' => 'nullable|string',
            'url'   => 'required|url',
        ]);
        try {
            $attachmentData['type'] = 'url';
            return $this->sendSuccess([
                'message'    => __('Attachment has been added to task', 'karasuno-project-manager-pro'),
                'attachment' => $this->attachmentService->handleAttachment($task_id, $attachmentData),
            ], 200);
        } catch (\Exception $e) {
            return $this->sendError($e->getMessage(), 404);
        }
    }

    public function addTaskAttachmentFile(Request $request, $board_id, $task_id)
    {
        try {
            $filesToBeProcessed = $request->fileCollection();

            if (empty($filesToBeProcessed)) {
                return $this->sendError(__('No files found in request', 'karasuno-project-manager-pro'), 400);
            }

            $files = Arr::get($filesToBeProcessed, 'file', []);
            
            if (empty($files)) {
                return $this->sendError(__('No file data found', 'karasuno-project-manager-pro'), 400);
            }

            $attachments = [];
            foreach ($files as $file) {
                if (empty($file)) {
                    continue;
                }

                try {
                    // Check if file is an object with toArray method
                    if (!is_object($file) || !method_exists($file, 'toArray')) {
                        error_log('Invalid file object: ' . gettype($file));
                        continue;
                    }

                    // Validate file if needed
                    // (new UploadService())->validateFile($file->toArray());
                    
                    $uploadInfo = UploadService::handleFileUpload($file, $board_id, $task_id);
                    
                    // Check if uploadInfo is WP_Error
                    if (is_wp_error($uploadInfo)) {
                        error_log('File upload WP_Error: ' . $uploadInfo->get_error_message());
                        continue;
                    }
                    
                    if (empty($uploadInfo) || !isset($uploadInfo[0])) {
                        error_log('Empty uploadInfo returned');
                        continue;
                    }
                    
                    $fileData = $uploadInfo[0];

                    // Call the unified attachment handler
                    $attachment = $this->attachmentService->handleAttachment($task_id, $fileData, $file);
                    
                    if ($attachment) {
                        $attachments[] = $attachment;
                    } else {
                        error_log('handleAttachment returned null/empty for task_id: ' . $task_id);
                    }
                } catch (\Exception $fileException) {
                    // Log individual file errors but continue processing other files
                    error_log('File upload error: ' . $fileException->getMessage() . ' | File: ' . get_class($file) . ' | Trace: ' . $fileException->getTraceAsString());
                    continue;
                }
            }

            if (empty($attachments)) {
                return $this->sendError(__('Failed to upload files', 'karasuno-project-manager-pro'), 400);
            }

            return $this->sendSuccess([
                'message'    => __('Task attachment has been added', 'karasuno-project-manager-pro'),
                'attachments' => $attachments
            ], 200);
        } catch (\Exception $e) {
            $errorMessage = $e->getMessage();
            $errorTrace = $e->getTraceAsString();
            error_log('AttachmentController error: ' . $errorMessage . ' | File: ' . $e->getFile() . ' | Line: ' . $e->getLine() . ' | Trace: ' . $errorTrace);
            
            // Return a more user-friendly error message
            $userMessage = __('File upload failed. Please try again.', 'karasuno-project-manager-pro');
            if (defined('WP_DEBUG') && WP_DEBUG) {
                $userMessage .= ' Error: ' . $errorMessage;
            }
            
            return $this->sendError($userMessage, 500);
        }
    }

    public function downloadAttachment($attachment_hash)
    {
        try {
            // Validate hash format
            if (empty($attachment_hash) || !preg_match('/^[a-zA-Z0-9]{32,64}$/', $attachment_hash)) {
                return $this->sendError(__('Invalid attachment hash', 'karasuno-project-manager-pro'), 400);
            }

            $attachment = TaskAttachment::where('file_hash', $attachment_hash)->first();

            if (!$attachment) {
                return $this->sendError(__('Attachment not found', 'karasuno-project-manager-pro'), 404);
            }

            // Load task relationship
            if ($attachment->object_type === Constant::TASK_ATTACHMENT) {
                $attachment->load('task');
                if (!$attachment->task) {
                    return $this->sendError(__('Task not found', 'karasuno-project-manager-pro'), 404);
                }

                // Verify user has access to this board
                $userId = get_current_user_id();
                if (!$userId) {
                    return $this->sendError(__('Authentication required', 'karasuno-project-manager-pro'), 401);
                }

                // Check if user has access to the board
                // Use userHasPermission which checks if user is admin or has board access
                if (!PermissionManager::userHasPermission($attachment->task->board_id, $userId)) {
                    return $this->sendError(__('Access denied', 'karasuno-project-manager-pro'), 403);
                }
            }

            // Handle URL attachments
            if ($attachment->attachment_type === 'url') {
                wp_redirect(esc_url_raw($attachment->full_url), 307);
                exit;
            }

            // Handle cloud storage attachments
            if (!empty($attachment->driver) && $attachment->driver !== 'local') {
                if (!empty($attachment->full_url)) {
                    wp_redirect(esc_url_raw($attachment->full_url), 307);
                    exit;
                }
                return $this->sendError(__('File URL not found', 'karasuno-project-manager-pro'), 404);
            }

            // Handle local file attachments
            $fileName = $attachment->file_path;
            $boardId = $attachment->task->board_id ?? null;

            $filePath = $fileName;
            if (!file_exists($fileName) && $boardId) {
                $filePath = FileSystem::setSubDir('board_' . $boardId)->getDir() . DIRECTORY_SEPARATOR . $fileName;
            }

            if (!file_exists($filePath)) {
                return $this->sendError(__('File could not be found', 'karasuno-project-manager-pro'), 404);
            }

            // Clean output buffer
            if (ob_get_level() > 0) {
                ob_end_clean();
            }

            // Get file mime type
            $mimeType = $attachment->attachment_type;
            if (empty($mimeType) || !is_string($mimeType)) {
                $mimeType = wp_check_filetype($filePath)['type'] ?? 'application/octet-stream';
            }

            // Set headers
            header("Content-Type: " . esc_attr($mimeType));
            header("Content-Disposition: inline; filename=\"" . esc_attr($attachment->title) . "\"");
            header("Content-Length: " . filesize($filePath));
            header('X-Content-Type-Options: nosniff');
            header('Cache-Control: private, max-age=3600');

            // Read and output file in chunks for better memory management
            $handle = fopen($filePath, 'rb');
            if ($handle === false) {
                return $this->sendError(__('Could not read file', 'karasuno-project-manager-pro'), 500);
            }

            while (!feof($handle)) {
                echo fread($handle, 8192); // Read in 8KB chunks
                flush();
            }

            fclose($handle);
            exit;

        } catch (\Exception $e) {
            return $this->sendError($e->getMessage(), 500);
        }
    }

    private function taskAttachmentSanitizeAndValidate($data, array $rules = [])
    {
        $data = Helper::sanitizeTask($data);
        return $this->validate($data, $rules);
    }

}
