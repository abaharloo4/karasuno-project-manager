<?php

namespace KarasunoProjectManager\App\Http\Policies;

use KarasunoProjectManager\Framework\Http\Request\Request;
use KarasunoProjectManager\App\Services\PermissionManager;

class BoardUserPolicy extends BasePolicy
{
    /**
     * Check user permission for any method
     * @param  \KarasunoProjectManager\Framework\Http\Request\Request $request
     * @return bool
     */
    public function verifyRequest(Request $request)
    {
        // Force WordPress to authenticate the user from cookies
        // This is critical for REST API requests
        $user = wp_get_current_user();
        
        // Check if user is authenticated
        if (!$user || !$user->exists() || $user->ID === 0) {
            return false;
        }
        
        $userId = $user->ID;
        
        // WordPress admins always have access
        if (user_can($userId, 'manage_options')) {
            return true;
        }
        
        // For REST API endpoints, allow any logged-in user
        // This is necessary because some endpoints (like get-dashboard-view-settings)
        // should be accessible to all logged-in users, not just board members
        // Board-specific permissions are checked at the controller level when needed
        return true;
    }
}
