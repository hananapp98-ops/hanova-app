@extends('admin.layout.app')
@section('title', 'إضافة مقال')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-4"><div><h1 class="h3 mb-1">إضافة مقال</h1><p class="text-muted mb-0">سيظهر في قسم المقالات عند نشره.</p></div></div>
<div class="card border-0 shadow-sm"><div class="card-body p-4"><form method="POST" action="{{ route('admin.articles.store') }}" enctype="multipart/form-data">@csrf @include('admin.articles._form')<button class="btn btn-primary mt-4 px-5">حفظ المقال</button></form></div></div>
@endsection
