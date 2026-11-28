<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Challenge extends Model
{
    use HasFactory;

    protected $fillable = [
        'doctor_id', 'title_ar', 'title_en', 'description_ar', 'description_en',
        'eligibility_criteria_ar', 'eligibility_criteria_en', 'image_path', 'starts_at', 'ends_at', 'max_members', 'weekly_check_in_day',
        'reward_text_ar', 'reward_text_en', 'status',
    ];

    protected function casts(): array
    {
        return ['starts_at' => 'date', 'ends_at' => 'date'];
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'doctor_id');
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'challenge_members')
            ->withPivot(['status', 'joined_at', 'privacy_consent_at'])->withTimestamps();
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ChallengeMessage::class);
    }

    public function latestMessage(): HasOne
    {
        return $this->hasOne(ChallengeMessage::class)->latestOfMany();
    }

    public function effectiveStatus(): string
    {
        if ($this->status === 'draft') {
            return 'draft';
        }

        if ($this->ends_at?->isBefore(today())) {
            return 'completed';
        }

        if ($this->starts_at?->isAfter(today())) {
            return 'open';
        }

        return 'active';
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(ChallengeTask::class)->orderBy('week_number');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(ChallengeApplication::class);
    }
}
