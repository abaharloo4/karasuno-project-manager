<?php declare(strict_types=1);
namespace KarasunoProjectManager\App\Hooks\Handlers;

use KarasunoProjectManager\App\App;
use KarasunoProjectManager\App\Models\Board;
use KarasunoProjectManager\App\Models\Meta;
use KarasunoProjectManager\App\Models\Relation;
use KarasunoProjectManager\App\Services\Constant;
use KarasunoProjectManager\App\Services\Helper;
use KarasunoProjectManager\App\Services\TransStrings;
use KarasunoProjectManager\Framework\Support\Arr;
use KarasunoProjectManager\Framework\Support\Collection;
use KarasunoProjectManager\App\Services\PermissionManager;
use KarasunoProjectManager\Framework\Support\DateTime;

class AdminMenuHandler
{

    public function register()
    {
        add_action('admin_menu', [$this, 'add'], 11);

        add_filter('fluent_crm/core_menu_items', function ($items) {
            if (PermissionManager::userHasAnyBoardAccess()) {
                $items['karasuno-project-manager'] = [
                    'key'       => 'karasuno-project-manager',
                    'label'     => __('Karasuno Project Manager', 'karasuno-project-manager'),
                    'permalink' => admin_url('admin.php?page=karasuno-project-manager#/')
                ];
            }
            return $items;
        });

        // Enqueue assets early to ensure they're available when WordPress prints scripts
        add_action('admin_enqueue_scripts', function ($hook) {
            // Check if we're on the plugin's admin page
            $page = isset($_REQUEST['page']) ? $_REQUEST['page'] : '';
            
            // Also check using get_current_screen if available
            $screen = function_exists('get_current_screen') ? get_current_screen() : null;
            $screenId = $screen ? $screen->id : '';
            
            
            // Check both page parameter and screen ID
            $isOurPage = ($page === 'karasuno-project-manager') || 
                        ($screenId === 'toplevel_page_karasuno-project-manager') ||
                        (strpos($hook, 'karasuno-project-manager') !== false);
            
            if (!$isOurPage) {
                return;
            }

            $this->enqueueAssets();
        }, 5); // Use priority 5 to enqueue early but not too early
        
        // Force print scripts in admin_footer if they're not printed automatically
        add_action('admin_footer', function () {
            $page = isset($_REQUEST['page']) ? $_REQUEST['page'] : '';
            
            if ($page === 'karasuno-project-manager') {
                global $wp_scripts;
                if (isset($wp_scripts)) {
                    $app = App::getInstance();
                    $assets = $app['url.assets'] ?? (defined('KARASUNO_PROJECT_MANAGER_PLUGIN_URL') ? KARASUNO_PROJECT_MANAGER_PLUGIN_URL . 'assets/' : plugin_dir_url(dirname(__DIR__)) . '../assets/');
                    $assets = trailingslashit($assets);
                    $pluginVersion = defined('KARASUNO_PROJECT_MANAGER_PLUGIN_VERSION') ? KARASUNO_PROJECT_MANAGER_PLUGIN_VERSION : '1.0.0';
                    
                    $adminAppHandle = 'karasuno-project-manager_admin_app';
                    $globalAdminHandle = 'karasuno-project-manager_global_admin';
                    
                    // Check if scripts are already printed
                    $scriptsPrinted = false;
                    if (isset($wp_scripts->done) && is_array($wp_scripts->done)) {
                        $scriptsPrinted = in_array($adminAppHandle, $wp_scripts->done);
                    }
                    
                    // Always print scripts manually if they're registered (WordPress is not printing them)
                    if (isset($wp_scripts->registered[$adminAppHandle])) {
                        
                        // Print localized script FIRST (before any other scripts)
                        // wp_localize_script stores data in extra['data']
                        if (isset($wp_scripts->registered[$adminAppHandle]->extra['data'])) {
                            echo '<script>' . $wp_scripts->registered[$adminAppHandle]->extra['data'] . '</script>' . "\n";
                        } else {
                            // Fallback: regenerate localized script
                            $addonVars = $this->getAddonVars($app);
                            $localizedScript = 'var karasunoProjectManagerVars = ' . wp_json_encode($addonVars) . ';';
                            echo '<script>' . $localizedScript . '</script>' . "\n";
                        }
                        
                        // Add alias for backward compatibility (in case app.min.js still uses fluentAddonVars)
                        echo '<script>if (typeof fluentAddonVars === "undefined" && typeof karasunoProjectManagerVars !== "undefined") { var fluentAddonVars = karasunoProjectManagerVars; }</script>' . "\n";
                        
                        // Print global_admin.js second (before app.min.js)
                        if (isset($wp_scripts->registered[$globalAdminHandle])) {
                            $globalScript = $wp_scripts->registered[$globalAdminHandle];
                            echo '<script src="' . esc_url($globalScript->src) . '?ver=' . esc_attr($pluginVersion) . '"></script>' . "\n";
                            
                            // Print inline script if exists
                            if (isset($wp_scripts->registered[$globalAdminHandle]->extra['after']) && is_array($wp_scripts->registered[$globalAdminHandle]->extra['after'])) {
                                foreach ($wp_scripts->registered[$globalAdminHandle]->extra['after'] as $inline) {
                                    echo '<script>' . $inline . '</script>' . "\n";
                                }
                            }
                        }
                        
                        // Print app.min.js last (it depends on global_admin.js and localized script)
                        // Always print in footer to ensure correct order, even if already printed in head
                        $appScript = $wp_scripts->registered[$adminAppHandle];
                        $appInDone = isset($wp_scripts->done) && is_array($wp_scripts->done) && in_array($adminAppHandle, $wp_scripts->done);
                        
                        // Always print in footer to ensure correct loading order
                        // Check if script is already printed to avoid duplicate loading
                        $scriptAlreadyPrinted = false;
                        if (isset($wp_scripts->done) && is_array($wp_scripts->done)) {
                            $scriptAlreadyPrinted = in_array($adminAppHandle, $wp_scripts->done);
                        }
                        
                        if (!$scriptAlreadyPrinted) {
                            echo '<script src="' . esc_url($appScript->src) . '?ver=' . esc_attr($pluginVersion) . '"></script>' . "\n";
                        }
                        
                        // Add a small delay to ensure DOM is ready and Vue app can mount
                        echo '<script>
                        (function() {
                            // Verify karasunoProjectManagerVars is defined
                            if (typeof karasunoProjectManagerVars === "undefined") {
                                console.error("karasunoProjectManagerVars is not defined!");
                                return;
                            }
                            
                            // Verify element exists
                            var appElement = document.getElementById("fluent-framework-app");
                            if (!appElement) {
                                console.error("fluent-framework-app element not found!");
                                return;
                            }
                            
                            // Note: Vue 3 loads via modules, app.min.js handles mounting
                        })();
                        </script>' . "\n";
                    }
                }
            }
        }, 999);

        add_filter('fluent_crm/sidebar_core_menu_items', function($menuItems, $permissions) {
            $settings = karasuno_project_manager_get_pref_settings();
            if (Arr::get($settings, 'menu_settings.in_fluent_crm') === 'yes') {
                $menuItems[] = [
                    'key'        => 'karasuno-project-manager',
                    'page_title' => __('Karasuno Project Manager', 'karasuno-project-manager'),
                    'menu_title' => __('Karasuno Project Manager', 'karasuno-project-manager'),
                    'capability' => 'manage_options', 
                    'uri'        => admin_url('admin.php?page=karasuno-project-manager')
                ];
            }
            return $menuItems;
        }, 10, 2);
    }

    public function add()
    {
        if (!PermissionManager::userHasAnyBoardAccess()) {
            return;
        }

        $user = get_user_by('ID', get_current_user_id());

        if (current_user_can('manage_options')) {
            $capability = 'manage_options';
        } else {
            $roles = array_values((array)$user->roles);
            $capability = Arr::get($roles, 0);
        }

        $settings = karasuno_project_manager_get_pref_settings();

        if (defined('FLUENTCRM') && \FluentCrm\App\Services\PermissionManager::currentUserPermissions() && Arr::get($settings, 'menu_settings.in_fluent_crm') === 'yes') {
            add_submenu_page(
                'fluentcrm-admin', //$parent_slug
                __('Karasuno Project Manager', 'karasuno-project-manager'), //$page_title
                __('Karasuno Project Manager', 'karasuno-project-manager'), //$menu_title
                $capability,
                'karasuno-project-manager', //$menu_slug
                [$this, 'render'],
            );
            return;
        }

        add_menu_page(
            __('Karasuno Project Manager', 'karasuno-project-manager'),
            __('Karasuno Project Manager', 'karasuno-project-manager'),
            $capability,
            'karasuno-project-manager',
            [$this, 'render'],
            $this->getMenuIcon(),
            Arr::get($settings, 'menu_settings.menu_position', 3)
        );

        add_submenu_page(
            'karasuno-project-manager',
            __('Dashboard', 'karasuno-project-manager'),
            __('Dashboard', 'karasuno-project-manager'),
            $capability,
            'karasuno-project-manager',
            [$this, 'render']
        );

        add_submenu_page(
            'karasuno-project-manager',
            __('Boards', 'karasuno-project-manager'),
            __('Boards', 'karasuno-project-manager'),
            $capability,
            'karasuno-project-manager#/boards',
            [$this, 'render']
        );

        do_action('karasuno_project_manager/after_core_menu_items', $permissions = [], $isAdmin = true);

        add_submenu_page(
            'karasuno-project-manager',
            __('Reports', 'karasuno-project-manager'),
            __('Reports', 'karasuno-project-manager'),
            $capability,
            'karasuno-project-manager#/reports',
            [$this, 'render']
        );

        add_submenu_page(
            'karasuno-project-manager',
            __('Settings', 'karasuno-project-manager'),
            __('Settings', 'karasuno-project-manager'),
            'manage_options',
            'karasuno-project-manager#/settings/members-role',
            [$this, 'render']
        );
    }

    public function render()
    {
        $this->changeFooter();

        $config = App::getInstance('config');

        $name = $config->get('app.name');
        $app = App::getInstance();
        // Get assets URL - use constant if available, otherwise fallback to app container
        if (defined('KARASUNO_PROJECT_MANAGER_PLUGIN_URL')) {
            $assets = trailingslashit(KARASUNO_PROJECT_MANAGER_PLUGIN_URL) . 'assets/';
        } else {
            $assets = $app['url.assets'] ?? trailingslashit(plugin_dir_url(dirname(__DIR__))) . '../assets/';
        }
        
        // Ensure assets URL ends with a slash
        $assets = trailingslashit($assets);
        $slug = $config->get('app.slug');
        $baseUrl = karasuno_project_manager_page_url();

        do_action('karasuno_project_manager/rendering_app');

        // For subtask sync
        UpdateHandler::maybeSubtaskGroupSync();

        App::make('view')->render('admin.menu', [
            'name'         => $name,
            'slug'         => $slug,
            'menuItems'    => $this->getMenuItems($app),
            'baseUrl'      => $baseUrl,
            'logo'         => apply_filters('karasuno_project_manager/app_logo', $assets . 'images/logo.svg'),
            'icon'         => apply_filters('karasuno_project_manager/app_icon', $assets . 'images/icon.svg'),
            'is_new'       => Board::count() == 0 ? 'yes' : 'no',
            'is_onboarded' => $this->getOnboardingValue()
        ]);
    }

    public function getMenuItems($app)
    {
        $config = $app->config;
        $slug = $config->get('app.slug');

        $baseUrl = karasuno_project_manager_page_url();

        $isDiffUrl = false;

        if (is_admin()) {
            $adminUrl = admin_url('admin.php?page=karasuno-project-manager#/');

            if ($adminUrl != $baseUrl) {
                $isDiffUrl = true;
                $baseUrl = $adminUrl;
            }
        }

        $menuItems = [
            'dashboard' => [
                'key'       => 'dashboard',
                'label'     => __('Dashboard', 'karasuno-project-manager'),
                'permalink' => $baseUrl,
            ],
            'boards'    => [
                'key'       => 'boards',
                'label'     => __('Boards', 'karasuno-project-manager'),
                'permalink' => $baseUrl . 'boards'
            ]
        ];
        
        $menuItems = apply_filters('karasuno_project_manager/core_menu_items', $menuItems);

        $menuItems['reports'] = [
            'key'       => 'reports',
            'label'     => __('Reports', 'karasuno-project-manager'),
            'permalink' => $baseUrl . 'reports'
        ];

        $isAdmin = PermissionManager::isAdmin();

        if ($isAdmin) {
            $menuItems['settings'] = [
                'key'       => 'settings',
                'label'     => __('Settings', 'karasuno-project-manager'),
                'permalink' => $baseUrl . 'settings/members-role'
            ];
        }

        if (!defined('KARASUNO_PROJECT_MANAGER_PRO')) {
            $menuItems['get_pro'] = [
                'key'       => 'get_pro',
                'label'     => __('Get Pro', 'karasuno-project-manager'),
                'permalink' => 'https://KarasunoProjectManager.com?utm_source=plugin&utm_medium=menu&utm_campaign=pro&utm_id=wp',
                'class'     => 'pro_link'
            ];
        }

        if ($isAdmin) {
            $menuItems['help'] = [
                'key'       => 'help',
                'label'     => __('Community', 'karasuno-project-manager'),
                'target'    => '_blank',
                'permalink' => 'https://community.wpmanageninja.com/portal/community/karasuno-project-manager/home'
            ];
        }

        if ($isDiffUrl) {
            $menuItems['front'] = [
                'key'       => 'front',
                'label'     => __('Frontend Portal', 'karasuno-project-manager'),
                'target'    => '_blank',
                'permalink' => karasuno_project_manager_page_url()
            ];
        }

        $menuItems = apply_filters('karasuno_project_manager/menu_items', $menuItems);

        return array_values($menuItems);
    }

    public function enqueueAssets()
    {
        // Temporarily disable permission check for debugging
        // if (!PermissionManager::hasAppAccess()) {
        //     return;
        // }

        add_action('wp_print_scripts', function () {
            $isSkip = apply_filters('karasuno_project_manager/skip_no_conflict', false);

            if ($isSkip) {
                return;
            }

            global $wp_scripts;
            if (!$wp_scripts) {
                return;
            }

            $approvedSlugs = apply_filters('karasuno_project_manager/asset_listed_slugs', [
                '\/fluent-crm\/'
            ]);

            $approvedSlugs[] = '\/karasuno-project-manager\/';
            $approvedSlugs[] = 'karasuno-project-manager';

            $approvedSlugs = array_unique($approvedSlugs);

            $approvedSlugs = implode('|', $approvedSlugs);

            $pluginUrl = plugins_url();

            $pluginUrl = str_replace(['http:', 'https:'], '', $pluginUrl);

            foreach ($wp_scripts->queue as $script) {
                if (empty($wp_scripts->registered[$script]) || empty($wp_scripts->registered[$script]->src)) {
                    continue;
                }

                $src = $wp_scripts->registered[$script]->src;
                $handle = $wp_scripts->registered[$script]->handle;
                
                // Skip our own scripts - check by handle first
                // Don't dequeue them, just skip the conflict check
                if (strpos($handle, 'karasuno-project-manager') !== false) {
                    continue;
                }
                
                // Also check by URL - don't dequeue our own scripts
                if (strpos($src, 'karasuno-project-manager') !== false) {
                    continue;
                }
                
                $isMatched = (strpos($src, $pluginUrl) !== false) && !preg_match('/' . $approvedSlugs . '/', $src);
                if (!$isMatched) {
                    continue;
                }
                
                wp_dequeue_script($handle);
            }
        });

        if (function_exists('wp_enqueue_media')) {
            // Editor default styles.
            add_filter('user_can_richedit', '__return_true');
            if (is_admin()) {
                wp_tinymce_inline_scripts();
            }
            wp_enqueue_editor();
            wp_enqueue_script('thickbox');
            wp_enqueue_script('editor');
        }
        if (function_exists('wp_enqueue_media')) {
            wp_enqueue_media();
        }

        $app = App::getInstance();

        // Get assets URL - use constant if available, otherwise fallback to app container
        if (defined('KARASUNO_PROJECT_MANAGER_PLUGIN_URL')) {
            $assets = trailingslashit(KARASUNO_PROJECT_MANAGER_PLUGIN_URL) . 'assets/';
        } else {
            $assets = $app['url.assets'] ?? trailingslashit(plugin_dir_url(dirname(__DIR__))) . '../assets/';
        }
        
        // Ensure assets URL ends with a slash
        $assets = trailingslashit($assets);

        $slug = $app->config->get('app.slug');

        $isRtl = is_rtl();
        $adminAppCss = 'admin/admin.css';
        if($isRtl) {
            $adminAppCss = 'admin/admin-rtl.css';
        }
        $pluginVersion = defined('KARASUNO_PROJECT_MANAGER_PLUGIN_VERSION') ? KARASUNO_PROJECT_MANAGER_PLUGIN_VERSION : '1.0.0';
        
        wp_enqueue_style(
            $slug . '_admin_app',
            $assets . $adminAppCss,
            [],
            $pluginVersion
        );

        do_action($slug . '_loading_app');

        $adminAppHandle = $slug . '_admin_app';
        $globalAdminHandle = $slug . '_global_admin';

        // Enqueue scripts - use true for in_footer to ensure correct loading order
        // All scripts should be in footer so they load after localized script
        // Try app.js first (unminified) for debugging, fallback to app.min.js
        $appJsFile = file_exists($assets . 'admin/app.js') ? 'admin/app.js' : 'admin/app.min.js';
        wp_enqueue_script(
            $adminAppHandle,
            $assets . $appJsFile,
            ['jquery'],
            $pluginVersion,
            true // Changed back to true to print in footer
        );

        wp_enqueue_script(
            $globalAdminHandle,
            $assets . 'admin/global_admin.js',
            [],
            $pluginVersion,
            true // Changed back to true to print in footer
        );
        /*
        * This script only for resolve the conflict of lodash and underscore js
        * Resolved the issue of media uploader specially for image upload
        */
        wp_add_inline_script($globalAdminHandle, $this->getInlineScript(), 'after');

        // Localize script - must be called after enqueue
        $addonVars = $this->getAddonVars($app);
        wp_localize_script($adminAppHandle, 'karasunoProjectManagerVars', $addonVars);
        
        // Also add inline script as fallback for frontend (in case wp_localize_script doesn't work)
        // This ensures karasunoProjectManagerVars is always available
        $localizedScript = 'var karasunoProjectManagerVars = ' . wp_json_encode($addonVars) . ';';
        wp_add_inline_script($adminAppHandle, $localizedScript, 'before');

        do_action('karasuno_project_manager/after_enqueue_assets', $app);
    }

    public function getAddonVars($app)
    {
        $currentUserId = get_current_user_id();
        $currentUser = $currentUserId ? get_user_by('ID', $currentUserId) : false;
        
        // Fallback if user not found
        if (!$currentUser) {
            $currentUser = (object) [
                'ID' => 0,
                'first_name' => '',
                'last_name' => '',
                'display_name' => '',
                'user_email' => '',
            ];
        }
        
        // Get assets URL - use constant if available, otherwise fallback to app container
        if (defined('KARASUNO_PROJECT_MANAGER_PLUGIN_URL')) {
            $assets = trailingslashit(KARASUNO_PROJECT_MANAGER_PLUGIN_URL) . 'assets/';
        } else {
            $assets = $app['url.assets'] ?? trailingslashit(plugin_dir_url(dirname(__DIR__))) . '../assets/';
        }
        
        // Ensure assets URL ends with a slash
        $assets = trailingslashit($assets);
        $roleAndPermissions = $this->getRoleAndPermissions($currentUser->ID);
        $onboardingValue = $this->getOnboardingValue();
        
        // Ensure roleAndPermissions is always an array
        if (!is_array($roleAndPermissions)) {
            $roleAndPermissions = [
                'role' => 'member',
                'permissions' => []
            ];
        }
        
        // Ensure permissions is always an array
        if (!isset($roleAndPermissions['permissions']) || !is_array($roleAndPermissions['permissions'])) {
            $roleAndPermissions['permissions'] = [];
        }

        $restInfo = $this->getRestInfo($app);
        // Ensure restInfo is always an array
        if (!is_array($restInfo)) {
            $restInfo = [
                'base_url' => esc_url_raw(rest_url()),
                'url' => esc_url_raw(rest_url()),
                'nonce' => wp_create_nonce('wp_rest'),
                'namespace' => 'karasuno-project-manager/v1',
                'version' => 'v1',
            ];
        }

        return apply_filters('karasuno_project_manager/app_vars', [
            'slug'                            => $slug = $app->config->get('app.slug'),
            'nonce'                           => wp_create_nonce($slug),
            'rest'                            => $restInfo,
            'karasuno_project_manager_file_upload_nonce' => wp_create_nonce('karasuno_project_manager_file_upload_nonce'),
            'ajaxurl'                         => admin_url('admin-ajax.php'),
            'file_upload_limit'               => $this->fileUploadLimit(),
            'brand_logo'                      => $this->getMenuIcon(),
            'asset_url'                       => $assets,
            'admin_url'                       => admin_url('admin.php'),
            'fluent_crm_exists'               => true, // Always true to hide FluentCRM installation prompt
            'has_pro'                         => !!defined('KARASUNO_PROJECT_MANAGER_PRO_VERSION'),
            'me'                              => [
                'id'                         => $currentUser->ID,
                'full_name'                  => trim($currentUser->first_name . ' ' . $currentUser->last_name),
                'display_name'               => $currentUser->display_name,
                'email'                      => $currentUser->user_email,
                'photo'                      => karasuno_project_manager_user_avatar($currentUser->user_email, $currentUser->display_name),
                'karasuno_project_manager_role'         => $roleAndPermissions['role'],
                'karasuno_project_manager_capabilities' => $roleAndPermissions['permissions'],
                'is_wp_admin'                => user_can($currentUser->ID, 'manage_options') ? 'yes' : 'no'
            ],
            'base_url'                        => karasuno_project_manager_page_url(),
            'site_url'                        => site_url('/'),
            // 'server_time'                     => (new DateTime('now'))->format('Y-m-d H:i:s P'), // Server's default timezone
            'server_time'                       => (new DateTime('now', wp_timezone()))->format('Y-m-d H:i:s P'), // wordpress site time 
            'server_time_zone'                => (new DateTime('now', wp_timezone()))->format( 'P'),
            'utc_offset'                      => current_time('timestamp') - strtotime(gmdate('Y-m-d H:i:s')),
            'trans'                           => TransStrings::getStrings(),
            'is_new'                          => Board::count() == 0 ? 'yes' : 'no',
            'is_onboarded'                    => $onboardingValue,
            'render_in'                       => is_admin() ? 'admin' : 'front',
            'dashboard_notices'               => apply_filters('karasuno_project_manager/dashboard_notices', []),
            'is_beta'                         => defined('KARASUNO_PROJECT_MANAGER_PRO_VERSION') && !defined('KARASUNO_PROJECT_MANAGER_PRO_LIVE'),
            'advanced_modules'                => karasuno_project_manager_get_pref_settings(),
            'crm_base_url'                    => defined('FLUENTCRM') ? fluentcrm_menu_url_base() : '',
            'start_of_week'                   => intval(get_option('start_of_week', 0)),
            'time_format'                     => get_option('time_format', 'g:i'),
            'priorities'                      => apply_filters('karasuno_project_manager/task_priorities', $this->getDefaultPriorities()),
            'wpContentCss' => add_query_arg(
                'ver', get_bloginfo('version'),
                site_url('/wp-includes/js/tinymce/skins/wordpress/wp-content.css')
            ),
            'dashiconsCss' => add_query_arg(
                'ver', get_bloginfo('version'),
                site_url('/wp-includes/css/dashicons.css')
            ),
            'is_rtl' => is_rtl(),
            'task_tabs' => apply_filters('karasuno_project_manager/task_tabs', $this->getDefaultTaskTabs()),
            'board_menu_items' => BoardMenuHandler::getMenuItems() ?: [],
            'reminder_types' => (defined('KARASUNO_PROJECT_MANAGER_PRO') && class_exists('\KarasunoProjectManagerPro\App\Services\Helper') && method_exists('\KarasunoProjectManagerPro\App\Services\Helper', 'taskReminderTypes')) ? \KarasunoProjectManagerPro\App\Services\Helper::taskReminderTypes() : [],
            // Default task structure to prevent undefined errors in JavaScript
            'default_task_structure' => [
                'subtasks' => [],
                'subtaskGroup' => [],
                'subtask_group' => [],
                'labels' => [],
                'assignees' => [],
                'watchers' => [],
                'task_custom_fields' => [],
                'attachments' => [],
                'time_tracks' => [],
            ],
            // Default board state structure to prevent undefined errors
            'default_board_state' => [
                'stages' => [],
                'tasks' => [],
                'boards' => [],
                'labels' => [],
                'members' => [],
            ],
        ]);
    }

    private function getOnboardingValue()
    {
        $onboarding = Meta::where('key', Constant::KPM_ONBOARDING)->first();
        if ($onboarding) {
            return $onboarding->value;
        }
        // Return default value if not found
        return 'no';
    }

    private function getDefaultTaskTabs()
    {
        return [
            'all' => [
                'key' => 'all',
                'label' => __('All', 'karasuno-project-manager'),
                'component' => 'task-all-comments-and-activities'
            ],
            'comment' => [
                'key' => 'comment',
                'label' => __('Comments', 'karasuno-project-manager'),
                'component' => 'task-comments'
            ],
            'activity' => [
                'key' => 'activity',
                'label' => __('Activities', 'karasuno-project-manager'),
                'component' => 'task-activities'
            ]
        ];
    }
    public function getDefaultPriorities()
    {
        return [
            'low'    => __('Low', 'karasuno-project-manager'),
            'medium' => __('Medium', 'karasuno-project-manager'),
            'high'   => __('High', 'karasuno-project-manager')
        ];
    }

    /*
     * TODO: This method should be moved to PermissionManager and Helper . Task for Masiur.
     */
    protected function getRoleAndPermissions($userId): array
    {
        $role = 'karasuno_project_manager_admin';
        $boardsWithPermissions = Relation::query()->where('foreign_id', $userId)
            ->where('object_type', Constant::OBJECT_TYPE_BOARD_USER)
            ->get();
        $boardUserCollection = Collection::make($boardsWithPermissions);

        if (PermissionManager::isKarasunoProjectManagerAdmin($userId)) {
            $role = 'karasuno_project_manager_admin';
        } elseif (user_can($userId, 'manage_options')) {
            $role = 'wordpress_admin';
        } else {
            $role = 'member';
        }

        $permissions = [];
        foreach ($boardUserCollection as $boardWithPermission) {
            $permissions[] = [
                'board_id'    => $boardWithPermission->object_id,
                'role'        => $this->boardUserRole($boardWithPermission),
                'preferences' => $boardWithPermission->preferences,
                'permissions' => [],
            ];
        }

        return [
            'role'        => $role,
            'permissions' => $permissions,
        ];
    }

    protected function boardUserRole($boardWithPermission)
    {
        return $boardWithPermission['settings']['is_admin'] ? 'board_admin' : (Arr::has($boardWithPermission, 'settings.is_viewer_only') && $boardWithPermission['settings']['is_viewer_only'] ? 'board_viewer' : 'board_member');
    }

    protected function getRestInfo($app)
    {
        $ns = $app->config->get('app.rest_namespace');
        $ver = $app->config->get('app.rest_version');

        return [
            'base_url'  => esc_url_raw(rest_url()),
            'url'       => rest_url($ns . '/' . $ver),
            'nonce'     => wp_create_nonce('wp_rest'),
            'namespace' => $ns,
            'version'   => $ver,
        ];
    }

    protected function getMenuIcon()
    {
        /*
         * Left Sidebar Menu Icon
         */
        return 'data:image/svg+xml;base64,' . base64_encode('<svg width="256" height="256" viewBox="0 0 256 256" fill="none" xmlns="http://www.w3.org/2000/svg"><path fill-rule="evenodd" clip-rule="evenodd" d="M0 25.6C0 11.4615 11.4615 0 25.6 0H230.4C244.538 0 256 11.4615 256 25.6V230.4C256 244.538 244.538 256 230.4 256H25.6C11.4615 256 0 244.538 0 230.4V25.6ZM140.8 89.6C140.8 75.4615 152.262 64 166.4 64H186.88C189.708 64 192 66.2923 192 69.12V166.4C192 180.538 180.538 192 166.4 192H145.92C143.092 192 140.8 189.708 140.8 186.88V89.6ZM89.6 64C75.4615 64 64 75.4615 64 89.5999V148.48C64 151.308 66.2923 153.6 69.12 153.6H89.6C103.739 153.6 115.2 142.138 115.2 128V69.12C115.2 66.2923 112.908 64 110.08 64H89.6Z" fill="white"/></svg>');
    }

    public function changeFooter()
    {
        add_filter('admin_footer_text', function ($content) {
            $url = '#';
            return '';

            return sprintf(wp_kses(__('Thank you for using <a href="%s">KarasunoProjectManager</a>', 'karasuno-project-manager'), ['a' => ['href' => []]]), esc_url($url)) . '<span title="based on your WP timezone settings" style="margin-left: 10px;" data-timestamp="' . current_time('timestamp') . '" id="fc_server_timestamp"></span>';
        });

        add_filter('update_footer', function ($text) {
            return defined('KARASUNO_PROJECT_MANAGER_PLUGIN_VERSION') ? KARASUNO_PROJECT_MANAGER_PLUGIN_VERSION : '1.0.0';
        });
    }

    /**
     * Retrieves the maximum upload limit based on PHP and WordPress configurations.
     *
     * This method calculates and returns the minimum value among the following:
     * 1. The PHP 'upload_max_filesize' configuration.
     * 2. The PHP 'post_max_size' configuration.
     * 3. The WordPress maximum upload size limit using the 'wp_max_upload_size' function.
     *
     * @return int The minimum of the mentioned upload size limits in bytes.
     */
    public function fileUploadLimit()
    {
        // Calculate the minimum of 'upload_max_filesize', 'post_max_size', and WordPress maximum upload size.
        return min(
            wp_convert_hr_to_bytes(ini_get('upload_max_filesize')),
            wp_convert_hr_to_bytes(ini_get('post_max_size')),
            wp_max_upload_size()
        );
    }

    public function getInlineScript()
    {
        return "
        function isLodash () {
    
            let isLodash = false;

            // If _ is defined and the function _.forEach exists then we know underscore OR lodash are in place
            if ( 'undefined' != typeof( _ ) && 'function' == typeof( _.forEach ) ) {

                // A small sample of some of the functions that exist in lodash but not underscore
                const funcs = [ 'get', 'set', 'at', 'cloneDeep' ];

                // Simplest if assume exists to start
                isLodash  = true;

                funcs.forEach( function ( func ) {
                    // If just one of the functions do not exist, then not lodash
                    isLodash = ( 'function' != typeof( _[ func ] ) ) ? false : isLodash;
                } );
            }

            if ( isLodash ) {
                // We know that lodash is loaded in the _ variable
                return true;
            } else {
                // We know that lodash is NOT loaded
                return false;
            }
        };

        if ( isLodash() ) {
            _.noConflict();
        }
        ";
    }
    public function singleBoardRender()
    {
        $config = App::getInstance('config');

        $slug = $config->get('app.slug');



        App::make('view')->render('admin.single_board_shortcode', [
            'slug'         => $slug,
        ]);
    }

}
