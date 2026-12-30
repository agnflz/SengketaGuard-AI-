document.addEventListener('DOMContentLoaded', () => {
    if (typeof gsap === 'undefined') return;

    const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (prefersReduced) return;

    const hasScrollTrigger = typeof ScrollTrigger !== 'undefined';
    if (hasScrollTrigger) {
        gsap.registerPlugin(ScrollTrigger);
    }

    const ctx = gsap.context(() => {
        // 1. Hero entrance
        gsap.fromTo(
            '[data-hero-anim]',
            { y: 26, opacity: 0 },
            {
                y: 0,
                opacity: 1,
                duration: 0.75,
                stagger: 0.1,
                ease: 'power3.out',
                clearProps: 'transform,opacity'
            }
        );

        if (!hasScrollTrigger) return;

        // 2. Section headers
        gsap.utils.toArray('[data-reveal]').forEach((el) => {
            gsap.fromTo(
                el,
                { y: 24, opacity: 0 },
                {
                    y: 0,
                    opacity: 1,
                    duration: 0.65,
                    ease: 'power2.out',
                    clearProps: 'transform,opacity',
                    scrollTrigger: {
                        trigger: el,
                        start: 'top 86%',
                        once: true
                    }
                }
            );
        });

        // 3. Kartu Fitur stagger
        gsap.fromTo(
            '#fitur [data-card-anim]',
            { y: 34, opacity: 0, scale: 0.97 },
            {
                y: 0,
                opacity: 1,
                scale: 1,
                duration: 0.65,
                stagger: { amount: 0.35, from: 'start' },
                ease: 'power2.out',
                clearProps: 'transform,opacity',
                scrollTrigger: {
                    trigger: '#fitur .lp-grid-4',
                    start: 'top 82%',
                    once: true
                }
            }
        );

        // 4. Kartu Cara Kerja stagger
        gsap.fromTo(
            '#cara-kerja [data-step-anim]',
            { y: 34, opacity: 0, scale: 0.97 },
            {
                y: 0,
                opacity: 1,
                scale: 1,
                duration: 0.65,
                stagger: { amount: 0.35, from: 'start' },
                ease: 'power2.out',
                clearProps: 'transform,opacity',
                scrollTrigger: {
                    trigger: '#cara-kerja .lp-grid-4',
                    start: 'top 82%',
                    once: true
                }
            }
        );
    });

    // Pulihkan state saat kembali lewat tombol Back (bfcache)
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            gsap.set('[data-hero-anim]', { opacity: 1, y: 0, clearProps: 'transform,opacity' });
            if (hasScrollTrigger) {
                ScrollTrigger.refresh();
            }
        }
    });

    window.addEventListener('load', () => {
        if (hasScrollTrigger) {
            ScrollTrigger.refresh();
        }
    });
});
