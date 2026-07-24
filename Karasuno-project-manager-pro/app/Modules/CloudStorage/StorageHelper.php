<?php

namespace KarasunoProjectManagerPro\App\Modules\CloudStorage;

use KarasunoProjectManagerPro\App\Services\Constant;
use KarasunoProjectManagerPro\App\Services\ProHelper;

class StorageHelper
{
    public static function getConfig($mode = 'internal')
    {
        if (defined('karasuno_project_manager_CLOUD_STORAGE') && karasuno_project_manager_CLOUD_STORAGE) {
            $config = [
                'is_defined' => true,
                'driver'     => karasuno_project_manager_CLOUD_STORAGE,
                'account_id' => defined('karasuno_project_manager_CLOUD_STORAGE_ACCOUNT_ID') ? karasuno_project_manager_CLOUD_STORAGE_ACCOUNT_ID : '',
                'region'     => defined('karasuno_project_manager_CLOUD_STORAGE_REGION') ? karasuno_project_manager_CLOUD_STORAGE_REGION : '',
                'access_key' => defined('karasuno_project_manager_CLOUD_STORAGE_ACCESS_KEY') ? karasuno_project_manager_CLOUD_STORAGE_ACCESS_KEY : '',
                'secret_key' => defined('karasuno_project_manager_CLOUD_STORAGE_SECRET_KEY') ? karasuno_project_manager_CLOUD_STORAGE_SECRET_KEY : '',
                'sub_folder' => defined('karasuno_project_manager_CLOUD_STORAGE_SUB_FOLDER') ? karasuno_project_manager_CLOUD_STORAGE_SUB_FOLDER : '',
                'bucket'     => defined('karasuno_project_manager_CLOUD_STORAGE_BUCKET') ? karasuno_project_manager_CLOUD_STORAGE_BUCKET : '',
                'public_url' => defined('karasuno_project_manager_CLOUD_STORAGE_PUBLIC_URL') ? karasuno_project_manager_CLOUD_STORAGE_PUBLIC_URL : '',
                'endpoint'  => defined('karasuno_project_manager_CLOUD_STORAGE_ENDPOINT') ? karasuno_project_manager_CLOUD_STORAGE_ENDPOINT : ''
            ];

            if ($mode === 'internal') {
                return $config;
            }

            return self::maybeAddDummyKeys($config);
        }
        $config = karasuno_project_manager_get_option('_storage_config', []);

        $regions = Constant::REGIONS;

        $config['regions'] = $regions;

        $defaults = [
            'driver' => 'local'
        ];

        $config = wp_parse_args($config, $defaults);

        if ($mode === 'internal') {
            return self::maybeDecryptKeys($config);
        }

        return self::maybeAddDummyKeys($config);

    }

    public static function updateConfig($config)
    {
        if (defined('karasuno_project_manager_CLOUD_STORAGE') && karasuno_project_manager_CLOUD_STORAGE) {
            return false;
        }

        $config = self::maybeEncryptKeys($config);
        karasuno_project_manager_update_option('_storage_config', $config);
        return true;
    }


    private static function maybeEncryptKeys($config)
    {
        if ($config['driver'] == 'local') {
            return $config;
        }

        if (!empty($config['access_key'])) {
            $config['access_key'] = ProHelper::encryptDecrypt($config['access_key'], 'e');
        }

        if (!empty($config['secret_key'])) {
            $config['secret_key'] = ProHelper::encryptDecrypt($config['secret_key'], 'e');
        }

        return $config;
    }

    private static function maybeDecryptKeys($config)
    {
        if ($config['driver'] === 'local') {
            return $config;
        }

        if (!empty($config['access_key'])) {
            $config['access_key'] = ProHelper::encryptDecrypt($config['access_key'], 'd');
        }

        if (!empty($config['secret_key'])) {
            $config['secret_key'] = ProHelper::encryptDecrypt($config['secret_key'], 'd');
        }

        return $config;
    }

    private static function maybeAddDummyKeys($config)
    {
        if ($config['driver'] === 'local') {
            return $config;
        }

        if (!empty($config['access_key'])) {
            $config['access_key'] = 'FBS_ENCRYPTED_DATA_KEY';
        }

        if (!empty($config['secret_key'])) {
            $config['secret_key'] = 'FBS_ENCRYPTED_DATA_KEY';
        }

        return $config;
    }
}
