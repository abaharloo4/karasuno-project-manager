<?php

namespace KarasunoProjectManagerPro\App\Http\Controllers;

use KarasunoProjectManagerPro\App\Core\App;
use KarasunoProjectManager\App\Http\Controllers\Controller as BaseController;

abstract class Controller extends BaseController
{
    public function __construct()
    {
        parent::__construct(App::getInstance());
    }
}
