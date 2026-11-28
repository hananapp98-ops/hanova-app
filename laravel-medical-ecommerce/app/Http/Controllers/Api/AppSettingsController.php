<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;

class AppSettingsController extends Controller
{
    public function __invoke()
    {
        $siteContent = AppSetting::siteContentValues();

        return response()->json([
            'data' => [
                'currencies' => ['SYP', 'USD'],
                'pricing_mode' => 'independent_dual_prices',
                'about' => [
                    'ar' => $siteContent['site_about_ar'],
                    'en' => $siteContent['site_about_en'],
                ],
                'goal' => [
                    'ar' => $siteContent['site_goal_ar'],
                    'en' => $siteContent['site_goal_en'],
                ],
                'consultation_banner' => [
                    'ar' => [
                        'title' => $siteContent['home_consultation_title_ar'],
                        'description' => $siteContent['home_consultation_description_ar'],
                    ],
                    'en' => [
                        'title' => $siteContent['home_consultation_title_en'],
                        'description' => $siteContent['home_consultation_description_en'],
                    ],
                ],
                'clinic' => [
                    'doctor_name' => ['ar' => $siteContent['doctor_name_ar'], 'en' => $siteContent['doctor_name_en']],
                    'doctor_bio' => ['ar' => $siteContent['doctor_bio_ar'], 'en' => $siteContent['doctor_bio_en']],
                    'address' => ['ar' => $siteContent['clinic_address_ar'], 'en' => $siteContent['clinic_address_en']],
                    'latitude' => $siteContent['clinic_latitude'] !== '' ? (float) $siteContent['clinic_latitude'] : null,
                    'longitude' => $siteContent['clinic_longitude'] !== '' ? (float) $siteContent['clinic_longitude'] : null,
                ],
            ],
        ]);
    }
}
