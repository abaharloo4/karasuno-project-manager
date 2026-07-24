<?php

namespace KarasunoProjectManager\App\Services;

/**
 * Cache Service
 * 
 * Provides caching functionality using WordPress Transients API
 * 
 * @package KarasunoProjectManager
 */
class CacheService
{
    /**
     * Cache prefix for all keys
     */
    private const CACHE_PREFIX = 'kpm_';

    /**
     * Default cache expiration time (1 hour)
     */
    private const DEFAULT_EXPIRATION = HOUR_IN_SECONDS;

    /**
     * Get cached value
     * 
     * @param string $key Cache key
     * @param mixed $default Default value if cache not found
     * @return mixed Cached value or default
     */
    public static function get(string $key, $default = false)
    {
        $cacheKey = self::getCacheKey($key);
        $value = get_transient($cacheKey);
        
        return $value !== false ? $value : $default;
    }

    /**
     * Set cache value
     * 
     * @param string $key Cache key
     * @param mixed $value Value to cache
     * @param int $expiration Expiration time in seconds (default: 1 hour)
     * @return bool True on success, false on failure
     */
    public static function set(string $key, $value, int $expiration = self::DEFAULT_EXPIRATION): bool
    {
        $cacheKey = self::getCacheKey($key);
        return set_transient($cacheKey, $value, $expiration);
    }

    /**
     * Delete cache
     * 
     * @param string $key Cache key
     * @return bool True on success, false on failure
     */
    public static function delete(string $key): bool
    {
        $cacheKey = self::getCacheKey($key);
        return delete_transient($cacheKey);
    }

    /**
     * Check if cache exists
     * 
     * @param string $key Cache key
     * @return bool True if cache exists, false otherwise
     */
    public static function has(string $key): bool
    {
        $cacheKey = self::getCacheKey($key);
        return get_transient($cacheKey) !== false;
    }

    /**
     * Remember cache value (get or set)
     * 
     * @param string $key Cache key
     * @param callable $callback Callback to generate value if not cached
     * @param int $expiration Expiration time in seconds
     * @return mixed Cached or generated value
     */
    public static function remember(string $key, callable $callback, int $expiration = self::DEFAULT_EXPIRATION)
    {
        $value = self::get($key);
        
        if ($value !== false) {
            return $value;
        }

        $value = $callback();
        self::set($key, $value, $expiration);
        
        return $value;
    }

    /**
     * Flush all plugin caches
     * 
     * @return int Number of caches deleted
     */
    public static function flush(): int
    {
        global $wpdb;
        
        $prefix = self::CACHE_PREFIX;
        $pattern = $wpdb->esc_like('_transient_' . $prefix) . '%';
        
        $query = $wpdb->prepare(
            "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
            $pattern,
            $wpdb->esc_like('_transient_timeout_' . $prefix) . '%'
        );
        
        $wpdb->query($query);
        
        return $wpdb->rows_affected;
    }

    /**
     * Get cache key with prefix
     * 
     * @param string $key Original key
     * @return string Prefixed cache key
     */
    private static function getCacheKey(string $key): string
    {
        // Sanitize key to prevent invalid characters
        $key = sanitize_key($key);
        return self::CACHE_PREFIX . $key;
    }

    /**
     * Generate cache key from parameters
     * 
     * @param string $base Base key name
     * @param array $params Parameters to include in key
     * @return string Generated cache key
     */
    public static function generateKey(string $base, array $params = []): string
    {
        if (empty($params)) {
            return $base;
        }

        // Sort params to ensure consistent keys
        ksort($params);
        
        // Create hash from params
        $hash = md5(serialize($params));
        
        return $base . '_' . substr($hash, 0, 8);
    }

    /**
     * Invalidate cache by pattern
     * 
     * @param string $pattern Pattern to match (e.g., 'boards_*')
     * @return int Number of caches deleted
     */
    public static function invalidatePattern(string $pattern): int
    {
        global $wpdb;
        
        $prefix = self::CACHE_PREFIX;
        $searchPattern = $wpdb->esc_like('_transient_' . $prefix . $pattern) . '%';
        
        $query = $wpdb->prepare(
            "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
            $searchPattern,
            $wpdb->esc_like('_transient_timeout_' . $prefix . $pattern) . '%'
        );
        
        $wpdb->query($query);
        
        return $wpdb->rows_affected;
    }
}

