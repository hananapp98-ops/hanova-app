<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#a24a63">
    <meta name="description" content="Hanova beauty and personal care, products, bookings, challenges, and connected shopping.">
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
                <span><strong>Hanova</strong><small>Beauty · Care · Store</small></span>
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
                <p>{{ $isArabic ? 'تجربة واحدة تجمع جلسات الجمال والعناية غير الطبية، الحجوزات، التحديات، ومنتجات العناية المختارة لتكون رحلتك أوضح وأسهل.' : 'One experience for non-medical beauty and personal-care sessions, bookings, challenges, and selected care products.' }}</p>
                <div class="hero-actions">
                    <a class="button button-primary" href="#products">{{ $isArabic ? 'اكتشفي المنتجات' : 'Explore products' }}</a>
                    <a class="button button-ghost" href="#care">{{ $isArabic ? 'كيف تعمل Hanova؟' : 'How Hanova works' }}</a>
                </div>
                <div class="hero-metrics" aria-label="Platform metrics">
                    <span><strong>{{ $productCount }}+</strong>{{ $isArabic ? 'منتج عناية' : 'care products' }}</span>
                    <span><strong>{{ $concernCount }}+</strong>{{ $isArabic ? 'مجال اهتمام' : 'care concerns' }}</span>
                    <span><strong>1</strong>{{ $isArabic ? 'حساب موحّد للعناية' : 'connected care profile' }}</span>
                </div>
            </div>

            <div class="hero-stage reveal reveal-delay">
                <div class="stage-orbit orbit-one"></div>
                <div class="stage-orbit orbit-two"></div>
                <div class="hero-phone hero-phone-main"><img src="{{ asset('images/app-showcase/clinic.jpg') }}" alt="{{ $isArabic ? 'الصفحة الرئيسية في تطبيق Hanova' : 'Hanova app home screen' }}"></div>
                <div class="hero-phone hero-phone-left"><img src="{{ asset('images/app-showcase/appointments.jpg') }}" alt="{{ $isArabic ? 'شاشة رحلة العناية' : 'Care journey screen' }}"></div>
                <div class="hero-phone hero-phone-right"><img src="{{ asset('images/app-showcase/orders.jpg') }}" alt="{{ $isArabic ? 'شاشة سلة المشتريات' : 'Shopping cart screen' }}"></div>
                <div class="floating-note note-top"><span>✓</span>{{ $isArabic ? 'حجز مباشر من التطبيق' : 'Book directly in the app' }}</div>
                <div class="floating-note note-bottom"><span>✦</span>{{ $isArabic ? 'العناية والمتجر معك' : 'Care and store with you' }}</div>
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
                <p>{{ $isArabic ? 'اكتشفي المنتجات، احجزي جلسات العناية، تابعي طلباتك وتواصلي مع فريق Hanova ضمن تجربة واحدة.' : 'Discover products, book care sessions, follow orders, and connect with the Hanova team in one experience.' }}</p>
            </div>
            <div class="care-grid">
                <article class="care-card featured"><span>01</span><div class="care-media"><img src="{{ asset('images/app-showcase/appointments.jpg') }}" alt="{{ $isArabic ? 'شاشة حجز جلسة عناية' : 'Care-session booking screen' }}" loading="lazy"></div><h3>{{ $isArabic ? 'جلسات العناية والحجوزات' : 'Care sessions & bookings' }}</h3><p>{{ $isArabic ? 'أوقات متاحة للحجز مع اختيار مجال العناية ونوع الجلسة ومدتها.' : 'Available booking times with care area, session type, and duration.' }}</p></article>
                <article class="care-card"><span>02</span><div class="care-media"><img src="{{ asset('images/app-showcase/orders.jpg') }}" alt="{{ $isArabic ? 'شاشة متجر العناية' : 'Care store screen' }}" loading="lazy"></div><h3>{{ $isArabic ? 'متجر العناية' : 'Care store' }}</h3><p>{{ $isArabic ? 'منتجات مرتبة حسب مجالات الاهتمام والتصنيفات والعروض المختارة.' : 'Products organised by care interests, categories, and selected offers.' }}</p></article>
                <article class="care-card"><span>03</span><div class="care-media"><img src="{{ asset('images/app-showcase/challenges.jpg') }}" alt="{{ $isArabic ? 'شاشة المحادثة والتحديات' : 'Chat and challenges screen' }}" loading="lazy"></div><h3>{{ $isArabic ? 'المحادثة والتحديات' : 'Chat & challenges' }}</h3><p>{{ $isArabic ? 'تواصل مباشر مع فريق Hanova ومتابعة التحديات والطلبات والإشعارات من مكان واحد.' : 'Direct Hanova team chat, challenges, order tracking, and notifications in one place.' }}</p></article>
            </div>
        </section>

        <section class="app-showcase" id="app">
            <div class="container showcase-grid">
                <div class="showcase-copy scroll-reveal">
                    <span class="section-kicker">{{ $isArabic ? 'تطبيق واحد، رحلة كاملة' : 'ONE APP, ONE JOURNEY' }}</span>
                    <h2>{{ $isArabic ? 'من الحجز إلى المتابعة، كل شيء قريب منك.' : 'From booking to follow-up, everything stays close.' }}</h2>
                    <p>{{ $isArabic ? 'اكتشفي المنتجات، احجزي جلسة عناية، تابعي طلباتك وتواصلي مع فريق Hanova من تجربة واحدة واضحة.' : 'Discover products, book care sessions, follow orders, and reach the Hanova team through one clear experience.' }}</p>
                    <div class="showcase-tabs" role="tablist" aria-label="{{ $isArabic ? 'شاشات التطبيق' : 'App screens' }}">
                        <button class="showcase-tab is-active" type="button" data-screen="clinic" role="tab" aria-selected="true">{{ $isArabic ? 'العناية' : 'Care' }}</button>
                        <button class="showcase-tab" type="button" data-screen="appointments" role="tab" aria-selected="false">{{ $isArabic ? 'المواعيد' : 'Appointments' }}</button>
                        <button class="showcase-tab" type="button" data-screen="orders" role="tab" aria-selected="false">{{ $isArabic ? 'الطلبات' : 'Orders' }}</button>
                        <button class="showcase-tab" type="button" data-screen="challenges" role="tab" aria-selected="false">{{ $isArabic ? 'التحديات' : 'Challenges' }}</button>
                    </div>
                    <div class="showcase-detail" aria-live="polite">
                        <strong data-showcase-title>{{ $isArabic ? 'كل خدمات العناية في مكان واحد' : 'All care services in one place' }}</strong>
                        <span data-showcase-description>{{ $isArabic ? 'حجز، متابعة، محادثة وتحديات مصممة حول رحلتك.' : 'Booking, follow-up, chat, and challenges built around your journey.' }}</span>
                    </div>
                </div>
                <div class="showcase-device scroll-reveal">
                    <div class="showcase-glow"></div>
                    <div class="device-shell"><img data-showcase-image src="{{ asset('images/app-showcase/clinic.jpg') }}" alt="{{ $isArabic ? 'شاشة العناية في تطبيق Hanova' : 'Hanova care screen' }}"></div>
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
                <div><span class="section-kicker">HANOVA JOURNAL</span><h2>{{ $isArabic ? 'مساحة معرفة تنمو معك.' : 'A knowledge space that grows with you.' }}</h2><p>{{ $isArabic ? 'مقالات من فريق Hanova عن روتين الجمال والعناية وتجارب المنتجات.' : 'Hanova articles about beauty routines, personal care, and product experiences.' }}</p><a class="journal-link" href="{{ route('articles.index') }}">{{ $isArabic ? 'عرض كل المقالات' : 'View all articles' }} ←</a></div>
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
            <div class="brand footer-brand"><span class="brand-mark"><img src="{{ asset('images/hanova-mark.svg') }}" alt="" width="28" height="28"></span><span><strong>Hanova</strong><small>Beauty · Care · Store</small></span></div>
            <p>© {{ date('Y') }} Hanova. {{ $isArabic ? 'جميع الحقوق محفوظة.' : 'All rights reserved.' }}</p>
        </div>
    </footer>
</body>
</html>
