<?php

namespace KarasunoProjectManager\App\Http\Policies;

use KarasunoProjectManager\Framework\Http\Request\Request;
use KarasunoProjectManager\App\Services\PermissionManager;

class AdminPolicy extends BasePolicy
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
        
        // Check if user is admin
        $isAdmin = PermissionManager::isAdmin($userId);
        
        // Ensure we return a boolean
        return (bool) $isAdmin;
    }
}
