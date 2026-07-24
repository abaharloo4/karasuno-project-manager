<?php

declare(strict_types=1);
namespace KarasunoProjectManager\App\Hooks\Handlers;

use WPFluent\Framework\Foundation\Application;

class DeactivationHandler
{
    protected $app = null;

    public function __construct(Application $app)
    {
        $this->app = $app;
    }

    public function handle()
    {
        // ...
    }
}
