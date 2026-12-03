import { animate, inView, scroll, stagger } from 'motion';

const EDITORIAL_EASE = [0.22, 1, 0.36, 1];
const SPRING_EDITORIAL = { type: 'spring', stiffness: 260, damping: 25, mass: 0.95 };
const SPRING_SNAP = { type: 'spring', stiffness: 360, damping: 26, mass: 0.85 };

export function initLandingMotion() {
    const landingRoot = document.querySelector('[data-rinciin-landing]');
    if (!landingRoot) {
        return;
    }

    const reducedMotion = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;
    const isFinePointer = window.matchMedia?.('(hover: hover) and (pointer: fine)').matches;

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
                { opacity: [0, 1], y: [18, 0], scale: [0.96, 1] },
                {
                    ...SPRING_EDITORIAL,
                    delay: stagger(0.055),
                },
            );
        }

        bars.forEach((bar) => {
            const targetW = bar.getAttribute('data-fm-bar') || '100%';
            animate(bar, { width: ['0%', targetW] }, { duration: 0.7, ease: EDITORIAL_EASE });
        });

        counters.forEach((el) => {
            const target = parseInt(el.getAttribute('data-fm-count') || '0', 10) || 0;
            const start = Math.round(target * 0.45);
            animate(start, target, {
                duration: 0.68,
                ease: [0.16, 1, 0.3, 1],
                onUpdate: (latest) => {
                    el.textContent = formatCountValue(latest, el);
                },
            });
        });

        const island = containerEl.closest('[data-fm-phone-bezel]')?.querySelector('[data-fm-island]');
        if (island) {
            animate(
                island,
                { scale: [1, 1.08, 1] },
                { duration: 0.48, ease: EDITORIAL_EASE },
            );
        }
    };

    window.rinciinAnimateSwap = (el, direction = 1) => {
        if (!el || reducedMotion) {
            return;
        }
        animate(
            el,
            { opacity: [0.15, 1], y: [14 * direction, 0], scale: [0.97, 1] },
            SPRING_SNAP,
        );
    };

    window.rinciinPulseEl = (el) => {
        if (!el || reducedMotion) {
            return;
        }
        animate(el, { scale: [0.95, 1.02, 1] }, { duration: 0.28, ease: EDITORIAL_EASE });
    };

    window.rinciinSpringThumb = (thumbEl, offsetPx) => {
        if (!thumbEl) {
            return;
        }
        if (reducedMotion) {
            thumbEl.style.transform = `translateX(${offsetPx}px)`;
            return;
        }
        animate(thumbEl, { x: offsetPx }, { type: 'spring', stiffness: 420, damping: 32 });
    };

    initFloatingNavbar(landingRoot);

    if (reducedMotion) {
        landingRoot.querySelectorAll('[data-fm-reveal], [data-fm-hero-item], [data-fm-hero-phone], [data-fm-stagger-item], [data-fm-popout]')
            .forEach((node) => {
                node.style.opacity = '1';
                node.style.transform = 'none';
            });
        return;
    }

    document.documentElement.classList.add('fm-landing-ready');

    const progressEl = landingRoot.querySelector('[data-fm-progress]');
    if (progressEl) {
        scroll(animate(progressEl, { scaleX: [0, 1] }, { ease: 'linear' }));
    }

    // Hero mount choreography
    const heroItems = landingRoot.querySelectorAll('[data-fm-hero-item]');
    if (heroItems.length > 0) {
        animate(
            heroItems,
            { opacity: [0, 1], y: [24, 0] },
            {
                ...SPRING_EDITORIAL,
                delay: stagger(0.08, { startDelay: 0.05 }),
            },
        );
    }

    const heroPhone = landingRoot.querySelector('[data-fm-hero-phone]');
    if (heroPhone) {
        animate(
            heroPhone,
            { opacity: [0, 1], y: [42, 0], scale: [0.94, 1] },
            { ...SPRING_EDITORIAL, delay: 0.12 },
        ).then(() => {
            const floatLoop = animate(
                heroPhone,
                { y: [0, -6, 0] },
                { duration: 6.0, repeat: Infinity, ease: 'easeInOut' },
            );
            heroPhone.addEventListener('pointerenter', () => floatLoop?.pause());
            heroPhone.addEventListener('pointerleave', () => floatLoop?.play());
        });
    }

    // Intentional Pop-Out Glass Card (single clean pop + gentle levitation)
    landingRoot.querySelectorAll('[data-fm-popout]').forEach((card, idx) => {
        const dir = card.getAttribute('data-fm-popout') || 'right';
        const fromX = dir === 'left' ? 40 : -40;
        const isHeroFloat = card.closest('#demo-hitung-cepat') !== null;

        const runPop = () => {
            if (card.dataset.fmPopped === '1') {
                return;
            }
            card.dataset.fmPopped = '1';
            animate(
                card,
                { opacity: [0, 1], x: [fromX, 0], y: [14, 0], scale: [0.85, 1] },
                {
                    ...SPRING_SNAP,
                    delay: isHeroFloat ? 0.36 + idx * 0.12 : 0.2 + idx * 0.1,
                },
            ).then(() => {
                animate(
                    card,
                    { y: idx % 2 === 0 ? [0, -6, 0] : [0, 6, 0] },
                    { duration: 5.0 + idx * 0.6, repeat: Infinity, ease: 'easeInOut' },
                );
            });
        };

        if (isHeroFloat) {
            runPop();
        } else {
            inView(card, runPop, { amount: 0.08, margin: '0px 0px -20px 0px' });
        }
    });

    // Parallax watermark & hero depth scrub
    const heroSection = landingRoot.querySelector('#demo-hitung-cepat');
    const watermark = landingRoot.querySelector('[data-fm-watermark]');
    if (heroSection && watermark) {
        scroll(
            animate(watermark, { y: [0, 76], scale: [1, 1.04] }, { ease: 'linear' }),
            { target: heroSection, offset: ['start start', 'end start'] },
        );
    }

    const heroParallaxPhone = landingRoot.querySelector('[data-fm-hero-parallax]');
    if (heroSection && heroParallaxPhone && window.innerWidth >= 1024) {
        scroll(
            animate(heroParallaxPhone, { y: [0, -24] }, { ease: 'linear' }),
            { target: heroSection, offset: ['start start', 'end start'] },
        );
    }

    // 3D Perspective Laptop Unfold on Scroll
    const laptopSection = landingRoot.querySelector('#showcase-laptop');
    const laptopFrame = landingRoot.querySelector('[data-fm-laptop-frame]');
    if (laptopSection && laptopFrame && window.innerWidth >= 768) {
        scroll(
            animate(
                laptopFrame,
                { rotateX: [9, 0], scale: [0.95, 1], y: [24, 0] },
                { ease: 'linear' },
            ),
            { target: laptopSection, offset: ['start end', 'center center'] },
        );
    }

    // Viewport single reveals
    landingRoot.querySelectorAll('[data-fm-reveal]').forEach((el) => {
        const delayVal = parseFloat(el.getAttribute('data-fm-delay') || '0') || 0;
        const yFrom = parseFloat(el.getAttribute('data-fm-y') || '24') || 24;

        inView(
            el,
            () => {
                if (el.dataset.fmRevealed === '1') {
                    return;
                }
                el.dataset.fmRevealed = '1';
                animate(
                    el,
                    { opacity: [0, 1], y: [yFrom, 0], scale: [0.98, 1] },
                    { ...SPRING_EDITORIAL, delay: delayVal },
                );
            },
            { amount: 0.06, margin: '0px 0px -24px 0px' },
        );
    });

    // Stagger groups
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
                    { opacity: [0, 1], y: [24, 0], scale: [0.97, 1] },
                    { ...SPRING_EDITORIAL, delay: stagger(0.08) },
                );
            },
            { amount: 0.06, margin: '0px 0px -24px 0px' },
        );
    });

    // Trigger inner HP card animation on entering mobile showcase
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
            { amount: 0.12 },
        );
    }

    if (isFinePointer) {
        initPointerEffects(landingRoot);
    }
}

function initFloatingNavbar(landingRoot) {
    const navbar = landingRoot.querySelector('[data-fm-navbar]');
    if (!navbar) {
        return;
    }

    const updateNav = () => {
        navbar.classList.toggle('is-scrolled', window.scrollY > 40);
    };

    updateNav();
    window.addEventListener('scroll', updateNav, { passive: true });
}

function initPointerEffects(landingRoot) {
    landingRoot.querySelectorAll('[data-fm-tilt]').forEach((el) => {
        const strength = parseFloat(el.getAttribute('data-fm-tilt') || '3.5') || 3.5;

        el.addEventListener('pointermove', (e) => {
            const rect = el.getBoundingClientRect();
            const px = (e.clientX - rect.left) / rect.width - 0.5;
            const py = (e.clientY - rect.top) / rect.height - 0.5;
            animate(
                el,
                { rotateY: px * strength * 2, rotateX: -py * strength * 2 },
                { duration: 0.25, ease: 'easeOut' },
            );
        });

        el.addEventListener('pointerleave', () => {
            animate(el, { rotateX: 0, rotateY: 0 }, SPRING_EDITORIAL);
        });
    });

    landingRoot.querySelectorAll('[data-fm-spotlight]').forEach((card) => {
        card.addEventListener('pointermove', (e) => {
            const rect = card.getBoundingClientRect();
            card.style.setProperty('--mx', `${e.clientX - rect.left}px`);
            card.style.setProperty('--my', `${e.clientY - rect.top}px`);
        });
    });

    landingRoot.querySelectorAll('[data-fm-magnetic]').forEach((btn) => {
        btn.addEventListener('pointermove', (e) => {
            const rect = btn.getBoundingClientRect();
            const x = ((e.clientX - rect.left) / rect.width - 0.5) * 8;
            const y = ((e.clientY - rect.top) / rect.height - 0.5) * 6;
            animate(btn, { x, y }, { duration: 0.2, ease: 'easeOut' });
        });

        btn.addEventListener('pointerleave', () => {
            animate(btn, { x: 0, y: 0 }, SPRING_EDITORIAL);
        });
    });
}
