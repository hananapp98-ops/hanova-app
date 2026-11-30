<?php

namespace App\Http\Controllers\Api;

use App\Events\ChallengeMessageSent;
use App\Http\Controllers\Controller;
use App\Models\Challenge;
use App\Models\ChallengeApplication;
use App\Models\ChallengeMessage;
use App\Models\ChallengeTask;
use App\Models\Notification;
use App\Models\User;
use App\Support\BeautyCareCopy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ChallengeController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $challenges = Challenge::query()
            ->with(['doctor:id,name', 'latestMessage.sender:id,name'])
            ->withCount(['members as members_count' => fn ($query) => $query->where('challenge_members.status', 'active')])
            ->whereIn('status', ['open', 'active', 'completed'])
            ->orderByRaw("FIELD(status, 'active', 'open', 'completed')")
            ->orderBy('starts_at')
            ->get()
            ->map(fn (Challenge $challenge) => $this->challengePayload($challenge, $user));

        return response()->json(['data' => $challenges]);
    }

    public function show(Request $request, Challenge $challenge): JsonResponse
    {
        $challenge->load('doctor:id,name')->loadCount(['members as members_count' => fn ($query) => $query->where('challenge_members.status', 'active')]);

        return response()->json(['data' => $this->challengePayload($challenge, $request->user())]);
    }

    public function join(Request $request, Challenge $challenge): JsonResponse
    {
        $data = $request->validate([
            'privacy_consent' => ['accepted'],
            'goal' => ['required', 'string', 'min:10', 'max:2000'],
            'age' => ['required', 'integer', 'min:13', 'max:100'],
            'marital_status' => ['required', 'string', 'in:single,married,other'],
            'uses_treatment' => ['required', 'boolean'],
            'willing_to_use_products' => ['required', 'accepted'],
            'skin_photo' => ['required', 'image', 'max:8192'],
            'health_notes' => ['nullable', 'string', 'max:3000'],
        ]);
        abort_unless(in_array($challenge->effectiveStatus(), ['open', 'active'], true), 422, 'Challenge is not accepting members.');
        $activeCount = $challenge->members()->wherePivot('status', 'active')->count();
        abort_if($challenge->max_members && $activeCount >= $challenge->max_members, 422, 'Challenge is full.');

        abort_if($challenge->members()->where('users.id', $request->user()->id)->wherePivot('status', 'active')->exists(), 422, 'You already joined this challenge.');

        $application = ChallengeApplication::updateOrCreate(
            ['challenge_id' => $challenge->id, 'user_id' => $request->user()->id],
            [
                'goal' => $data['goal'],
                'age' => $data['age'],
                'marital_status' => $data['marital_status'],
                'uses_treatment' => $data['uses_treatment'],
                'willing_to_use_products' => true,
                'skin_photo_path' => $request->file('skin_photo')->store("challenges/{$challenge->id}/applications", 'public'),
                'health_notes' => $data['health_notes'] ?? null,
                'status' => 'pending',
                'review_note' => null,
                'reviewed_by' => null,
                'reviewed_at' => null,
                'privacy_consent_at' => now(),
            ],
        );

        Notification::create([
            'user_id' => $request->user()->id,
            'title' => 'تم استلام طلبك',
            'body' => 'استلمنا طلب انضمامك إلى '.$challenge->title_ar.'، وسنرسل لك إشعاراً فور مراجعته.',
            'type' => 'challenge_application_received',
            'data' => [
                'challenge_id' => $challenge->id,
                'application_id' => $application->id,
                'status' => 'pending',
                'translations' => [
                    'ar' => [
                        'title' => 'تم استلام طلبك',
                        'body' => 'استلمنا طلب انضمامك إلى '.$challenge->title_ar.'، وسنرسل لك إشعاراً فور مراجعته.',
                    ],
                    'en' => [
                        'title' => 'Application received',
                        'body' => 'We received your application to join '.($challenge->title_en ?: $challenge->title_ar).'. We will notify you when it is reviewed.',
                    ],
                ],
            ],
        ]);

        User::role(['admin', 'staff'])->pluck('id')->each(
            fn ($userId) => Notification::create([
                'user_id' => $userId,
                'title' => 'طلب انضمام جديد لتحدٍ',
                'body' => $request->user()->name.' أرسلت طلباً للانضمام إلى '.$challenge->title_ar,
                'type' => 'challenge_application_submitted',
                'data' => [
                    'challenge_id' => $challenge->id,
                    'application_id' => $application->id,
                    'status' => 'pending',
                ],
            ])
        );

        return response()->json([
            'message' => 'Application submitted for review.',
            'data' => ['application_id' => $application->id, 'status' => 'pending'],
        ], 202);
    }

    public function leave(Request $request, Challenge $challenge): JsonResponse
    {
        $challenge->members()->updateExistingPivot($request->user()->id, ['status' => 'left']);

        return response()->json(['message' => 'Left challenge successfully.']);
    }

    public function messages(Request $request, Challenge $challenge): JsonResponse
    {
        $this->authorizeMember($request, $challenge);
        $messages = $challenge->messages()->with('sender:id,name')->latest()->paginate(50);
        $items = $messages->getCollection()->reverse()->values()
            ->map(fn (ChallengeMessage $message) => $this->messagePayload($message, $request->user()->id));

        return response()->json(['data' => $items, 'meta' => ['next_page_url' => $messages->nextPageUrl()]]);
    }

    public function sendMessage(Request $request, Challenge $challenge): JsonResponse
    {
        abort_if($challenge->effectiveStatus() === 'completed', 422, 'This challenge is read-only.');
        $this->authorizeMember($request, $challenge, requireWritable: true);
        $data = $request->validate([
            'body' => ['nullable', 'string', 'max:5000', 'required_without:attachment'],
            'attachment' => ['nullable', 'image', 'max:8192', 'mimes:jpg,jpeg,png,webp'],
        ]);

        $path = null;
        $type = null;
        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $path = $file->store("challenges/{$challenge->id}", 'public');
            $type = 'image';
        }

        $message = ChallengeMessage::create([
            'challenge_id' => $challenge->id,
            'sender_id' => $request->user()->id,
            'body' => $data['body'] ?? null,
            'attachment_path' => $path,
            'attachment_type' => $type,
        ])->load('sender:id,name');

        try {
            broadcast(new ChallengeMessageSent($message))->toOthers();
        } catch (\Throwable $error) {
            Log::warning('Challenge message saved but realtime broadcast failed.', [
                'challenge_id' => $challenge->id,
                'message_id' => $message->id,
                'error' => $error->getMessage(),
            ]);
        }
        $preview = $message->body ? Str::limit($message->body, 100) : 'مرفق جديد في مجموعة التحدي';
        $challenge->members()->wherePivotIn('status', ['active', 'muted'])
            ->where('users.id', '!=', $request->user()->id)->pluck('users.id')
            ->each(fn ($userId) => Notification::create([
                'user_id' => $userId,
                'title' => 'رسالة جديدة في '.$challenge->title_ar,
                'body' => $preview,
                'type' => 'challenge_message',
                'data' => ['challenge_id' => $challenge->id, 'message_id' => $message->id],
            ]));

        return response()->json(['data' => $this->messagePayload($message, $request->user()->id)], 201);
    }

    public function tasks(Request $request, Challenge $challenge): JsonResponse
    {
        $this->authorizeMember($request, $challenge);
        $tasks = $challenge->tasks()->where('is_published', true)
            ->with(['checkIns' => fn ($query) => $query->where('user_id', $request->user()->id)])
            ->get()->map(fn (ChallengeTask $task) => [
                'id' => $task->id,
                'week_number' => $task->week_number,
                'title_ar' => BeautyCareCopy::text($task->title_ar, 'ar'),
                'title_en' => BeautyCareCopy::text($task->title_en, 'en'),
                'instructions_ar' => BeautyCareCopy::text($task->instructions_ar, 'ar'),
                'instructions_en' => BeautyCareCopy::text($task->instructions_en, 'en'),
                'due_at' => $task->due_at?->toDateString(),
                'requires_photo' => $task->requires_photo,
                'is_completed' => $task->checkIns->isNotEmpty(),
            ]);

        return response()->json(['data' => $tasks]);
    }

    public function checkIn(Request $request, Challenge $challenge, ChallengeTask $task): JsonResponse
    {
        abort_unless((int) $task->challenge_id === (int) $challenge->id, 404);
        abort_if($challenge->effectiveStatus() === 'completed', 422, 'This challenge is read-only.');
        $this->authorizeMember($request, $challenge, requireWritable: true);
        $data = $request->validate([
            'note' => ['nullable', 'string', 'max:2000'],
            'photo' => [$task->requires_photo ? 'required' : 'nullable', 'image', 'max:8192'],
        ]);
        $existing = $task->checkIns()->where('user_id', $request->user()->id)->first();
        $path = $request->file('photo')?->store("challenges/{$challenge->id}/check-ins", 'public') ?? $existing?->photo_path;
        $task->checkIns()->updateOrCreate(
            ['user_id' => $request->user()->id],
            ['note' => $data['note'] ?? null, 'photo_path' => $path, 'completed_at' => now()],
        );

        return response()->json(['message' => 'Weekly check-in saved.']);
    }

    private function authorizeMember(Request $request, Challenge $challenge, bool $requireWritable = false): void
    {
        $user = $request->user();
        if ($user->hasAnyRole(['admin', 'staff']) || (int) $challenge->doctor_id === (int) $user->id) {
            return;
        }
        $membership = $challenge->members()->where('users.id', $user->id)->first()?->pivot;
        abort_unless($membership && in_array($membership->status, $requireWritable ? ['active'] : ['active', 'muted'], true), 403);
    }

    private function challengePayload(Challenge $challenge, $user): array
    {
        $membership = $challenge->members()->where('users.id', $user->id)->first()?->pivot;
        $application = ChallengeApplication::where('challenge_id', $challenge->id)
            ->where('user_id', $user->id)
            ->first();
        $canModerate = $user->hasAnyRole(['admin', 'staff']) || (int) $challenge->doctor_id === (int) $user->id;

        return [
            'id' => $challenge->id,
            'title_ar' => BeautyCareCopy::text($challenge->title_ar, 'ar'),
            'title_en' => BeautyCareCopy::text($challenge->title_en, 'en'),
            'description_ar' => BeautyCareCopy::text($challenge->description_ar, 'ar'),
            'description_en' => BeautyCareCopy::text($challenge->description_en, 'en'),
            'eligibility_criteria_ar' => BeautyCareCopy::text($challenge->eligibility_criteria_ar, 'ar'),
            'eligibility_criteria_en' => BeautyCareCopy::text($challenge->eligibility_criteria_en, 'en'),
            'image_url' => $challenge->image_path ? Storage::disk('public')->url($challenge->image_path) : null,
            'starts_at' => $challenge->starts_at?->toDateString(),
            'ends_at' => $challenge->ends_at?->toDateString(),
            'status' => $challenge->effectiveStatus(),
            'max_members' => $challenge->max_members,
            'members_count' => $challenge->members_count ?? 0,
            'doctor' => $challenge->doctor,
            'reward_text_ar' => BeautyCareCopy::text($challenge->reward_text_ar, 'ar'),
            'reward_text_en' => BeautyCareCopy::text($challenge->reward_text_en, 'en'),
            'membership_status' => $membership?->status,
            'application_status' => $application?->status,
            'application_review_note' => $application?->review_note,
            'application' => $application ? [
                'goal' => $application->goal,
                'age' => $application->age,
                'marital_status' => $application->marital_status,
                'uses_treatment' => $application->uses_treatment,
                'willing_to_use_products' => $application->willing_to_use_products,
                'health_notes' => $application->health_notes,
                'skin_photo_url' => $application->skin_photo_path
                    ? Storage::disk('public')->url($application->skin_photo_path)
                    : null,
                'status' => $application->status,
                'review_note' => $application->review_note,
                'submitted_at' => $application->created_at?->toIso8601String(),
            ] : null,
            'last_message' => $challenge->latestMessage ? [
                'body' => $challenge->latestMessage->body,
                'attachment_type' => $challenge->latestMessage->attachment_type,
                'sender_name' => $challenge->latestMessage->sender?->name,
                'created_at' => $challenge->latestMessage->created_at?->toIso8601String(),
            ] : null,
            'is_joined' => $canModerate || $membership?->status === 'active',
            'can_moderate' => $canModerate,
            'is_read_only' => $challenge->effectiveStatus() === 'completed',
        ];
    }

    private function messagePayload(ChallengeMessage $message, int $viewerId): array
    {
        return [
            'id' => $message->id,
            'body' => $message->body,
            'attachment_url' => $message->attachment_path ? Storage::disk('public')->url($message->attachment_path) : null,
            'attachment_type' => $message->attachment_type,
            'is_pinned' => $message->is_pinned,
            'sender' => $message->sender,
            'is_me' => (int) $message->sender_id === $viewerId,
            'created_at' => $message->created_at?->toISOString(),
        ];
    }
}
