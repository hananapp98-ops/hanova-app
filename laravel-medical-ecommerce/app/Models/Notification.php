<?php

namespace App\Models;

use App\Services\FirebaseMessagingService;
use App\Support\BeautyCareCopy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Notification extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'title',
        'body',
        'type',
        'data',
        'is_read',
    ];

    protected $casts = [
        'data' => 'array',
        'is_read' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function adminUrl(): string
    {
        $data = $this->data ?? [];

        if ((str_starts_with($this->type, 'challenge_') || isset($data['challenge_id'])) && isset($data['challenge_id'])) {
            return route('admin.challenges.show', $data['challenge_id']);
        }

        if (($this->type === 'chat_message' || isset($data['conversation_id'])) && isset($data['conversation_id'])) {
            return route('admin.chats.show', $data['conversation_id']);
        }

        if ((str_starts_with($this->type, 'order_') || isset($data['order_id'])) && isset($data['order_id'])) {
            return route('admin.orders.show', $data['order_id']);
        }

        if ((str_contains($this->type, 'appointment') || isset($data['appointment_id'])) && isset($data['appointment_id'])) {
            return route('admin.appointments.show', $data['appointment_id']);
        }

        if (($this->type === 'progress_photo_submitted' || isset($data['progress_photo_id'])) && isset($data['patient_id'])) {
            return route('admin.patients.show', $data['patient_id']).'#progress-photo-'.$data['progress_photo_id'];
        }

        return route('admin.notifications.index');
    }

    public function localizedTitle(?string $locale = null): string
    {
        return $this->localizedContent('title', $locale);
    }

    public function localizedBody(?string $locale = null): string
    {
        return $this->localizedContent('body', $locale);
    }

    private function localizedContent(string $field, ?string $locale = null): string
    {
        $locale = str_starts_with((string) ($locale ?? app()->getLocale()), 'en') ? 'en' : 'ar';
        $data = $this->data ?? [];
        $translated = $data['translations'][$locale][$field] ?? $data[$field.'_'.$locale] ?? null;

        $content = is_string($translated) && trim($translated) !== ''
            ? $translated
            : (string) $this->{$field};

        return BeautyCareCopy::text($content, $locale) ?? '';
    }

    protected static function booted(): void
    {
        static::creating(function (Notification $notification) {
            $notification->title = BeautyCareCopy::text($notification->title, 'ar');
            $notification->body = BeautyCareCopy::text($notification->body, 'ar');
            $notification->data = BeautyCareCopy::notificationData($notification->data);
        });

        static::created(function (Notification $notification) {
            DB::afterCommit(function () use ($notification) {
                app(FirebaseMessagingService::class)->sendNotification($notification);
            });
        });
    }
}
