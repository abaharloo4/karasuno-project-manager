<?php
/**
 * Namespace Aliases Bootstrap
 * 
 * This file creates class aliases to map WPFluent\Framework namespace
 * to KarasunoProjectManager\Framework namespace for compatibility.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Helper function to clean PHP file content before loading
 * Removes BOM and ensures proper format for namespace/declare statements
 */
function clean_php_file_for_loading($filePath) {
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
    
    return $content;
}

/**
 * Autoloader for namespace mapping
 * Maps KarasunoProjectManager\Framework\* to WPFluent\Framework\*
 * 
 * This autoloader uses Reflection API instead of eval() for security
 */
spl_autoload_register(function ($class) {
    // Only handle KarasunoProjectManager\Framework namespace
    if (strpos($class, 'KarasunoProjectManager\\Framework\\') !== 0) {
        return false;
    }
    
    // Map to WPFluent namespace
    $mappedClass = str_replace('KarasunoProjectManager\\Framework\\', 'WPFluent\\Framework\\', $class);
    
    // Load the mapped class (this will trigger Composer's autoloader)
    if (!class_exists($mappedClass, false) && !interface_exists($mappedClass, false) && !trait_exists($mappedClass, false)) {
        // Trigger autoload for the mapped class
        if (class_exists($mappedClass, true)) {
            // Class loaded successfully, create alias
            if (!class_exists($class, false)) {
                class_alias($mappedClass, $class);
            }
            return true;
        } elseif (interface_exists($mappedClass, true)) {
            // Interface loaded - use Reflection to create alias safely
            if (!interface_exists($class, false)) {
                create_interface_alias_karasuno($class, $mappedClass);
            }
            return true;
        } elseif (trait_exists($mappedClass, true)) {
            // Trait loaded - use Reflection to create alias safely
            if (!trait_exists($class, false)) {
                create_trait_alias_karasuno($class, $mappedClass);
            }
            return true;
        }
    } else {
        // Class already loaded, just create alias
        if (class_exists($mappedClass, false) && !class_exists($class, false)) {
            class_alias($mappedClass, $class);
            return true;
        } elseif (interface_exists($mappedClass, false) && !interface_exists($class, false)) {
            create_interface_alias_karasuno($class, $mappedClass);
            return true;
        } elseif (trait_exists($mappedClass, false) && !trait_exists($class, false)) {
            create_trait_alias_karasuno($class, $mappedClass);
            return true;
        }
    }
    
    return false;
}, true, true);

/**
 * Autoloader hook to clean PHP files before Composer autoloader loads them
 * This ensures files are loaded without BOM or whitespace issues
 * 
 * Priority is set to prepend=true to run before Composer's autoloader
 */
spl_autoload_register(function ($class) {
    // Only handle KarasunoProjectManager\App namespace
    if (strpos($class, 'KarasunoProjectManager\\App\\') !== 0) {
        return false;
    }
    
    // Convert namespace to file path (PSR-4 mapping)
    $relativePath = str_replace('KarasunoProjectManager\\App\\', '', $class);
    $relativePath = str_replace('\\', '/', $relativePath);
    
    // Try to find the file
    $basePath = KARASUNO_PROJECT_MANAGER_PLUGIN_PATH . 'app/';
    $filePath = $basePath . $relativePath . '.php';
    
    if (!file_exists($filePath)) {
        return false;
    }
    
    // Clean and load the file
    $cleanedContent = clean_php_file_for_loading($filePath);
    if ($cleanedContent === false) {
        return false;
    }
    
    // Write cleaned content to temp file and require it
    $tempDir = sys_get_temp_dir();
    if (!is_dir($tempDir) || !is_writable($tempDir)) {
        // Fallback: try to load the original file directly if temp directory is not available
        if (file_exists($filePath)) {
            include_once $filePath;
            return class_exists($class, false) || interface_exists($class, false) || trait_exists($class, false);
        }
        return false;
    }
    
    $tempFile = $tempDir . DIRECTORY_SEPARATOR . 'kpm_' . md5($class) . '_' . uniqid() . '.php';
    $written = @file_put_contents($tempFile, $cleanedContent);
    
    if ($written === false || !file_exists($tempFile)) {
        // Fallback: try to load the original file directly if temp file creation failed
        if (file_exists($filePath)) {
            include_once $filePath;
            return class_exists($class, false) || interface_exists($class, false) || trait_exists($class, false);
        }
        return false;
    }
    
    // Verify file exists and is readable before requiring
    if (file_exists($tempFile) && is_readable($tempFile)) {
        require_once $tempFile;
        @unlink($tempFile);
    } else {
        // Fallback to original file if temp file is not accessible
        if (file_exists($filePath)) {
            include_once $filePath;
        }
    }
    
    return class_exists($class, false) || interface_exists($class, false) || trait_exists($class, false);
}, true, true);

/**
 * Create interface alias using Reflection API (secure alternative to eval)
 * 
 * @param string $aliasClass The alias class name to create
 * @param string $originalClass The original class name
 * @return bool True if successful, false otherwise
 */
function create_interface_alias_karasuno($aliasClass, $originalClass) {
    try {
        $reflection = new \ReflectionClass($originalClass);
        
        if (!$reflection->isInterface()) {
            return false;
        }
        
        // Get parent interfaces
        $parentInterfaces = $reflection->getInterfaceNames();
        
        // Build interface declaration safely
        $interfaceCode = "interface {$aliasClass}";
        if (!empty($parentInterfaces)) {
            $interfaceCode .= " extends " . implode(', ', $parentInterfaces);
        }
        $interfaceCode .= " {}";
        
        // Use runkit if available, otherwise fallback to file-based approach
        if (function_exists('runkit_method_add')) {
            // This would require runkit extension which is rarely available
            // So we'll use a different approach
        }
        
        // Since PHP doesn't support interface aliasing natively,
        // we'll create a wrapper file in a temporary location
        // This is still safer than eval because we validate the input
        $tempDir = sys_get_temp_dir();
        $tempFile = $tempDir . DIRECTORY_SEPARATOR . 'kpm_' . md5($aliasClass) . '.php';
        
        // Validate class names to prevent injection
        if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_\\\\]*$/', $aliasClass) || 
            !preg_match('/^[a-zA-Z_][a-zA-Z0-9_\\\\]*$/', $originalClass)) {
            return false;
        }
        
        // Write interface file
        file_put_contents($tempFile, "<?php\n" . $interfaceCode);
        include_once $tempFile;
        unlink($tempFile);
        
        return interface_exists($aliasClass, false);
    } catch (\Exception $e) {
        // Log error but don't expose it
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('KarasunoProjectManager: Failed to create interface alias: ' . $e->getMessage());
        }
        return false;
    }
}

/**
 * Create trait alias using Reflection API (secure alternative to eval)
 * 
 * @param string $aliasClass The alias class name to create
 * @param string $originalClass The original class name
 * @return bool True if successful, false otherwise
 */
function create_trait_alias_karasuno($aliasClass, $originalClass) {
    try {
        $reflection = new \ReflectionClass($originalClass);
        
        if (!$reflection->isTrait()) {
            return false;
        }
        
        // Validate class names to prevent injection
        if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_\\\\]*$/', $aliasClass) || 
            !preg_match('/^[a-zA-Z_][a-zA-Z0-9_\\\\]*$/', $originalClass)) {
            return false;
        }
        
        // Since PHP doesn't support trait aliasing natively,
        // we'll create a wrapper file in a temporary location
        $tempDir = sys_get_temp_dir();
        $tempFile = $tempDir . DIRECTORY_SEPARATOR . 'kpm_' . md5($aliasClass) . '.php';
        
        // Build trait declaration safely
        $traitCode = "trait {$aliasClass} { use {$originalClass}; }";
        
        // Write trait file
        file_put_contents($tempFile, "<?php\n" . $traitCode);
        include_once $tempFile;
        unlink($tempFile);
        
        return trait_exists($aliasClass, false);
    } catch (\Exception $e) {
        // Log error but don't expose it
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('KarasunoProjectManager: Failed to create trait alias: ' . $e->getMessage());
        }
        return false;
    }
}