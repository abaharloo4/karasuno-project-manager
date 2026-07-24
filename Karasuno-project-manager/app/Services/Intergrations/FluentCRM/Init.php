<?php

namespace KarasunoProjectManager\App\Services\Intergrations\FluentCRM;

use KarasunoProjectManager\App\App;
use KarasunoProjectManager\App\Hooks\Handlers\KarasunoCrmIntegration;
use KarasunoProjectManager\App\Services\Intergrations\FluentCRM\Automations\ContactAddedBoardTrigger;
use KarasunoProjectManager\App\Services\Intergrations\FluentCRM\Automations\ContactAddedTaskTrigger;
use KarasunoProjectManager\App\Services\Intergrations\FluentCRM\Automations\StageChangedTrigger;
use KarasunoProjectManager\App\Services\Intergrations\FluentCRM\Automations\TaskCreateAction;
use KarasunoProjectManager\App\Services\TransStrings;

class Init
{
    public function __construct()
    {
        $this->registerToContactSection();

        (new DeepIntegration())->init();
        $this->registerAutomationFunnels();


        add_filter('fluent_crm_asset_listed_slugs', function ($lists) {
            $lists[] = 'karasuno-project-manager';
            return $lists;
        });

    }

    public function registerToContactSection()
    {
//        (new KarasunoCrmIntegration())->registerCustomSection();
        add_action( 'fluent_crm/global_appjs_loaded', function () {
            $app = App::getInstance();

            $assets = $app['url.assets'];

            $slug = $app->config->get('app.slug');
            $pluginVersion = defined('KARASUNO_PROJECT_MANAGER_PLUGIN_VERSION') ? KARASUNO_PROJECT_MANAGER_PLUGIN_VERSION : '1.0.0';
            $pluginUrl = defined('KARASUNO_PROJECT_MANAGER_PLUGIN_URL') ? KARASUNO_PROJECT_MANAGER_PLUGIN_URL : plugin_dir_url(dirname(dirname(dirname(__DIR__)))) . '../';
            
            wp_enqueue_script( $slug . '_in_crm', $pluginUrl . 'assets/crm-contact-app.js', [], $pluginVersion);
            $isRtl = is_rtl();
            $crmContactCss = 'assets/admin/crm-contact-app.css';
            if($isRtl) {
                $crmContactCss = 'assets/admin/crm-contact-app-rtl.css';
            }
            wp_enqueue_style($slug . '_in_crm', $pluginUrl . $crmContactCss, [], $pluginVersion);
            wp_localize_script($slug . '_in_crm', 'karasunoProjectManagerVars', [
                'slug'                            => $slug = $app->config->get('app.slug'),
                'nonce'                           => wp_create_nonce($slug),
                'rest'                            => $this->getRestInfo($app),
                'ajaxurl'                         => admin_url('admin-ajax.php'),
                'asset_url'                       => $assets,
                'trans'                           => TransStrings::getStrings(),
                'base_url'                        => karasuno_project_manager_page_url(),
                'admin_url'                       => admin_url('admin.php'),
                'render_in'                       => is_admin() ? 'admin' : 'front',
                'advanced_modules'                => karasuno_project_manager_get_pref_settings(),
            ]);
        });
    }

    public function registerAutomationFunnels()
    {
//        new ContactAddedBoardTrigger();
        new ContactAddedTaskTrigger();
        new StageChangedTrigger();

        new TaskCreateAction();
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
}
