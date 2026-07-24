<?php
/**
 * Plugin Name: Karasuno Project Manager
 * Description: Rewrite of Karasuno Project Manager using React and a modern PHP OOP architecture.
 * Version:     2.3.0
 * Author:      Karasuno Team
 * Text Domain: karasuno-project-manager
 * Domain Path: /languages
 * License:     GPL-2.0+
 */

defined( 'ABSPATH' ) || exit;

// Define plugin constants
define( 'KPM_VERSION', '2.3.0' );








define( 'KPM_DB_VERSION', '200' );
define( 'KPM_PLUGIN_FILE', __FILE__ );
define( 'KPM_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'KPM_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

// Load Composer autoloader
if ( file_exists( KPM_PLUGIN_DIR . 'vendor/autoload.php' ) ) {
	require_once KPM_PLUGIN_DIR . 'vendor/autoload.php';
}

/**
 * The code that runs during plugin activation.
 */
function activate_karasuno_project_manager() {
	require_once KPM_PLUGIN_DIR . 'includes/Activator.php';
	Karasuno\ProjectManager\Activator::activate();
}

/**
 * The code that runs during plugin deactivation.
 */
function deactivate_karasuno_project_manager() {
	require_once KPM_PLUGIN_DIR . 'includes/Deactivator.php';
	Karasuno\ProjectManager\Deactivator::deactivate();
}

register_activation_hook( __FILE__, 'activate_karasuno_project_manager' );
register_deactivation_hook( __FILE__, 'deactivate_karasuno_project_manager' );

/**
 * Begins execution of the plugin.
 */
function run_karasuno_project_manager() {
	// Initialize the main plugin class
	Karasuno\ProjectManager\Plugin::instance();
}

add_action( 'plugins_loaded', 'run_karasuno_project_manager' );
