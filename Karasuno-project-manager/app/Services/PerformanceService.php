<?php
/**
 * Performance Service
 * 
 * Caching and performance optimization functions
 *
 * @package KarasunoProjectManager
 */

namespace KarasunoProjectManager\App\Services;

class PerformanceService
{
    /**
     * Cache group name
     */
    const CACHE_GROUP = 'karasuno_project_manager';
    
    /**
     * Default cache expiration (1 hour)
     */
    const DEFAULT_EXPIRATION = 3600;
    
    /**
     * Get cached value
     *
     * @param string $key Cache key
     * @param string $group Cache group
     * @return mixed|false
     */
    public static function getCache(string $key, string $group = self::CACHE_GROUP)
    {
        return wp_cache_get($key, $group);
    }
    
    /**
     * Set cache value
     *
     * @param string $key Cache key
     * @param mixed $value Value to cache
     * @param int $expiration Expiration time in seconds
     * @param string $group Cache group
     * @return bool
     */
    public static function setCache(string $key, $value, int $expiration = self::DEFAULT_EXPIRATION, string $group = self::CACHE_GROUP): bool
    {
        return wp_cache_set($key, $value, $group, $expiration);
    }
    
    /**
     * Delete cache
     *
     * @param string $key Cache key
     * @param string $group Cache group
     * @return bool
     */
    public static function deleteCache(string $key, string $group = self::CACHE_GROUP): bool
    {
        return wp_cache_delete($key, $group);
    }
    
    /**
     * Flush cache group
     *
     * @param string $group Cache group
     * @return bool
     */
    public static function flushCacheGroup(string $group = self::CACHE_GROUP): bool
    {
        // WordPress doesn't have a direct way to flush a group, so we use a pattern
        // This is a workaround - in production, consider using object cache with group support
        return wp_cache_flush_group($group);
    }
    
    /**
     * Get or set cache (memoization)
     *
     * @param string $key Cache key
     * @param callable $callback Callback to generate value if not cached
     * @param int $expiration Expiration time in seconds
     * @param string $group Cache group
     * @return mixed
     */
    public static function remember(string $key, callable $callback, int $expiration = self::DEFAULT_EXPIRATION, string $group = self::CACHE_GROUP)
    {
        $value = self::getCache($key, $group);
        
        if ($value !== false) {
            return $value;
        }
        
        $value = $callback();
        self::setCache($key, $value, $expiration, $group);
        
        return $value;
    }
    
    /**
     * Get transient
     *
     * @param string $key Transient key
     * @return mixed|false
     */
    public static function getTransient(string $key)
    {
        return get_transient($key);
    }
    
    /**
     * Set transient
     *
     * @param string $key Transient key
     * @param mixed $value Value to store
     * @param int $expiration Expiration time in seconds
     * @return bool
     */
    public static function setTransient(string $key, $value, int $expiration = self::DEFAULT_EXPIRATION): bool
    {
        return set_transient($key, $value, $expiration);
    }
    
    /**
     * Delete transient
     *
     * @param string $key Transient key
     * @return bool
     */
    public static function deleteTransient(string $key): bool
    {
        return delete_transient($key);
    }
    
    /**
     * Optimize database queries by batching
     *
     * @param array $ids Array of IDs to query
     * @param callable $queryCallback Callback to execute query for single ID
     * @param int $batchSize Batch size
     * @return array
     */
    public static function batchQuery(array $ids, callable $queryCallback, int $batchSize = 100): array
    {
        $results = [];
        $batches = array_chunk($ids, $batchSize);
        
        foreach ($batches as $batch) {
            $batchResults = $queryCallback($batch);
            $results = array_merge($results, $batchResults);
        }
        
        return $results;
    }
    
    /**
     * Defer script loading
     *
     * @param string $handle Script handle
     * @return void
     */
    public static function deferScript(string $handle): void
    {
        add_filter('script_loader_tag', function($tag, $scriptHandle) use ($handle) {
            if ($scriptHandle === $handle) {
                return str_replace(' src', ' defer src', $tag);
            }
            return $tag;
        }, 10, 2);
    }
    
    /**
     * Lazy load images
     *
     * @param string $content Content with images
     * @return string
     */
    public static function lazyLoadImages(string $content): string
    {
        return preg_replace_callback(
            '/<img([^>]+?)>/i',
            function($matches) {
                $img = $matches[0];
                if (strpos($img, 'loading=') === false) {
                    $img = str_replace('<img', '<img loading="lazy"', $img);
                }
                return $img;
            },
            $content
        );
    }
}

