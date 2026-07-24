<?php declare(strict_types=1);
namespace KarasunoProjectManager\App\Models;

class Meta extends Model
{
    protected $table = 'kpm_metas';

    protected $guarded = ['id'];

    public function setValueAttribute($value)
    {
        $this->attributes['value'] = \maybe_serialize($value);
    }

    public function getValueAttribute($value)
    {
        return \maybe_unserialize($value);
    }
}
