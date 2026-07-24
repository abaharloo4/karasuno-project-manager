<?php

namespace KarasunoProjectManager\App\Http\Policies;

use KarasunoProjectManager\Framework\Http\Request\Request;
use KarasunoProjectManager\App\Services\PermissionManager;

class BoardManagerPolicy extends BasePolicy
{
    /**
     * Check user permission for any method
     * @param  \KarasunoProjectManager\Framework\Request\Request $request
     * @param  int $board_id
     * @return bool
     */
    public function verifyRequest(Request $request)
    {
        return PermissionManager::isBoardManager($request->board_id);
    }
}
