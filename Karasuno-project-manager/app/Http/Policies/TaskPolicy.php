<?php

namespace KarasunoProjectManager\App\Http\Policies;

use KarasunoProjectManager\Framework\Http\Request\Request;
use KarasunoProjectManager\Framework\Foundation\Policy;

class TaskPolicy extends BasePolicy
{
    /**
     * Check user permission for any method
     * @param  \KarasunoProjectManager\Framework\Request\Request $request
     * @return bool
     */
    public function verifyRequest(Request $request)
    {
        return true;
        // we have to check like logged-in user has the permission to view the tasks,
        // but we are not using this policy
    }
}
