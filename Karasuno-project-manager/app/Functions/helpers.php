<?php
//if accessed directly exit
if (!defined('ABSPATH')) {
    exit;
}

// $app is available

if (!function_exists('karasunoProjectManager')) {
    function karasunoProjectManager($module = null)
    {
        return \KarasunoProjectManager\App\App::getInstance($module);
    }
}

if (!function_exists('KarasunoProjectManagerApi')) {
    function KarasunoProjectManagerApi($key = null)
    {
        $api = karasunoProjectManager('api');
        return is_null($key) ? $api : $api->{$key};
    }
}

if (!function_exists('karasuno_project_manager_user_avatar')) {
    function karasuno_project_manager_user_avatar($email, $name = '')
    {
        $user = get_user_by('email', $email);

        if($user) {
            $has_custom_avatar = get_user_meta($user->ID, 'wp_user_avatar', true);
            if ($has_custom_avatar) {
                $custom_avatar_attachment = get_post($has_custom_avatar);
                if ($custom_avatar_attachment) {
                    $avatar_url = wp_get_attachment_url($has_custom_avatar);
                    return apply_filters('karasuno_project_manager/get_avatar', $avatar_url, $email);
                }
            }
            $avatar_url = get_avatar_url($user->ID, array('size' => 128));
            return apply_filters('karasuno_project_manager/get_avatar', $avatar_url, $email);
        }

        $hash = md5(strtolower(trim($email)));
        /**
         * Gravatar URL by Email
         *
         * @return string $gravatar url of the gravatar image
         */
        $fallback = '';
        if ($name) {
            $fallback = '&d=https%3A%2F%2Fui-avatars.com%2Fapi%2F' . urlencode($name) . '/128';
        }

        return apply_filters('karasuno_project_manager/get_avatar',
            "https://www.gravatar.com/avatar/{$hash}?s=128" . $fallback,
            $email
        );
    }
}

if (!function_exists('karasuno_project_manager_mix')) {
    function karasuno_project_manager_mix($path, $manifestDirectory = '')
    {
        return karasunoProjectManager('url.assets') . ltrim($path, '/');
    }
}

if (!function_exists('KarasunoProjectManagerAssetUrl')) {
    function KarasunoProjectManagerAssetUrl($path = null)
    {
        $assetUrl = karasunoProjectManager('url.assets');

        return $path ? ($assetUrl . $path) : $assetUrl;
    }
}

if (!function_exists('karasuno_project_manager_page_url')) {
    function karasuno_project_manager_page_url(): ?string
    {
        return apply_filters('karasuno_project_manager/app_url', admin_url('admin.php?page=karasuno-project-manager#/'));
    }
}

function karasuno_project_manager_get_pref_settings($cached = true)
{
    static $pref = null;

    if ($cached && $pref) {
        return $pref;
    }

    $settings = [
        'timeTracking'  => [
            'enabled'         => 'no',
            'all_boards'      => 'yes',
            'selected_boards' => []
        ],
        'frontend'      => [
            'enabled'     => 'no',
            'slug'        => 'projects',
            'render_type' => 'standalone',
            'page_id'     => ''
        ],
        'menu_settings' => [
            'in_fluent_crm' => 'no',
            'menu_position' => 3
        ],
        'recurring_task'  => [
            'enabled'         => 'no',
            'all_boards'      => 'yes',
            'selected_boards' => []
        ],
    ];

    $storedSettings = get_option('karasuno_project_manager_modules', []);
    if ($storedSettings && is_array($storedSettings)) {
        $settings = wp_parse_args($storedSettings, $settings);
    }

    $pref = $settings;

    return $settings;
}

if (!function_exists('karasuno_project_manager_site_logo')) {
    function karasuno_project_manager_site_logo()
    {
        $logo_url = '';
        if (function_exists('get_custom_logo') && has_custom_logo()) {
            $custom_logo_id = get_theme_mod('custom_logo');
            $logo = wp_get_attachment_image_src($custom_logo_id, 'full');
            if ($logo) {
                $logo_url = $logo[0];
            }
        }
        return apply_filters('karasuno_project_manager/site_logo', $logo_url);
    }
}

function karasuno_project_manager_get_option($key, $default = null)
{
    $exit = \KarasunoProjectManager\App\Models\Meta::where('object_type', 'option')
        ->where('key', $key)
        ->first();

    if ($exit) {
        return $exit->value;
    }

    return $default;
}

function karasuno_project_manager_update_option($key, $value)
{
    $exit = \KarasunoProjectManager\App\Models\Meta::where('object_type', 'option')
        ->where('key', $key)
        ->first();

    if ($exit) {
        $exit->value = $value;
        $exit->save();
    } else {
        $exit = \KarasunoProjectManager\App\Models\Meta::create([
            'object_type' => 'option',
            'key'         => $key,
            'value'       => $value
        ]);
    }

    return $exit;
}


function karasunoProjectManagerDb()
{
    return karasunoProjectManager('db');
}


function kpmGetFeaturesConfig()
{
    $features = karasuno_project_manager_get_option('_kpm_features', []);

    $defaults = [
        'cloud_storage'       => 'no',
        // more advanced features/config can be added here
    ];

    if (defined('KARASUNO_PROJECT_MANAGER_CLOUD_STORAGE') && KARASUNO_PROJECT_MANAGER_CLOUD_STORAGE) {
        $features['cloud_storage'] = 'yes';
    }

    return wp_parse_args($features, $defaults);
}

function kpmGetOption($key, $default = null)
{
    return karasuno_project_manager_get_option($key, $default);
}

function kpmUpdateOption($key, $value)
{
    return karasuno_project_manager_update_option($key, $value);
}

function karasunoProjectManagerCsvMimes()
{
    /**
     * Board Import CSV Mimes
     *
     * @return array array of CSV mimes
     */
    return apply_filters('karasuno_project_manager_csv_mimes', [
        'text/csv',
        'text/plain',
        'application/csv',
        'text/comma-separated-values',
        'application/excel',
        'application/vnd.ms-excel',
        'application/vnd.msexcel',
        'text/anytext',
        'application/octet-stream',
        'application/txt'
    ]);
}

function karasuno_project_manager_string_to_bool($value)
{
    // Normalize known string values to booleans
    $trueFalseMap = [
        'yes'   => true,
        'no'    => false,
        'true'  => true,
        'false' => false,
        '1'     => true,
        '0'     => false,
        true    => true,
        false   => false,
    ];

    // Allow modification of the map
    $trueFalseMap = apply_filters('karasuno_project_manager/true_false_convert', $trueFalseMap);

    // Handle array input recursively
    if (is_array($value)) {
        return array_map('karasuno_project_manager_string_to_bool', $value);
    }

    // Normalize string input
    $key = is_string($value) ? strtolower(trim($value)) : $value;

    // Match normalized value against map
    if (array_key_exists($key, $trueFalseMap)) {
        return $trueFalseMap[$key];
    }

    // Fallback: return original value if not recognized
    return $value;
}