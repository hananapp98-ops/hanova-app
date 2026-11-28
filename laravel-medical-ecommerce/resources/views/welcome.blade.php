<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#a24a63">
    <meta name="description" content="Hanova clinic, skincare products, appointments, and connected beauty care.">
    <title>Hanova | {{ $locale === 'ar' ? 'العناية التي تشبهك' : 'Care made personal' }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/hanova-mark.svg') }}">
    <link rel="preload" href="{{ asset('fonts/Tajawal-Regular.ttf') }}" as="font" type="font/ttf" crossorigin>
    <link rel="preload" href="{{ asset('fonts/Tajawal-Bold.ttf') }}" as="font" type="font/ttf" crossorigin>
    <link rel="stylesheet" href="{{ asset('css/site.css') }}">
    <script src="{{ asset('js/site.js') }}" defer></script>
</head>
<body>
    @php
        $isArabic = $locale === 'ar';
        $productName = fn ($product) => $isArabic ? $product->name_ar : $product->name_en;
        $productDescription = fn ($product) => $isArabic ? $product->description_ar : $product->description_en;
        $concernName = fn ($concern) => $isArabic ? $concern->name_ar : $concern->name_en;
        $offerTitle = $activeOffer ? ($isArabic ? $activeOffer->title_ar : $activeOffer->title_en) : null;
        $offerDescription = $activeOffer ? ($isArabic ? $activeOffer->description_ar : $activeOffer->description_en) : null;
        $siteAbout = $siteContent[$isArabic ? 'site_about_ar' : 'site_about_en'];
        $siteGoal = $siteContent[$isArabic ? 'site_goal_ar' : 'site_goal_en'];
    @endphp

    <header class="site-header">
        <div class="container header-inner">
            <a class="brand" href="{{ route('site.home') }}" aria-label="Hanova">
                <span class="brand-mark"><img src="{{ asset('images/hanova-mark.svg') }}" alt="" width="30" height="30"></span>
                <span><strong>Hanova</strong><small>Beauty · Clinic · Care</small></span>
            </a>

            <nav class="site-nav" aria-label="{{ $isArabic ? 'التنقل الرئيسي' : 'Main navigation' }}">
                <a href="#care">{{ $isArabic ? 'العناية' : 'Care' }}</a>
                <a href="#app">{{ $isArabic ? 'التطبيق' : 'App' }}</a>
                <a href="#products">{{ $isArabic ? 'المنتجات' : 'Products' }}</a>
                <a href="{{ route('articles.index') }}">{{ $isArabic ? 'المقالات' : 'Journal' }}</a>
            </nav>

            <div class="header-actions">
                <a class="language-link" href="{{ route('language.switch', $isArabic ? 'en' : 'ar') }}">{{ $isArabic ? 'EN' : 'عربي' }}</a>
                <a class="dashboard-link" href="{{ auth()->check() ? route('admin.dashboard') : route('admin.login') }}">
                    {{ $isArabic ? 'لوحة الإدارة' : 'Dashboard' }}
                    <span aria-hidden="true">↗</span>
                </a>
                <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="mobile-navigation" aria-label="{{ $isArabic ? 'فتح القائمة' : 'Open menu' }}"><span></span><span></span></button>
            </div>
        </div>
        <nav class="mobile-nav container" id="mobile-navigation" aria-label="{{ $isArabic ? 'قائمة الهاتف' : 'Mobile navigation' }}">
            <a href="#care">{{ $isArabic ? 'العناية' : 'Care' }}</a><a href="#app">{{ $isArabic ? 'التطبيق' : 'App' }}</a><a href="#products">{{ $isArabic ? 'المنتجات' : 'Products' }}</a><a href="{{ route('articles.index') }}">{{ $isArabic ? 'المقالات' : 'Journal' }}</a>
        </nav>
    </header>

    <main>
        <section class="hero container">
            <div class="hero-copy reveal">
                <span class="eyebrow">HANOVA CONNECTED CARE</span>
                <h1>{{ $isArabic ? 'العناية التي' : 'Care that feels' }} <em>{{ $isArabic ? 'تشبهك.' : 'personal.' }}</em></h1>
                <p>{{ $siteAbout }}</p>
                <div class="hero-actions">
                    <a class="button button-primary" href="#products">{{ $isArabic ? 'اكتشفي المنتجات' : 'Explore products' }}</a>
                    <a class="button button-ghost" href="#care">{{ $isArabic ? 'كيف تعمل Hanova؟' : 'How Hanova works' }}</a>
                </div>
                <div class="hero-metrics" aria-label="Platform metrics">
                    <span><strong>{{ $productCount }}+</strong>{{ $isArabic ? 'منتج عناية' : 'care products' }}</span>
                    <span><strong>{{ $concernCount }}+</strong>{{ $isArabic ? 'مجال اهتمام' : 'care concerns' }}</span>
                    <span><strong>1</strong>{{ $isArabic ? 'ملف صحي متكامل' : 'connected profile' }}</span>
                </div>
            </div>

            <div class="hero-stage reveal reveal-delay">
                <div class="stage-orbit orbit-one"></div>
                <div class="stage-orbit orbit-two"></div>
                <div class="hero-phone hero-phone-main"><img src="{{ asset('images/app-showcase/clinic.png') }}" alt="{{ $isArabic ? 'الصفحة الرئيسية في تطبيق Hanova' : 'Hanova app home screen' }}"></div>
                <div class="hero-phone hero-phone-left"><img src="{{ asset('images/app-showcase/appointments.png') }}" alt="{{ $isArabic ? 'شاشة حجز موعد' : 'Appointment booking screen' }}"></div>
                <div class="hero-phone hero-phone-right"><img src="{{ asset('images/app-showcase/orders.png') }}" alt="{{ $isArabic ? 'شاشة متابعة الطلبات' : 'Order tracking screen' }}"></div>
                <div class="floating-note note-top"><span>✓</span>{{ $isArabic ? 'حجز مباشر من التطبيق' : 'Book directly in the app' }}</div>
                <div class="floating-note note-bottom"><span>✦</span>{{ $isArabic ? 'العيادة والمتجر معك' : 'Clinic and store with you' }}</div>
            </div>
        </section>

        @if($activeOffer)
            <section class="offer-strip">
                <div class="container offer-inner">
                    <span class="offer-badge">{{ $activeOffer->discount_type === 'percentage' ? rtrim(rtrim(number_format($activeOffer->discount_value, 2), '0'), '.') . '%' : '$' . number_format($activeOffer->discount_value, 2) }}</span>
                    <div><small>{{ $isArabic ? 'عرض Hanova النشط' : 'Active Hanova offer' }}</small><strong>{{ $offerTitle }}</strong></div>
                    @if($offerDescription)<p>{{ $offerDescription }}</p>@endif
                    <a href="#products">{{ $isArabic ? 'شاهدي المنتجات' : 'View products' }} <span>→</span></a>
                </div>
            </section>
        @endif

        <section class="section container" id="care">
            <div class="section-heading">
                <span>{{ $isArabic ? 'عناية مترابطة' : 'CONNECTED CARE' }}</span>
                <h2>{{ $isArabic ? 'كل ما تحتاجينه، ضمن رحلة واحدة.' : 'Everything you need, in one clear journey.' }}</h2>
                <p>{{ $siteGoal }}</p>
            </div>
            <div class="care-grid">
                <article class="care-card featured"><span>01</span><div class="care-media"><img src="{{ asset('images/app-showcase/appointments.png') }}" alt="{{ $isArabic ? 'شاشة حجز المواعيد' : 'Appointment booking screen' }}" loading="lazy"></div><h3>{{ $isArabic ? 'العيادة والمواعيد' : 'Clinic & appointments' }}</h3><p>{{ $isArabic ? 'مواعيد حسب دوام الطبيبة والحجوزات الفعلية، مع متابعة نوع ومدة الجلسة.' : 'Real availability based on doctor schedules, bookings, visit type, and duration.' }}</p></article>
                <article class="care-card"><span>02</span><div class="care-media"><img src="{{ asset('images/app-showcase/orders.png') }}" alt="{{ $isArabic ? 'شاشة متجر العناية' : 'Care store screen' }}" loading="lazy"></div><h3>{{ $isArabic ? 'متجر العناية' : 'Care store' }}</h3><p>{{ $isArabic ? 'منتجات مرتبطة بالمشكلات والتصنيفات والعروض التي تديرها العيادة.' : 'Products connected to concerns, categories, and clinic-managed offers.' }}</p></article>
                <article class="care-card"><span>03</span><div class="care-media"><img src="{{ asset('images/app-showcase/challenges.png') }}" alt="{{ $isArabic ? 'شاشة المحادثة والمتابعة' : 'Chat and follow-up screen' }}" loading="lazy"></div><h3>{{ $isArabic ? 'المحادثة والمتابعة' : 'Chat & follow-up' }}</h3><p>{{ $isArabic ? 'تواصل مباشر مع فريق العيادة ومتابعة الطلبات والإشعارات من مكان واحد.' : 'Direct clinic chat, order tracking, and notifications in one place.' }}</p></article>
            </div>
        </section>

        <section class="app-showcase" id="app">
            <div class="container showcase-grid">
                <div class="showcase-copy scroll-reveal">
                    <span class="section-kicker">{{ $isArabic ? 'تطبيق واحد، رحلة كاملة' : 'ONE APP, ONE JOURNEY' }}</span>
                    <h2>{{ $isArabic ? 'من الحجز إلى المتابعة، كل شيء قريب منك.' : 'From booking to follow-up, everything stays close.' }}</h2>
                    <p>{{ $isArabic ? 'اكتشفي المنتجات، احجزي موعدك، تابعي طلباتك وتواصلي مع العيادة من تجربة واحدة واضحة.' : 'Discover products, book appointments, follow orders, and reach the clinic through one clear experience.' }}</p>
                    <div class="showcase-tabs" role="tablist" aria-label="{{ $isArabic ? 'شاشات التطبيق' : 'App screens' }}">
                        <button class="showcase-tab is-active" type="button" data-screen="clinic" role="tab" aria-selected="true">{{ $isArabic ? 'العيادة' : 'Clinic' }}</button>
                        <button class="showcase-tab" type="button" data-screen="appointments" role="tab" aria-selected="false">{{ $isArabic ? 'المواعيد' : 'Appointments' }}</button>
                        <button class="showcase-tab" type="button" data-screen="orders" role="tab" aria-selected="false">{{ $isArabic ? 'الطلبات' : 'Orders' }}</button>
                        <button class="showcase-tab" type="button" data-screen="challenges" role="tab" aria-selected="false">{{ $isArabic ? 'التحديات' : 'Challenges' }}</button>
                    </div>
                    <div class="showcase-detail" aria-live="polite">
                        <strong data-showcase-title>{{ $isArabic ? 'كل خدمات العيادة في مكان واحد' : 'All clinic services in one place' }}</strong>
                        <span data-showcase-description>{{ $isArabic ? 'حجز، متابعة، محادثة وتحديات مصممة حول رحلتك.' : 'Booking, follow-up, chat, and challenges built around your journey.' }}</span>
                    </div>
                </div>
                <div class="showcase-device scroll-reveal">
                    <div class="showcase-glow"></div>
                    <div class="device-shell"><img data-showcase-image src="{{ asset('images/app-showcase/clinic.png') }}" alt="{{ $isArabic ? 'شاشة العيادة في تطبيق Hanova' : 'Hanova clinic screen' }}"></div>
                    <span class="device-chip chip-one">{{ $isArabic ? 'متابعة مباشرة' : 'Live follow-up' }}</span>
                    <span class="device-chip chip-two">{{ $isArabic ? 'بيانات متزامنة' : 'Always in sync' }}</span>
                </div>
            </div>
        </section>

        <section class="concerns-section" id="experience">
            <div class="container concerns-inner">
                <div>
                    <span class="section-kicker">{{ $isArabic ? 'مصمم لاحتياجك' : 'BUILT AROUND YOU' }}</span>
                    <h2>{{ $isArabic ? 'ابدئي من المشكلة، وليس من اسم المنتج.' : 'Start with the concern, not the product name.' }}</h2>
                </div>
                <div class="concern-cloud">
                    @forelse($concerns as $index => $concern)
                        <span class="{{ $index % 4 === 0 ? 'accent' : '' }}">{{ $concernName($concern) }}</span>
                    @empty
                        <span class="accent">{{ $isArabic ? 'العناية بالبشرة' : 'Skin care' }}</span>
                    @endforelse
                </div>
            </div>
        </section>

        <section class="section container" id="products">
            <div class="section-heading split-heading">
                <div><span>{{ $isArabic ? 'مختارات Hanova' : 'HANOVA EDIT' }}</span><h2>{{ $isArabic ? 'منتجات العناية المتاحة.' : 'Care products available now.' }}</h2></div>
                <p>{{ $isArabic ? 'هذه البيانات تأتي مباشرة من الداشبورد نفسه.' : 'This catalog is loaded directly from the same dashboard data.' }}</p>
            </div>
            @if($concerns->isNotEmpty())
                <div class="product-filters" aria-label="{{ $isArabic ? 'تصفية المنتجات' : 'Filter products' }}">
                    <button class="product-filter is-active" type="button" data-filter="all">{{ $isArabic ? 'الكل' : 'All' }}</button>
                    @foreach($concerns->take(5) as $concern)<button class="product-filter" type="button" data-filter="concern-{{ $concern->id }}">{{ $concernName($concern) }}</button>@endforeach
                </div>
            @endif
            <div class="product-grid" data-product-grid>
                @forelse($products as $product)
                    <article class="product-card scroll-reveal" data-concerns="{{ $product->concerns->map(fn ($concern) => 'concern-'.$concern->id)->implode(' ') }}">
                        <div class="product-image">
                            @if($product->image)
                                <img loading="lazy" src="{{ '/storage/' . ltrim($product->image, '/') }}" alt="{{ $productName($product) }}">
                            @else
                                <span class="product-fallback">H</span>
                            @endif
                            @if($product->concerns->isNotEmpty())<small>{{ $concernName($product->concerns->first()) }}</small>@endif
                        </div>
                        <div class="product-copy">
                            <h3>{{ $productName($product) }}</h3>
                            <p>{{ \Illuminate\Support\Str::limit($productDescription($product) ?: ($isArabic ? 'منتج عناية مختار من Hanova.' : 'A care product selected by Hanova.'), 88) }}</p>
                            <strong>${{ number_format($product->price, 2) }}</strong>
                        </div>
                    </article>
                @empty
                    <div class="catalog-empty">{{ $isArabic ? 'سيتم عرض المنتجات هنا فور إضافتها من الداشبورد.' : 'Products will appear here as soon as they are added in the dashboard.' }}</div>
                @endforelse
            </div>
        </section>

        <section class="journal-section container" id="journal">
            <div class="journal-card scroll-reveal">
                <div><span class="section-kicker">HANOVA JOURNAL</span><h2>{{ $isArabic ? 'مساحة معرفة تنمو معك.' : 'A knowledge space that grows with you.' }}</h2><p>{{ $isArabic ? 'مقالات موثوقة من العيادة عن البشرة، العناية، الجلسات واختيار المنتجات.' : 'Trusted clinic articles about skin, care, treatments, and choosing products.' }}</p><a class="journal-link" href="{{ route('articles.index') }}">{{ $isArabic ? 'عرض كل المقالات' : 'View all articles' }} ←</a></div>
                <div class="journal-preview">@forelse($articles as $article)<a href="{{ route('articles.show', $article) }}"><span>{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span><strong>{{ $isArabic ? $article->title_ar : $article->title_en }}</strong></a>@empty<article><span>01</span><strong>{{ $isArabic ? 'أضيفي أول مقال من لوحة الإدارة' : 'Add your first article from the dashboard' }}</strong></article>@endforelse</div>
            </div>
        </section>

        <section class="final-cta container">
            <div><span>HANOVA</span><h2>{{ $isArabic ? 'إدارة واضحة. تجربة أهدأ. عناية أقرب.' : 'Clear management. Calmer experience. Closer care.' }}</h2></div>
            <a class="button button-light" href="{{ auth()->check() ? route('admin.dashboard') : route('admin.login') }}">{{ $isArabic ? 'فتح لوحة الإدارة' : 'Open dashboard' }} <span>↗</span></a>
        </section>
    </main>

    <footer class="site-footer">
        <div class="container">
            <div class="brand footer-brand"><span class="brand-mark"><img src="{{ asset('images/hanova-mark.svg') }}" alt="" width="28" height="28"></span><span><strong>Hanova</strong><small>Beauty · Clinic · Care</small></span></div>
            <p>© {{ date('Y') }} Hanova. {{ $isArabic ? 'جميع الحقوق محفوظة.' : 'All rights reserved.' }}</p>
        </div>
    </footer>
</body>
</html>
