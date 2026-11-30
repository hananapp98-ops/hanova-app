<?php

namespace App\Models;

use App\Support\BeautyCareCopy;
use Illuminate\Database\Eloquent\Model;

class AppSetting extends Model
{
    protected $fillable = [
        'key',
        'value',
    ];

    public static function reviewRewardDefaults(): array
    {
        return [
            'review_reward_percentage' => '10',
            'review_reward_expiry_days' => '90',
            'progress_photo_reward_percentage' => '10',
        ];
    }

    public static function reviewRewardValues(): array
    {
        return array_replace(
            self::reviewRewardDefaults(),
            self::query()
                ->whereIn('key', array_keys(self::reviewRewardDefaults()))
                ->pluck('value', 'key')
                ->all(),
        );
    }

    public static function siteContentDefaults(): array
    {
        return [
            'site_about_ar' => 'تجربة واحدة تجمع منتجات العناية، جلسات الجمال والمواعيد لتكون رحلتك أوضح وأسهل.',
            'site_about_en' => 'One place for selected care products, beauty sessions, and easy booking.',
            'site_goal_ar' => 'كل خطوة في التطبيق مرتبطة بالداشبورد وملفك، من الحجز حتى استلام الطلب.',
            'site_goal_en' => 'Every app step connects to the dashboard and your profile, from booking to order delivery.',
            'home_consultation_title_ar' => 'جلسات العناية الجمالية',
            'home_consultation_title_en' => 'Beauty-Care Sessions',
            'home_consultation_description_ar' => 'احجزي جلسة عناية في مركز Hanova أو أونلاين ضمن الأوقات المتاحة.',
            'home_consultation_description_en' => 'Book an in-center or online care session from the available times.',
            'doctor_name_ar' => 'حنان أسد',
            'doctor_name_en' => 'Hanan Asad',
            'doctor_bio_ar' => '',
            'doctor_bio_en' => '',
            'clinic_address_ar' => '',
            'clinic_address_en' => '',
            'clinic_latitude' => '',
            'clinic_longitude' => '',
        ];
    }

    public static function siteContentValues(): array
    {
        $values = array_replace(
            self::siteContentDefaults(),
            self::query()
                ->whereIn('key', array_keys(self::siteContentDefaults()))
                ->pluck('value', 'key')
                ->all(),
        );

        foreach ($values as $key => $value) {
            if (is_string($value)) {
                $values[$key] = BeautyCareCopy::text($value, str_ends_with($key, '_en') ? 'en' : 'ar');
            }
        }

        return $values;
    }
}
