import { animate, inView, scroll, stagger } from 'motion';

const EDITORIAL_EASE = [0.22, 1, 0.36, 1];
const SPRING_SNAP = { type: 'spring', stiffness: 360, damping: 28, mass: 0.85 };

export function initLandingMotion() {
    const landingRoot = document.querySelector('[data-rinciin-landing]');
    if (!landingRoot) {
        return;
    }

    const reducedMotion = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;

    function formatCountValue(rawVal, el) {
        const prefix = el.getAttribute('data-fm-prefix') || '';
        const suffix = el.getAttribute('data-fm-suffix') || '';
        const rounded = Math.round(rawVal);
        return `${prefix}${rounded.toLocaleString('id-ID')}${suffix}`;
    }

    window.rinciinAnimatePhoneScreen = (containerEl) => {
        if (!containerEl) {
            return;
        }
        const items = containerEl.querySelectorAll('[data-fm-phone-item]');
        const counters = containerEl.querySelectorAll('[data-fm-count]');
        const bars = containerEl.querySelectorAll('[data-fm-bar]');

        if (reducedMotion) {
            items.forEach((item) => {
                item.style.opacity = '1';
                item.style.transform = 'none';
            });
            counters.forEach((c) => {
                const target = parseInt(c.getAttribute('data-fm-count') || '0', 10) || 0;
                c.textContent = formatCountValue(target, c);
            });
            return;
        }

        if (items.length > 0) {
            animate(
                items,
                { opacity: [0.35, 1], y: [10, 0] },
                {
                    duration: 0.35,
                    ease: EDITORIAL_EASE,
                    delay: stagger(0.04),
                },
            );
        }

        bars.forEach((bar) => {
            const targetW = bar.getAttribute('data-fm-bar') || '100%';
            animate(bar, { width: ['0%', targetW] }, { duration: 0.55, ease: EDITORIAL_EASE });
        });

        counters.forEach((el) => {
            const target = parseInt(el.getAttribute('data-fm-count') || '0', 10) || 0;
            const start = Math.round(target * 0.65);
            animate(start, target, {
                duration: 0.48,
                ease: EDITORIAL_EASE,
                onUpdate: (latest) => {
                    el.textContent = formatCountValue(latest, el);
                },
            });
        });
    };

    window.rinciinAnimateSwap = (el, direction = 1) => {
        if (!el || reducedMotion) {
            return;
        }
        animate(
            el,
            { opacity: [0.2, 1], y: [10 * direction, 0] },
            { duration: 0.28, ease: EDITORIAL_EASE },
        );
    };

    window.rinciinPulseEl = (el) => {
        if (!el || reducedMotion) {
            return;
        }
        animate(el, { scale: [0.97, 1] }, { duration: 0.2, ease: EDITORIAL_EASE });
    };

    window.rinciinSpringThumb = (thumbEl, offsetPx) => {
        if (!thumbEl) {
            return;
        }
        if (reducedMotion) {
            thumbEl.style.transform = `translateX(${offsetPx}px)`;
            return;
        }
        animate(thumbEl, { x: offsetPx }, SPRING_SNAP);
    };

    initHeaderBorder(landingRoot);

    if (reducedMotion) {
        landingRoot.querySelectorAll('[data-fm-reveal], [data-fm-hero-item], [data-fm-hero-phone], [data-fm-stagger-item]')
            .forEach((node) => {
                node.style.opacity = '1';
                node.style.transform = 'none';
            });
        return;
    }

    document.documentElement.classList.add('fm-landing-ready');

    // Calm, grounded hero mount (always visible on first paint, subtle rise only)
    const heroItems = landingRoot.querySelectorAll('[data-fm-hero-item]');
    if (heroItems.length > 0) {
        animate(
            heroItems,
            { y: [10, 0] },
            {
                duration: 0.36,
                ease: EDITORIAL_EASE,
                delay: stagger(0.04),
            },
        );
    }

    const heroPhone = landingRoot.querySelector('[data-fm-hero-phone]');
    if (heroPhone) {
        animate(
            heroPhone,
            { y: [14, 0] },
            { duration: 0.42, ease: EDITORIAL_EASE, delay: 0.05 },
        );
    }

    // Subtle scroll reveal for lower sections
    landingRoot.querySelectorAll('[data-fm-reveal]').forEach((el) => {
        inView(
            el,
            () => {
                if (el.dataset.fmRevealed === '1') {
                    return;
                }
                el.dataset.fmRevealed = '1';
                animate(
                    el,
                    { opacity: [0, 1], y: [18, 0] },
                    { duration: 0.48, ease: EDITORIAL_EASE },
                );
            },
            { amount: 0.06, margin: '0px 0px -20px 0px' },
        );
    });

    landingRoot.querySelectorAll('[data-fm-stagger-group]').forEach((group) => {
        const children = group.querySelectorAll('[data-fm-stagger-item]');
        if (children.length === 0) {
            return;
        }
        inView(
            group,
            () => {
                if (group.dataset.fmRevealed === '1') {
                    return;
                }
                group.dataset.fmRevealed = '1';
                animate(
                    children,
                    { opacity: [0, 1], y: [16, 0] },
                    { duration: 0.44, ease: EDITORIAL_EASE, delay: stagger(0.06) },
                );
            },
            { amount: 0.06, margin: '0px 0px -20px 0px' },
        );
    });

    // Subtle laptop frame settle on scroll
    const laptopSection = landingRoot.querySelector('#showcase-laptop');
    const laptopFrame = landingRoot.querySelector('[data-fm-laptop-frame]');
    if (laptopSection && laptopFrame && window.innerWidth >= 768) {
        scroll(
            animate(laptopFrame, { y: [18, 0], opacity: [0.85, 1] }, { ease: 'linear' }),
            { target: laptopSection, offset: ['start end', 'center center'] },
        );
    }

    // Trigger inner HP screen transition once visible
    const mobileShowcase = landingRoot.querySelector('#showcase-mobile');
    if (mobileShowcase) {
        inView(
            mobileShowcase,
            () => {
                if (mobileShowcase.dataset.fmInit === '1') {
                    return;
                }
                mobileShowcase.dataset.fmInit = '1';
                const screenContainer = mobileShowcase.querySelector('[data-fm-iphone-active]');
                window.rinciinAnimatePhoneScreen(screenContainer);
            },
            { amount: 0.14 },
        );
    }
}

function initHeaderBorder(landingRoot) {
    const navbar = landingRoot.querySelector('[data-fm-navbar]');
    if (!navbar) {
        return;
    }
    const updateNav = () => {
        navbar.classList.toggle('is-scrolled', window.scrollY > 10);
    };
    updateNav();
    window.addEventListener('scroll', updateNav, { passive: true });
}
