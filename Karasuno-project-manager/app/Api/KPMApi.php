<?php

namespace KarasunoProjectManager\App\Api;

final class KPMApi
{
    private $instance = null;

    public function __construct($instance)
    {
        $this->instance = $instance;
    }

    public function __call($method, $params)
    {
        try {
            return call_user_func_array([$this->instance, $method], $params);

        } catch (\Exception $e) {
            return null;
        }
    }
}
