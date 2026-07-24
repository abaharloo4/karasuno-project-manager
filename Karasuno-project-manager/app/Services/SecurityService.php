<?php
/**
 * Security Service
 * 
 * Centralized security functions for input validation, output escaping, and CSRF protection
 *
 * @package KarasunoProjectManager
 */

namespace KarasunoProjectManager\App\Services;

class SecurityService
{
    /**
     * Verify nonce for AJAX requests
     *
     * @param string $action Action name
     * @param string $nonce Nonce value
     * @return bool
     */
    public static function verifyAjaxNonce(string $action, string $nonce = ''): bool
    {
        // For REST API requests, if user is authenticated via cookies, skip nonce check
        // WordPress REST API uses cookie authentication which doesn't require nonce
        if (defined('REST_REQUEST') && REST_REQUEST && is_user_logged_in()) {
            return true;
        }
        
        if (empty($nonce)) {
            $nonce = $_REQUEST['nonce'] ?? '';
        }
        
        if (empty($nonce)) {
            return false;
        }
        
        return wp_verify_nonce($nonce, $action);
    }
    
    /**
     * Verify nonce and die if invalid
     *
     * @param string $action Action name
     * @param string $nonce Nonce value
     * @return void
     */
    public static function checkAjaxNonce(string $action, string $nonce = ''): void
    {
        if (!self::verifyAjaxNonce($action, $nonce)) {
            wp_send_json_error([
                'message' => __('Security check failed. Please refresh the page and try again.', 'karasuno-project-manager')
            ], 403);
        }
    }
    
    /**
     * Sanitize request parameter
     *
     * @param string $key Parameter key
     * @param string $type Sanitization type (text, int, email, url, html)
     * @param string $method Request method (GET, POST, REQUEST)
     * @return mixed
     */
    public static function sanitizeRequest(string $key, string $type = 'text', string $method = 'REQUEST')
    {
        $value = null;
        
        switch (strtoupper($method)) {
            case 'GET':
                $value = $_GET[$key] ?? null;
                break;
            case 'POST':
                $value = $_POST[$key] ?? null;
                break;
            case 'REQUEST':
            default:
                $value = $_REQUEST[$key] ?? null;
                break;
        }
        
        if ($value === null) {
            return null;
        }
        
        return self::sanitize($value, $type);
    }
    
    /**
     * Sanitize value based on type
     *
     * @param mixed $value Value to sanitize
     * @param string $type Sanitization type
     * @return mixed
     */
    public static function sanitize($value, string $type = 'text')
    {
        if (is_array($value)) {
            return array_map(function($item) use ($type) {
                return self::sanitize($item, $type);
            }, $value);
        }
        
        switch ($type) {
            case 'int':
            case 'integer':
                return absint($value);
                
            case 'float':
                return filter_var($value, FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
                
            case 'email':
                return sanitize_email($value);
                
            case 'url':
                return esc_url_raw($value);
                
            case 'html':
                return wp_kses_post($value);
                
            case 'textarea':
                return sanitize_textarea_field($value);
                
            case 'key':
                return sanitize_key($value);
                
            case 'text':
            default:
                return sanitize_text_field($value);
        }
    }
    
    /**
     * Escape output for HTML
     *
     * @param mixed $value Value to escape
     * @param string $type Escape type (html, attr, url, js)
     * @return mixed
     */
    public static function escape($value, string $type = 'html')
    {
        if (is_array($value)) {
            return array_map(function($item) use ($type) {
                return self::escape($item, $type);
            }, $value);
        }
        
        switch ($type) {
            case 'attr':
                return esc_attr($value);
                
            case 'url':
                return esc_url($value);
                
            case 'js':
                return esc_js($value);
                
            case 'textarea':
                return esc_textarea($value);
                
            case 'html':
            default:
                return esc_html($value);
        }
    }
    
    /**
     * Validate file upload
     *
     * @param array $file File array from $_FILES
     * @param array $allowedTypes Allowed MIME types
     * @param int $maxSize Maximum file size in bytes
     * @return array|WP_Error
     */
    public static function validateFileUpload(array $file, array $allowedTypes = [], int $maxSize = 0)
    {
        if (empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            return new \WP_Error('invalid_upload', __('Invalid file upload.', 'karasuno-project-manager'));
        }
        
        // Check file type
        $filetype = wp_check_filetype_and_ext($file['tmp_name'], $file['name']);
        
        if (!empty($allowedTypes) && !in_array($filetype['type'], $allowedTypes)) {
            return new \WP_Error('invalid_type', __('File type not allowed.', 'karasuno-project-manager'));
        }
        
        // Check file size
        if ($maxSize > 0 && $file['size'] > $maxSize) {
            return new \WP_Error('file_too_large', __('File is too large.', 'karasuno-project-manager'));
        }
        
        return $file;
    }
    
    /**
     * Check user capability
     *
     * @param string $capability Capability to check
     * @param int|null $userId User ID (null for current user)
     * @return bool
     */
    public static function currentUserCan(string $capability, ?int $userId = null): bool
    {
        if ($userId === null) {
            return current_user_can($capability);
        }
        
        $user = get_userdata($userId);
        if (!$user) {
            return false;
        }
        
        return user_can($user, $capability);
    }
    
    /**
     * Generate secure random token
     *
     * @param int $length Token length
     * @return string
     */
    public static function generateToken(int $length = 32): string
    {
        return bin2hex(random_bytes($length / 2));
    }
}

