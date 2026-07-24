<?php
/**
 * Namespace Aliases Bootstrap for Pro Plugin
 * 
 * This file creates class aliases to map WPFluent\Framework namespace
 * to KarasunoProjectManager\Framework namespace for compatibility.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Autoloader for namespace mapping
 * Maps KarasunoProjectManager\Framework\* to WPFluent\Framework\*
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
            // Interface loaded - create alias
            if (!interface_exists($class, false)) {
                // For interfaces, we need to use a different approach
                // Since PHP doesn't support interface aliasing natively,
                // we'll create a wrapper
                $reflection = new \ReflectionClass($mappedClass);
                if ($reflection->isInterface()) {
                    // Create a temporary file with interface alias
                    $tempFile = sys_get_temp_dir() . '/kpm_pro_' . md5($class) . '.php';
                    $parentInterfaces = $reflection->getInterfaceNames();
                    $interfaceCode = "interface {$class}";
                    if (!empty($parentInterfaces)) {
                        $interfaceCode .= " extends " . implode(', ', $parentInterfaces);
                    }
                    $interfaceCode .= " {}";
                    file_put_contents($tempFile, "<?php\n" . $interfaceCode);
                    include_once $tempFile;
                    @unlink($tempFile);
                }
            }
            return true;
        } elseif (trait_exists($mappedClass, true)) {
            // Trait loaded - create alias
            if (!trait_exists($class, false)) {
                $tempFile = sys_get_temp_dir() . '/kpm_pro_' . md5($class) . '.php';
                $traitCode = "trait {$class} { use {$mappedClass}; }";
                file_put_contents($tempFile, "<?php\n" . $traitCode);
                include_once $tempFile;
                @unlink($tempFile);
            }
            return true;
        }
    } else {
        // Class already loaded, just create alias
        if (class_exists($mappedClass, false) && !class_exists($class, false)) {
            class_alias($mappedClass, $class);
            return true;
        } elseif (interface_exists($mappedClass, false) && !interface_exists($class, false)) {
            $reflection = new \ReflectionClass($mappedClass);
            if ($reflection->isInterface()) {
                $tempFile = sys_get_temp_dir() . '/kpm_pro_' . md5($class) . '.php';
                $parentInterfaces = $reflection->getInterfaceNames();
                $interfaceCode = "interface {$class}";
                if (!empty($parentInterfaces)) {
                    $interfaceCode .= " extends " . implode(', ', $parentInterfaces);
                }
                $interfaceCode .= " {}";
                file_put_contents($tempFile, "<?php\n" . $interfaceCode);
                include_once $tempFile;
                @unlink($tempFile);
            }
            return true;
        } elseif (trait_exists($mappedClass, false) && !trait_exists($class, false)) {
            $tempFile = sys_get_temp_dir() . '/kpm_pro_' . md5($class) . '.php';
            $traitCode = "trait {$class} { use {$mappedClass}; }";
            file_put_contents($tempFile, "<?php\n" . $traitCode);
            include_once $tempFile;
            @unlink($tempFile);
            return true;
        }
    }
    
    return false;
}, true, true);

