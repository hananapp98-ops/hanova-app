document.addEventListener('DOMContentLoaded', () => {
    const toggle = document.querySelector('.menu-toggle');
    const mobileNav = document.querySelector('.mobile-nav');

    toggle?.addEventListener('click', () => {
        const open = toggle.getAttribute('aria-expanded') !== 'true';
        toggle.setAttribute('aria-expanded', String(open));
        mobileNav?.classList.toggle('is-open', open);
    });

    mobileNav?.querySelectorAll('a').forEach((link) => link.addEventListener('click', () => {
        toggle?.setAttribute('aria-expanded', 'false');
        mobileNav.classList.remove('is-open');
    }));

    const revealItems = document.querySelectorAll('.scroll-reveal');
    if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;
                entry.target.classList.add('is-visible');
                observer.unobserve(entry.target);
            });
        }, { threshold: 0.12 });
        revealItems.forEach((item) => observer.observe(item));
    } else {
        revealItems.forEach((item) => item.classList.add('is-visible'));
    }

    const screenContent = {
        clinic: {
            image: '/images/app-showcase/clinic.jpg',
            ar: ['كل خدمات العناية في مكان واحد', 'حجز جلسات العناية، محادثة وتحديات مصممة حول تجربتك.'],
            en: ['All care services in one place', 'Care-session booking, chat, and challenges built around your experience.'],
        },
        appointments: {
            image: '/images/app-showcase/appointments.jpg',
            ar: ['مواعيد فعلية بلا تخمين', 'اختاري نوع الاستشارة وشاهدي الأوقات المتاحة مباشرة.'],
            en: ['Real availability, no guessing', 'Choose the consultation type and see live available times.'],
        },
        orders: {
            image: '/images/app-showcase/orders.jpg',
            ar: ['طلبات أسهل في المتابعة', 'تفاصيل أخف، حالات واضحة وكل طلب في مكانه.'],
            en: ['Orders that are easier to follow', 'Lighter details, clear statuses, and every order in its place.'],
        },
        challenges: {
            image: '/images/app-showcase/challenges.jpg',
            ar: ['عناية تتحول إلى عادة', 'مهام أسبوعية، متابعة ومحادثة جماعية داعمة.'],
            en: ['Care that becomes a habit', 'Weekly tasks, progress tracking, and supportive group chat.'],
        },
    };

    const shell = document.querySelector('.device-shell');
    const showcaseImage = document.querySelector('[data-showcase-image]');
    const showcaseTitle = document.querySelector('[data-showcase-title]');
    const showcaseDescription = document.querySelector('[data-showcase-description]');
    const language = document.documentElement.lang === 'en' ? 'en' : 'ar';

    document.querySelectorAll('.showcase-tab').forEach((tab) => tab.addEventListener('click', () => {
        const content = screenContent[tab.dataset.screen];
        if (!content || !showcaseImage) return;
        document.querySelectorAll('.showcase-tab').forEach((item) => {
            const active = item === tab;
            item.classList.toggle('is-active', active);
            item.setAttribute('aria-selected', String(active));
        });
        shell?.classList.add('is-changing');
        window.setTimeout(() => {
            showcaseImage.src = content.image;
            showcaseImage.alt = content[language][0];
            showcaseTitle.textContent = content[language][0];
            showcaseDescription.textContent = content[language][1];
            shell?.classList.remove('is-changing');
        }, 160);
    }));

    document.querySelectorAll('.product-filter').forEach((button) => button.addEventListener('click', () => {
        const filter = button.dataset.filter;
        document.querySelectorAll('.product-filter').forEach((item) => item.classList.toggle('is-active', item === button));
        document.querySelectorAll('[data-concerns]').forEach((card) => {
            card.hidden = filter !== 'all' && !card.dataset.concerns.split(' ').includes(filter);
        });
    }));
});
