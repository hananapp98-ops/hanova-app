@extends('admin.layout.app')

@section('title', $challenge->title_ar)

@section('content')
<div class="d-flex justify-content-between align-items-start mb-4"><div><h1 class="h3 mb-1">{{ $challenge->title_ar }}</h1><p class="text-muted mb-0">{{ $challenge->starts_at?->format('Y-m-d') }} — {{ $challenge->ends_at?->format('Y-m-d') }} · {{ $challenge->doctor?->name ?: '—' }}</p></div><a href="{{ route('admin.challenges.edit', $challenge) }}" class="btn btn-outline-primary">تعديل التحدي</a></div>

<div class="row g-4">
<div class="col-xl-7">
<div class="card border-0 shadow-sm mb-4" id="applications"><div class="card-header bg-white"><strong>طلبات الانضمام</strong> <span class="badge text-bg-light">{{ $challenge->applications->count() }}</span></div><div class="card-body">
@forelse($challenge->applications as $application)
<div class="border rounded-3 p-3 mb-3"><div class="d-flex justify-content-between gap-3"><div><strong>{{ $application->user?->name }}</strong><div class="small text-muted" dir="ltr">{{ $application->user?->phone }}</div></div><span class="badge text-bg-light">{{ match($application->status) { 'pending' => 'قيد المراجعة', 'needs_info' => 'مطلوب معلومات', 'approved' => 'مقبول', 'rejected' => 'مرفوض', default => $application->status } }}</span></div>
<div class="mt-2"><strong>الهدف:</strong> {{ $application->goal }}</div>@if($application->health_notes)<div class="mt-1"><strong>ملاحظات صحية:</strong> {{ $application->health_notes }}</div>@endif
<div class="d-flex flex-wrap gap-3 mt-2 small"><span><strong>العمر:</strong> {{ $application->age ?: '—' }}</span><span><strong>الحالة الاجتماعية:</strong> {{ $application->marital_status ?: '—' }}</span><span><strong>تستخدم علاجاً:</strong> {{ $application->uses_treatment ? 'نعم' : 'لا' }}</span><span><strong>موافقة على المنتجات:</strong> {{ $application->willing_to_use_products ? 'نعم' : 'لا' }}</span></div>
@if($application->skin_photo_path)<a href="{{ Storage::disk('public')->url($application->skin_photo_path) }}" target="_blank" rel="noopener"><img src="{{ Storage::disk('public')->url($application->skin_photo_path) }}" alt="صورة بشرة {{ $application->user?->name }}" class="rounded-3 object-fit-cover mt-2" style="width:150px;height:150px"></a>@endif
@if(in_array($application->status, ['pending', 'needs_info'], true))
<form method="POST" action="{{ route('admin.challenges.applications.review', [$challenge, $application]) }}" class="mt-3">@csrf @method('PUT')<textarea name="review_note" class="form-control form-control-sm mb-2" rows="2" placeholder="ملاحظة للمريضة (اختيارية)">{{ $application->review_note }}</textarea><div class="d-flex gap-2"><button name="status" value="approved" class="btn btn-sm btn-success">قبول</button><button name="status" value="needs_info" class="btn btn-sm btn-warning">طلب معلومات</button><button name="status" value="rejected" class="btn btn-sm btn-outline-danger">رفض</button></div></form>
@else
<div class="alert {{ $application->status === 'approved' ? 'alert-success' : 'alert-danger' }} mt-3 mb-0 py-2">{{ $application->status === 'approved' ? 'تم قبول الطلب وإضافة المريضة إلى المشتركات.' : 'تم رفض الطلب.' }}</div>
@endif</div>
@empty<p class="text-muted mb-0">لا توجد طلبات انضمام.</p>@endforelse
</div></div>
<div class="card border-0 shadow-sm mb-4"><div class="card-header bg-white"><strong>المشتركات</strong></div><div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>الاسم</th><th>الهاتف</th><th>الحالة</th><th>الالتزام</th><th></th></tr></thead><tbody>
@forelse($challenge->members as $member)
@php($done = $challenge->tasks->sum(fn($task) => $task->checkIns->where('user_id', $member->id)->count()))
<tr><td>{{ $member->name }}</td><td dir="ltr">{{ $member->phone }}</td><td>{{ $member->pivot->status }}</td><td>{{ $challenge->tasks->count() ? round(($done / $challenge->tasks->count()) * 100) : 0 }}%</td><td><form method="POST" action="{{ route('admin.challenges.members.update', [$challenge, $member]) }}">@csrf @method('PUT')<select name="status" class="form-select form-select-sm" onchange="this.form.submit()">@foreach(['active'=>'نشطة','muted'=>'مكتومة','removed'=>'مزالة'] as $value=>$label)<option value="{{ $value }}" @selected($member->pivot->status === $value)>{{ $label }}</option>@endforeach</select></form></td></tr>
@empty<tr><td colspan="5" class="text-center text-muted py-4">لا توجد مشتركات بعد.</td></tr>@endforelse
</tbody></table></div></div>

<div class="card border-0 shadow-sm challenge-chat"><div class="card-header bg-white d-flex justify-content-between align-items-center"><div><strong>محادثة الغروب</strong><div class="small text-muted">الرسائل تظهر فوراً داخل تطبيق المشتركات</div></div><span class="badge rounded-pill text-bg-light">{{ $challenge->messages->count() }}</span></div>
<div class="card-body chat-thread" id="challenge-chat-thread">
@forelse($challenge->messages->reverse() as $message)
@php($mine = (int)$message->sender_id === (int)auth()->id())
<div class="chat-line {{ $mine ? 'mine' : 'theirs' }}" data-message-id="{{ $message->id }}"><div class="chat-bubble {{ $message->is_pinned ? 'pinned' : '' }}">
<div class="chat-meta"><strong>{{ $message->sender?->name ?: 'عضو' }}</strong><small>{{ $message->created_at?->format('H:i') }}</small></div>
@if($message->body)<div class="chat-text">{{ $message->body }}</div>@endif
@if($message->attachment_path)
@php($attachmentUrl = Storage::disk('public')->url($message->attachment_path))
@if($message->attachment_type === 'image')<a href="{{ $attachmentUrl }}" target="_blank" rel="noopener"><img src="{{ $attachmentUrl }}" class="chat-image" alt="مرفق من {{ $message->sender?->name }}"></a>
@elseif($message->attachment_type === 'audio')<audio controls preload="none" class="chat-audio"><source src="{{ $attachmentUrl }}"></audio>
@else<a href="{{ $attachmentUrl }}" target="_blank" rel="noopener" class="btn btn-sm btn-light mt-2"><i class="fa-solid fa-paperclip"></i> فتح المرفق</a>@endif
@endif
<div class="chat-actions"><form method="POST" action="{{ route('admin.challenges.messages.pin', [$challenge, $message]) }}">@csrf @method('PUT')<button title="{{ $message->is_pinned ? 'إلغاء التثبيت' : 'تثبيت' }}"><i class="fa-solid fa-thumbtack"></i></button></form><form method="POST" action="{{ route('admin.challenges.messages.destroy', [$challenge, $message]) }}" onsubmit="return confirm('حذف الرسالة؟')">@csrf @method('DELETE')<button title="حذف"><i class="fa-regular fa-trash-can"></i></button></form></div>
</div></div>
@empty<p class="text-center text-muted py-5 mb-0">لا توجد رسائل بعد. ابدئي المحادثة من الأسفل.</p>@endforelse
</div>
@if($challenge->status !== 'completed')<div class="card-footer bg-white"><form method="POST" enctype="multipart/form-data" action="{{ route('admin.challenges.messages.store', $challenge) }}" class="chat-composer">@csrf<input name="attachment" id="group-attachment" type="file" class="d-none" accept="image/*,audio/*,.pdf"><label for="group-attachment" class="btn btn-light rounded-circle" title="إرفاق ملف"><i class="fa-solid fa-paperclip"></i></label><textarea name="body" class="form-control" rows="1" maxlength="5000" placeholder="اكتبي رسالة للمجموعة..."></textarea><button class="btn btn-primary rounded-circle" title="إرسال"><i class="fa-solid fa-paper-plane"></i></button></form></div>@endif
</div>
<style>
.chat-thread{height:520px;overflow-y:auto;background:linear-gradient(135deg,#fffaf8,#fff 55%,#fdf1f4);padding:20px}.chat-line{display:flex;margin-bottom:10px}.chat-line.mine{justify-content:flex-start}.chat-line.theirs{justify-content:flex-end}.chat-bubble{position:relative;max-width:min(78%,560px);min-width:180px;padding:11px 13px 8px;border-radius:18px;background:#fff;border:1px solid #eadde0;box-shadow:0 4px 18px rgba(81,50,58,.06)}.chat-line.mine .chat-bubble{background:#f8dce4;border-color:#edc0ce;border-bottom-left-radius:5px}.chat-line.theirs .chat-bubble{border-bottom-right-radius:5px}.chat-bubble.pinned{box-shadow:inset 3px 0 #e6b347,0 4px 18px rgba(81,50,58,.06)}.chat-meta{display:flex;justify-content:space-between;gap:20px;color:#a94363;font-size:.78rem}.chat-meta small{color:#94888b}.chat-text{white-space:pre-wrap;margin-top:5px;line-height:1.55}.chat-image{display:block;max-width:100%;max-height:320px;border-radius:13px;margin-top:8px;object-fit:cover}.chat-audio{width:280px;max-width:100%;margin-top:8px}.chat-actions{display:flex;gap:2px;justify-content:flex-end;margin-top:4px;opacity:.45}.chat-bubble:hover .chat-actions{opacity:1}.chat-actions form{display:inline}.chat-actions button{border:0;background:transparent;color:#8e7d82;padding:2px 5px}.chat-composer{display:flex;align-items:center;gap:9px}.chat-composer textarea{resize:none;border-radius:20px;padding:10px 14px}.chat-composer .rounded-circle{width:42px;height:42px;padding:0;display:grid;place-items:center;flex:0 0 42px}
</style>
<script>document.addEventListener('DOMContentLoaded',()=>{const thread=document.getElementById('challenge-chat-thread');if(thread)thread.scrollTop=thread.scrollHeight;});</script>
@push('scripts')
<script src="https://js.pusher.com/8.4.0/pusher.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const thread = document.getElementById('challenge-chat-thread');
    const key = @json(config('broadcasting.connections.pusher.key'));
    if (!thread || !key || typeof Pusher === 'undefined') return;
    const escapeHtml = (value) => { const node = document.createElement('div'); node.textContent = value ?? ''; return node.innerHTML; };
    const pusher = new Pusher(key, {
        cluster: @json(config('broadcasting.connections.pusher.options.cluster', 'ap2')),
        forceTLS: true,
        channelAuthorization: {
            endpoint: @json(route('admin.broadcasting.auth')),
            transport: 'ajax',
            headers: {'X-CSRF-TOKEN': @json(csrf_token()), 'X-Requested-With': 'XMLHttpRequest'},
        },
    });
    const channel = pusher.subscribe('private-challenge.{{ $challenge->id }}');
    channel.bind('challenge.message.sent', (payload) => {
        const message = payload?.message;
        if (!message || document.querySelector(`[data-message-id="${message.id}"]`)) return;
        const sender = escapeHtml(message.sender?.name || 'عضو');
        const body = message.body ? `<div class="chat-text">${escapeHtml(message.body)}</div>` : '';
        let attachment = '';
        if (message.attachment_url && message.attachment_type === 'image') attachment = `<a href="${message.attachment_url}" target="_blank" rel="noopener"><img src="${message.attachment_url}" class="chat-image" alt="مرفق"></a>`;
        else if (message.attachment_url && message.attachment_type === 'audio') attachment = `<audio controls preload="none" class="chat-audio"><source src="${message.attachment_url}"></audio>`;
        else if (message.attachment_url) attachment = `<a href="${message.attachment_url}" target="_blank" rel="noopener" class="btn btn-sm btn-light mt-2"><i class="fa-solid fa-paperclip"></i> فتح المرفق</a>`;
        const line = document.createElement('div');
        line.className = 'chat-line theirs';
        line.dataset.messageId = message.id;
        line.innerHTML = `<div class="chat-bubble"><div class="chat-meta"><strong>${sender}</strong><small>الآن</small></div>${body}${attachment}</div>`;
        thread.appendChild(line);
        thread.scrollTo({top: thread.scrollHeight, behavior: 'smooth'});
    });
});
</script>
@endpush
</div>

<div class="col-xl-5">
<div class="card border-0 shadow-sm mb-4"><div class="card-header bg-white"><strong>إضافة/تعديل مهمة أسبوعية</strong></div><div class="card-body"><form method="POST" action="{{ route('admin.challenges.tasks.store', $challenge) }}">@csrf<div class="row g-3">
<div class="col-4"><label class="form-label">الأسبوع</label><input class="form-control" type="number" min="1" max="52" name="week_number" required></div><div class="col-8"><label class="form-label">العنوان</label><input class="form-control" name="title_ar" required></div><div class="col-12"><label class="form-label">التعليمات</label><textarea class="form-control" rows="4" name="instructions_ar" required></textarea></div><div class="col-6"><label class="form-label">موعد التسليم</label><input class="form-control" type="date" name="due_at"></div><div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" value="1" name="requires_photo" id="requiresPhoto"><label class="form-check-label" for="requiresPhoto">تحتاج صورة متابعة</label></div><div class="form-check"><input class="form-check-input" type="checkbox" value="1" name="is_published" id="isPublished" checked><label class="form-check-label" for="isPublished">منشورة للمشتركات</label></div></div><div class="col-12"><button class="btn btn-primary w-100">حفظ المهمة</button></div>
</div></form></div></div>
<div class="card border-0 shadow-sm"><div class="card-header bg-white"><strong>المهام والمتابعات</strong></div><div class="list-group list-group-flush">@forelse($challenge->tasks as $task)<div class="list-group-item"><div class="d-flex justify-content-between"><strong>الأسبوع {{ $task->week_number }}: {{ $task->title_ar }}</strong><span class="badge text-bg-light">{{ $task->checkIns->count() }} إنجاز</span></div><small class="text-muted">{{ $task->due_at?->format('Y-m-d') ?: 'بلا موعد' }} · {{ $task->is_published ? 'منشورة' : 'مسودة' }}</small>
@if($task->checkIns->isNotEmpty())<div class="mt-3 d-grid gap-2">@foreach($task->checkIns as $checkIn)<div class="border rounded-3 p-2"><div class="d-flex justify-content-between"><strong>{{ $checkIn->user?->name ?: 'مشتركة' }}</strong><small class="text-muted">{{ $checkIn->completed_at?->format('Y-m-d H:i') }}</small></div>@if($checkIn->note)<p class="small mb-2 mt-1">{{ $checkIn->note }}</p>@endif @if($checkIn->photo_path)<a href="{{ Storage::disk('public')->url($checkIn->photo_path) }}" target="_blank" rel="noopener"><img src="{{ Storage::disk('public')->url($checkIn->photo_path) }}" alt="متابعة {{ $checkIn->user?->name }}" class="rounded-3 object-fit-cover" style="width:100%;height:150px"></a>@endif</div>@endforeach</div>@endif
</div>@empty<div class="p-3 text-muted">لا توجد مهام بعد.</div>@endforelse</div></div>
</div>
</div>
@endsection
