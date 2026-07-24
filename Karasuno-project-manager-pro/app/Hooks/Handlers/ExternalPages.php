<?php

namespace KarasunoProjectManagerPro\App\Hooks\Handlers;

use KarasunoProjectManager\App\Models\Attachment;
use KarasunoProjectManager\App\Models\Meta;
use KarasunoProjectManager\App\Models\Stage;
use KarasunoProjectManager\App\Models\Webhook;
use KarasunoProjectManager\App\Services\Constant;
use KarasunoProjectManager\App\Services\Libs\FileSystem;
use KarasunoProjectManager\App\Services\PermissionManager;
use KarasunoProjectManager\Framework\Support\Arr;
use KarasunoProjectManagerPro\App\Models\TaskAttachment;
use KarasunoProjectManagerPro\App\Modules\CloudStorage\CloudStorageModule;


class ExternalPages
{
    protected $request;
    
    /*
     * Render board member invitation form for new user
     */
    public function boardMemberInvitation()
    {
        $boardId  = isset($_GET['bid']) ? sanitize_text_field($_GET['bid']) : '';
        $hashCode = isset($_GET['hash']) ? sanitize_text_field($_GET['hash']) : '';

        if (empty($boardId) || empty($hashCode)) {
            status_header(400);
            die('Invalid invite link');
        }

        (new InvitationHandler())->showInviteeRegistrationForm($boardId, $hashCode);
        exit();

    }

    public function view_attachment()
    {
        $attachmentHash = sanitize_text_field($_REQUEST['fbs_attachment']);

        if (empty($attachmentHash)) {
            die('Invalid Attachment Hash');
        }

        $attachment = $this->getAttachmentByHash($attachmentHash);

        if (in_array($attachment->object_type, [Constant::TASK_ATTACHMENT])) {
            $attachment->load('task');
        }

        if (!$attachment) {
            die('Invalid Attachment Hash');
        }

        // check signature hash
        if (!$this->validateAttachmentSignature($attachment)) {
            $dieMessage = __('Sorry, Your secure sign is invalid, Please reload the previous page and get new signed url', 'fluent-support');
            die($dieMessage);
        }

        if ('cloudflare_r2' == $attachment->driver) {
            if(!empty($attachment->file_path)){
                $this->serveRemoteAttachment2($attachment);
            }else{
                die('File could not be found');
            }
        }

        if ('amazon_s3' == $attachment->driver) {
            if(!empty($attachment->file_path)){
//                $this->redirectToExternalAttachment($attachment->full_url);
                $this->serveRemoteAttachment2($attachment);
            }else{
                die('File could not be found');
            }
        }

        if ('blackblaze_b2' == $attachment->driver) {
            if(!empty($attachment->file_path)){
                $this->serveRemoteAttachment2($attachment);
            }else{
                die('File could not be found');
            }
        }

        if ('digital_ocean' == $attachment->driver) {
            if(!empty($attachment->file_path)){
                $this->serveRemoteAttachment2($attachment);
            }else{
                die('File could not be found');
            }
        }

        //Handle Local file ( local driver)
        if (in_array($attachment->object_type, [Constant::TASK_ATTACHMENT])) {
            $fileName = $attachment->file_path;
            $boardId = $attachment->task->board_id;
            
            // Verify user has access to this board
            $userId = get_current_user_id();
            if (!$userId) {
                status_header(401);
                die(__('Authentication required', 'karasuno-project-manager-pro'));
            }
            
            // Check if user has access to the board (admin or board member)
            if (!PermissionManager::userHasPermission($boardId, $userId)) {
                status_header(403);
                die(__('Access denied', 'karasuno-project-manager-pro'));
            }
        }

        $filePath = $fileName;
        if(!file_exists($fileName)){
            $filePath = FileSystem::setSubDir('board_' . $boardId)->getDir() . DIRECTORY_SEPARATOR . $fileName;
        }

        if (!file_exists($filePath)) {
            status_header(404);
            die(__('File could not be found.', 'karasuno-project-manager-pro'));
        }

        $this->serveLocalAttachment($attachment, $filePath);
    }

    private function getAttachmentByHash($attachmentHash)
    {
        return TaskAttachment::where('file_hash', $attachmentHash)->first();
    }

    private function validateAttachmentSignature($attachment)
    {
        $sign = md5($attachment->id . date('YmdH'));
        return $sign === $_REQUEST['secure_sign'];
    }

    /*
     * Showing local attachment
    */
    private function serveLocalAttachment($attachment, $filePath)
    {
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
            die('Could not read file');
        }

        while (!feof($handle)) {
            echo fread($handle, 8192); // Read in 8KB chunks
            flush();
        }

        fclose($handle);
        exit();
    }

    public function serveRemoteAttachment($attachment)
    {
        /*
         * Private Bucket File Accessible. But let's hide this code
         * because, as there are other storage providers like s3, r2, b2 etc. if someone migrates from one to another,
         * this file fetch won't work as configs are different for each storage provider are not stored in the database.
         * so for now we are only serving public bucket files only.
         * There is another issue for same provider public and private.
         *  date: 2024-12-17, 4:33 PM
         *
         */
        $driver = (new CloudStorageModule())->getDriver();
        $fileContent = $driver->getObject($attachment->full_url);

        if ($fileContent === false) {
            die('Failed to fetch remote file');
        }

        $fileName = basename($attachment->full_url);
        
        ob_clean();
        // Set content headers before any output
        header('Content-Type: ' . $attachment->attachment_type);
        header('Content-Disposition: inline; filename="' . $fileName . '"');
        header('Content-Length: ' . strlen($fileContent->body));
        header('Cache-Control: public');
        
        // Output file content directly
        echo $fileContent->body;
        echo '<title>' . $attachment->title . '</title>';
        exit();
    }

    private function serveRemoteAttachment2($attachment)
    {
        /*
         * Has Public URL/Path
         * Return as masked. User cannot see the actual path.
         */
        ob_clean();
        
        $context = stream_context_create([
            'http' => [
                'follow_location' => true
            ]
        ]);
        
        $fileContent = file_get_contents($attachment->full_url, false, $context);
        
        if ($fileContent === false) {
            die('Failed to fetch remote file');
        }
        
        header('Cache-Control: public');
        header("Content-Type: {$attachment->attachment_type}");
        header("Content-Disposition: inline; filename=\"{$attachment->title}\"");
        header('Content-Length: ' . strlen($fileContent));
        
        echo $fileContent;
        exit();
    }

    private function redirectToExternalAttachment($redirectUrl)
    {
        wp_redirect($redirectUrl, 307);
        exit();
    }

    public function handleTaskWebhook()
    {
        $this->request = karasunoProjectManager('request');

        // check if it's a POST request
        if ($this->request->method() != 'POST') {
            wp_send_json_error([
                'message' => __('Webhook must need to be as POST Method', 'karasuno-project-manager-pro'),
                'type'    => 'invalid_request_method'
            ], 200);
        }

        if (empty($hash = $this->request->get('hash'))) {
            wp_send_json_error([
                'message' => __('Invalid Webhook URL', 'fluent-crm'),
                'type'    => 'invalid_webhook_url'
            ], 200);
        }

        $webhook = $this->getWebhookByHash($hash);
        if (!$webhook) {
            wp_send_json_error([
                'message' => __('Invalid Webhook Hash', 'karasuno-project-manager-pro'),
                'type'    => 'invalid_webhook_hash'
            ], 200);
        }

        $postData = $this->request->get();

        if(empty($postData['title'])){
            wp_send_json_error([
                'message' => __('Task Title is required', 'karasuno-project-manager-pro'),
                'type'    => 'task_title_required'
            ], 200);
        }

        $postData = apply_filters('karasuno_project_manager/incoming_webhook_data', $postData, $webhook);

        // Set default values in the first place
        $boardId = Arr::get($webhook->value, 'board');
        $stageId = Arr::get($webhook->value, 'stage');

        // Check if stage is provided in postData
        if (!empty($postData['stage'])) {
            $stage = Stage::where(function ($query) use ($postData) {
                $query->where('title', $postData['stage'])
                      ->orWhere('slug', $postData['stage']);
            })
                          ->where('board_id', $boardId)
                          ->first();
            if ($stage) {
                $stageId = $stage->id;
            }
        }

//        // Check again for stage and board match
//        $stageExists = Stage::where('id', $stageId)->where('board_id', $boardId)->first();
//        if (!$stageExists) {
//            wp_send_json_error([
//                'message' => __('Stage or Board Mismatched', 'karasuno-project-manager-pro'),
//                'type'    => 'invalid_stage_or_board'
//            ], 200);
//        }

        $data = $postData;
        $data['board_id'] = $boardId;
        $data['stage_id'] = $stageId;

        $data = apply_filters('karasuno_project_manager/webhook_task_data', $data, $webhook);

        $task = KarasunoProjectManagerApi('tasks')->create($data);

        if(!$task){
            wp_send_json_error([
                'message' => __('Task Creation Failed', 'karasuno-project-manager-pro'),
                'type'    => 'task_creation_failed'
            ], 400);
        }
        wp_send_json_success([
           'message' => __('Task Created Successfully', 'karasuno-project-manager-pro'),
            'task'    => $task
        ], 200);
    }

    public function getWebhookByHash($hash)
    {
        return Webhook::where('key', $hash)->first();
    }

}