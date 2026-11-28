@extends('admin.layout.app')
@section('title', 'تعديل المقال')
@section('content')
<div class="mb-4"><h1 class="h3 mb-1">تعديل المقال</h1></div>
<div class="card border-0 shadow-sm"><div class="card-body p-4"><form method="POST" action="{{ route('admin.articles.update', $article) }}" enctype="multipart/form-data">@csrf @method('PUT') @include('admin.articles._form')<button class="btn btn-primary mt-4 px-5">حفظ التعديلات</button></form></div></div>
@endsection
