<?php

/**
 * @var $app KarasunoProjectManager\Framework\Foundation\Application
 */


use KarasunoProjectManagerPro\App\Modules\TimeTracking\TimeTrackingHelper;

// Fluent Roadmap installation filters have been removed



// loading folder model for board and ensure stages/tasks are arrays
add_filter('karasuno_project_manager/board_find', function ($board) {
    // Load folder
    $board->folder = \KarasunoProjectManagerPro\App\Services\ProHelper::getFolderByBoard($board->id);
    
    // Get stages into a temporary variable to avoid indirect modification issues
    $stages = isset($board->stages) ? $board->stages : null;
    
    // Ensure stages is always an array
    if ($stages === null) {
        $stages = [];
    } elseif (is_object($stages) && method_exists($stages, 'toArray')) {
        // Convert collection to array if it's a collection
        $stages = $stages->toArray();
    } elseif (!is_array($stages)) {
        $stages = [];
    }
    
    // Ensure tasks is always an array for each stage
    // Convert all stage objects to arrays to ensure proper JSON serialization
    if (is_array($stages)) {
        $normalizedStages = [];
        foreach ($stages as $index => $stage) {
            if (is_object($stage)) {
                // Convert object to array
                $stageArray = method_exists($stage, 'toArray') ? $stage->toArray() : (array) $stage;
                // Ensure tasks property exists and is array
                if (!isset($stageArray['tasks']) || !is_array($stageArray['tasks'])) {
                    $stageArray['tasks'] = [];
                }
                // Add to normalized array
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
    
    // Assign back to board (this works because we're assigning the whole array, not modifying it indirectly)
    $board->stages = $stages;
    
    return $board;
}, 10);

// Ensure all app_vars arrays are properly initialized to prevent undefined errors
add_filter('karasuno_project_manager/app_vars', function ($vars) {
    // Ensure all array properties have default values
    if (!isset($vars['board_menu_items']) || !is_array($vars['board_menu_items'])) {
        $vars['board_menu_items'] = [];
    }
    
    if (!isset($vars['reminder_types']) || !is_array($vars['reminder_types'])) {
        $vars['reminder_types'] = [];
    }
    
    if (!isset($vars['task_tabs']) || !is_array($vars['task_tabs'])) {
        $vars['task_tabs'] = [];
    }
    
    if (!isset($vars['priorities']) || !is_array($vars['priorities'])) {
        $vars['priorities'] = [];
    }
    
    if (!isset($vars['me']['karasuno_project_manager_capabilities']) || !is_array($vars['me']['karasuno_project_manager_capabilities'])) {
        $vars['me']['karasuno_project_manager_capabilities'] = [];
    }
    
    if (!isset($vars['rest']) || !is_array($vars['rest'])) {
        $vars['rest'] = [
            'base_url' => esc_url_raw(rest_url()),
            'url' => esc_url_raw(rest_url()),
            'nonce' => wp_create_nonce('wp_rest'),
            'namespace' => 'karasuno-project-manager/v1',
            'version' => 'v1',
        ];
    }
    
    return $vars;
}, 999); // Use high priority to run after other filters

// Final safety check: Ensure board response always has proper structure before JSON serialization
// This filter runs at the very end to catch any edge cases
add_filter('karasuno_project_manager/board_find', function ($board) {
    // If board is already an array, ensure stages structure
    if (is_array($board)) {
        if (!isset($board['stages']) || !is_array($board['stages'])) {
            $board['stages'] = [];
        }
        foreach ($board['stages'] as $index => $stage) {
            if (!isset($stage['tasks']) || !is_array($stage['tasks'])) {
                $board['stages'][$index]['tasks'] = [];
            }
        }
        return $board;
    }
    
    // If board is still an object, ensure stages property
    if (is_object($board)) {
        // Get stages into a temporary variable to avoid indirect modification issues
        $stages = isset($board->stages) ? $board->stages : null;
        
        if ($stages === null || !is_array($stages)) {
            $stages = [];
        }
        
        // Normalize stages array
        $normalizedStages = [];
        foreach ($stages as $index => $stage) {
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
        
        // Assign back to board
        $board->stages = $normalizedStages;
    }
    
    return $board;
}, 9999); // Use very high priority to run last

