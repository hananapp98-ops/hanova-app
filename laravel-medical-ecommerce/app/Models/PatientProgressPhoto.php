<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PatientProgressPhoto extends Model
{
    use HasFactory;

    protected $fillable = [
        'patient_id',
        'user_id',
        'before_image',
        'after_image',
        'storage_disk',
        'status',
        'consent_for_discount',
        'consent_for_publication',
        'discount_percent',
        'coupon_id',
        'reviewed_by',
        'reviewed_at',
        'rejection_reason',
    ];

    protected $casts = [
        'consent_for_discount' => 'boolean',
        'consent_for_publication' => 'boolean',
        'discount_percent' => 'float',
        'reviewed_at' => 'datetime',
    ];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
