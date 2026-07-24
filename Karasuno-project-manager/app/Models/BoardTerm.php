<?php

namespace KarasunoProjectManager\App\Models;

class BoardTerm extends Model
{
    /*
     * Do not call this model directly,
     * use KarasunoProjectManager\App\Models\Stage for stages
     * or, KarasunoProjectManager\App\Models\Label for labels
     * or Extends this model for custom terms
     */
    protected $table = 'kpm_board_terms';

//    protected $guarded = ['id'];
    protected $fillable = ['board_id', 'title', 'slug', 'type', 'position', 'settings', 'color', 'bg_color', 'archived_at', 'updated_at'];

    public function setSettingsAttribute($settings)
    {
        $originalSettings = $this->getOriginal('settings');

        $originalSettings = \maybe_unserialize($originalSettings);

        foreach ($settings as $key => $value) {
            $originalSettings[$key] = $value;
        }

        $this->attributes['settings'] = \maybe_serialize($originalSettings);
    }

    public function getSettingsAttribute($settings)
    {
        return maybe_unserialize($settings);
    }

    public function board()
    {
        return $this->belongsTo(Board::class, 'board_id');
    }
}
