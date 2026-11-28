<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DeliveryArea extends Model
{
    use HasFactory;

    protected $fillable = [
        'name_ar',
        'name_en',
        'fee',
        'fee_usd',
        'center_latitude',
        'center_longitude',
        'radius_km',
        'is_active',
    ];

    protected $casts = [
        'fee' => 'float',
        'fee_usd' => 'float',
        'center_latitude' => 'float',
        'center_longitude' => 'float',
        'radius_km' => 'float',
        'is_active' => 'boolean',
    ];

    public function orders()
    {
        return $this->hasMany(Order::class);
    }
}
