@extends('layouts.site')
@php($isArabic = app()->getLocale() !== 'en')
@section('title', $isArabic ? 'مقالات Hanova' : 'Hanova Journal')
@section('description', $isArabic ? 'مقالات Hanova عن الجمال والعناية الشخصية' : 'Hanova articles about beauty and personal care')
@section('content')
<section class="articles-hero container"><span class="section-kicker">HANOVA JOURNAL</span><h1>{{ $isArabic ? 'معرفة موثوقة لعناية أوضح.' : 'Trusted knowledge for clearer care.' }}</h1><p>{{ $isArabic ? 'مقالات من فريق Hanova تساعدك على فهم بشرتك واختيار روتينك.' : 'Articles from Hanova to help you understand your skin and choose your routine.' }}</p></section>
<section class="container articles-grid">
@forelse($articles as $article)<a class="article-card" href="{{ route('articles.show', $article) }}">@if($article->image)<div class="article-card-image"><img src="{{ asset('storage/'.$article->image) }}" alt="{{ $isArabic ? $article->title_ar : $article->title_en }}"></div>@else<div class="article-card-image article-placeholder"><img src="{{ asset('images/hanova-mark.svg') }}" alt=""></div>@endif<div class="article-card-copy"><span>{{ $isArabic ? ($article->category_ar ?: 'عناية') : ($article->category_en ?: 'Care') }}</span><h2>{{ $isArabic ? $article->title_ar : $article->title_en }}</h2><p>{{ $isArabic ? $article->excerpt_ar : $article->excerpt_en }}</p><small>{{ $article->published_at?->translatedFormat('d F Y') }}</small></div></a>
@empty<div class="articles-empty"><h2>{{ $isArabic ? 'المقالات قريباً' : 'Articles are coming soon' }}</h2><p>{{ $isArabic ? 'نحضّر محتوى مفيداً وموثوقاً لك.' : 'We are preparing useful, trusted content for you.' }}</p></div>@endforelse
</section><div class="container articles-pagination">{{ $articles->links() }}</div>
@endsection
