<?php

namespace App\Support;

final class BeautyCareCopy
{
    public static function text(?string $value, string $locale = 'ar'): ?string
    {
        if ($value === null || trim($value) === '') {
            return $value;
        }

        $replacements = str_starts_with($locale, 'en')
            ? [
                'Private doctor chat' => 'Private care chat',
                'beauty consultation' => 'beauty-care session',
                'Beauty Consultation' => 'Beauty-Care Session',
                'skin consultation' => 'skin-care session',
                'Skin Consultation' => 'Skin-Care Session',
                'clinic visits' => 'beauty-care visits',
                'in-clinic' => 'in-center',
                'clinic' => 'Hanova center',
                'Clinic' => 'Hanova Center',
                'doctor follow-up' => 'Hanova team follow-up',
                'Doctor follow-up' => 'Hanova team follow-up',
                'doctor approval' => 'Hanova team review',
                'Doctor approval' => 'Hanova team review',
                'doctor' => 'care expert',
                'Doctor' => 'Care expert',
                'medical assessment' => 'specialist assessment',
                'medical treatment' => 'specialist care',
                'treatment' => 'care routine',
                'Treatment' => 'Care routine',
                'Acne Control' => 'Clear-Skin Care',
                'acne' => 'blemishes',
                'Acne' => 'Blemishes',
                'hormonal imbalance' => 'skin balance',
                'Hormonal Imbalance' => 'Skin Balance',
            ]
            : [
                'محادثة خاصة مع الدكتورة' => 'محادثة عناية خاصة',
                'استشارة جمالية' => 'جلسة عناية جمالية',
                'استشارة البشرة' => 'جلسة عناية بالبشرة',
                'الاستشارات' => 'جلسات العناية',
                'استشارة' => 'جلسة عناية',
                'العيادة' => 'مركز Hanova',
                'الدكتورة' => 'فريق Hanova',
                'الطبيبة' => 'خبيرة العناية',
                'د. حنان أسد' => 'حنان أسد',
                'تقييم طبي' => 'تقييم متخصص',
                'علاج طبي' => 'عناية متخصصة',
                'العلاجات' => 'منتجات العناية',
                'العلاج' => 'روتين العناية',
                'علاج' => 'روتين عناية',
                'السيطرة على حب الشباب' => 'روتين صفاء البشرة',
                'حب الشباب' => 'شوائب البشرة',
                'الحبوب' => 'الشوائب',
                'اضطراب الهرمونات' => 'توازن البشرة',
            ];

        return str_replace(array_keys($replacements), array_values($replacements), $value);
    }

    public static function notificationData(?array $data): ?array
    {
        if ($data === null) {
            return null;
        }

        foreach (['ar', 'en'] as $locale) {
            foreach (['title', 'body'] as $field) {
                if (isset($data['translations'][$locale][$field]) && is_string($data['translations'][$locale][$field])) {
                    $data['translations'][$locale][$field] = self::text($data['translations'][$locale][$field], $locale);
                }
            }
        }

        return $data;
    }
}
