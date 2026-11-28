@extends('admin.layout.app')

@php($editing = $challenge->exists)
@section('title', $editing ? (app()->getLocale() === 'ar' ? 'تعديل التحدي' : 'Edit challenge') : (app()->getLocale() === 'ar' ? 'تحدٍ جديد' : 'New challenge'))

@section('content')
<form method="POST" enctype="multipart/form-data" action="{{ $editing ? route('admin.challenges.update', $challenge) : route('admin.challenges.store') }}">
@csrf @if($editing) @method('PUT') @endif
<div class="card border-0 shadow-sm"><div class="card-body p-4"><div class="row g-3">
    <div class="col-md-6"><label class="form-label">العنوان بالعربية</label><input class="form-control" name="title_ar" required value="{{ old('title_ar', $challenge->title_ar) }}"></div>
    <div class="col-md-6"><label class="form-label">English title</label><input class="form-control" name="title_en" value="{{ old('title_en', $challenge->title_en) }}"></div>
    <div class="col-md-6"><label class="form-label">الوصف بالعربية</label><textarea class="form-control" rows="4" name="description_ar" required>{{ old('description_ar', $challenge->description_ar) }}</textarea></div>
    <div class="col-md-6"><label class="form-label">English description</label><textarea class="form-control" rows="4" name="description_en">{{ old('description_en', $challenge->description_en) }}</textarea></div>
    <div class="col-md-6"><label class="form-label">معايير القبول بالعربية</label><textarea class="form-control" rows="3" name="eligibility_criteria_ar">{{ old('eligibility_criteria_ar', $challenge->eligibility_criteria_ar) }}</textarea></div>
    <div class="col-md-6"><label class="form-label">Eligibility criteria in English</label><textarea class="form-control" rows="3" name="eligibility_criteria_en">{{ old('eligibility_criteria_en', $challenge->eligibility_criteria_en) }}</textarea></div>
    <div class="col-md-4"><label class="form-label">الدكتورة المشرفة</label><select class="form-select" name="doctor_id"><option value="">—</option>@foreach($doctors as $doctor)<option value="{{ $doctor->id }}" @selected(old('doctor_id', $challenge->doctor_id) == $doctor->id)>{{ $doctor->name }}</option>@endforeach</select></div>
    <div class="col-md-4"><label class="form-label">تاريخ البداية</label><input type="date" class="form-control" name="starts_at" required value="{{ old('starts_at', $challenge->starts_at?->format('Y-m-d')) }}"></div>
    <div class="col-md-4"><label class="form-label">تاريخ النهاية</label><input type="date" class="form-control" name="ends_at" required value="{{ old('ends_at', $challenge->ends_at?->format('Y-m-d')) }}"></div>
    <div class="col-md-3"><label class="form-label">الحد الأعلى</label><input type="number" min="2" class="form-control" name="max_members" value="{{ old('max_members', $challenge->max_members) }}"></div>
    <div class="col-md-3"><label class="form-label">يوم المتابعة الأسبوعية</label><select class="form-select" name="weekly_check_in_day">@for($day=1;$day<=7;$day++)<option value="{{ $day }}" @selected(old('weekly_check_in_day', $challenge->weekly_check_in_day ?: 1) == $day)>{{ $day }}</option>@endfor</select></div>
    <div class="col-md-3"><label class="form-label">الحالة</label><select class="form-select" name="status">@foreach(['draft','open','active','completed'] as $status)<option value="{{ $status }}" @selected(old('status', $challenge->status ?: 'draft') === $status)>{{ $status }}</option>@endforeach</select></div>
    <div class="col-md-3"><label class="form-label">صورة التحدي</label><input type="file" accept="image/*" class="form-control" name="image"></div>
    <div class="col-md-6"><label class="form-label">المكافأة بالعربية</label><input class="form-control" name="reward_text_ar" value="{{ old('reward_text_ar', $challenge->reward_text_ar) }}"></div>
    <div class="col-md-6"><label class="form-label">Reward in English</label><input class="form-control" name="reward_text_en" value="{{ old('reward_text_en', $challenge->reward_text_en) }}"></div>
</div></div></div>
<div class="d-flex gap-2 mt-3"><button class="btn btn-primary px-4">حفظ</button><a class="btn btn-outline-secondary" href="{{ route('admin.challenges.index') }}">إلغاء</a></div>
</form>
@endsection
