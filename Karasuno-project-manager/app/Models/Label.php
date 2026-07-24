<?php

namespace KarasunoProjectManager\App\Models;

use KarasunoProjectManager\App\Services\Constant;
use KarasunoProjectManager\Framework\Database\Orm\Builder;

class Label extends BoardTerm
{
    public static function boot()
    {
        parent::boot();
        static::creating(function ($model) {
            $model->type = $model->type ?: 'label'; // default type is label
        });

        static::addGlobalScope('type', function ($builder) {
            $builder->where('type', '=', 'label');
        });
    }

    public function tasks()
    {
        return $this->belongsToMany(
            Task::class,
            'kpm_relations',
            'foreign_id',
            'object_id'
        )->withTimestamps()->wherePivot('object_type', Constant::OBJECT_TYPE_TASK_LABEL)->withPivot('settings', 'preferences');
    }
}
