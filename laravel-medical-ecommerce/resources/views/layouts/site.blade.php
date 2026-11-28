<!DOCTYPE html>
<html lang="{{ app()->getLocale() === 'en' ? 'en' : 'ar' }}" dir="{{ app()->getLocale() === 'en' ? 'ltr' : 'rtl' }}">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') | Hanova</title>
    <meta name="description" content="@yield('description', 'Hanova Beauty Clinic Care')">
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/hanova-mark.svg') }}">
    <link rel="stylesheet" href="{{ asset('css/site.css') }}">
    <script src="{{ asset('js/site.js') }}" defer></script>
</head>
<body>
@php($isArabic = app()->getLocale() !== 'en')
<header class="site-header"><div class="container header-inner">
    <a class="brand" href="{{ route('site.home') }}"><span class="brand-mark"><img src="{{ asset('images/hanova-mark.svg') }}" alt="" width="30" height="30"></span><span><strong>Hanova</strong><small>Beauty · Clinic · Care</small></span></a>
    <nav class="site-nav"><a href="{{ route('site.home') }}#care">{{ $isArabic ? 'العناية' : 'Care' }}</a><a href="{{ route('site.home') }}#app">{{ $isArabic ? 'التطبيق' : 'App' }}</a><a href="{{ route('site.home') }}#products">{{ $isArabic ? 'المنتجات' : 'Products' }}</a><a href="{{ route('articles.index') }}" class="active">{{ $isArabic ? 'المقالات' : 'Journal' }}</a></nav>
    <div class="header-actions"><a class="language-link" href="{{ route('language.switch', $isArabic ? 'en' : 'ar') }}">{{ $isArabic ? 'EN' : 'عربي' }}</a><a class="dashboard-link" href="{{ auth()->check() ? route('admin.dashboard') : route('admin.login') }}">{{ $isArabic ? 'لوحة الإدارة' : 'Dashboard' }} <span>↗</span></a><button class="menu-toggle" type="button" aria-expanded="false" aria-controls="mobile-navigation"><span></span><span></span></button></div>
</div><nav class="mobile-nav container" id="mobile-navigation"><a href="{{ route('site.home') }}">{{ $isArabic ? 'الرئيسية' : 'Home' }}</a><a href="{{ route('articles.index') }}">{{ $isArabic ? 'المقالات' : 'Journal' }}</a></nav></header>
<main>@yield('content')</main>
<footer class="site-footer"><div class="container"><div class="brand footer-brand"><span class="brand-mark"><img src="{{ asset('images/hanova-mark.svg') }}" alt="" width="28" height="28"></span><span><strong>Hanova</strong><small>Beauty · Clinic · Care</small></span></div><p>© {{ date('Y') }} Hanova. {{ $isArabic ? 'جميع الحقوق محفوظة.' : 'All rights reserved.' }}</p></div></footer>
</body></html>
