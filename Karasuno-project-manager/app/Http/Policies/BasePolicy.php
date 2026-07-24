<?php

namespace KarasunoProjectManager\App\Http\Policies;

use KarasunoProjectManager\Framework\Foundation\Policy;
use KarasunoProjectManager\Framework\Http\Request\Request;

/**
 *  BasePolicy - REST API Permission Policy
 *
 *
 * @version 1.0.0
 */
class BasePolicy extends Policy
{
    /**
     * @param  Request  $request
     * @return true
     */
    public function verifyRequest(Request $request)
    {
        return true;
    }
}
