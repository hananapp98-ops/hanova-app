@extends('admin.layout.app')
@section('title', 'إدارة المقالات')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-4"><div><h1 class="h3 mb-1">المقالات</h1><p class="text-muted mb-0">أضيفي محتوى العيادة وانشريه على الموقع.</p></div><a href="{{ route('admin.articles.create') }}" class="btn btn-primary"><i class="fa-solid fa-plus me-2"></i>إضافة مقال</a></div>
<div class="card border-0 shadow-sm"><div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>المقال</th><th>التصنيف</th><th>الحالة</th><th>تاريخ النشر</th><th>الإجراءات</th></tr></thead><tbody>
@forelse($articles as $article)<tr><td><strong>{{ $article->title_ar }}</strong><small class="d-block text-muted">{{ $article->title_en }}</small></td><td>{{ $article->category_ar ?: '—' }}</td><td><span class="badge {{ $article->is_published ? 'bg-success' : 'bg-secondary' }}">{{ $article->is_published ? 'منشور' : 'مسودة' }}</span></td><td>{{ $article->published_at?->format('Y-m-d H:i') ?: '—' }}</td><td><div class="d-flex gap-2"><a class="btn btn-sm btn-outline-primary" href="{{ route('admin.articles.edit', $article) }}"><i class="fa-solid fa-pen"></i></a><form method="POST" action="{{ route('admin.articles.destroy', $article) }}" class="delete-confirm">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-trash"></i></button></form></div></td></tr>
@empty<tr><td colspan="5" class="text-center py-5 text-muted">لا توجد مقالات بعد.</td></tr>@endforelse
</tbody></table></div></div><div class="mt-4">{{ $articles->links() }}</div>
@endsection
