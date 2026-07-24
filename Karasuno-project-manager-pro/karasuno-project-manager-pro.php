<?php defined('ABSPATH') or die;

/*
Plugin Name: Karasuno Project Manager Pro
Description: Pro addon for Karasuno Project Manager Plugin
Version: 1.0.0
Author: Karasuno Team
Author URI: https://karasuno.com
Plugin URI: https://karasuno.com
License: GPLv2 or later
Text Domain: karasuno-project-manager-pro
Domain Path: /language
*/

define('KARASUNO_PROJECT_MANAGER_PRO', 'karasuno-project-manager-pro');
define('KARASUNO_PROJECT_MANAGER_PRO_VERSION', '1.0.0');
define('KARASUNO_PROJECT_MANAGER_PRO_DIR_FILE', __FILE__);
define('KARASUNO_PROJECT_MANAGER_PRO_URL', plugin_dir_url(__FILE__));
define('KARASUNO_PROJECT_MANAGER_PRO_LIVE', true);

require __DIR__ . '/vendor/autoload.php';

// Load namespace aliases before anything else
require_once __DIR__ . '/boot/namespace-aliases.php';

/*
 * For Beta Testing purposes
 */
(new \KarasunoProjectManagerPro\App\Services\HelperInstaller())->register();

// Register hooks immediately to ensure we catch the main plugin's hook
// This must run before plugins_loaded fires to register the hook in time
$bootstrap = require(__DIR__ . '/boot/app.php');
call_user_func($bootstrap, __FILE__);

// Load text domain early
add_action('plugins_loaded', function () {
    $domain = 'karasuno-project-manager-pro';
    $locale = apply_filters('plugin_locale', determine_locale(), $domain);
    $languagePath = plugin_dir_path(__FILE__) . 'language/';
    
    // Try to load .mo file directly
    $mofile = $languagePath . $domain . '-' . $locale . '.mo';
    if (file_exists($mofile)) {
        load_textdomain($domain, $mofile);
    }
    
    // Fallback: use WordPress default loading mechanism
    $relativePath = dirname(plugin_basename(__FILE__)) . '/language';
    load_plugin_textdomain($domain, false, $relativePath);
}, 1);

// Check if main plugin is active - do this after plugins_loaded to ensure main plugin is loaded
add_action('plugins_loaded', function () {
    if (!defined('KARASUNO_PROJECT_MANAGER')) {
        add_action('admin_notices', function () {
            $class = 'notice notice-error';
            $message = __('Karasuno Project Manager Pro requires Karasuno Project Manager to be installed and activated.', 'karasuno-project-manager-pro');
            printf('<div class="%1$s"><p>%2$s</p></div>', esc_attr($class), esc_html($message));
        });
    }
}, 5);
