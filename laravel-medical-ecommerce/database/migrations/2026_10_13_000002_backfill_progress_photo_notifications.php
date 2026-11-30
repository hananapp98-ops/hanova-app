<?php

use App\Models\Notification;
use App\Models\PatientProgressPhoto;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Guard;

return new class extends Migration
{
    public function up(): void
    {
        $staffIds = User::query()
            ->whereHas('roles', fn (Builder $roles) => $roles
                ->where('guard_name', Guard::getDefaultName(User::class))
                ->whereIn('name', ['admin', 'doctor']))
            ->pluck('id');

        if ($staffIds->isEmpty()) {
            return;
        }

        PatientProgressPhoto::query()
            ->where('status', 'pending')
            ->with('patient')
            ->each(function (PatientProgressPhoto $photo) use ($staffIds) {
                foreach ($staffIds as $staffId) {
                    $exists = Notification::query()
                        ->where('user_id', $staffId)
                        ->where('type', 'progress_photo_submitted')
                        ->where('data->progress_photo_id', $photo->id)
                        ->exists();

                    if (! $exists) {
                        Notification::create([
                            'user_id' => $staffId,
                            'title' => 'صور متابعة جديدة للمراجعة',
                            'body' => 'رفعت '.($photo->patient?->name ?? 'مريضة').' صور قبل وبعد جديدة.',
                            'type' => 'progress_photo_submitted',
                            'data' => [
                                'progress_photo_id' => $photo->id,
                                'patient_id' => $photo->patient_id,
                            ],
                            'is_read' => false,
                        ]);
                    }
                }
            });
    }

    public function down(): void
    {
        Notification::query()->where('type', 'progress_photo_submitted')->delete();
    }
};
