@extends('admin.layout.app')

@section('title', 'قبل وبعد')

@section('content')
<div class="page-heading mb-4">
    <div><p class="eyebrow">المحتوى</p><h1>نتائج قبل وبعد</h1><p>لا تنشري أي صورة قبل تأكيد موافقة صاحبتها.</p></div>
</div>

<section class="panel-card mb-4">
    <div class="panel-heading">
        <div><h3>صور مرسلة من التطبيق للمراجعة</h3><p>هذه الطلبات وصلت مباشرة من صفحة المتابعة الطبية في التطبيق. افتحي ملف المريضة لمراجعة الصور، منح الخصم، ثم النشر عند وجود موافقة صريحة.</p></div>
        <span class="soft-count">{{ $pendingSubmissions->count() }}</span>
    </div>
    @forelse($pendingSubmissions as $submission)
        <div class="record-row align-items-center">
            <div class="d-flex align-items-center gap-3 flex-grow-1">
                <div class="progress-review-thumbs">
                    <img src="{{ \App\Services\ProtectedFileUrl::make('progress-photo', $submission->id, 'before', auth()->id()) }}" alt="صورة قبل">
                    <img src="{{ \App\Services\ProtectedFileUrl::make('progress-photo', $submission->id, 'after', auth()->id()) }}" alt="صورة بعد">
                </div>
                <div>
                <strong>{{ $submission->patient?->name ?? $submission->user?->name ?? 'مريضة' }}</strong>
                <p class="mb-0 text-muted">أُرسلت {{ $submission->created_at?->locale(app()->getLocale())->diffForHumans() }} · {{ $submission->consent_for_publication ? 'وافقت على النشر' : 'للمراجعة والخصم فقط' }}</p>
                </div>
            </div>
            @if($submission->patient)
                <a class="btn btn-sm btn-primary" href="{{ route('admin.patients.show', $submission->patient) }}#progress-photo-{{ $submission->id }}"><i class="fas fa-images me-1"></i>عرض الصور ومراجعتها</a>
            @endif
        </div>
    @empty
        <p class="empty-copy">لا توجد صور جديدة بانتظار المراجعة.</p>
    @endforelse
</section>

<section class="panel-card mb-4">
    <div class="panel-heading"><div><h3>إضافة نتيجة يدوياً</h3><p>للحالات الخارجية فقط؛ أما صور التطبيق فتظهر في قائمة المراجعة أعلاه.</p></div></div>
    <form action="{{ route('admin.before-after.store') }}" method="POST" enctype="multipart/form-data" class="row g-3">
        @csrf
        <div class="col-md-6"><label class="form-label">العنوان بالعربية</label><input name="title_ar" class="form-control" required></div>
        <div class="col-md-6"><label class="form-label">العنوان بالإنجليزية</label><input name="title_en" class="form-control" required></div>
        <div class="col-md-6"><label class="form-label">الوصف بالعربية</label><textarea name="description_ar" class="form-control"></textarea></div>
        <div class="col-md-6"><label class="form-label">الوصف بالإنجليزية</label><textarea name="description_en" class="form-control"></textarea></div>
        <div class="col-md-4"><label class="form-label">صورة قبل</label><input type="file" name="before_image" accept="image/*" class="form-control" required></div>
        <div class="col-md-4"><label class="form-label">صورة بعد</label><input type="file" name="after_image" accept="image/*" class="form-control" required></div>
        <div class="col-md-2"><label class="form-label">الترتيب</label><input type="number" name="sort_order" value="0" min="0" class="form-control"></div>
        <div class="col-md-2 d-flex flex-column justify-content-end">
            <input type="hidden" name="consent_confirmed" value="0"><label><input type="checkbox" name="consent_confirmed" value="1" required> موافقة النشر مؤكدة</label>
            <input type="hidden" name="is_active" value="0"><label><input type="checkbox" name="is_active" value="1" checked> عرض في التطبيق</label>
        </div>
        <div class="col-12"><button class="btn btn-primary">حفظ النتيجة</button></div>
    </form>
</section>

@foreach($stories as $story)
<section class="panel-card mb-3">
    <form action="{{ route('admin.before-after.update', $story) }}" method="POST" enctype="multipart/form-data" class="row g-3 align-items-end">
        @csrf @method('PUT')
        <div class="col-md-2"><img src="{{ Storage::url($story->before_image) }}" class="img-fluid rounded" alt="قبل"></div>
        <div class="col-md-2"><img src="{{ Storage::url($story->after_image) }}" class="img-fluid rounded" alt="بعد"></div>
        <div class="col-md-3"><label>العنوان العربي</label><input name="title_ar" value="{{ $story->title_ar }}" class="form-control" required></div>
        <div class="col-md-3"><label>العنوان الإنجليزي</label><input name="title_en" value="{{ $story->title_en }}" class="form-control" required></div>
        <input type="hidden" name="description_ar" value="{{ $story->description_ar }}"><input type="hidden" name="description_en" value="{{ $story->description_en }}">
        <div class="col-md-2"><input type="hidden" name="consent_confirmed" value="0"><label><input type="checkbox" name="consent_confirmed" value="1" @checked($story->consent_confirmed)> موافقة</label><br><input type="hidden" name="is_active" value="0"><label><input type="checkbox" name="is_active" value="1" @checked($story->is_active)> منشور</label><input type="number" name="sort_order" value="{{ $story->sort_order }}" class="form-control mt-2"></div>
        <div class="col-12"><button class="btn btn-primary">تحديث</button></div>
    </form>
    <form action="{{ route('admin.before-after.destroy', $story) }}" method="POST" class="mt-2">@csrf @method('DELETE')<button class="btn btn-outline-danger">حذف</button></form>
</section>
@endforeach
{{ $stories->links('pagination::bootstrap-5') }}
@endsection
