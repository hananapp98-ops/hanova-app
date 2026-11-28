@extends('admin.layout.app')

@section('title', app()->getLocale() === 'ar' ? 'التحديات' : 'Challenges')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div><h1 class="h3 mb-1">{{ app()->getLocale() === 'ar' ? 'تحديات هانوفا' : 'Hanova Challenges' }}</h1><p class="text-muted mb-0">{{ app()->getLocale() === 'ar' ? 'متابعة جماعية أسبوعية مع غرفة محادثة لكل تحدٍ.' : 'Weekly group follow-up with a chat room for every challenge.' }}</p></div>
    <a class="btn btn-primary" href="{{ route('admin.challenges.create') }}"><i class="fa-solid fa-plus me-1"></i>{{ app()->getLocale() === 'ar' ? 'تحدٍ جديد' : 'New challenge' }}</a>
</div>
<div class="card border-0 shadow-sm"><div class="table-responsive"><table class="table align-middle mb-0">
    <thead><tr><th>{{ app()->getLocale() === 'ar' ? 'التحدي' : 'Challenge' }}</th><th>{{ app()->getLocale() === 'ar' ? 'الدكتورة' : 'Doctor' }}</th><th>{{ app()->getLocale() === 'ar' ? 'الفترة' : 'Period' }}</th><th>{{ app()->getLocale() === 'ar' ? 'المشتركات' : 'Members' }}</th><th>{{ app()->getLocale() === 'ar' ? 'طلبات الانضمام' : 'Applications' }}</th><th>{{ app()->getLocale() === 'ar' ? 'الحالة' : 'Status' }}</th><th></th></tr></thead>
    <tbody>@forelse($challenges as $challenge)<tr>
        <td><strong>{{ app()->getLocale() === 'ar' ? $challenge->title_ar : ($challenge->title_en ?: $challenge->title_ar) }}</strong></td>
        <td>{{ $challenge->doctor?->name ?: '—' }}</td><td>{{ $challenge->starts_at?->format('Y-m-d') }} — {{ $challenge->ends_at?->format('Y-m-d') }}</td>
        <td>{{ $challenge->members_count }}{{ $challenge->max_members ? ' / '.$challenge->max_members : '' }}</td>
        <td><a class="text-decoration-none" href="{{ route('admin.challenges.show', $challenge) }}#applications"><span class="badge {{ $challenge->pending_applications_count ? 'text-bg-danger' : 'text-bg-light' }}">{{ $challenge->pending_applications_count }} {{ app()->getLocale() === 'ar' ? 'معلّق' : 'pending' }}</span><span class="small text-muted ms-1">({{ $challenge->applications_count }} {{ app()->getLocale() === 'ar' ? 'إجمالي' : 'total' }})</span></a></td>
        @php($effectiveStatus = $challenge->effectiveStatus())
        <td><span class="badge text-bg-light">{{ match($effectiveStatus) { 'draft' => 'مسودة', 'open' => 'التسجيل مفتوح', 'active' => 'جارٍ', 'completed' => 'مكتمل', default => $effectiveStatus } }}</span></td>
        <td class="text-nowrap"><a class="btn btn-sm btn-outline-info" href="{{ route('admin.challenges.show', $challenge) }}#applications" title="{{ app()->getLocale() === 'ar' ? 'عرض التحدي وطلبات الانضمام' : 'View challenge and applications' }}"><i class="fa-regular fa-eye"></i></a> <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.challenges.edit', $challenge) }}"><i class="fa-regular fa-pen-to-square"></i></a>
        <form class="d-inline" method="POST" action="{{ route('admin.challenges.destroy', $challenge) }}" onsubmit="return confirm('حذف التحدي؟')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger"><i class="fa-regular fa-trash-can"></i></button></form></td>
    </tr>@empty<tr><td colspan="7" class="text-center text-muted py-5">{{ app()->getLocale() === 'ar' ? 'لا توجد تحديات بعد.' : 'No challenges yet.' }}</td></tr>@endforelse</tbody>
</table></div></div><div class="mt-3">{{ $challenges->links() }}</div>
@endsection
