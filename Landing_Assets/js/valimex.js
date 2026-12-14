const landingHome = document.querySelector('.landing-home');
const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
const trackingForm = landingHome?.querySelector('.tracking-panel');

if (trackingForm) {
    const trackingInput = trackingForm.elements.tracking;
    const feedback = document.getElementById('tracking-feedback');
    const pulse = trackingForm.querySelector('.tracking-pulse');
    let pulseAnimation;
    reducedMotion.addEventListener('change', ({ matches }) => {
        if (matches) pulseAnimation?.cancel();
    });

    trackingForm.addEventListener('submit', (event) => {
        event.preventDefault();

        const reference = trackingInput.value.trim();
        const invalid = !/[\p{L}\p{N}]/u.test(reference) || /\p{C}/u.test(reference) || [...reference].length > 100;
        feedback.textContent = invalid ? trackingForm.dataset.invalid : trackingForm.dataset.unavailable;
        feedback.toggleAttribute('data-error', invalid);
        trackingInput.setAttribute('aria-invalid', String(invalid));

        if (!reducedMotion.matches && pulse?.animate) {
            pulseAnimation?.cancel();
            pulseAnimation = pulse.animate([
                { opacity: .85, transform: 'scale(1)' },
                { opacity: 0, transform: 'scale(1.014)' },
            ], { duration: 540, easing: 'ease-out' });
        }

        if (invalid) trackingInput.focus();
    });

    trackingInput.addEventListener('input', () => {
        feedback.textContent = '';
        feedback.removeAttribute('data-error');
        trackingInput.removeAttribute('aria-invalid');
    });
}

const headerMenus = [...(landingHome?.querySelectorAll('.header-actions > details') ?? [])];

if (headerMenus.length) {
    document.addEventListener('click', (event) => {
        for (const menu of headerMenus) {
            if (!menu.contains(event.target) || event.target.closest('a')) menu.open = false;
        }
    });

    document.addEventListener('focusin', (event) => {
        for (const menu of headerMenus) {
            if (!menu.contains(event.target)) menu.open = false;
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') return;
        const openMenu = headerMenus.find((menu) => menu.open);
        if (!openMenu) return;
        openMenu.open = false;
        openMenu.querySelector('summary').focus();
    });
}

if (landingHome) {
    const sectionLinks = landingHome.querySelectorAll('.site-header nav a[href^="#"], .footer-links a[href^="#"]');
    const updateSectionLinks = () => {
        sectionLinks.forEach((link) => {
            if (link.hash === location.hash) link.setAttribute('aria-current', 'location');
            else link.removeAttribute('aria-current');
        });
    };
    updateSectionLinks();
    window.addEventListener('hashchange', updateSectionLinks);

    if ('IntersectionObserver' in window && !reducedMotion.matches) {
        const heroZone = landingHome.querySelector('.hero-zone');
        const reveal = new IntersectionObserver((entries) => {
            for (const entry of entries) {
                if (entry.target === heroZone) {
                    heroZone.toggleAttribute('data-out-of-view', !entry.isIntersecting);
                    continue;
                }
                if (!entry.isIntersecting) continue;
                entry.target.classList.add('landing-rise');
                reveal.unobserve(entry.target);
            }
        }, { threshold: .12 });

        landingHome.querySelectorAll('.service-list li, .process-section h2, .process-list li, .feature, .partner-card, .faq-list')
            .forEach((element) => reveal.observe(element));
        if (heroZone) reveal.observe(heroZone);
    }
}
