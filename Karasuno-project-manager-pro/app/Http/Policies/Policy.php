<?php

namespace KarasunoProjectManagerPro\App\Http\Policies;

use KarasunoProjectManager\Framework\Foundation\Policy as BasePolicy;
use KarasunoProjectManager\Framework\Http\Request\Request;

class Policy extends BasePolicy
{
    public function verifyRequest(Request $request)
    {
        return true;
    }

}