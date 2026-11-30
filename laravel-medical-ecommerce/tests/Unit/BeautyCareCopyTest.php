<?php

namespace Tests\Unit;

use App\Support\BeautyCareCopy;
use PHPUnit\Framework\TestCase;

class BeautyCareCopyTest extends TestCase
{
    public function test_it_converts_public_arabic_copy_to_beauty_care_wording(): void
    {
        $copy = BeautyCareCopy::text(
            'تجربة تجمع العيادة والاستشارات مع متابعة من الدكتورة وتحدي السيطرة على حب الشباب.',
            'ar',
        );

        $this->assertSame(
            'تجربة تجمع مركز Hanova وجلسات العناية مع متابعة من فريق Hanova وتحدي روتين صفاء البشرة.',
            $copy,
        );
    }

    public function test_it_converts_public_english_copy_to_beauty_care_wording(): void
    {
        $copy = BeautyCareCopy::text(
            'A Skin Consultation with doctor follow-up at the clinic.',
            'en',
        );

        $this->assertSame(
            'A Skin-Care Session with Hanova team follow-up at the Hanova center.',
            $copy,
        );
    }

    public function test_it_sanitizes_bilingual_notification_payloads(): void
    {
        $data = BeautyCareCopy::notificationData([
            'translations' => [
                'ar' => ['title' => 'رسالة من الدكتورة', 'body' => 'راجعي العيادة'],
                'en' => ['title' => 'Doctor follow-up', 'body' => 'Visit the clinic'],
            ],
        ]);

        $this->assertSame('رسالة من فريق Hanova', $data['translations']['ar']['title']);
        $this->assertSame('راجعي مركز Hanova', $data['translations']['ar']['body']);
        $this->assertSame('Hanova team follow-up', $data['translations']['en']['title']);
        $this->assertSame('Visit the Hanova center', $data['translations']['en']['body']);
    }
}
