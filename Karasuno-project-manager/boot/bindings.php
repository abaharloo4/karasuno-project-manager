<?php

/**
 * Add only the plugin specific bindings here.
 *
 * $app
 * @var $app KarasunoProjectManager\Framework\Foundation\App
 * @var $app->app KarasunoProjectManager\Framework\Foundation\ComponentBinder
 */

$app->app->singleton('KarasunoProjectManager\App\Api\Api', function ($app) {
    return new KarasunoProjectManager\App\Api\Api($app);
});

$app->app->alias('KarasunoProjectManager\App\Api\Api', 'api');

