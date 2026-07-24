<?php

namespace KarasunoProjectManager\App\Hooks\Handlers;

use KarasunoProjectManager\App\Models\Attachment;
use KarasunoProjectManager\App\App;
use KarasunoProjectManager\App\Models\CommentImage;
use KarasunoProjectManager\App\Models\Meta;
use KarasunoProjectManager\App\Models\Task;
use KarasunoProjectManager\App\Services\Constant;
use KarasunoProjectManager\App\Services\Libs\FileSystem;
use KarasunoProjectManager\App\Services\PermissionManager;

/**
 * External Pages Handler
 * 
 * Handles external file access with proper security measures
 * 
 * @package KarasunoProjectManager
 */
class ExternalPages
{
    // Use constants from Constant class

    /**
     * View uploaded comment image
     * 
     * @return void
     * @throws \Exception
     */
    public function view_uploaded_comment_image(): void
    {
        // Validate and sanitize input
        $attachmentHash = $this->getSanitizedRequest('kpm_comment_image');
        $boardId = $this->getSanitizedRequest('kpm_bid', 'int');

        if (empty($attachmentHash) || !$this->isValidHash($attachmentHash)) {
            $this->sendErrorResponse(__('Invalid attachment hash', 'karasuno-project-manager'), 400);
            return;
        }

        if (empty($boardId) || !is_numeric($boardId)) {
            $this->sendErrorResponse(__('Invalid board ID', 'karasuno-project-manager'), 400);
            return;
        }

        $attachment = $this->getUploadedImageByHash($attachmentHash);

        if (!$attachment) {
            $this->sendErrorResponse(__('Attachment not found', 'karasuno-project-manager'), 404);
            return;
        }

        // Verify user has access to this board
        if (!$this->hasBoardAccess($boardId)) {
            $this->sendErrorResponse(__('Access denied', 'karasuno-project-manager'), 403);
            return;
        }

        if ('local' !== $attachment->driver) {
            if (!empty($attachment->file_path)) {
                $this->redirectToExternalAttachment($attachment->full_url);
            } else {
                $this->sendErrorResponse(__('File could not be found', 'karasuno-project-manager'), 404);
            }
            return;
        }

        $filePath = $this->getSecureFilePath($attachment->file_path, $boardId);

        if (!$filePath || !file_exists($filePath)) {
            $this->sendErrorResponse(__('File could not be found', 'karasuno-project-manager'), 404);
            return;
        }

        $this->serveLocalAttachment($attachment, $filePath);
    }

    /**
     * View comment image with signature validation
     * 
     * @return void
     * @throws \Exception
     */
    public function view_comment_image(): void
    {
        // Validate and sanitize input
        $attachmentHash = $this->getSanitizedRequest('kpm_comment_image');
        $secureSign = $this->getSanitizedRequest('secure_sign');

        if (empty($attachmentHash) || !$this->isValidHash($attachmentHash)) {
            $this->sendErrorResponse(__('Invalid attachment hash', 'karasuno-project-manager'), 400);
            return;
        }

        $attachment = $this->getUploadedImageByHash($attachmentHash);

        if (!$attachment) {
            $this->sendErrorResponse(__('Attachment not found', 'karasuno-project-manager'), 404);
            return;
        }

        // Load related data based on object type
        if (in_array($attachment->object_type, [Constant::COMMENT_IMAGE], true)) {
            $attachment->load('comment');
            if (!$attachment->comment) {
                $this->sendErrorResponse(__('Comment not found', 'karasuno-project-manager'), 404);
                return;
            }
        } elseif (in_array($attachment->object_type, [Constant::TASK_DESCRIPTION], true)) {
            $task = Task::find($attachment->object_id);
            if (!$task) {
                $this->sendErrorResponse(__('Task not found', 'karasuno-project-manager'), 404);
                return;
            }
            $attachment->task = $task;
        }

        // Validate security signature
        if (!$this->validateAttachmentSignature($attachment, $secureSign)) {
            $this->sendErrorResponse(
                __('Sorry, your secure sign is invalid. Please reload the previous page and get a new signed URL', 'karasuno-project-manager'),
                403
            );
            return;
        }

        // If external file
        if ('local' !== $attachment->driver) {
            if (!empty($attachment->file_path)) {
                $this->redirectToExternalAttachment($attachment->full_url);
            } else {
                $this->sendErrorResponse(__('File could not be found', 'karasuno-project-manager'), 404);
            }
            return;
        }

        // Handle local file
        $boardId = null;
        if (in_array($attachment->object_type, [Constant::COMMENT_IMAGE], true) && isset($attachment->comment)) {
            $boardId = $attachment->comment->board_id;
        } elseif (in_array($attachment->object_type, [Constant::TASK_DESCRIPTION], true) && isset($attachment->task)) {
            $boardId = $attachment->task->board_id;
        }

        if (!$boardId) {
            $this->sendErrorResponse(__('Board ID not found', 'karasuno-project-manager'), 404);
            return;
        }

        // Verify user has access to this board
        if (!$this->hasBoardAccess($boardId)) {
            $this->sendErrorResponse(__('Access denied', 'karasuno-project-manager'), 403);
            return;
        }

        $filePath = $this->getSecureFilePath($attachment->file_path, $boardId);

        if (!$filePath || !file_exists($filePath)) {
            $this->sendErrorResponse(__('File could not be found', 'karasuno-project-manager'), 404);
            return;
        }

        $this->serveLocalAttachment($attachment, $filePath);
    }

    /**
     * Get uploaded image by hash
     * 
     * @param string $attachmentHash Sanitized attachment hash
     * @return CommentImage|null
     */
    private function getUploadedImageByHash(string $attachmentHash): ?CommentImage
    {
        if (empty($attachmentHash) || !$this->isValidHash($attachmentHash)) {
            return null;
        }

        return CommentImage::where('file_hash', $attachmentHash)->first();
    }

    /**
     * Serve local attachment securely
     * 
     * @param CommentImage $attachment Attachment object
     * @param string $filePath Validated file path
     * @return void
     * @throws \Exception
     */
    private function serveLocalAttachment(CommentImage $attachment, string $filePath): void
    {
        // Final security check - ensure file exists and is readable
        if (!file_exists($filePath) || !is_readable($filePath)) {
            $this->sendErrorResponse(__('File is not accessible', 'karasuno-project-manager'), 403);
            return;
        }

        // Prevent directory traversal
        $realPath = realpath($filePath);
        if ($realPath === false) {
            $this->sendErrorResponse(__('Invalid file path', 'karasuno-project-manager'), 400);
            return;
        }

        // Get file mime type
        $mimeType = $attachment->attachment_type;
        if (empty($mimeType)) {
            $mimeType = wp_check_filetype($realPath)['type'] ?? 'application/octet-stream';
        }

        // Clean output buffer
        if (ob_get_level() > 0) {
            ob_end_clean();
        }

        // Set security headers
        header('Content-Type: ' . esc_attr($mimeType));
        header('Content-Disposition: inline; filename="' . esc_attr($attachment->title) . '"');
        header('Content-Length: ' . filesize($realPath));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, max-age=3600');

        // Read and output file in chunks for better memory management
        $handle = fopen($realPath, 'rb');
        if ($handle === false) {
            $this->sendErrorResponse(__('Could not read file', 'karasuno-project-manager'), 500);
            return;
        }

        while (!feof($handle)) {
            echo fread($handle, 8192); // Read in 8KB chunks
            flush();
        }

        fclose($handle);
        exit;
    }

    /**
     * Validate attachment signature using secure hash
     * 
     * @param CommentImage $attachment Attachment object
     * @param string|null $providedSign Provided signature
     * @return bool
     */
    private function validateAttachmentSignature(CommentImage $attachment, ?string $providedSign): bool
    {
        if (empty($providedSign)) {
            return false;
        }

        // Use WordPress nonce-like approach with expiration
        $currentHour = date('YmdH');
        $secret = $this->getSignatureSecret();
        
        // Generate expected signature using hash_hmac (more secure than MD5)
        $expectedSign = hash_hmac('sha256', $attachment->id . $currentHour, $secret);

        // Use hash_equals for timing-safe comparison
        return hash_equals($expectedSign, $providedSign);
    }

    /**
     * Get signature secret key
     * 
     * @return string
     */
    private function getSignatureSecret(): string
    {
        // Use WordPress salt for additional security
        $secret = defined('AUTH_SALT') ? AUTH_SALT : 'karasuno-project-manager-secret';
        return $secret . get_option('karasuno_project_manager_signature_key', '');
    }

    /**
     * Redirect to external attachment
     * 
     * @param string $redirectUrl URL to redirect to
     * @return void
     */
    private function redirectToExternalAttachment(string $redirectUrl): void
    {
        // Validate URL
        $sanitizedUrl = esc_url_raw($redirectUrl);
        if (empty($sanitizedUrl) || !filter_var($sanitizedUrl, FILTER_VALIDATE_URL)) {
            $this->sendErrorResponse(__('Invalid redirect URL', 'karasuno-project-manager'), 400);
            return;
        }

        wp_redirect($sanitizedUrl, 307);
        exit;
    }

    /**
     * Redirect to task page
     * 
     * @return void
     * @throws \Exception
     */
    public function redirectToPage(): void
    {
        // Validate and sanitize input
        $taskId = $this->getSanitizedRequest('taskId', 'int', 'GET');

        if (empty($taskId) || !is_numeric($taskId)) {
            $this->sendErrorResponse(__('Invalid task ID', 'karasuno-project-manager'), 400);
            return;
        }

        $task = Task::find($taskId);
        if (!$task) {
            $this->sendErrorResponse(__('Task not found', 'karasuno-project-manager'), 404);
            return;
        }

        // Verify user has access
        if (!$this->hasBoardAccess($task->board_id)) {
            $this->sendErrorResponse(__('Access denied', 'karasuno-project-manager'), 403);
            return;
        }

        $isFrontendEnabled = $this->isFrontendEnabled();
        if ($isFrontendEnabled === 'no') {
            $urlBase = apply_filters('karasuno_project_manager/app_url', admin_url('admin.php?page=karasuno-project-manager#/'));
        } else {
            $urlBase = apply_filters('karasuno_project_manager/app_url', home_url());
        }

        $taskSlug = sanitize_title(substr($task->title, 0, 10));
        $pageUrl = esc_url_raw($urlBase . 'boards/' . absint($task->board_id) . '/tasks/' . absint($task->id) . '-' . $taskSlug);
        
        wp_redirect($pageUrl);
        exit;
    }

    /**
     * Check if frontend is enabled
     * 
     * @return string
     */
    private function isFrontendEnabled(): string
    {
        $storedSettings = get_option('karasuno_project_manager_modules', []);

        if (is_array($storedSettings) && isset($storedSettings['frontend']['enabled'])) {
            return $storedSettings['frontend']['enabled'];
        }

        return 'no';
    }

    /**
     * Get sanitized request value
     * 
     * @param string $key Request key
     * @param string $type Sanitization type (text, int, url, email)
     * @param string $method Request method (REQUEST, GET, POST)
     * @return string|int|null
     */
    private function getSanitizedRequest(string $key, string $type = 'text', string $method = 'REQUEST')
    {
        $value = null;

        switch (strtoupper($method)) {
            case 'GET':
                $value = isset($_GET[$key]) ? $_GET[$key] : null;
                break;
            case 'POST':
                $value = isset($_POST[$key]) ? $_POST[$key] : null;
                break;
            case 'REQUEST':
            default:
                $value = isset($_REQUEST[$key]) ? $_REQUEST[$key] : null;
                break;
        }

        if ($value === null) {
            return null;
        }

        switch ($type) {
            case 'int':
                return absint($value);
            case 'url':
                return esc_url_raw($value);
            case 'email':
                return sanitize_email($value);
            case 'text':
            default:
                return sanitize_text_field($value);
        }
    }

    /**
     * Validate hash format
     * 
     * @param string $hash Hash to validate
     * @return bool
     */
    private function isValidHash(string $hash): bool
    {
        // Validate hash format (alphanumeric, 32-64 characters)
        return preg_match('/^[a-zA-Z0-9]{32,64}$/', $hash) === 1;
    }

    /**
     * Get secure file path with path traversal protection
     * 
     * @param string $fileName File name
     * @param int $boardId Board ID
     * @return string|null
     */
    private function getSecureFilePath(string $fileName, int $boardId): ?string
    {
        // Sanitize file name
        $fileName = sanitize_file_name($fileName);
        
        // Remove any path traversal attempts
        $fileName = str_replace(['../', '..\\', '/', '\\'], '', $fileName);
        
        // Validate file name length
        if (strlen($fileName) > Constant::MAX_FILE_NAME_LENGTH) {
            return null;
        }

        // Check if file exists in root
        if (file_exists($fileName) && is_file($fileName)) {
            $realPath = realpath($fileName);
            if ($realPath !== false && $this->isPathSecure($realPath)) {
                return $realPath;
            }
        }

        // Try board-specific directory
        $boardDir = FileSystem::setSubDir('board_' . absint($boardId))->getDir();
        $filePath = $boardDir . DIRECTORY_SEPARATOR . $fileName;

        if (file_exists($filePath) && is_file($filePath)) {
            $realPath = realpath($filePath);
            if ($realPath !== false && $this->isPathSecure($realPath)) {
                return $realPath;
            }
        }

        return null;
    }

    /**
     * Check if path is secure (within allowed directories)
     * 
     * @param string $realPath Real path to check
     * @return bool
     */
    private function isPathSecure(string $realPath): bool
    {
        // Get upload directory
        $uploadDir = wp_upload_dir();
        $uploadBaseDir = realpath($uploadDir['basedir']);

        // Ensure path is within upload directory
        if ($uploadBaseDir && strpos($realPath, $uploadBaseDir) === 0) {
            return true;
        }

        // Also check plugin directory for compatibility
        $pluginDir = realpath(KARASUNO_PROJECT_MANAGER_PLUGIN_PATH);
        if ($pluginDir && strpos($realPath, $pluginDir) === 0) {
            return true;
        }

        return false;
    }

    /**
     * Check if user has access to board
     * 
     * @param int $boardId Board ID
     * @return bool
     */
    private function hasBoardAccess(int $boardId): bool
    {
        $userId = get_current_user_id();
        if (!$userId) {
            return false;
        }

        // Use PermissionManager to check access - user needs at least view access
        // Check if user is board manager or has any board permissions
        return PermissionManager::isBoardManager($boardId, $userId) || 
               PermissionManager::userHasBoardAccess($boardId, $userId, ['board_admin', 'create_tasks', 'edit_tasks']);
    }

    /**
     * Send error response
     * 
     * @param string $message Error message
     * @param int $statusCode HTTP status code
     * @return void
     */
    private function sendErrorResponse(string $message, int $statusCode = 400): void
    {
        if (ob_get_level() > 0) {
            ob_end_clean();
        }

        status_header($statusCode);
        header('Content-Type: text/plain; charset=utf-8');
        
        // Log error in debug mode
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('KarasunoProjectManager ExternalPages Error: ' . $message);
        }

        echo esc_html($message);
        exit;
    }
}
