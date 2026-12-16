/**
 * Sistem Pesantren - Frontend Interactive & Smooth Scroll Animation Engine 2026
 * Features:
 * 1. Top Reading Scroll Progress Bar (Native CSS animation-timeline: scroll() with compositor scaleX JS fallback)
 * 2. Deduplicated IntersectionObserver Scroll Reveal (Up, Left, Right, Scale, Blur, Flip) without blocking hover
 * 3. Smart Auto-Grid Staggering & Directional Entrances across all pages
 * 4. Animated Numerical Counters (supports prefix/suffix like 19+, 1.000+)
 * 5. Smooth Anchor Scrolling with Precise Sticky Navbar Offset
 * 6. Sticky Navbar Glass Elevation & Back-To-Top Button
 * 7. Interactive 3D Mouse-Follow Card Tilt (fine pointer + no-preference) & Dynamic Cursor Spotlight
 * 8. Fee Category Tab Filtering with Staggered Cascading Wave Entrance
 */

function initPesantrenAnimations() {
    'use strict';

    // Enable progressive-enhancement reveal styles in CSS
    document.documentElement.classList.add('js-anim-ready');

    const prefersNoMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const supportsScrollTimeline = typeof CSS !== 'undefined' && CSS.supports && CSS.supports('animation-timeline', 'scroll()');
    const supportsCrossDocVT = 'onpagereveal' in window;
    const useNativeScrollBar = supportsScrollTimeline && !prefersNoMotion;

    // 🌟 0. UNIVERSAL SMOOTH PAGE-OPENING CURTAIN (EVERY PAGE OPEN & RELOAD) 🌟
    const openCurtain = document.getElementById('page-open-curtain');
    let curtainDismissed = false;

    function triggerPageEnter() {
        if (!document.body.classList.contains('page-entered')) {
            document.body.classList.add('page-entered');
            // Ensure any explicit .reveal-* elements inside hero / subpage-hero are immediately visible for hero entrance choreography
            document.querySelectorAll('.hero-section [class*="reveal-"], .subpage-hero [class*="reveal-"]').forEach(el => {
                el.classList.add('is-visible', 'reveal-done');
            });
            // Trigger hero counters smoothly right as page unveils
            document.querySelectorAll('.hero-section [data-count], .hero-section .stat-counter').forEach(counter => {
                setTimeout(() => animateCounter(counter), 240);
            });
        }
    }

    function dismissOpenCurtain(immediate) {
        if (curtainDismissed) return;
        curtainDismissed = true;

        if (!openCurtain) {
            triggerPageEnter();
            return;
        }

        if (immediate) {
            openCurtain.classList.add('is-leaving', 'is-done');
            triggerPageEnter();
            return;
        }

        openCurtain.classList.add('is-leaving');
        triggerPageEnter();

        const anims = typeof openCurtain.getAnimations === 'function' ? openCurtain.getAnimations() : [];
        if (anims.length === 0) {
            setTimeout(() => openCurtain.classList.add('is-done'), prefersNoMotion ? 480 : 580);
        } else {
            const onEnd = function (e) {
                if (e.target === openCurtain) {
                    openCurtain.removeEventListener('transitionend', onEnd);
                    openCurtain.classList.add('is-done');
                }
            };
            openCurtain.addEventListener('transitionend', onEnd);
            setTimeout(() => openCurtain.classList.add('is-done'), 750);
        }
    }

    if (openCurtain) {
        // Brief silky sweep (~280ms) before unveiling page so every page open feels intentional & smooth
        const introDelay = prefersNoMotion ? 160 : 300;
        const scheduleDismiss = () => setTimeout(() => dismissOpenCurtain(false), introDelay);

        if (document.readyState === 'complete') {
            scheduleDismiss();
        } else {
            window.addEventListener('load', scheduleDismiss, { once: true });
            // Never stall waiting for slow external images/fonts (max 900ms)
            setTimeout(() => dismissOpenCurtain(false), 900);
        }

        // Restore cleanly when navigating via browser Back/Forward cache (bfcache)
        window.addEventListener('pageshow', function (event) {
            document.body.classList.remove('page-exiting');
            if (event.persisted) {
                curtainDismissed = false;
                openCurtain.classList.remove('is-leaving', 'is-done');
                setTimeout(() => dismissOpenCurtain(false), 120);
            }
        });
    } else {
        triggerPageEnter();
    }

    // Native link navigation (0ms artificial delay - PERF-05): let CSS View Transitions handle smoothly without blocking clicks

    // 🌟 1. SCROLL READING PROGRESS BAR 🌟
    let progressBar = document.querySelector('.scroll-progress-bar');
    if (!progressBar) {
        progressBar = document.createElement('div');
        progressBar.className = 'scroll-progress-bar';
        progressBar.setAttribute('aria-hidden', 'true');
        document.body.appendChild(progressBar);
    }

    const navbar = document.querySelector('.navbar-custom') || document.querySelector('.navbar-saas');
    const backToTopBtn = document.getElementById('btnBackToTop') || document.getElementById('btn-back-to-top');

    let scrollTicking = false;
    function updateOnScroll() {
        scrollTicking = false;
        const winScroll = window.scrollY || document.documentElement.scrollTop || 0;

        // Compositor-only scaleX fallback when native CSS animation-timeline: scroll() is not active
        if (!useNativeScrollBar && progressBar) {
            const scrollable = document.documentElement.scrollHeight - window.innerHeight;
            const ratio = scrollable > 0 ? Math.min(1, Math.max(0, winScroll / scrollable)) : 0;
            progressBar.style.transform = `scaleX(${ratio.toFixed(4)})`;
        }

        // Sticky Navbar subtle elevation & backdrop on scroll
        if (navbar) {
            navbar.classList.toggle('scrolled', winScroll > 35);
        }

        // Back to top floating button visibility
        if (backToTopBtn) {
            backToTopBtn.classList.toggle('show', winScroll > 320);
        }
    }

    window.addEventListener('scroll', function () {
        if (!scrollTicking) {
            scrollTicking = true;
            requestAnimationFrame(updateOnScroll);
        }
    }, { passive: true });
    updateOnScroll();

    // 🌟 2. ANIMATED NUMERICAL COUNTERS (PRESERVES SUFFIX LIKE +) 🌟
    function animateCounter(el) {
        if (el.classList.contains('counted')) return;
        el.classList.add('counted');

        const rawAttr = el.getAttribute('data-count');
        const rawText = (el.textContent || '').trim();
        const match = (rawAttr || rawText).match(/^([^0-9]*)([0-9.,]+)(.*)$/);
        if (!match) return;

        const prefix = el.getAttribute('data-prefix') ?? match[1] ?? '';
        const target = parseInt(match[2].replace(/[^0-9]/g, ''), 10);
        const suffix = el.getAttribute('data-suffix') ?? match[3] ?? '';
        if (isNaN(target) || target <= 0) return;

        // Under reduced motion, immediately ensure final value without ticking
        if (prefersNoMotion) {
            el.textContent = prefix + target.toLocaleString('id-ID') + suffix;
            return;
        }

        const duration = 1400;
        const startTime = performance.now();

        function updateNumber(currentTime) {
            const elapsed = currentTime - startTime;
            const progress = Math.min(elapsed / duration, 1);
            const easeProgress = 1 - Math.pow(1 - progress, 4);
            const currentVal = Math.floor(target * easeProgress);

            el.textContent = prefix + currentVal.toLocaleString('id-ID') + suffix;

            if (progress < 1) {
                requestAnimationFrame(updateNumber);
            } else {
                el.textContent = prefix + target.toLocaleString('id-ID') + suffix;
            }
        }

        requestAnimationFrame(updateNumber);
    }

    // 🌟 3. DEDUPLICATED INTERSECTION OBSERVER SCROLL REVEAL 🌟
    function finalizeReveal(el) {
        el.classList.add('reveal-done');
        el.style.transitionDelay = '';
    }

    function showElement(el) {
        if (el.classList.contains('is-visible')) return;
        el.classList.add('is-visible');

        // Clean up reveal delay once transition finishes (or immediately if no animations run)
        const activeAnims = typeof el.getAnimations === 'function' ? el.getAnimations() : [];
        if (activeAnims.length === 0) {
            setTimeout(() => finalizeReveal(el), prefersNoMotion ? 460 : 880);
        } else {
            const onEnd = function (e) {
                if (e.target === el) {
                    el.removeEventListener('transitionend', onEnd);
                    finalizeReveal(el);
                }
            };
            el.addEventListener('transitionend', onEnd);
            // Failsafe timeout in case transitionend is interrupted
            setTimeout(() => finalizeReveal(el), 1300);
        }

        // Cascade reveal to any nested explicit .reveal-* children so none can ever stay hidden
        el.querySelectorAll('.reveal-scroll, .reveal-up, .reveal-left, .reveal-right, .reveal-scale, .reveal-pop, .reveal-blur, .reveal-flip').forEach(nested => {
            if (!nested.classList.contains('is-visible')) {
                showElement(nested);
            }
        });

        // Trigger Counter Animation inside revealed element
        const counters = el.querySelectorAll('.stat-counter, [data-count]');
        counters.forEach(counter => animateCounter(counter));
    }

    const revealClasses = ['reveal-scroll', 'reveal-up', 'reveal-left', 'reveal-right', 'reveal-scale', 'reveal-pop', 'reveal-blur', 'reveal-flip'];
    const hasCustomReveal = (el) => revealClasses.some(cls => el.classList.contains(cls));
    const explicitRevealSelector = '.reveal-scroll, .reveal-up, .reveal-left, .reveal-right, .reveal-scale, .reveal-pop, .reveal-blur, .reveal-flip';

    const autoSelectors = [
        '.section-header', 'section > .container > .text-center', 'section > .container-xl > .text-center',
        '.card-bento', '.news-card-magazine', '.gallery-item-card', '.news-card-modern',
        '.unit-card', '.feature-card', '.usp-card', '.usp-item', '.testimonial-card-modern',
        '.diniyah-mapel-card', '.contact-card', '.step-card', '.timeline-node', '.timeline-step',
        '.cta-ppdb-card', '.subpage-hero-badge', '.subpage-hero h1', '.subpage-hero p.lead',
        '.pricing-card-modern', '.step-installment-card', '.beasiswa-card',
        '.table-fee-modern', '.table-responsive', '.pesantren-quote-card',
        'article', '.featured-news-card', '.accordion-item', '.map-card', '.stat-box',
        '.smk-banner', '.about-image-wrapper', '.about-content-box', '.diniyah-lead-box',
        '.diniyah-img-wrapper', '.news-header-box', '.card',
        '.schedule-card', '.milestone-card', '.value-card', '.legal-card', '.stat-box-modern',
        '.tahfidz-feature-item', '.misi-step-item', '.ppdb-step-item', '.btn-jump-pill'
    ];

    const candidateSet = new Set();

    function shouldSkip(el) {
        if (!el || el.nodeType !== 1) return true;
        // Skip system chrome, modals, hero-section (uses dedicated CSS entrance), and floating badges
        if (
            el.closest('.navbar-custom') ||
            el.closest('.navbar-saas') ||
            el.closest('.navbar-tenant') ||
            el.closest('footer') ||
            el.closest('#modern-preloader') ||
            el.closest('#page-open-curtain') ||
            el.closest('.modal') ||
            el.closest('dialog') ||
            el.closest('.hero-section') ||
            el.closest('.subpage-hero') ||
            el.classList.contains('hero-glass-card') ||
            el.classList.contains('floating-element') ||
            el.classList.contains('floating-element-delay')
        ) {
            return true;
        }
        return false;
    }

    // 1. Always collect explicit .reveal-* elements first
    document.querySelectorAll(explicitRevealSelector).forEach(el => {
        if (!shouldSkip(el)) candidateSet.add(el);
    });

    // 2. Collect auto-detected components & grid children only if they don't already sit inside an explicit reveal container
    document.querySelectorAll(autoSelectors.join(', ') + ', main .row > [class*="col-"] > *').forEach(el => {
        if (shouldSkip(el) || candidateSet.has(el)) return;
        const parentExplicit = el.parentElement && el.parentElement.closest(explicitRevealSelector);
        if (!parentExplicit) {
            candidateSet.add(el);
        }
    });

    // 3. Deduplicate: only observe top-most reveal elements (nested explicit .reveal-* children cascade automatically via showElement)
    const revealTargets = Array.from(candidateSet).filter(el => {
        let parent = el.parentElement;
        while (parent) {
            if (candidateSet.has(parent)) {
                return false;
            }
            parent = parent.parentElement;
        }
        return true;
    });

    // Assign tasteful reveal classes to auto-detected elements that don't have one yet
    revealTargets.forEach(el => {
        if (!hasCustomReveal(el)) {
            if (el.classList.contains('section-header') || el.classList.contains('subpage-hero-badge') || el.tagName === 'H2' || el.tagName === 'H3') {
                el.classList.add('reveal-scale');
            } else if (el.classList.contains('cta-ppdb-card') || el.classList.contains('beasiswa-card') || el.classList.contains('smk-banner') || el.classList.contains('value-card') || el.classList.contains('legal-card')) {
                el.classList.add('reveal-scale');
            } else if (el.classList.contains('table-responsive') || el.classList.contains('table-fee-modern') || el.tagName === 'TABLE') {
                el.classList.add('reveal-blur');
            } else if (el.classList.contains('about-image-wrapper') || el.classList.contains('diniyah-lead-box') || el.classList.contains('milestone-card')) {
                el.classList.add('reveal-left');
            } else if (el.classList.contains('about-content-box') || el.classList.contains('diniyah-img-wrapper')) {
                el.classList.add('reveal-right');
            } else {
                const colParent = el.closest('[class*="col-"]');
                if (colParent && colParent.parentNode) {
                    const siblings = Array.from(colParent.parentNode.children);
                    const orderIndex = siblings.indexOf(colParent);
                    if (orderIndex >= 0) {
                        el.classList.add('reveal-up');
                        if (!prefersNoMotion && !el.style.transitionDelay) {
                            el.style.transitionDelay = `${(orderIndex % 4) * 85}ms`;
                        }
                    } else {
                        el.classList.add('reveal-up');
                    }
                } else {
                    el.classList.add('reveal-up');
                }
            }
        }
    });

    if ('IntersectionObserver' in window) {
        const revealObserver = new IntersectionObserver((entries, observer) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    showElement(entry.target);
                    observer.unobserve(entry.target);
                }
            });
        }, {
            root: null,
            rootMargin: '0px 0px -36px 0px',
            threshold: 0.06
        });

        const windowHeight = window.innerHeight || document.documentElement.clientHeight;

        revealTargets.forEach((el, index) => {
            const rect = el.getBoundingClientRect();
            if (rect.bottom < 0) {
                showElement(el);
            } else if (rect.top < windowHeight * 0.96 && rect.bottom > 0) {
                const staggerMs = prefersNoMotion ? 0 : Math.min(index, 5) * 70;
                setTimeout(() => showElement(el), 60 + staggerMs);
            } else {
                revealObserver.observe(el);
            }
        });
    } else {
        revealTargets.forEach(el => showElement(el));
    }

    // 🌟 4. BACK TO TOP SMOOTH SCROLL BUTTON 🌟
    if (backToTopBtn) {
        backToTopBtn.addEventListener('click', function (e) {
            e.preventDefault();
            window.scrollTo({
                top: 0,
                behavior: prefersNoMotion ? 'auto' : 'smooth'
            });
        });
    }

    // 🌟 5. SMOOTH ANCHOR SCROLLING WITH PRECISE NAVBAR OFFSET 🌟
    document.querySelectorAll('a[href^="#"]:not([href="#"]):not([data-bs-toggle])').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            const targetId = this.getAttribute('href');
            if (targetId && targetId !== '#') {
                const targetElement = document.querySelector(targetId);
                if (targetElement) {
                    e.preventDefault();
                    const navHeight = navbar ? navbar.offsetHeight : 80;
                    const elementPosition = targetElement.getBoundingClientRect().top;
                    const offsetPosition = elementPosition + window.pageYOffset - (navHeight + 18);

                    window.scrollTo({
                        top: Math.max(0, offsetPosition),
                        behavior: prefersNoMotion ? 'auto' : 'smooth'
                    });
                }
            }
        });
    });

    // 🌟 6. INTERACTIVE 3D MOUSE-FOLLOW TILT & DYNAMIC SPOTLIGHT 🌟
    const isFinePointer = !window.matchMedia || window.matchMedia('(pointer: fine)').matches;
    if (isFinePointer) {
        const interactiveCards = document.querySelectorAll(
            '.card-bento, .news-card-magazine, .gallery-item-card, .unit-card, .feature-card, ' +
            '.step-card, .pricing-card-modern, .step-installment-card, .beasiswa-card, .usp-item, .contact-card, .diniyah-mapel-card, ' +
            '.schedule-card, .milestone-card, .value-card, .legal-card, .stat-box-modern, .tahfidz-feature-item, .misi-step-item, .ppdb-step-item'
        );

        interactiveCards.forEach(card => {
            let cachedRect = null;
            let rafPending = false;
            let lastClientX = 0;
            let lastClientY = 0;

            card.addEventListener('mouseenter', function () {
                cachedRect = card.getBoundingClientRect();
            }, { passive: true });

            card.addEventListener('mousemove', function (e) {
                lastClientX = e.clientX;
                lastClientY = e.clientY;
                if (rafPending) return;
                rafPending = true;

                requestAnimationFrame(function () {
                    rafPending = false;
                    const rect = cachedRect || card.getBoundingClientRect();
                    if (!rect || rect.width === 0 || rect.height === 0) return;

                    const x = lastClientX - rect.left;
                    const y = lastClientY - rect.top;
                    card.style.setProperty('--mouse-x', `${x}px`);
                    card.style.setProperty('--mouse-y', `${y}px`);

                    // Apply subtle 3D tilt only when motion is allowed and reveal entrance has completed
                    if (!prefersNoMotion && (!hasCustomReveal(card) || card.classList.contains('reveal-done'))) {
                        const centerX = rect.width / 2;
                        const centerY = rect.height / 2;
                        const rotateX = ((centerY - y) / centerY) * 4.5;
                        const rotateY = ((x - centerX) / centerX) * 4.5;
                        card.style.transform = `perspective(1000px) rotateX(${rotateX.toFixed(2)}deg) rotateY(${rotateY.toFixed(2)}deg) translateY(-6px) scale3d(1.012, 1.012, 1.012)`;
                    }
                });
            }, { passive: true });

            card.addEventListener('mouseleave', function () {
                cachedRect = null;
                if (!prefersNoMotion && card.style.transform) {
                    card.style.transition = 'transform 0.4s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.4s ease';
                    card.style.transform = '';
                    setTimeout(() => {
                        card.style.transition = '';
                    }, 400);
                }
            }, { passive: true });
        });
    }

    // 🌟 7. BIAYA PENDIDIKAN CATEGORY FILTERING WITH STAGGERED CASCADING ENTRANCE 🌟
    const feeFilterBtns = document.querySelectorAll('[data-fee-filter]');
    if (feeFilterBtns.length > 0) {
        feeFilterBtns.forEach(btn => {
            btn.addEventListener('click', function (e) {
                e.preventDefault();
                feeFilterBtns.forEach(b => b.classList.remove('active'));
                this.classList.add('active');

                const filterVal = this.getAttribute('data-fee-filter');
                const feeItems = document.querySelectorAll('[data-fee-category]');
                let visibleCount = 0;

                feeItems.forEach(item => {
                    const categories = item.getAttribute('data-fee-category') || '';
                    const colWrapper = item.closest('[class*="col-"]');
                    if (filterVal === 'all' || categories.includes(filterVal)) {
                        if (colWrapper) colWrapper.style.display = '';
                        if (!prefersNoMotion) {
                            item.style.animation = 'none';
                            void item.offsetWidth;
                            item.style.animation = `tabCardEntrance 0.5s cubic-bezier(0.16, 1, 0.3, 1) ${visibleCount * 70}ms forwards`;
                        }
                        item.classList.add('is-visible', 'reveal-done');
                        visibleCount++;
                    } else {
                        if (colWrapper) colWrapper.style.display = 'none';
                    }
                });
            });
        });
    }

    // Safety re-check once all images & fonts finish loading
    window.addEventListener('load', function () {
        revealTargets.forEach(el => {
            if (!el.classList.contains('is-visible')) {
                const rect = el.getBoundingClientRect();
                if (rect.top < window.innerHeight && rect.bottom > 0) {
                    showElement(el);
                }
            }
        });
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initPesantrenAnimations);
} else {
    initPesantrenAnimations();
}
