<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ChallengeTask extends Model
{
    protected $fillable = [
        'challenge_id', 'week_number', 'title_ar', 'title_en', 'instructions_ar',
        'instructions_en', 'due_at', 'requires_photo', 'is_published',
    ];

    protected function casts(): array
    {
        return ['due_at' => 'date', 'requires_photo' => 'boolean', 'is_published' => 'boolean'];
    }

    public function challenge(): BelongsTo
    {
        return $this->belongsTo(Challenge::class);
    }

    public function checkIns(): HasMany
    {
        return $this->hasMany(ChallengeCheckIn::class);
    }
}
