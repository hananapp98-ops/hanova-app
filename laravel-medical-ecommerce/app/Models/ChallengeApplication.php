<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChallengeApplication extends Model
{
    protected $fillable = [
        'challenge_id', 'user_id', 'goal', 'age', 'marital_status', 'uses_treatment',
        'willing_to_use_products', 'skin_photo_path', 'health_notes', 'status',
        'review_note', 'reviewed_by', 'reviewed_at', 'privacy_consent_at',
    ];

    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime', 'privacy_consent_at' => 'datetime',
            'uses_treatment' => 'boolean', 'willing_to_use_products' => 'boolean',
        ];
    }

    public function challenge(): BelongsTo { return $this->belongsTo(Challenge::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function reviewer(): BelongsTo { return $this->belongsTo(User::class, 'reviewed_by'); }
}
