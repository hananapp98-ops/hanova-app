<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('consultations')
            ->whereNotNull('doctor_id')
            ->orderBy('id')
            ->each(function (object $consultation): void {
                DB::table('conversations')->updateOrInsert(
                    ['consultation_id' => $consultation->id],
                    [
                        'user_id' => $consultation->user_id,
                        'doctor_id' => $consultation->doctor_id,
                        'care_scope' => 'doctor',
                        'updated_at' => now(),
                        'created_at' => $consultation->created_at ?? now(),
                    ],
                );
            });
    }

    public function down(): void
    {
        // Existing conversations and their messages are intentionally retained.
    }
};
