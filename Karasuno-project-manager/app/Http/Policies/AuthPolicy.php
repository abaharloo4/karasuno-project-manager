<?php

namespace KarasunoProjectManager\App\Http\Policies;

use KarasunoProjectManager\App\Services\PermissionManager;
use KarasunoProjectManager\Framework\Http\Request\Request;

class AuthPolicy extends BasePolicy
{
    /**
     * Check user permission for any method
     * @param \KarasunoProjectManager\Framework\Request\Request $request
     * @return bool
     */
    public function verifyRequest(Request $request)
    {
        // Force WordPress to authenticate the user from cookies
        // This is critical for REST API requests, especially for file downloads
        $user = wp_get_current_user();
        
        // Check if user is authenticated
        if (!$user || !$user->exists() || $user->ID === 0) {
            return false;
        }
        
        return true;
    }

    public function create()
    {
        return PermissionManager::hasAppAccess();
    }
}
