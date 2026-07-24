<?php
/**
 * @var $router KarasunoProjectManager\Framework\Http\Router;
 */

$router->namespace('KarasunoProjectManager\App\Http\Controllers')->group(function ($router) {
    require_once __DIR__ . '/api.php';
});
