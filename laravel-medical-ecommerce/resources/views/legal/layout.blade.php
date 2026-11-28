<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#a24a63">
    <meta name="robots" content="index,follow">
    <title>@yield('title') | Hanova</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/hanova-mark.svg') }}">
    <style>
        :root { color-scheme: light; --brand:#a24a63; --brand-dark:#7e334a; --ink:#2d2527; --muted:#6f6467; --line:#eadde1; --soft:#fff7f9; }
        * { box-sizing:border-box; }
        body { margin:0; background:#fffaf9; color:var(--ink); font-family:Tahoma, Arial, sans-serif; line-height:1.8; }
        a { color:var(--brand-dark); }
        .shell { width:min(980px, calc(100% - 32px)); margin:0 auto; }
        header { border-bottom:1px solid var(--line); background:rgba(255,255,255,.94); }
        .header-inner { min-height:76px; display:flex; align-items:center; justify-content:space-between; gap:20px; }
        .brand { display:flex; align-items:center; gap:12px; text-decoration:none; color:var(--ink); }
        .brand img { width:42px; height:42px; padding:8px; border-radius:14px; background:#f7e5eb; }
        .brand strong { display:block; font-size:1.25rem; }
        .brand small { display:block; color:var(--muted); letter-spacing:.08em; }
        .header-actions { display:flex; align-items:center; gap:10px; }
        .home-link,.language-toggle { color:var(--brand-dark); font:inherit; text-decoration:none; border:1px solid var(--line); border-radius:999px; padding:8px 16px; background:#fff; cursor:pointer; }
        .language-toggle { min-width:92px; font-weight:700; }
        main { padding:48px 0 64px; }
        .hero { padding:34px; border-radius:28px; background:linear-gradient(135deg,#a24a63,#d77f98); color:#fff; box-shadow:0 18px 45px rgba(126,51,74,.16); }
        .hero h1 { margin:0 0 8px; font-size:clamp(2rem,5vw,3.2rem); line-height:1.25; }
        .hero p { margin:0; opacity:.92; }
        .content { margin-top:24px; padding:34px; border:1px solid var(--line); border-radius:24px; background:#fff; }
        h2 { margin:34px 0 10px; color:var(--brand-dark); font-size:1.35rem; }
        h2:first-child { margin-top:0; }
        ul, ol { padding-inline-start:24px; }
        .note { margin:24px 0; padding:18px 20px; border-inline-start:4px solid var(--brand); border-radius:14px; background:var(--soft); }
        [data-language] { direction:ltr; text-align:left; }
        [data-language="ar"] { direction:rtl; text-align:right; }
        [data-language][hidden] { display:none !important; }
        .contact-card { display:grid; gap:8px; margin-top:20px; padding:20px; border-radius:16px; background:var(--soft); }
        footer { padding:26px 0 40px; color:var(--muted); text-align:center; }
        @media (max-width:640px) { .hero,.content { padding:24px 20px; border-radius:20px; } .header-inner { min-height:68px; } .home-link { display:none; } }
    </style>
</head>
<body>
<header>
    <div class="shell header-inner">
        <a class="brand" href="{{ route('site.home') }}">
            <img src="{{ asset('images/hanova-mark.svg') }}" alt="">
            <span><strong>Hanova</strong><small>BEAUTY · CLINIC · CARE</small></span>
        </a>
        <div class="header-actions">
            <a class="home-link" href="{{ route('site.home') }}" data-home-link>Back to home</a>
            <button class="language-toggle" type="button" data-language-toggle aria-label="Switch language">العربية</button>
        </div>
    </div>
</header>
<main class="shell">
    @yield('content')
</main>
<footer class="shell">© {{ date('Y') }} Hanova. <span data-footer-text>All rights reserved.</span></footer>
<script>
    (() => {
        const storedLanguage = localStorage.getItem('hanova-legal-language');
        let language = storedLanguage === 'ar' ? 'ar' : 'en';
        const applyLanguage = () => {
            document.documentElement.lang = language;
            document.documentElement.dir = language === 'ar' ? 'rtl' : 'ltr';
            document.querySelectorAll('[data-language]').forEach((element) => {
                element.hidden = element.dataset.language !== language;
            });
            document.querySelector('[data-language-toggle]').textContent = language === 'ar' ? 'English' : 'العربية';
            document.querySelector('[data-home-link]').textContent = language === 'ar' ? 'العودة للرئيسية' : 'Back to home';
            document.querySelector('[data-footer-text]').textContent = language === 'ar' ? 'جميع الحقوق محفوظة.' : 'All rights reserved.';
        };
        document.querySelector('[data-language-toggle]').addEventListener('click', () => {
            language = language === 'en' ? 'ar' : 'en';
            localStorage.setItem('hanova-legal-language', language);
            applyLanguage();
        });
        applyLanguage();
    })();
</script>
</body>
</html>
