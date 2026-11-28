<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Models\DeliveryArea;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AppSettingsController extends Controller
{
    public function edit()
    {
        return view('admin.settings.currency', [
            'settings' => array_merge(
                AppSetting::reviewRewardValues(),
                AppSetting::siteContentValues(),
            ),
            'deliveryAreas' => DeliveryArea::query()->orderBy('name_ar')->get(),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'review_reward_percentage' => ['required', 'numeric', 'min:0', 'max:100'],
            'review_reward_expiry_days' => ['required', 'integer', 'min:1', 'max:365'],
            'progress_photo_reward_percentage' => ['required', 'numeric', 'min:0', 'max:100'],
            'site_about_ar' => ['nullable', 'string', 'max:1000'],
            'site_about_en' => ['nullable', 'string', 'max:1000'],
            'site_goal_ar' => ['nullable', 'string', 'max:1000'],
            'site_goal_en' => ['nullable', 'string', 'max:1000'],
            'home_consultation_title_ar' => ['required', 'string', 'max:120'],
            'home_consultation_title_en' => ['required', 'string', 'max:120'],
            'home_consultation_description_ar' => ['required', 'string', 'max:500'],
            'home_consultation_description_en' => ['required', 'string', 'max:500'],
            'doctor_name_ar' => ['required', 'string', 'max:150'],
            'doctor_name_en' => ['nullable', 'string', 'max:150'],
            'doctor_bio_ar' => ['nullable', 'string', 'max:2000'],
            'doctor_bio_en' => ['nullable', 'string', 'max:2000'],
            'clinic_address_ar' => ['required', 'string', 'max:1000'],
            'clinic_address_en' => ['nullable', 'string', 'max:1000'],
            'clinic_latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'clinic_longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'delivery_areas' => ['sometimes', 'array'],
            'delivery_areas.*.fee' => ['required', 'numeric', 'min:0'],
            'delivery_areas.*.fee_usd' => ['nullable', 'numeric', 'min:0'],
            'delivery_areas.*.center_latitude' => ['required', 'numeric', 'between:-90,90'],
            'delivery_areas.*.center_longitude' => ['required', 'numeric', 'between:-180,180'],
            'delivery_areas.*.radius_km' => ['required', 'numeric', 'gt:0', 'max:100'],
            'delivery_areas.*.is_active' => ['nullable', 'boolean'],
        ]);

        $values = [
            'review_reward_percentage' => (string) $data['review_reward_percentage'],
            'review_reward_expiry_days' => (string) $data['review_reward_expiry_days'],
            'progress_photo_reward_percentage' => (string) $data['progress_photo_reward_percentage'],
            'site_about_ar' => $data['site_about_ar'] ?? '',
            'site_about_en' => $data['site_about_en'] ?? '',
            'site_goal_ar' => $data['site_goal_ar'] ?? '',
            'site_goal_en' => $data['site_goal_en'] ?? '',
            'home_consultation_title_ar' => trim($data['home_consultation_title_ar']),
            'home_consultation_title_en' => trim($data['home_consultation_title_en']),
            'home_consultation_description_ar' => trim($data['home_consultation_description_ar']),
            'home_consultation_description_en' => trim($data['home_consultation_description_en']),
            'doctor_name_ar' => trim($data['doctor_name_ar']),
            'doctor_name_en' => trim($data['doctor_name_en'] ?? ''),
            'doctor_bio_ar' => trim($data['doctor_bio_ar'] ?? ''),
            'doctor_bio_en' => trim($data['doctor_bio_en'] ?? ''),
            'clinic_address_ar' => trim($data['clinic_address_ar']),
            'clinic_address_en' => trim($data['clinic_address_en'] ?? ''),
            'clinic_latitude' => (string) ($data['clinic_latitude'] ?? ''),
            'clinic_longitude' => (string) ($data['clinic_longitude'] ?? ''),
        ];

        DB::transaction(function () use ($values, $data): void {
            foreach ($values as $key => $value) {
                AppSetting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
            }

            foreach ($data['delivery_areas'] ?? [] as $id => $areaData) {
                DeliveryArea::query()->whereKey($id)->update([
                    'fee' => $areaData['fee'],
                    'fee_usd' => $areaData['fee_usd'] ?? null,
                    'center_latitude' => $areaData['center_latitude'],
                    'center_longitude' => $areaData['center_longitude'],
                    'radius_km' => $areaData['radius_km'],
                    'is_active' => (bool) ($areaData['is_active'] ?? false),
                ]);
            }
        });

        return redirect()
            ->route('admin.settings.currency.edit')
            ->with('success', __('admin.currency_settings_saved'));
    }
}
