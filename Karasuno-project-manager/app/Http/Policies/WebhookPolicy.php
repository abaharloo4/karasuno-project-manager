<?php

namespace KarasunoProjectManager\App\Http\Policies;

use KarasunoProjectManager\App\Services\PermissionManager;
use KarasunoProjectManager\Framework\Http\Request\Request;

class WebhookPolicy extends BasePolicy
{
    public function verifyRequest(Request $request)
    {
        return PermissionManager::isAdmin();
    }
}
