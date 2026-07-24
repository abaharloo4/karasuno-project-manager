<?php

namespace KarasunoProjectManagerPro\App\Hooks\Handlers;
use KarasunoProjectManager\App\Models\Meta;
use KarasunoProjectManager\App\Models\Relation;
use KarasunoProjectManager\App\Models\Stage;
use KarasunoProjectManager\App\Models\User;

class OutWebhookHandler
{


    /**
     * Register webhook trigger actions here
     *
     * @return void
     */
    public function ListenWebhookActions()
    {
        add_action('karasuno_project_manager/task_created', [$this, 'queueTaskCreatedWebhook'], 10, 1);
        add_action('karasuno_project_manager/task_completed_activity', [$this, 'queueTaskCompletedWebhook'], 10, 2);   
        add_action('karasuno_project_manager/task_stage_updated', [$this, 'queueTaskStageUpdatedWebhook'], 10, 2);
        add_action('karasuno_project_manager/comment_created', [$this, 'queueCommentCreatedWebhook'], 10, 1);
        add_action('karasuno_project_manager/task_assignee_added', [$this, 'queueTaskAssigneeAddedWebhook'], 10, 2);
        add_action('karasuno_project_manager/task_archived', [$this, 'queueTaskArchivedWebhook'], 10, 1);
    }

    private function defaultHeaders($format = 'JSON')
    {
        if (strtoupper($format) === 'FORM') {
            return [
                'Accept'       => 'application/json',
                'Content-Type' => 'application/x-www-form-urlencoded'
            ];
        }
        
        return [
            'Accept'       => 'application/json',
            'Content-Type' => 'application/json'
        ];
    }

    private function defaultArgs($method, $timeout = 15, $headers = [], $format = 'JSON')
    {
        $defaultHeaders = $this->defaultHeaders($format);
        return [
            'method'  => $method,
            'timeout' => $timeout,
            'headers' => array_merge($defaultHeaders, $headers)
        ];
    }

    private function flattenForForm($data, $prefix = '')
    {
        $result = [];
        foreach ($data as $key => $value) {
            $newKey = $prefix ? $prefix . '[' . $key . ']' : $key;
            if (is_array($value) || is_object($value)) {
                $result = array_merge($result, $this->flattenForForm($value, $newKey));
            } else {
                $result[$newKey] = $value;
            }
        }
        return $result;
    }

    private function isValidUrl($url)
    {
        return filter_var($url, FILTER_VALIDATE_URL) !== false;
    }

     /**
     * Shared method to queue a webhook event for async processing
     *
     * @param int $boardId The board ID
     * @param string $eventSlug The event slug (e.g., 'task_created')
     * @param mixed $model The primary model (e.g., Task or Comment instance)
     * @param string $asyncAction The async action name (e.g., 'karasuno_project_manager/async_task_created_webhook')
     * @param string $group The async group (standardized to 'karasuno-project-manager')
     * @return void
     */
    private function queueWebhookEvent($boardId, $eventSlug, $model, $asyncAction, $group = 'karasuno-project-manager')
    {
        $webhookByBoard = Relation::where('object_type', 'outgoing_webhook_board')
                             ->where('foreign_id', $boardId)
                             ->get();
    
        if (empty($webhookByBoard)) {
            return;
        }
    
        $processableWebhookIds = [];
    
        foreach ($webhookByBoard as $relation) {
            $settings = \maybe_unserialize($relation->settings);
            if (is_array($settings) && in_array($eventSlug, $settings)) {
                $processableWebhookIds[] = $relation->object_id;
            }
        }
    
        if (empty($processableWebhookIds)) {
            return;
        }
    
        as_enqueue_async_action($asyncAction, [$model, $processableWebhookIds, $eventSlug], $group);
    }

    public function queueTaskCreatedWebhook($task)
    {
        $taskDataToSend = clone $task;
        $creatorId = is_array($taskDataToSend) ? $taskDataToSend['created_by'] : $taskDataToSend->created_by;
        $creatorName = User::find($creatorId)->display_name;
        if (is_array($taskDataToSend)) {
            $taskDataToSend['event_description'] = sprintf(__('\'%s\'has created task \'%s\'', 'karasuno-project-manager-pro'), $creatorName, $taskDataToSend['title']);
        } elseif (is_object($taskDataToSend)) {
            $taskDataToSend->event_description = sprintf(__('\'%s\' has created task \'%s\'', 'karasuno-project-manager-pro'), $creatorName, $taskDataToSend->title);
        }
        $this->queueWebhookEvent($taskDataToSend['board_id'], 'task_created', $taskDataToSend, 'karasuno_project_manager/async_task_created_webhook');
    }

     public function queueTaskCompletedWebhook($task, $value)
     {
         if ($value != 'closed') {
             return;
         }
         $taskDataToSend = clone $task;
         if (is_array($taskDataToSend) && isset($taskDataToSend['board']['meta'])) {
             unset($taskDataToSend['board']['meta']);
         } elseif (is_object($taskDataToSend) && isset($taskDataToSend->board->meta)) {
             unset($taskDataToSend->board->meta);
         }

         if (is_array($taskDataToSend)) {
             $taskDataToSend['event_description'] = sprintf(__('Task \'%s\' has been completed', 'karasuno-project-manager-pro'), $taskDataToSend['title']);
         } elseif (is_object($taskDataToSend)) {
             $taskDataToSend->event_description = sprintf(__('Task \'%s\' has been completed', 'karasuno-project-manager-pro'), $taskDataToSend->title);
         }
         
         $this->queueWebhookEvent($taskDataToSend['board_id'], 'task_closed', $taskDataToSend, 'karasuno_project_manager/async_task_completed_webhook', 'karasuno-project-manager');
     }

    public function queueTaskStageUpdatedWebhook($task, $oldStageId)
    {
        $taskDataToSend = clone $task;
        if (is_array($taskDataToSend) && isset($taskDataToSend['board']['meta'])) {
             unset($taskDataToSend['board']['meta']);
        } elseif (is_object($taskDataToSend) && isset($taskDataToSend->board->meta)) {
             unset($taskDataToSend->board->meta);
        }

        $oldStage = Stage::find($oldStageId);
        $oldStageName = $oldStage->title;
        if ($oldStage) {
            if (is_array($taskDataToSend)) {
                $taskDataToSend['old_stage'] = $oldStage->toArray();
            } elseif (is_object($taskDataToSend)) {
                $taskDataToSend->old_stage = $oldStage;
            }
        }

        if (is_array($taskDataToSend)) {
            $currentStage = isset($taskDataToSend['stage']['title']) ? $taskDataToSend['stage']['title'] : __('Unknown', 'karasuno-project-manager-pro');
            $taskDataToSend['event_description'] = sprintf(__('Task \'%s\' has been moved from \'%s\' to \'%s\'', 'karasuno-project-manager-pro'), $taskDataToSend['title'], $oldStageName, $currentStage);
        } elseif (is_object($taskDataToSend)) {
            $currentStage = isset($taskDataToSend->stage->title) ? $taskDataToSend->stage->title : __('Unknown', 'karasuno-project-manager-pro');
            $taskDataToSend->event_description = sprintf(__('Task \'%s\' has been moved from \'%s\' to \'%s\'', 'karasuno-project-manager-pro'), $taskDataToSend->title, $oldStageName, $currentStage);
        }
        
        $this->queueWebhookEvent($taskDataToSend['board_id'], 'task_stage_changed', $taskDataToSend, 'karasuno_project_manager/async_task_stage_updated_webhook', 'karasuno-project-manager');
    }

    public function queueCommentCreatedWebhook($comment)
    {
        $commentedById = is_array($comment) ? $comment['created_by'] : $comment->created_by;
        $commentedByName = User::find($commentedById)->display_name;
        $commentTextFull = is_array($comment) ? $comment['settings']['raw_description'] : $comment->settings['raw_description'];
        $commentText = strlen($commentTextFull) > 50 ? substr($commentTextFull, 0, 47) . '...' : $commentTextFull;
        $taskTitle = is_array($comment) ? $comment['task']['title'] : $comment->task['title'];
        if (is_array($comment)) {
            $comment['event_description'] = sprintf(__('\'%s\' has added comment \'%s\' to task \'%s\'', 'karasuno-project-manager-pro'), $commentedByName, $commentText, $taskTitle);
        } elseif (is_object($comment)) {
            $comment->event_description = sprintf(__('\'%s\' has added comment \'%s\' to task \'%s\'', 'karasuno-project-manager-pro'), $commentedByName, $commentText, $taskTitle);
        }
        
        $this->queueWebhookEvent($comment['board_id'], 'comment_created', $comment, 'karasuno_project_manager/async_comment_created_webhook', 'karasuno-project-manager');
    }

    public function queueTaskAssigneeAddedWebhook($task, $assignee)
    {
         $taskDataToSend = clone $task;
         if (is_array($taskDataToSend) && isset($taskDataToSend['board']['meta'])) {
             unset($taskDataToSend['board']['meta']);
         } elseif (is_object($taskDataToSend) && isset($taskDataToSend->board->meta)) {
             unset($taskDataToSend->board->meta);
         }

         $assigneeObject = User::find($assignee);

         if (is_array($taskDataToSend)) {
             $taskDataToSend['added_assignee'] = $assigneeObject;
         } elseif (is_object($taskDataToSend)) {
             $taskDataToSend->added_assignee = $assigneeObject;
         }
         $assigneeName = $assigneeObject->display_name ;
         if (is_array($taskDataToSend)) {
             $taskDataToSend['event_description'] = sprintf(__('\'%s\' has been assigned to task \'%s\'', 'karasuno-project-manager-pro'), $assigneeName, $taskDataToSend['title']);
         } elseif (is_object($taskDataToSend)) {
             $taskDataToSend->event_description = sprintf(__('\'%s\' has been assigned to task \'%s\'', 'karasuno-project-manager-pro'), $assigneeName, $taskDataToSend->title);
         }
         
        $this->queueWebhookEvent($taskDataToSend['board_id'], 'assignee_added', $taskDataToSend, 'karasuno_project_manager/async_task_assignee_added_webhook', 'karasuno-project-manager');
    }

    public function queueTaskArchivedWebhook($task)
    {
         $taskDataToSend = clone $task;
         if (is_array($taskDataToSend) && isset($taskDataToSend['board']['meta'])) {
             unset($taskDataToSend['board']['meta']);
         } elseif (is_object($taskDataToSend) && isset($taskDataToSend->board->meta)) {
             unset($taskDataToSend->board->meta);
         }
         
         if (is_array($taskDataToSend)) {
             $taskDataToSend['event_description'] = sprintf(__('Task \'%s\' has been archived', 'karasuno-project-manager-pro'), $taskDataToSend['title']);
         } elseif (is_object($taskDataToSend)) {
             $taskDataToSend->event_description = sprintf(__('Task \'%s\' has been archived', 'karasuno-project-manager-pro'), $taskDataToSend->title);
         }

        $this->queueWebhookEvent($taskDataToSend['board_id'], 'task_archived', $taskDataToSend, 'karasuno_project_manager/async_task_archived_webhook', 'karasuno-project-manager');
    }

    public function handleWebhookRequest($task, $processableWebhookIds, $eventSlug)
    {
        $outgoingWebhooks = Meta::where('object_type', 'outgoing_webhook')
            ->whereIn('id', $processableWebhookIds)
            ->pluck('value')
            ->toArray();

        if (empty($outgoingWebhooks)) {
            return;
        }

        foreach ($outgoingWebhooks as $webhook) {
            if (empty($webhook['url']) || !filter_var($webhook['url'], FILTER_VALIDATE_URL)) {
                continue;
            }

            if (isset($webhook['status']) && $webhook['status'] !== 'active') {
                continue;
            }


            $message = '';
            $taskDataCopy = $task;
            
            if (is_array($taskDataCopy) && isset($taskDataCopy['event_description'])) {
                $message = $taskDataCopy['event_description'];
                unset($taskDataCopy['event_description']);
            } elseif (is_object($taskDataCopy) && isset($taskDataCopy->event_description)) {
                $message = $taskDataCopy->event_description;
                unset($taskDataCopy->event_description);
            }

            $taskData = [
                'event' => $eventSlug,
                'message' => $message,
                'data' => $taskDataCopy,
            ];

            $url = $webhook['url'];
            $method = isset($webhook['method']) ? strtoupper($webhook['method']) : 'POST';
            $format = isset($webhook['format']) ? strtoupper($webhook['format']) : 'JSON';
            $headers = [];
            if (!empty($webhook['headers']) && is_array($webhook['headers'])) {
                foreach ($webhook['headers'] as $header) {
                    if (isset($header['name']) && isset($header['value'])) {
                        $headers[$header['name']] = $header['value'];
                    }
                }
            }

            if ($method === 'GET') {
                $getTaskData = [
                    'event' => $taskData['event'],
                    'task_id' => $task['id'],
                    'timestamp' => time(),
                ];
                $this->sendGet($url, $getTaskData, $headers, $format);
            } else {
                $this->sendPost($url, $taskData, $headers, $format);
            }
        }
    }

    /**
     * Send a GET request to the specified webhook URL
     *
     * @param string $url The webhook URL to send the request to
     * @param array $params Optional query parameters to append to the URL
     * @param array $headers Optional headers to send with the request
     * @param int $timeout Request timeout in seconds
     * @return array Response array containing 'success' boolean and 'data'/'error' message
     */
    public function sendGet($url, $params = [], $headers = [], $format = 'JSON', $timeout = 15)
    {
        try {
            // Add query parameters to URL if provided
            if (!empty($params)) {
                if (strtoupper($format) === 'FORM') {
                    // For form format, flatten the data and don't JSON encode

                    $params = $this->flattenForForm($params);
                } else {
                    // Convert complex data structures to JSON strings
                    foreach ($params as $key => $value) {
                        if (is_array($value) || is_object($value)) {
                            $params[$key] = json_encode($value);
                        }
                    }
                }
                $url = add_query_arg($params, $url);
            }

            // Validate URL
            if (!$this->isValidUrl($url)) {
                return [
                    'success' => false,
                    'error'   => 'Invalid URL provided.'
                ];
            }

            $args = $this->defaultArgs('GET', $timeout, $headers, $format);
            $response = wp_remote_get($url, $args);
    
            if (is_wp_error($response)) {
                return [
                    'success' => false,
                    'error'   => $response->get_error_message()
                ];
            }
    
            $body = wp_remote_retrieve_body($response);
            $code = wp_remote_retrieve_response_code($response);
    
            if ($code >= 200 && $code < 300) {
                return [
                    'success' => true,
                    'data'    => json_decode($body, true) ?: $body
                ];
            }

            return [
                'success' => false,
                'error'   => "Request failed with status code: {$code}",
                'body'    => $body
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error'   => $e->getMessage()
            ];
        }
    }

    /**
     * Send a POST request to the specified webhook URL
     *
     * @param string $url The webhook URL to send the request to
     * @param array|string $data The data to send in the request body
     * @param array $headers Optional headers to send with the request
     * @param int $timeout Request timeout in seconds
     * @return array Response array containing 'success' boolean and 'data'/'error' message
     */
    public function sendPost($url, $data, $headers = [], $format = 'JSON', $timeout = 15)
    {
        try {
            // Validate URL
            if (!$this->isValidUrl($url)) {
                return [
                    'success' => false,
                    'error'   => 'Invalid URL provided.'
                ];
            }

            $args = $this->defaultArgs('POST', $timeout, $headers, $format);
            
            if (strtoupper($format) === 'FORM') {
                $args['body'] = http_build_query($this->flattenForForm($data));
            } else {
                $args['body'] = is_string($data) ? $data : json_encode($data);
            }
            
            $response = wp_remote_post($url, $args);

            if (is_wp_error($response)) {
                return [
                    'success' => false,
                    'error'   => $response->get_error_message()
                ];
            }

            $body = wp_remote_retrieve_body($response);
            $code = wp_remote_retrieve_response_code($response);

            if ($code >= 200 && $code < 300) {
                return [
                    'success' => true,
                    'data'    => json_decode($body, true) ?: $body
                ];
            }

            return [
                'success' => false,
                'error'   => "Request failed with status code: {$code}",
                'body'    => $body
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error'   => $e->getMessage()
            ];
        }
    }
}
