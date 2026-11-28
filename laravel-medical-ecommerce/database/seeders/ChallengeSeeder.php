<?php

namespace Database\Seeders;

use App\Models\Challenge;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class ChallengeSeeder extends Seeder
{
    public function run(): void
    {
        $doctor = User::role(['doctor', 'admin'])->orderBy('id')->first();

        if (! $doctor) {
            throw new RuntimeException('A doctor or admin account is required before seeding challenges.');
        }

        foreach ($this->challenges() as $definition) {
            $tasks = $definition['tasks'];
            unset($definition['tasks']);

            $welcomeMessage = $definition['welcome_message'];
            unset($definition['welcome_message']);

            $challenge = Challenge::updateOrCreate(
                ['title_en' => $definition['title_en']],
                $definition + ['doctor_id' => $doctor->id],
            );

            foreach ($tasks as $task) {
                $challenge->tasks()->updateOrCreate(
                    ['week_number' => $task['week_number']],
                    $task,
                );
            }

            $challenge->messages()->updateOrCreate(
                [
                    'sender_id' => $doctor->id,
                    'is_pinned' => true,
                ],
                ['body' => $welcomeMessage],
            );
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function challenges(): array
    {
        return [
            [
                'title_ar' => 'تحدي نضارة البشرة - 4 أسابيع',
                'title_en' => 'Skin Glow Challenge - 4 Weeks',
                'description_ar' => 'برنامج عملي لبناء روتين يومي بسيط وتحسين ترطيب البشرة ونضارتها مع متابعة أسبوعية من الدكتورة.',
                'description_en' => 'A practical four-week program to build a simple daily routine and improve skin hydration and glow with weekly doctor follow-up.',
                'eligibility_criteria_ar' => 'مناسب لمن عمرها 18 سنة أو أكثر، وقادرة على الالتزام بالروتين وإرسال صورة متابعة أسبوعية. لا يناسب الحوامل أو من لديها تحسس جلدي حاد قبل استشارة الدكتورة.',
                'eligibility_criteria_en' => 'For participants aged 18 or older who can follow the routine and submit a weekly progress photo. Pregnancy and severe skin sensitivity require prior doctor approval.',
                'starts_at' => now()->subWeek()->toDateString(),
                'ends_at' => now()->addWeeks(3)->toDateString(),
                'max_members' => 30,
                'weekly_check_in_day' => 5,
                'reward_text_ar' => 'قسيمة خصم 15% على منتجات العناية المختارة',
                'reward_text_en' => '15% off selected skincare products',
                'status' => 'active',
                'welcome_message' => 'أهلاً بكن في تحدي نضارة البشرة ✨ التزمن بمهمة كل أسبوع، وارفَعن صورة المتابعة في موعدها. لأي تهيّج أو حساسية أوقفن المنتج وتواصلن معي مباشرة.',
                'tasks' => [
                    $this->task(1, 'تثبيت الروتين الأساسي', 'Build the basic routine', 'استخدمي غسولاً لطيفاً ومرطباً صباحاً ومساءً، وسجلي ملاحظاتك عن الجفاف أو التهيج.', 'Use a gentle cleanser and moisturizer morning and evening, and note any dryness or irritation.', 0, true),
                    $this->task(2, 'الالتزام بواقي الشمس', 'Daily sunscreen', 'ضعي واقي الشمس صباحاً وجدديه عند التعرض المباشر. أرسلي صورة متابعة في نهاية الأسبوع.', 'Apply sunscreen every morning and reapply with direct exposure. Submit a progress photo at the end of the week.', 1, true),
                    $this->task(3, 'دعم الترطيب', 'Support hydration', 'ثبتي أوقات الروتين، وتجنبي تجربة منتجات جديدة هذا الأسبوع، وراقبي تحسن ملمس البشرة.', 'Keep consistent routine times, avoid new products this week, and monitor skin texture.', 2, false),
                    $this->task(4, 'التقييم النهائي', 'Final assessment', 'أرسلي صورة نهائية بنفس إضاءة الصورة الأولى واكتبي أكثر تغيير لاحظته خلال التحدي.', 'Submit a final photo in the same lighting as the first and describe the biggest change you noticed.', 3, true),
                ],
            ],
            [
                'title_ar' => 'تحدي السيطرة على حب الشباب - 6 أسابيع',
                'title_en' => 'Acne Control Challenge - 6 Weeks',
                'description_ar' => 'متابعة تدريجية لتقليل العادات التي تزيد الحبوب والالتزام بخطة عناية مناسبة دون تبديل المنتجات بشكل عشوائي.',
                'description_en' => 'A gradual follow-up program to reduce acne-triggering habits and follow a suitable skincare plan without random product changes.',
                'eligibility_criteria_ar' => 'لمن عمرها 16 سنة أو أكثر وتعاني من حب شباب خفيف أو متوسط. الحالات الشديدة أو المؤلمة تحتاج تقييماً طبياً قبل القبول.',
                'eligibility_criteria_en' => 'For participants aged 16 or older with mild or moderate acne. Severe or painful cases require medical assessment before approval.',
                'starts_at' => now()->addWeek()->toDateString(),
                'ends_at' => now()->addWeeks(7)->toDateString(),
                'max_members' => 20,
                'weekly_check_in_day' => 1,
                'reward_text_ar' => 'جلسة متابعة مجانية بعد إكمال التحدي',
                'reward_text_en' => 'A free follow-up session after completing the challenge',
                'status' => 'open',
                'welcome_message' => 'مرحباً بكن في تحدي السيطرة على حب الشباب. القبول يتم بعد مراجعة طلب الانضمام والصورة الصحية، وبعدها تظهر المهام الأسبوعية بالتدريج.',
                'tasks' => [
                    $this->task(1, 'تقييم نقطة البداية', 'Baseline assessment', 'أرسلي صورة واضحة واكتبي المنتجات والعلاجات المستخدمة حالياً.', 'Submit a clear baseline photo and list your current products and treatments.', 1, true),
                    $this->task(2, 'تنظيف لطيف دون إفراط', 'Gentle cleansing', 'التزمي بالغسول مرتين يومياً فقط وتجنبي الفرك أو عصر الحبوب.', 'Cleanse only twice daily and avoid scrubbing or picking spots.', 2, false),
                    $this->task(3, 'متابعة العلاج', 'Treatment follow-up', 'استخدمي العلاج حسب تعليمات الدكتورة وسجلي أي جفاف أو احمرار.', 'Use treatment as directed and record dryness or redness.', 3, false),
                    $this->task(4, 'مراجعة العادات اليومية', 'Review daily habits', 'نظفي غطاء الوسادة والهاتف وتجنبي لمس الوجه قدر الإمكان.', 'Clean your pillowcase and phone and avoid touching your face.', 4, false),
                    $this->task(5, 'مقارنة التقدم', 'Progress comparison', 'أرسلي صورة مقارنة بنفس الإضاءة واكتبي التغيرات التي لاحظتها.', 'Submit a comparison photo in the same lighting and note observed changes.', 5, true),
                    $this->task(6, 'خطة الاستمرار', 'Maintenance plan', 'قيّمي التزامك واكتبي الخطوات التي ستستمرين عليها بعد انتهاء التحدي.', 'Assess your adherence and list the steps you will continue after the challenge.', 6, false),
                ],
            ],
            [
                'title_ar' => 'أساسيات الحماية من الشمس',
                'title_en' => 'Sun Protection Essentials',
                'description_ar' => 'تحدٍ تعليمي قصير ساعد المشاركات على اختيار واقي الشمس الصحيح والالتزام بإعادة تطبيقه.',
                'description_en' => 'A short educational challenge that helped participants choose the right sunscreen and reapply it consistently.',
                'eligibility_criteria_ar' => 'متاح لجميع أنواع البشرة.',
                'eligibility_criteria_en' => 'Suitable for all skin types.',
                'starts_at' => now()->subWeeks(8)->toDateString(),
                'ends_at' => now()->subWeeks(4)->toDateString(),
                'max_members' => 50,
                'weekly_check_in_day' => 4,
                'reward_text_ar' => 'شهادة إتمام رقمية',
                'reward_text_en' => 'Digital completion certificate',
                'status' => 'completed',
                'welcome_message' => 'هذا التحدي منتهٍ ومتاح للقراءة كمرجع حول أساسيات اختيار واقي الشمس واستخدامه الصحيح.',
                'tasks' => [
                    $this->task(1, 'اختيار الواقي المناسب', 'Choose the right sunscreen', 'راجعي نوع بشرتك واختاري واقياً واسع الطيف بدرجة SPF 30 أو أكثر.', 'Choose a broad-spectrum sunscreen with SPF 30 or higher for your skin type.', -7, false),
                    $this->task(2, 'الكمية الصحيحة', 'Use the right amount', 'طبقي كمية إصبعين على الوجه والرقبة قبل التعرض للشمس.', 'Apply two finger lengths to the face and neck before sun exposure.', -6, false),
                    $this->task(3, 'إعادة التطبيق', 'Reapplication', 'جددي الواقي كل ساعتين عند التعرض المباشر وبعد التعرق.', 'Reapply every two hours during direct exposure and after sweating.', -5, false),
                    $this->task(4, 'تقييم الالتزام', 'Adherence review', 'راجعي التزامك خلال الشهر وحددي العائق الأهم وكيف ستتجاوزينه.', 'Review your monthly adherence and identify how you will overcome the main obstacle.', -4, false),
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function task(
        int $week,
        string $titleAr,
        string $titleEn,
        string $instructionsAr,
        string $instructionsEn,
        int $dueInWeeks,
        bool $requiresPhoto,
    ): array {
        return [
            'week_number' => $week,
            'title_ar' => $titleAr,
            'title_en' => $titleEn,
            'instructions_ar' => $instructionsAr,
            'instructions_en' => $instructionsEn,
            'due_at' => now()->addWeeks($dueInWeeks)->toDateString(),
            'requires_photo' => $requiresPhoto,
            'is_published' => true,
        ];
    }
}
