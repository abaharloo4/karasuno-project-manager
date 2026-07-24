<?php
/**
 * Bootstrap file for Karasuno Project Manager
 * 
 * This file initializes the application and registers activation/deactivation hooks
 * 
 * @package KarasunoProjectManager
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

return function ($file) {
    $app = new \WPFluent\Framework\Foundation\Application($file);
    
    // Load helpers after Application initialization to ensure all classes are loaded first
    add_action('plugins_loaded', function() {
        require_once KARASUNO_PROJECT_MANAGER_PLUGIN_PATH . 'app/Functions/helpers.php';
    }, 1);
    
    register_activation_hook($file, function () use ($app) {
        // Clean existing output buffers safely
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        
        try {
            // Directly require the file instead of using autoloader
            // This ensures no output buffer interference
            $handlerFile = KARASUNO_PROJECT_MANAGER_PLUGIN_PATH . 'app/Hooks/Handlers/ActivationHandler.php';
            
            if (file_exists($handlerFile)) {
                // Helper function to safely load PHP files with namespace
                $loadNamespaceFile = function($filePath) {
                    if (!file_exists($filePath)) {
                        return false;
                    }
                    $content = file_get_contents($filePath);
                    
                    // Remove BOM if present (UTF-8 BOM: EF BB BF)
                    if (substr($content, 0, 3) === "\xEF\xBB\xBF") {
                        $content = substr($content, 3);
                    }
                    
                    // Remove any leading whitespace, newlines, or other characters before <?php
                    $content = preg_replace('/^[\s\x00-\x1F\x7F]*/', '', $content);
                    
                    // Ensure <?php is at the very beginning
                    if (!preg_match('/^<\?php/', $content)) {
                        // If <?php is not at the start, find it and remove everything before it
                        $phpPos = strpos($content, '<?php');
                        if ($phpPos !== false && $phpPos > 0) {
                            $content = substr($content, $phpPos);
                        }
                    }
                    
                    // Write cleaned content to temp file and require it
                    $tempFile = sys_get_temp_dir() . '/kpm_' . basename($filePath, '.php') . '_' . uniqid() . '.php';
                    file_put_contents($tempFile, $content);
                    require_once $tempFile;
                    @unlink($tempFile);
                    return true;
                };
                
                // Load all Migration files first
                $migrationFiles = [
                    'database/Migrations/BoardMigrator.php',
                    'database/Migrations/BoardTermMigrator.php',
                    'database/Migrations/TaskMigrator.php',
                    'database/Migrations/TaskMetaMigrator.php',
                    'database/Migrations/NotificationMigrator.php',
                    'database/Migrations/NotificationUserMigrator.php',
                    'database/Migrations/MetaMigrator.php',
                    'database/Migrations/ActivityMigrator.php',
                    'database/Migrations/RelationMigrator.php',
                    'database/Migrations/CommentsMigrator.php',
                    'database/Migrations/AttachmentMigrator.php',
                    'database/Migrations/TeamMigrator.php',
                ];
                
                foreach ($migrationFiles as $migrationFile) {
                    $fullPath = KARASUNO_PROJECT_MANAGER_PLUGIN_PATH . $migrationFile;
                    $loadNamespaceFile($fullPath);
                }
                
                // Load required database files
                $loadNamespaceFile(KARASUNO_PROJECT_MANAGER_PLUGIN_PATH . 'database/DBMigrator.php');
                $loadNamespaceFile(KARASUNO_PROJECT_MANAGER_PLUGIN_PATH . 'database/DBSeeder.php');
                
                // Load required Model and Service files used by ActivationHandler
                // First, load base Model class if it exists
                $modelBaseFile = KARASUNO_PROJECT_MANAGER_PLUGIN_PATH . 'app/Models/Model.php';
                if (file_exists($modelBaseFile)) {
                    $loadNamespaceFile($modelBaseFile);
                }
                
                // Load required Models
                $requiredModels = [
                    'app/Models/Meta.php',
                    'app/Models/Board.php',
                ];
                
                foreach ($requiredModels as $modelFile) {
                    $fullPath = KARASUNO_PROJECT_MANAGER_PLUGIN_PATH . $modelFile;
                    $loadNamespaceFile($fullPath);
                }
                
                // Load required Services
                $loadNamespaceFile(KARASUNO_PROJECT_MANAGER_PLUGIN_PATH . 'app/Services/Constant.php');
                
                // Load App class if needed
                $appClassFile = KARASUNO_PROJECT_MANAGER_PLUGIN_PATH . 'app/App.php';
                if (file_exists($appClassFile)) {
                    $loadNamespaceFile($appClassFile);
                }
                
                // Load UpdateHandler if needed (used by AdminMenuHandler)
                $updateHandlerFile = KARASUNO_PROJECT_MANAGER_PLUGIN_PATH . 'app/Hooks/Handlers/UpdateHandler.php';
                if (file_exists($updateHandlerFile)) {
                    $loadNamespaceFile($updateHandlerFile);
                }
                
                // Load AdminMenuHandler if it's needed (it might be loaded by autoloader later)
                // But we need to ensure it's loaded with proper namespace handling
                $adminMenuHandlerFile = KARASUNO_PROJECT_MANAGER_PLUGIN_PATH . 'app/Hooks/Handlers/AdminMenuHandler.php';
                if (file_exists($adminMenuHandlerFile)) {
                    $loadNamespaceFile($adminMenuHandlerFile);
                }
                
                // Read handler file content and check for BOM
                $content = file_get_contents($handlerFile);
                
                // Remove BOM if present (UTF-8 BOM: EF BB BF)
                if (substr($content, 0, 3) === "\xEF\xBB\xBF") {
                    $content = substr($content, 3);
                }
                
                // Remove any leading whitespace, newlines, or other characters before <?php
                $content = preg_replace('/^[\s\x00-\x1F\x7F]*/', '', $content);
                
                // Ensure <?php is at the very beginning
                if (!preg_match('/^<\?php/', $content)) {
                    // If <?php is not at the start, find it and remove everything before it
                    $phpPos = strpos($content, '<?php');
                    if ($phpPos !== false && $phpPos > 0) {
                        $content = substr($content, $phpPos);
                    }
                }
                
                // Ensure declare is on the same line as <?php
                if (preg_match('/^<\?php\s+declare/', $content)) {
                    // Already correct format
                } elseif (preg_match('/^<\?php\s*\n\s*declare/', $content)) {
                    // Fix: move declare to same line as <?php
                    $content = preg_replace('/^<\?php\s*\n\s*declare/', '<?php declare', $content);
                }
                
                // Write cleaned content to temp file and require it
                $tempFile = sys_get_temp_dir() . '/kpm_activation_' . uniqid() . '.php';
                file_put_contents($tempFile, $content);
                require_once $tempFile;
                @unlink($tempFile);
                
                // Now instantiate the class
                $handlerClass = 'KarasunoProjectManager\App\Hooks\Handlers\ActivationHandler';
                $handler = new $handlerClass($app);
                $handler->handle();
            } else {
                throw new \Exception('ActivationHandler file not found');
            }
        } catch (\Exception $e) {
            // Log error but don't expose it
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('KarasunoProjectManager Activation Error: ' . $e->getMessage());
            }
        } finally {
            // Clean output buffer if exists
            while (ob_get_level() > 0) {
                ob_end_clean();
            }
        }
    });

    register_deactivation_hook($file, function () use ($app) {
        // Clean existing output buffers safely
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        
        try {
            // Helper function to safely load PHP files with namespace
            $loadNamespaceFile = function($filePath) {
                if (!file_exists($filePath)) {
                    return false;
                }
                $content = file_get_contents($filePath);
                
                // Remove BOM if present (UTF-8 BOM: EF BB BF)
                if (substr($content, 0, 3) === "\xEF\xBB\xBF") {
                    $content = substr($content, 3);
                }
                
                // Remove any leading whitespace, newlines, or other characters before <?php
                $content = preg_replace('/^[\s\x00-\x1F\x7F]*/', '', $content);
                
                // Ensure <?php is at the very beginning
                if (!preg_match('/^<\?php/', $content)) {
                    // If <?php is not at the start, find it and remove everything before it
                    $phpPos = strpos($content, '<?php');
                    if ($phpPos !== false && $phpPos > 0) {
                        $content = substr($content, $phpPos);
                    }
                }
                
                // Write cleaned content to temp file and require it
                $tempFile = sys_get_temp_dir() . '/kpm_' . basename($filePath, '.php') . '_' . uniqid() . '.php';
                file_put_contents($tempFile, $content);
                require_once $tempFile;
                @unlink($tempFile);
                return true;
            };
            
            // Directly require the file instead of using autoloader
            // This ensures no output buffer interference
            $handlerFile = KARASUNO_PROJECT_MANAGER_PLUGIN_PATH . 'app/Hooks/Handlers/DeactivationHandler.php';
            
            if (file_exists($handlerFile)) {
                // Load the handler file using the cleaning function
                $loadNamespaceFile($handlerFile);
                
                // Now instantiate the class
                $handlerClass = 'KarasunoProjectManager\App\Hooks\Handlers\DeactivationHandler';
                $handler = new $handlerClass($app);
                $handler->handle();
            } else {
                throw new \Exception('DeactivationHandler file not found');
            }
        } catch (\Exception $e) {
            // Log error but don't expose it
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('KarasunoProjectManager Deactivation Error: ' . $e->getMessage());
            }
        } finally {
            // Clean output buffer if exists
            while (ob_get_level() > 0) {
                ob_end_clean();
            }
        }
    });

    require_once KARASUNO_PROJECT_MANAGER_PLUGIN_PATH . 'vendor/woocommerce/action-scheduler/action-scheduler.php';

    // Load plugin textdomain for translations
    add_action('plugins_loaded', function () {
        $domain = 'karasuno-project-manager';
        $locale = apply_filters('plugin_locale', determine_locale(), $domain);
        
        // Get language directory path
        $languagePath = KARASUNO_PROJECT_MANAGER_PLUGIN_PATH . 'language/';
        
        // Try different locale variations
        $localeVariations = [
            $locale, // e.g., fa_IR
            substr($locale, 0, 2), // e.g., fa
        ];
        
        $loaded = false;
        
        foreach ($localeVariations as $localeVar) {
            $mofile = $languagePath . $domain . '-' . $localeVar . '.mo';
            if (file_exists($mofile)) {
                $result = load_textdomain($domain, $mofile);
                if ($result) {
                    $loaded = true;
                    break;
                }
            }
        }
        
        // Fallback: use WordPress default loading mechanism
        if (!$loaded) {
            $relativePath = dirname(plugin_basename(KARASUNO_PROJECT_MANAGER_DIR_FILE)) . '/language';
            load_plugin_textdomain($domain, false, $relativePath);
        }
    }, 1);
    
    // Also try loading on init hook as a fallback
    add_action('init', function () {
        $domain = 'karasuno-project-manager';
        if (!is_textdomain_loaded($domain)) {
            $locale = apply_filters('plugin_locale', determine_locale(), $domain);
            $languagePath = KARASUNO_PROJECT_MANAGER_PLUGIN_PATH . 'language/';
            
            $localeVariations = [
                $locale,
                substr($locale, 0, 2),
            ];
            
            foreach ($localeVariations as $localeVar) {
                $mofile = $languagePath . $domain . '-' . $localeVar . '.mo';
                if (file_exists($mofile)) {
                    load_textdomain($domain, $mofile);
                    break;
                }
            }
        }
    }, 1);

    add_action('plugins_loaded', function () use ($app) {
        do_action('karasuno_project_manager_loaded', $app);
    }, 10);

    add_action('fluentcrm_loaded', function () {
        // Use string class name to avoid early class loading
        $initClass = 'KarasunoProjectManager\App\Services\Intergrations\FluentCRM\Init';
        new $initClass();
    });

    add_action('fluentform/loaded', function ($app) {
        // Use string class name to avoid early class loading
        $bootstrapClass = 'KarasunoProjectManager\App\Services\Intergrations\FluentFormIntegration\Bootstrap';
        new $bootstrapClass($app);
    });

    // Add this new hook for multisite support
    add_action('wp_initialize_site', ['\KarasunoProjectManager\Database\DBMigrator', 'handle_new_site']);

};
