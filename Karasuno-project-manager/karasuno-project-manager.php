<?php
/**
 * Plugin Name: Karasuno Project Manager
 * Description: Karasuno Project Manager is a powerful tool designed for efficient management of to-do lists, projects, and tasks with kanban board and more..
 * Version: 1.0.0
 * Author: Karasuno Team
 * Author URI: https://karasuno.com
 * Plugin URI: https://karasuno.com
 * License: GPLv2 or later
 * License URI:  https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: karasuno-project-manager
 * Domain Path: /language
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Clean any existing output buffers to prevent namespace declaration errors
while (ob_get_level() > 0) {
    ob_end_clean();
}

if (defined('KARASUNO_PROJECT_MANAGER')) {
    return;
}

define('KARASUNO_PROJECT_MANAGER', 'karasuno-project-manager');
define('KARASUNO_PROJECT_MANAGER_PLUGIN_VERSION', '1.0.0');
define('KARASUNO_PROJECT_MANAGER_PLUGIN_PATH', plugin_dir_path(__FILE__));
define('KARASUNO_PROJECT_MANAGER_DIR_FILE', __FILE__);
define('KARASUNO_PROJECT_MANAGER_PLUGIN_URL', plugin_dir_url(__FILE__));
define('KARASUNO_PROJECT_MANAGER_UPLOAD_DIR', 'karasuno-project-manager');

define('KARASUNO_PROJECT_MANAGER_DB_VERSION', '1.0.0'); // don't change if sync or db update not required

require __DIR__ . '/vendor/autoload.php';
require __DIR__ . '/boot/namespace-aliases.php';

call_user_func(function ($bootstrap) {
    $bootstrap(__FILE__);
}, require(__DIR__ . '/boot/app.php'));
