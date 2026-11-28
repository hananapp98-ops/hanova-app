<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Patient;
use App\Models\BeforeAfterStory;
use App\Models\PatientProgressPhoto;
use App\Models\AppSetting;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Throwable;

class PatientProgressPhotoController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'before_image' => 'required|image|max:4096',
            'after_image' => 'required|image|max:4096',
            'consent_for_discount' => 'nullable|boolean',
            'consent_for_publication' => 'nullable|boolean',
        ]);

        $user = $request->user();
        $patient = Patient::firstOrCreate(
            ['user_id' => $user->id],
            [
                'name' => $user->name,
                'phone' => $user->phone,
            ]
        );

        $disk = config('filesystems.medical_disk', 'local');
        $rewardSettings = AppSetting::reviewRewardValues();
        $storedPaths = [];
        try {
            $storedPaths[] = $beforePath = $request->file('before_image')->store("patient-progress/{$patient->id}/before", $disk);
            $storedPaths[] = $afterPath = $request->file('after_image')->store("patient-progress/{$patient->id}/after", $disk);

            $photo = PatientProgressPhoto::create([
                'patient_id' => $patient->id,
                'user_id' => $user->id,
                'before_image' => $beforePath,
                'after_image' => $afterPath,
                'storage_disk' => $disk,
                'status' => 'pending',
                'consent_for_discount' => (bool) ($data['consent_for_discount'] ?? false),
                'consent_for_publication' => (bool) ($data['consent_for_publication'] ?? false),
                'discount_percent' => (float) $rewardSettings['progress_photo_reward_percentage'],
            ]);

        } catch (Throwable $exception) {
            Storage::disk($disk)->delete($storedPaths);
            throw $exception;
        }

        User::role(['admin', 'doctor'])->pluck('id')->each(
            fn ($staffId) => Notification::create([
                'user_id' => $staffId,
                'title' => 'صور متابعة جديدة للمراجعة',
                'body' => "رفعت {$patient->name} صور قبل وبعد جديدة.",
                'type' => 'progress_photo_submitted',
                'data' => [
                    'progress_photo_id' => $photo->id,
                    'patient_id' => $patient->id,
                ],
                'is_read' => false,
            ])
        );

        return response()->json([
            'message' => 'Progress photos submitted for review',
            'data' => [
                'id' => $photo->id,
                'status' => $photo->status,
                'consent_for_discount' => $photo->consent_for_discount,
                'consent_for_publication' => $photo->consent_for_publication,
            ],
        ], 201);
    }

    public function revokePublication(Request $request, PatientProgressPhoto $photo)
    {
        abort_unless((int) $photo->user_id === (int) $request->user()->id, 403);

        $photo->update(['consent_for_publication' => false]);
        $story = BeforeAfterStory::where('source_progress_photo_id', $photo->id)->first();
        if ($story) {
            Storage::disk('public')->delete([$story->before_image, $story->after_image]);
            $story->delete();
        }

        return response()->json(['message' => 'Publication consent revoked']);
    }
}
