<?php

namespace App\Http\Controllers\Admin;

use App\Events\ChallengeMessageSent;
use App\Http\Controllers\Controller;
use App\Models\Challenge;
use App\Models\ChallengeApplication;
use App\Models\ChallengeMessage;
use App\Models\ChallengeTask;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class ChallengeController extends Controller
{
    public function index()
    {
        $challenges = Challenge::with('doctor:id,name')
            ->withCount([
                'members',
                'applications',
                'applications as pending_applications_count' => fn ($query) => $query->where('status', 'pending'),
            ])
            ->latest()
            ->paginate(15);
        return view('admin.challenges.index', compact('challenges'));
    }

    public function create()
    {
        return view('admin.challenges.form', ['challenge' => new Challenge(), 'doctors' => $this->doctors()]);
    }

    public function show(Challenge $challenge)
    {
        $challenge->load([
            'doctor:id,name',
            'members' => fn ($query) => $query->orderBy('name'),
            'tasks.checkIns.user:id,name',
            'messages' => fn ($query) => $query->with('sender:id,name')->latest()->limit(50),
            'applications' => fn ($query) => $query->with('user:id,name,phone')->latest(),
        ]);
        return view('admin.challenges.show', compact('challenge'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['image_path'] = $request->file('image')?->store('challenges', 'public');
        Challenge::create($data);
        return redirect()->route('admin.challenges.index')->with('success', 'تم إنشاء التحدي بنجاح');
    }

    public function edit(Challenge $challenge)
    {
        return view('admin.challenges.form', compact('challenge') + ['doctors' => $this->doctors()]);
    }

    public function update(Request $request, Challenge $challenge)
    {
        $data = $this->validated($request);
        if ($request->hasFile('image')) {
            if ($challenge->image_path) Storage::disk('public')->delete($challenge->image_path);
            $data['image_path'] = $request->file('image')->store('challenges', 'public');
        }
        $challenge->update($data);
        return redirect()->route('admin.challenges.index')->with('success', 'تم تحديث التحدي بنجاح');
    }

    public function destroy(Challenge $challenge)
    {
        if ($challenge->image_path) Storage::disk('public')->delete($challenge->image_path);
        $challenge->delete();
        return back()->with('success', 'تم حذف التحدي');
    }

    public function storeTask(Request $request, Challenge $challenge)
    {
        $data = $request->validate([
            'week_number' => ['required', 'integer', 'min:1', 'max:52'],
            'title_ar' => ['required', 'string', 'max:255'],
            'title_en' => ['nullable', 'string', 'max:255'],
            'instructions_ar' => ['required', 'string'],
            'instructions_en' => ['nullable', 'string'],
            'due_at' => ['nullable', 'date'],
            'requires_photo' => ['nullable', 'boolean'],
            'is_published' => ['nullable', 'boolean'],
        ]);
        $data['requires_photo'] = $request->boolean('requires_photo');
        $data['is_published'] = $request->boolean('is_published');
        $challenge->tasks()->updateOrCreate(['week_number' => $data['week_number']], $data);
        if ($data['is_published']) {
            $challenge->members()->wherePivot('status', 'active')->pluck('users.id')
                ->each(fn ($userId) => Notification::create([
                    'user_id' => $userId,
                    'title' => 'مهمة أسبوعية جديدة',
                    'body' => $data['title_ar'],
                    'type' => 'challenge_task',
                    'data' => ['challenge_id' => $challenge->id, 'week_number' => $data['week_number']],
                ]));
        }
        return back()->with('success', 'تم حفظ مهمة الأسبوع');
    }

    public function updateMember(Request $request, Challenge $challenge, User $user)
    {
        $data = $request->validate(['status' => ['required', 'in:active,muted,removed']]);
        abort_unless($challenge->members()->where('users.id', $user->id)->exists(), 404);
        $challenge->members()->updateExistingPivot($user->id, ['status' => $data['status']]);
        return back()->with('success', 'تم تحديث حالة المشتركة');
    }

    public function reviewApplication(Request $request, Challenge $challenge, ChallengeApplication $application)
    {
        abort_unless((int) $application->challenge_id === (int) $challenge->id, 404);
        abort_if(
            in_array($application->status, ['approved', 'rejected'], true),
            422,
            'تم اتخاذ القرار النهائي على هذا الطلب مسبقاً.'
        );
        $data = $request->validate([
            'status' => ['required', 'in:approved,rejected,needs_info'],
            'review_note' => ['nullable', 'string', 'max:2000'],
        ]);

        if ($data['status'] === 'approved') {
            $activeCount = $challenge->members()->wherePivot('status', 'active')->count();
            abort_if($challenge->max_members && $activeCount >= $challenge->max_members, 422, 'Challenge is full.');
            $challenge->members()->syncWithoutDetaching([
                $application->user_id => [
                    'status' => 'active',
                    'joined_at' => now(),
                    'privacy_consent_at' => $application->privacy_consent_at,
                ],
            ]);
        }

        $application->update($data + [
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        Notification::create([
            'user_id' => $application->user_id,
            'title' => 'تحديث طلب الانضمام للتحدي',
            'body' => match ($data['status']) {
                'approved' => 'تم قبول طلبك في '.$challenge->title_ar,
                'rejected' => 'لم يتم قبول طلبك في '.$challenge->title_ar,
                default => 'تحتاج الدكتورة معلومات إضافية لطلب '.$challenge->title_ar,
            },
            'type' => 'challenge_application',
            'data' => ['challenge_id' => $challenge->id, 'status' => $data['status']],
        ]);

        return back()->with('success', 'تم تحديث طلب الانضمام');
    }

    public function pinMessage(Challenge $challenge, ChallengeMessage $message)
    {
        abort_unless((int) $message->challenge_id === (int) $challenge->id, 404);
        $message->update(['is_pinned' => ! $message->is_pinned]);
        return back()->with('success', 'تم تحديث تثبيت الرسالة');
    }

    public function storeMessage(Request $request, Challenge $challenge)
    {
        abort_if($challenge->status === 'completed', 422, 'انتهى التحدي وأصبحت المحادثة للقراءة فقط.');
        $data = $request->validate([
            'body' => ['nullable', 'string', 'max:5000', 'required_without:attachment'],
            'attachment' => ['nullable', 'file', 'max:15360', 'mimes:jpg,jpeg,png,webp,mp3,m4a,aac,wav,pdf'],
        ]);

        $path = null;
        $type = null;
        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $path = $file->store("challenges/{$challenge->id}", 'public');
            $type = str_starts_with((string) $file->getMimeType(), 'image/') ? 'image'
                : (str_starts_with((string) $file->getMimeType(), 'audio/') ? 'audio' : 'file');
        }

        $message = ChallengeMessage::create([
            'challenge_id' => $challenge->id,
            'sender_id' => $request->user()->id,
            'body' => $data['body'] ?? null,
            'attachment_path' => $path,
            'attachment_type' => $type,
        ])->load('sender:id,name');

        try {
            broadcast(new ChallengeMessageSent($message));
        } catch (\Throwable $error) {
            Log::warning('Dashboard challenge broadcast failed.', ['message_id' => $message->id, 'error' => $error->getMessage()]);
        }

        $challenge->members()->wherePivotIn('status', ['active', 'muted'])->pluck('users.id')->each(
            fn ($userId) => Notification::create([
                'user_id' => $userId,
                'title' => 'رسالة من الدكتورة في '.$challenge->title_ar,
                'body' => $message->body ?: 'مرفق جديد',
                'type' => 'challenge_message',
                'data' => ['challenge_id' => $challenge->id, 'message_id' => $message->id],
            ])
        );

        return back()->with('success', 'تم إرسال الرسالة إلى الغروب');
    }

    public function deleteMessage(Challenge $challenge, ChallengeMessage $message)
    {
        abort_unless((int) $message->challenge_id === (int) $challenge->id, 404);
        if ($message->attachment_path) Storage::disk('public')->delete($message->attachment_path);
        $message->delete();
        return back()->with('success', 'تم حذف الرسالة');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'doctor_id' => ['nullable', 'exists:users,id'],
            'title_ar' => ['required', 'string', 'max:255'],
            'title_en' => ['nullable', 'string', 'max:255'],
            'description_ar' => ['required', 'string'],
            'description_en' => ['nullable', 'string'],
            'eligibility_criteria_ar' => ['nullable', 'string'],
            'eligibility_criteria_en' => ['nullable', 'string'],
            'image' => ['nullable', 'image', 'max:5120'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after_or_equal:starts_at'],
            'max_members' => ['nullable', 'integer', 'min:2'],
            'weekly_check_in_day' => ['required', 'integer', 'between:1,7'],
            'reward_text_ar' => ['nullable', 'string', 'max:255'],
            'reward_text_en' => ['nullable', 'string', 'max:255'],
            'status' => ['required', 'in:draft,open,active,completed'],
        ]);
    }

    private function doctors()
    {
        return User::role(['doctor', 'admin'])->orderBy('name')->get(['id', 'name']);
    }
}
