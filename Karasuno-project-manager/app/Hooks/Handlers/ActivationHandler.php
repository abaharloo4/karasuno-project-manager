<?php

declare(strict_types=1);
namespace KarasunoProjectManager\App\Hooks\Handlers;

use KarasunoProjectManager\App\Models\Board;
use KarasunoProjectManager\App\Models\Meta;
use KarasunoProjectManager\App\Services\Constant;
use KarasunoProjectManager\Database\DBSeeder;
use KarasunoProjectManager\Database\DBMigrator;
use WPFluent\Framework\Foundation\Application;

/**
 * Activation Handler
 * 
 * Handles plugin activation process
 * 
 * @package KarasunoProjectManager
 */
class ActivationHandler
{
    /**
     * Application instance
     * 
     * @var Application
     */
    protected $app = null;

    /**
     * Constructor
     * 
     * @param Application $app Application instance
     */
    public function __construct(Application $app)
    {
        $this->app = $app;
    }

    /**
     * Handle plugin activation
     * 
     * @param bool $network_wide Whether this is a network-wide activation
     * @return void
     */
    public function handle($network_wide = false)
    {
        DBMigrator::run($network_wide);
        DBSeeder::run();

        $this->setOnboarding();
    }

    /**
     * Set onboarding status
     * 
     * @return void
     */
    private function setOnboarding()
    {
        $isOnboardingSet = Meta::where('key', Constant::KPM_ONBOARDING)->first();
        if(!$isOnboardingSet){
            $onboarding = new Meta();
            $onboarding->object_type = Constant::KPM_ONBOARDING;
            $onboarding->key = Constant::KPM_ONBOARDING;
            $onboarding->value = Board::count() > 0 ? 'yes' : 'no';
            $onboarding->save();
        }
    }
}
