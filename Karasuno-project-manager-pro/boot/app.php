<?php

use KarasunoProjectManagerPro\App\Core\Application;
use KarasunoProjectManagerPro\App\Hooks\Handlers\ProActivationHandler;
use KarasunoProjectManagerPro\App\Hooks\Handlers\ProDeactivationHandler;

return function ($file) {
    // Track if Pro has been initialized to prevent double initialization
    static $proInitialized = false;
    
    $initPro = function ($app) use ($file, &$proInitialized) {
        if (!defined('KARASUNO_PROJECT_MANAGER')) {
            return;
        }
        
        // Prevent double initialization
        if ($proInitialized) {
            return;
        }
        $proInitialized = true;
        
        new Application($app, $file);

        if (function_exists('kpmGetFeaturesConfig')) {
            $features = kpmGetFeaturesConfig();
        } else {
            $features = ['cloud_storage' => 'no'];
        }

        // Init Modules
        (new \KarasunoProjectManagerPro\App\Modules\TimeTracking\TimerInit($app))->register();
        if (isset($features['cloud_storage']) && $features['cloud_storage'] === 'yes') {
            (new \KarasunoProjectManagerPro\App\Modules\CloudStorage\CloudStorageModule())->register($app);
        }
        
        // Mark as initialized
        do_action('karasuno_project_manager_pro_initialized');
    };
    
    // Hook into main plugin - use priority 1 to ensure we hook very early
    // This must be registered before the hook fires (which happens at priority 10)
    add_action('karasuno_project_manager_loaded', $initPro, 1);
    
    // Fallback: if hook already fired or main plugin loaded before Pro, try to get app instance
    // Use priority 15 to run after main plugin's hook (which runs at priority 10)
    add_action('plugins_loaded', function () use ($initPro, $file) {
        if (!defined('KARASUNO_PROJECT_MANAGER')) {
            return;
        }
        
        // If hook already fired, we're good. Otherwise try to initialize
        if (!did_action('karasuno_project_manager_loaded')) {
            // Wait for helpers to be loaded (they load at priority 1)
            add_action('init', function () use ($initPro) {
                if (function_exists('karasunoProjectManager')) {
                    $app = karasunoProjectManager();
                    if ($app) {
                        $initPro($app);
                    }
                }
            }, 5);
        } else {
            // Hook already fired, but make sure we initialized
            // This handles the case where hook fired before our registration
            if (function_exists('karasunoProjectManager') && !did_action('karasuno_project_manager_pro_initialized')) {
                $app = karasunoProjectManager();
                if ($app) {
                    $initPro($app);
                }
            }
        }
    }, 15);

    add_action('karasuno_project_manager/rendering_app', function () {

        if (as_next_scheduled_action('karasuno_project_manager/five_minutes_scheduler') === false) {
            as_schedule_recurring_action(time() + (5 * MINUTE_IN_SECONDS), 5 * MINUTE_IN_SECONDS, 'karasuno_project_manager/five_minutes_scheduler', [], 'karasuno-project-manager');
        }
        if(as_next_scheduled_action('karasuno_project_manager/hourly_scheduler') === false) {
            as_schedule_recurring_action(time() + HOUR_IN_SECONDS, HOUR_IN_SECONDS, 'karasuno_project_manager/hourly_scheduler', [], 'karasuno-project-manager');
        }
        if (as_next_scheduled_action('karasuno_project_manager/daily_scheduler') === false) {
            as_schedule_recurring_action( strtotime('tomorrow 00:00:00'), DAY_IN_SECONDS, 'karasuno_project_manager/daily_scheduler', [], 'karasuno_project_manager');
        }

        (new \KarasunoProjectManagerPro\App\Hooks\Handlers\ProScheduleHandler())->recurringTaskScheduler();
    });

    register_activation_hook($file, function () {
        (new ProActivationHandler())->handle();
    });

    register_deactivation_hook($file, function () {
        (new ProDeactivationHandler())->handle();
    });


    add_action('plugins_loaded', function () {
        $licenseManager
            = new \KarasunoProjectManagerPro\App\Services\PluginManager\LicenseManager();
        $licenseManager->initUpdater();

        // Clear update cache on plugins page load to remove old update notifications
        add_action('load-plugins.php', function() use ($licenseManager) {
            $licenseManager->clearUpdateCachePublic();
        });

        $licenseMessage = $licenseManager->getLicenseMessages();

        if ($licenseMessage) {
            add_action('admin_notices', function () use ($licenseMessage) {
                if (defined('KARASUNO_PROJECT_MANAGER')) {
                    $class   = 'notice notice-error fc_message';
                    $message = $licenseMessage['message'];
                    printf('<div class="%1$s"><p>%2$s</p></div>',
                        esc_attr($class), $message);
                }
            });
        }

        add_filter('karasuno_project_manager/dashboard_notices',
            function ($notices) use ($licenseManager) {
                $details = $licenseManager->getLicenseMessages();
                if ($details && ! empty($details['message'])) {
                    $notices[] = '<div style="padding: 10px;" class="error">'
                                 .$details['message'].'</div>';
                }

                return $notices;
            });

        add_filter('plugin_row_meta', array($licenseManager, 'pluginRowMeta'),
            10, 2);

    }, 0);

};
