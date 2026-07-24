<?php

// Register the classes to make available for the developers
// The key will be used to access the class, for example:
// KarasunoProjectManagerApi('boards') or KarasunoProjectManagerApi->boards

return [
    'boards'      => 'KarasunoProjectManager\App\Api\Classes\Boards',
    'tasks'      => 'KarasunoProjectManager\App\Api\Classes\Tasks',
    'stages'      => 'KarasunoProjectManager\App\Api\Classes\Stages',
];

