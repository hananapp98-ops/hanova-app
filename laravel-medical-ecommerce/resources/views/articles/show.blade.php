@extends('layouts.site')
@php($isArabic = app()->getLocale() !== 'en'; $title = $isArabic ? $article->title_ar : $article->title_en; $body = $isArabic ? $article->body_ar : $article->body_en)
@section('title', $title)
@section('description', $isArabic ? $article->excerpt_ar : $article->excerpt_en)
@section('content')
<article class="article-page container"><a class="article-back" href="{{ route('articles.index') }}">→ {{ $isArabic ? 'جميع المقالات' : 'All articles' }}</a><header><span>{{ $isArabic ? ($article->category_ar ?: 'عناية') : ($article->category_en ?: 'Care') }}</span><h1>{{ $title }}</h1><p>{{ $isArabic ? $article->excerpt_ar : $article->excerpt_en }}</p><small>{{ $article->published_at?->translatedFormat('d F Y') }}</small></header>
@if($article->image)<div class="article-cover"><img src="{{ asset('storage/'.$article->image) }}" alt="{{ $title }}"></div>@endif
<div class="article-body">{!! nl2br(e($body)) !!}</div></article>
@endsection
