<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class BeforeAfterStory extends Model
{
    protected $fillable = [
        'source_progress_photo_id',
        'title_ar', 'title_en', 'description_ar', 'description_en',
        'before_image', 'after_image', 'consent_confirmed', 'is_active', 'sort_order',
    ];

    protected $casts = [
        'consent_confirmed' => 'boolean',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_active', true)->where('consent_confirmed', true);
    }
}
