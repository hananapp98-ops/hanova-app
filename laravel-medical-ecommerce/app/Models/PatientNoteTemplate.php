<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PatientNoteTemplate extends Model
{
    protected $fillable = ['code', 'name', 'content', 'is_active', 'created_by'];
    protected function casts(): array { return ['is_active' => 'boolean']; }
}
