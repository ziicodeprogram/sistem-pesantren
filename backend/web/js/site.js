/**
 * SIAKAD Pesantren Darul Hikmah Kyai Abdan
 * Modern Backend Interactive Engine 2026
 * Engineered for smooth UI responsiveness, animations & universal compatibility.
 */

(function () {
    'use strict';

    // 0. UNIVERSAL HTML ESCAPE HELPER (XSS Defense - SEC-29)
    function escapeHtml(str) {
        if (str === null || typeof str === 'undefined') return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }
    window.siakadEscapeHtml = escapeHtml;

    // 1. SIDEBAR INTERACTION & RESPONSIVENESS
    function initSidebar() {
        const body = document.body;
        const toggleBtn = document.getElementById('sidebarToggle');
        const mobileToggleBtn = document.getElementById('mobileSidebarToggle');
        const closeBtn = document.getElementById('sidebarCloseBtn');
        const backdrop = document.getElementById('sidebarBackdrop');

        // Restore desktop collapse preference
        if (window.innerWidth >= 992) {
            const isCollapsed = localStorage.getItem('siakad_sidebar_collapsed') === '1';
            if (isCollapsed) {
                body.classList.add('sidebar-collapsed');
            }
        }

        function toggleSidebar() {
            if (window.innerWidth < 992) {
                // Mobile behavior: drawer
                body.classList.toggle('sidebar-mobile-open');
            } else {
                // Desktop behavior: collapse / expand
                body.classList.toggle('sidebar-collapsed');
                const isNowCollapsed = body.classList.contains('sidebar-collapsed');
                localStorage.setItem('siakad_sidebar_collapsed', isNowCollapsed ? '1' : '0');
            }
        }

        function closeMobileSidebar() {
            body.classList.remove('sidebar-mobile-open');
        }

        if (toggleBtn) {
            toggleBtn.addEventListener('click', function (e) {
                e.preventDefault();
                toggleSidebar();
            });
        }

        if (mobileToggleBtn) {
            mobileToggleBtn.addEventListener('click', function (e) {
                e.preventDefault();
                toggleSidebar();
            });
        }

        if (closeBtn) {
            closeBtn.addEventListener('click', function (e) {
                e.preventDefault();
                closeMobileSidebar();
            });
        }

        if (backdrop) {
            backdrop.addEventListener('click', function () {
                closeMobileSidebar();
            });
        }

        // Close mobile sidebar when clicking menu links on mobile
        document.querySelectorAll('.sidebar-nav .sidebar-link').forEach(function (link) {
            link.addEventListener('click', function () {
                if (window.innerWidth < 992) {
                    closeMobileSidebar();
                }
            });
        });

        // Handle window resize
        window.addEventListener('resize', function () {
            if (window.innerWidth >= 992) {
                body.classList.remove('sidebar-mobile-open');
            }
        });
    }

    // 2. FULLSCREEN TOGGLE
    function initFullscreen() {
        const fsButtons = document.querySelectorAll('[data-action="fullscreen"], [data-widget="fullscreen"]');
        fsButtons.forEach(function (btn) {
            btn.addEventListener('click', function (e) {
                e.preventDefault();
                if (!document.fullscreenElement) {
                    document.documentElement.requestFullscreen().catch(function (err) {
                        console.warn('Error attempting to enable fullscreen:', err.message);
                    });
                } else {
                    if (document.exitFullscreen) {
                        document.exitFullscreen();
                    }
                }
            });
        });

        document.addEventListener('fullscreenchange', function () {
            fsButtons.forEach(function (btn) {
                const icon = btn.querySelector('i');
                if (!icon) return;
                if (document.fullscreenElement) {
                    icon.classList.remove('fa-expand', 'fa-expand-arrows-alt');
                    icon.classList.add('fa-compress-arrows-alt');
                } else {
                    icon.classList.remove('fa-compress-arrows-alt');
                    icon.classList.add('fa-expand-arrows-alt');
                }
            });
        });
    }

    // 3. REALTIME CLOCK WITH SMOOTH TICK
    function initClock() {
        function updateTime() {
            var now = new Date();
            var hours = String(now.getHours()).padStart(2, '0');
            var minutes = String(now.getMinutes()).padStart(2, '0');
            var seconds = String(now.getSeconds()).padStart(2, '0');
            var timeStr = hours + ':' + minutes + ':' + seconds;
            var clockEls = document.querySelectorAll('#clock-realtime, .clock-realtime-el, #clock-realtime-dashboard');
            clockEls.forEach(function (el) {
                el.textContent = timeStr;
            });
        }

        updateTime();
        if (!window.__siakad_clock_interval) {
            window.__siakad_clock_interval = setInterval(updateTime, 1000);
        }
    }

    // 4. PASSWORD SHOW/HIDE TOGGLE
    function initPasswordToggle() {
        const toggleBtn = document.getElementById('togglePasswordBtn');
        const passInput = document.getElementById('loginPasswordInput') || document.querySelector('input[type="password"]');
        const toggleIcon = document.getElementById('togglePasswordIcon');

        if (toggleBtn && passInput) {
            toggleBtn.addEventListener('click', function (e) {
                e.preventDefault();
                if (passInput.type === 'password') {
                    passInput.type = 'text';
                    if (toggleIcon) {
                        toggleIcon.classList.remove('fa-eye');
                        toggleIcon.classList.add('fa-eye-slash');
                    }
                } else {
                    passInput.type = 'password';
                    if (toggleIcon) {
                        toggleIcon.classList.remove('fa-eye-slash');
                        toggleIcon.classList.add('fa-eye');
                    }
                }
            });
        }
    }

    // 5. UNIVERSAL TABS COMPATIBILITY (Bridge Bootstrap 4 data-toggle to Bootstrap 5 Tab)
    function initTabsCompat() {
        document.querySelectorAll('[data-toggle="tab"], [data-toggle="pill"]').forEach(function (triggerEl) {
            if (triggerEl.dataset.tabCompatBound === '1') return;
            triggerEl.dataset.tabCompatBound = '1';
            triggerEl.addEventListener('click', function (e) {
                e.preventDefault();
                if (typeof bootstrap !== 'undefined' && bootstrap.Tab) {
                    const tab = new bootstrap.Tab(triggerEl);
                    tab.show();
                } else {
                    // Manual fallback if bootstrap JS isn't globally exposed
                    const targetSelector = triggerEl.getAttribute('href') || triggerEl.getAttribute('data-target') || triggerEl.getAttribute('data-bs-target');
                    if (targetSelector) {
                        const targetPane = document.querySelector(targetSelector);
                        if (targetPane && targetPane.parentElement) {
                            // Deactivate siblings
                            const nav = triggerEl.closest('.nav');
                            if (nav) {
                                nav.querySelectorAll('.nav-link').forEach(function (link) {
                                    link.classList.remove('active');
                                    link.setAttribute('aria-selected', 'false');
                                });
                            }
                            targetPane.parentElement.querySelectorAll('.tab-pane').forEach(function (pane) {
                                pane.classList.remove('show', 'active');
                            });

                            // Activate current
                            triggerEl.classList.add('active');
                            triggerEl.setAttribute('aria-selected', 'true');
                            targetPane.classList.add('show', 'active');
                        }
                    }
                }
            });
        });
    }

    // 5a. UNIVERSAL BS4 -> BS5 MODAL & ALERT COMPATIBILITY BRIDGE (Defense-in-Depth - BUG-07)
    function initModalsAndAlertsCompat() {
        document.querySelectorAll('[data-toggle="modal"]:not([data-bs-toggle="modal"])').forEach(function (el) {
            el.setAttribute('data-bs-toggle', 'modal');
            const target = el.getAttribute('data-target');
            if (target && !el.hasAttribute('data-bs-target')) {
                el.setAttribute('data-bs-target', target);
            }
        });
        document.querySelectorAll('[data-dismiss="modal"]:not([data-bs-dismiss="modal"])').forEach(function (el) {
            el.setAttribute('data-bs-dismiss', 'modal');
        });
        document.querySelectorAll('[data-dismiss="alert"]:not([data-bs-dismiss="alert"])').forEach(function (el) {
            el.setAttribute('data-bs-dismiss', 'alert');
        });
    }

    // 5b. UNIVERSAL DROPDOWNS COMPATIBILITY (Bridge Bootstrap 4 data-toggle to Bootstrap 5 Dropdown)
    function initDropdownsCompat() {
        // Upgrade any existing elements with data-toggle="dropdown" to data-bs-toggle="dropdown"
        document.querySelectorAll('[data-toggle="dropdown"]:not([data-bs-toggle="dropdown"])').forEach(function (el) {
            el.setAttribute('data-bs-toggle', 'dropdown');
        });

        // Guard against duplicate document click listeners on pjax:success (BUG-04)
        if (window.__dropdownCompatBound) return;
        window.__dropdownCompatBound = true;

        // Event delegation bridge
        document.addEventListener('click', function (e) {
            const triggerEl = e.target.closest('[data-toggle="dropdown"], [data-bs-toggle="dropdown"]');
            if (triggerEl) {
                if (typeof bootstrap !== 'undefined' && bootstrap.Dropdown) {
                    const dd = bootstrap.Dropdown.getOrCreateInstance(triggerEl);
                    if (dd) {
                        // Bootstrap native will handle toggle
                    }
                } else {
                    // Fallback toggle if bootstrap JS instance is not ready
                    e.preventDefault();
                    const container = triggerEl.closest('.dropdown') || triggerEl.closest('.btn-group') || triggerEl.parentElement;
                    if (container) {
                        const menu = container.querySelector('.dropdown-menu');
                        if (menu) {
                            const isShown = menu.classList.contains('show');
                            document.querySelectorAll('.dropdown-menu.show').forEach(m => m.classList.remove('show'));
                            document.querySelectorAll('.dropdown-toggle.show').forEach(t => t.classList.remove('show'));
                            if (!isShown) {
                                menu.classList.add('show');
                                triggerEl.classList.add('show');
                            }
                        }
                    }
                }
            } else if (!e.target.closest('.dropdown-menu')) {
                document.querySelectorAll('.dropdown-menu.show').forEach(m => m.classList.remove('show'));
                document.querySelectorAll('.dropdown-toggle.show').forEach(t => t.classList.remove('show'));
            }
        });
    }

    // 6. BOOTSTRAP 5 TOOLTIPS
    function initTooltips() {
        if (typeof bootstrap !== 'undefined' && bootstrap.Tooltip) {
            const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"], [data-toggle="tooltip"]'));
            tooltipTriggerList.map(function (tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl);
            });
        }
    }

    // 7. AUTO-SCROLL TO ACTIVE SIDEBAR ITEM
    function initActiveScroll() {
        const activeLink = document.querySelector('.sidebar-link.active');
        const sidebarContent = document.querySelector('.sidebar-content');
        if (activeLink && sidebarContent) {
            setTimeout(function () {
                const rect = activeLink.getBoundingClientRect();
                const containerRect = sidebarContent.getBoundingClientRect();
                if (rect.top < containerRect.top || rect.bottom > containerRect.bottom) {
                    activeLink.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            }, 100);
        }
    }

    // 8. UNIVERSAL CONFIRMATION & DELETE ENGINE (SweetAlert2 + Yii2 Bridge)
    function initDeleteEngine() {
        var lastClickedEl = null;
        document.addEventListener('click', function (e) {
            lastClickedEl = e.target.closest('a, button, [data-confirm]');
        }, true);

        // A. Context-Aware Override for yii.confirm
        function hookYiiConfirm() {
            if (typeof window.yii !== 'undefined') {
                window.yii.confirm = function (message, ok, cancel) {
                    var el = lastClickedEl || document.activeElement;
                    var msg = (message || '').toLowerCase();
                    var href = el && el.getAttribute('href') ? el.getAttribute('href').toLowerCase() : '';
                    var text = el && el.textContent ? el.textContent.toLowerCase() : '';
                    var title = el && el.getAttribute('title') ? el.getAttribute('title').toLowerCase() : '';
                    var classList = el && el.className ? el.className.toLowerCase() : '';

                    var safeMessage = escapeHtml(message || 'Apakah Anda yakin ingin melanjutkan?');
                    var safeRawMessage = escapeHtml(message || '');

                    var config = {
                        title: 'Konfirmasi Tindakan',
                        html: '<div class="py-2">' + safeMessage + '</div>',
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonColor: '#0d6efd',
                        cancelButtonColor: '#6c757d',
                        confirmButtonText: '<i class="fas fa-check me-1"></i> Ya, Lanjutkan',
                        cancelButtonText: '<i class="fas fa-times me-1"></i> Batal',
                        reverseButtons: true,
                        focusCancel: true,
                        customClass: {
                            popup: 'rounded-4 shadow-lg border-0',
                            confirmButton: 'btn btn-primary font-weight-bold px-4 py-2 rounded-pill shadow-sm',
                            cancelButton: 'btn btn-secondary font-weight-bold px-4 py-2 rounded-pill shadow-sm me-2'
                        },
                        buttonsStyling: false
                    };

                    // 0. CUSTOM DATA ATTRIBUTES (data-confirm-title / data-confirm-ok) ATAU TUTUP KELAS
                    var customTitle = el && el.getAttribute('data-confirm-title') ? el.getAttribute('data-confirm-title') : '';
                    var customOk = el && el.getAttribute('data-confirm-ok') ? el.getAttribute('data-confirm-ok') : '';

                    if (
                        customTitle || customOk ||
                        href.indexOf('tutup-kelas') !== -1 ||
                        text.indexOf('tutup kelas') !== -1 ||
                        text.indexOf('akhiri kbm') !== -1 ||
                        text.indexOf('tutup sesi') !== -1 ||
                        msg.indexOf('menyelesaikan kelas') !== -1 ||
                        msg.indexOf('tutup kelas') !== -1 ||
                        msg.indexOf('mengakhiri kbm') !== -1
                    ) {
                        var isTutupKelas = (
                            href.indexOf('tutup-kelas') !== -1 ||
                            text.indexOf('tutup kelas') !== -1 ||
                            text.indexOf('akhiri kbm') !== -1 ||
                            text.indexOf('tutup sesi') !== -1 ||
                            msg.indexOf('menyelesaikan kelas') !== -1 ||
                            msg.indexOf('tutup kelas') !== -1 ||
                            msg.indexOf('mengakhiri kbm') !== -1
                        );
                        config.title = customTitle || (isTutupKelas ? 'Tutup Kelas' : 'Konfirmasi Tindakan');
                        config.html = '<div class="py-2">' + safeRawMessage + '</div>';
                        config.icon = 'warning';
                        config.confirmButtonColor = '#dc3545';
                        config.confirmButtonText = '<i class="fas fa-stop-circle me-1"></i> ' + escapeHtml(customOk || (isTutupKelas ? 'Tutup Kelas' : 'Ya, Lanjutkan'));
                        config.customClass.confirmButton = 'btn btn-danger fw-bold px-4 py-2 rounded-pill shadow-sm';
                    }
                    // 1. GENERATE / PROSES MASSAL (e.g. Generate Akun Santri)
                    else if (msg.indexOf('generate') !== -1 || msg.indexOf('memindai') !== -1 || href.indexOf('generate') !== -1 || text.indexOf('generate') !== -1) {
                        config.title = 'Konfirmasi Generate Akun';
                        config.html = '<div class="py-2">' + safeRawMessage + '<br><small class="text-muted d-block mt-2 font-italic">Sistem akan memproses dan membuat akun santri secara otomatis.</small></div>';
                        config.icon = 'question';
                        config.confirmButtonColor = '#f59e0b';
                        config.confirmButtonText = '<i class="fas fa-magic me-1"></i> Ya, Generate Sekarang';
                        config.customClass.confirmButton = 'btn btn-warning text-dark font-weight-bold px-4 py-2 rounded-pill shadow-sm';
                    }
                    // 2. TRANSAKSI FINANSIAL (Top Up, Transfer, Nominal, dsb)
                    else if (msg.indexOf('nominal') !== -1 || msg.indexOf('pin') !== -1 || href.indexOf('top-up') !== -1 || text.indexOf('top up') !== -1) {
                        config.title = 'Konfirmasi Transaksi';
                        config.html = '<div class="py-2">' + safeRawMessage + '<br><small class="text-muted d-block mt-2 font-italic">Pastikan nominal dan nomor tujuan sudah sesuai.</small></div>';
                        config.icon = 'question';
                        config.confirmButtonColor = '#198754';
                        config.confirmButtonText = '<i class="fas fa-check-circle me-1"></i> Ya, Proses Transaksi';
                        config.customClass.confirmButton = 'btn btn-success font-weight-bold px-4 py-2 rounded-pill shadow-sm';
                    }
                    // 3. KELUARKAN DARI KELAS
                    else if (msg.indexOf('mengeluarkan') !== -1 || text.indexOf('keluarkan') !== -1) {
                        config.title = 'Konfirmasi Keluarkan Santri';
                        config.html = '<div class="py-2">' + safeRawMessage + '<br><small class="text-muted d-block mt-2 font-italic">Santri akan dikeluarkan dari rombongan belajar kelas ini.</small></div>';
                        config.icon = 'warning';
                        config.confirmButtonColor = '#fd7e14';
                        config.confirmButtonText = '<i class="fas fa-user-minus me-1"></i> Ya, Keluarkan';
                        config.customClass.confirmButton = 'btn btn-warning text-dark font-weight-bold px-4 py-2 rounded-pill shadow-sm';
                    }
                    // 4. HAPUS / DELETE DATA (Khusus untuk operasi hapus data)
                    else if (
                        msg.indexOf('hapus') !== -1 || msg.indexOf('delete') !== -1 || msg.indexOf('hilang') !== -1 ||
                        href.indexOf('delete') !== -1 || href.indexOf('hapus') !== -1 ||
                        classList.indexOf('btn-danger') !== -1 || classList.indexOf('btn-delete') !== -1 || classList.indexOf('delete-btn') !== -1 ||
                        title.indexOf('hapus') !== -1
                    ) {
                        config.title = 'Konfirmasi Hapus Data';
                        config.html = '<div class="py-2">' + escapeHtml(message || 'Apakah Anda yakin ingin menghapus data ini?') + '<br><small class="text-muted d-block mt-2 font-italic">Data yang dihapus tidak dapat dikembalikan!</small></div>';
                        config.icon = 'warning';
                        config.confirmButtonColor = '#dc3545';
                        config.confirmButtonText = '<i class="fas fa-trash-alt me-1"></i> Ya, Hapus Sekarang';
                        config.customClass.confirmButton = 'btn btn-danger font-weight-bold px-4 py-2 rounded-pill shadow-sm';
                    }

                    if (typeof Swal !== 'undefined') {
                        Swal.fire(config).then(function (result) {
                            if (result.isConfirmed) {
                                if (typeof ok === 'function') ok();
                            } else {
                                if (typeof cancel === 'function') cancel();
                            }
                        });
                    } else {
                        if (window.confirm(message || 'Apakah Anda yakin ingin melanjutkan?')) {
                            if (typeof ok === 'function') ok();
                        } else {
                            if (typeof cancel === 'function') cancel();
                        }
                    }
                };
            }
        }

        hookYiiConfirm();
        if (typeof jQuery !== 'undefined') {
            jQuery(document).ready(hookYiiConfirm);
            jQuery(document).on('pjax:success', hookYiiConfirm);
        }

        // B. Universal Delegated Interceptor for any delete button, link, or mass-delete
        document.addEventListener('click', function (e) {
            const target = e.target.closest('a, button');
            if (!target) return;

            // Skip elements that opt into a custom confirmation handler (BUG-04)
            if (target.getAttribute('data-custom-confirm') === '1') return;

            const href = target.getAttribute('href') || '';
            const isDeleteHref = href.indexOf('delete') !== -1 || href.indexOf('hapus') !== -1;
            const isDeleteButton = target.classList.contains('btn-delete') || 
                                   target.classList.contains('delete-btn') || 
                                   (target.title && target.title.toLowerCase().indexOf('hapus') !== -1) ||
                                   (target.getAttribute('aria-label') && target.getAttribute('aria-label').toLowerCase().indexOf('hapus') !== -1);

            // If it's a delete link or button without yii's data-method or data-confirm
            if ((isDeleteHref || isDeleteButton) && !target.dataset.swalHandled) {
                // If it does not have data-confirm or data-method, handle it directly
                if (!target.hasAttribute('data-confirm') && !target.hasAttribute('data-method')) {
                    e.preventDefault();
                    e.stopPropagation();

                    const confirmMsg = target.getAttribute('title') || 'Apakah Anda yakin ingin menghapus data ini?';

                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            title: 'Konfirmasi Hapus Data',
                            html: '<div class="py-2">' + escapeHtml(confirmMsg) + '<br><small class="text-muted d-block mt-2 font-italic">Data yang dihapus tidak dapat dikembalikan!</small></div>',
                            icon: 'warning',
                            showCancelButton: true,
                            confirmButtonColor: '#dc3545',
                            cancelButtonColor: '#6c757d',
                            confirmButtonText: '<i class="fas fa-trash-alt me-1"></i> Ya, Hapus Sekarang',
                            cancelButtonText: '<i class="fas fa-times me-1"></i> Batal',
                            reverseButtons: true,
                            focusCancel: true,
                            customClass: {
                                popup: 'rounded-4 shadow-lg border-0',
                                confirmButton: 'btn btn-danger font-weight-bold px-4 py-2 rounded-pill shadow-sm',
                                cancelButton: 'btn btn-secondary font-weight-bold px-4 py-2 rounded-pill shadow-sm me-2'
                            },
                            buttonsStyling: false
                        }).then(function (result) {
                            if (result.isConfirmed) {
                                submitDeleteAction(href);
                            }
                        });
                    } else {
                        if (window.confirm(confirmMsg)) {
                            submitDeleteAction(href);
                        }
                    }
                }
            }
        }, true);

        // Helper to programmatically submit delete with CSRF
        function submitDeleteAction(url) {
            if (!url || url === '#' || url.indexOf('javascript:') === 0) return;

            const csrfParamMeta = document.querySelector('meta[name="csrf-param"]');
            const csrfParam = csrfParamMeta ? csrfParamMeta.getAttribute('content') : '_csrf-backend';
            const csrfTokenMeta = document.querySelector('meta[name="csrf-token"]');
            const csrfToken = csrfTokenMeta ? csrfTokenMeta.getAttribute('content') : '';

            const form = document.createElement('form');
            form.method = 'POST';
            form.action = url;
            form.style.display = 'none';

            if (csrfToken) {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = csrfParam;
                input.value = csrfToken;
                form.appendChild(input);
            }

            document.body.appendChild(form);
            form.submit();
        }
    }

    // 9. UNIVERSAL SMOOTH SCROLL-DOWN ANIMATIONS, PROGRESS BAR, KPI COUNTERS & BACK-TO-TOP
    let adminScrollUiReady = false;
    function initAdminMotion() {
        document.documentElement.classList.add('admin-anim-ready');

        const prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        const supportsScrollTimeline = typeof CSS !== 'undefined' && CSS.supports && CSS.supports('animation-timeline', 'scroll()');
        const useNativeProgress = supportsScrollTimeline && !prefersReduced;

        // A. Scroll Progress Bar & Floating Back-To-Top Button (initialize once)
        if (!adminScrollUiReady) {
            adminScrollUiReady = true;

            let progressBar = document.querySelector('.admin-scroll-progress');
            if (!progressBar) {
                progressBar = document.createElement('div');
                progressBar.className = 'admin-scroll-progress';
                progressBar.setAttribute('aria-hidden', 'true');
                document.body.appendChild(progressBar);
            }

            let topBtn = document.getElementById('btnAdminBackToTop');
            if (!topBtn && !document.body.classList.contains('login-page-theme')) {
                topBtn = document.createElement('button');
                topBtn.type = 'button';
                topBtn.id = 'btnAdminBackToTop';
                topBtn.className = 'btn-admin-top';
                topBtn.title = 'Kembali ke Atas';
                topBtn.setAttribute('aria-label', 'Kembali ke Atas');
                topBtn.innerHTML = '<i class="fas fa-arrow-up"></i>';
                document.body.appendChild(topBtn);

                topBtn.addEventListener('click', function () {
                    window.scrollTo({
                        top: 0,
                        behavior: prefersReduced ? 'auto' : 'smooth'
                    });
                });
            }

            let ticking = false;
            function onScrollFrame() {
                ticking = false;
                const scrollY = window.scrollY || document.documentElement.scrollTop || 0;

                if (!useNativeProgress && progressBar) {
                    const scrollable = document.documentElement.scrollHeight - window.innerHeight;
                    const ratio = scrollable > 0 ? Math.min(1, Math.max(0, scrollY / scrollable)) : 0;
                    progressBar.style.transform = 'scaleX(' + ratio.toFixed(4) + ')';
                }

                if (topBtn) {
                    topBtn.classList.toggle('is-shown', scrollY > 280);
                }
            }

            window.addEventListener('scroll', function () {
                if (!ticking) {
                    ticking = true;
                    requestAnimationFrame(onScrollFrame);
                }
            }, { passive: true });
            onScrollFrame();
        }

        // B. Smooth KPI Counter Animation (for clean integer KPI numbers)
        function animateAdminCounter(el) {
            if (!el || el.dataset.adminCounted) return;
            // Skip elements that contain nested markup other than simple text/small
            if (el.children.length > 0) return;

            const raw = (el.textContent || '').trim();
            // Match optional prefix (like Rp ) + integer with dot separators + optional short suffix (+, %, Org, Santri)
            const match = raw.match(/^(Rp\s*)?([0-9][0-9.]*)(\s*(?:\+|%|Santri|Siswa|Guru|Unit|Kamar|Dapur)?)$/i);
            if (!match) return;

            const prefix = match[1] || '';
            const numericStr = match[2].replace(/\./g, '');
            const target = parseInt(numericStr, 10);
            const suffix = match[3] || '';
            if (isNaN(target) || target <= 1 || target > 999999999999) return;

            el.dataset.adminCounted = '1';
            if (prefersReduced) return;

            const hasGrouping = match[2].indexOf('.') !== -1 || target >= 1000;
            const duration = 900;
            const startTime = performance.now();

            function step(now) {
                const progress = Math.min((now - startTime) / duration, 1);
                const eased = 1 - Math.pow(1 - progress, 4);
                const current = Math.floor(target * eased);
                el.textContent = prefix + (hasGrouping ? current.toLocaleString('id-ID') : String(current)) + suffix;
                if (progress < 1) {
                    requestAnimationFrame(step);
                } else {
                    el.textContent = raw;
                }
            }
            requestAnimationFrame(step);
        }

        // C. Deduplicated Smooth Scroll-Down Reveal Observer
        const contentRoot = document.querySelector('.content-body') || document.querySelector('.app-content');
        if (!contentRoot) return;

        function finalizeAdminReveal(el) {
            el.classList.add('admin-reveal-done');
            el.style.transitionDelay = '';
        }

        function revealAdminEl(el) {
            if (el.classList.contains('is-visible')) return;
            el.classList.add('is-visible');

            const anims = typeof el.getAnimations === 'function' ? el.getAnimations() : [];
            if (anims.length === 0) {
                setTimeout(function () { finalizeAdminReveal(el); }, prefersReduced ? 420 : 680);
            } else {
                const onEnd = function (e) {
                    if (e.target === el) {
                        el.removeEventListener('transitionend', onEnd);
                        finalizeAdminReveal(el);
                    }
                };
                el.addEventListener('transitionend', onEnd);
                setTimeout(function () { finalizeAdminReveal(el); }, 1050);
            }

            // Trigger KPI counters inside this revealed block
            el.querySelectorAll('.small-box .inner h3, .info-box-number, [data-count]').forEach(animateAdminCounter);
        }

        const selectors = [
            '.small-box',
            '.info-box',
            '.stat-card',
            '.kpi-card',
            '.chart-card-modern',
            '.shortcut-btn',
            '.card',
            '.callout',
            '.accordion-item',
            '.admin-reveal'
        ];

        const candidates = new Set();
        contentRoot.querySelectorAll(selectors.join(', ')).forEach(function (el) {
            if (
                !el ||
                el.classList.contains('is-visible') ||
                el.closest('.modal') ||
                el.closest('dialog') ||
                el.closest('.dropdown-menu') ||
                el.closest('.swal2-container') ||
                el.closest('.select2-container') ||
                el.closest('.tab-pane:not(.active)')
            ) {
                return;
            }
            candidates.add(el);
        });

        // Deduplicate: only animate top-most containers so nested cards/widgets never double-hide
        const targets = Array.from(candidates).filter(function (el) {
            let parent = el.parentElement;
            while (parent && parent !== contentRoot) {
                if (candidates.has(parent)) return false;
                parent = parent.parentElement;
            }
            return true;
        });

        targets.forEach(function (el) {
            el.classList.add('admin-reveal');
            if (
                !el.classList.contains('admin-reveal-up') &&
                !el.classList.contains('admin-reveal-left') &&
                !el.classList.contains('admin-reveal-right') &&
                !el.classList.contains('admin-reveal-scale')
            ) {
                if (el.classList.contains('small-box') || el.classList.contains('info-box') || el.classList.contains('shortcut-btn')) {
                    el.classList.add('admin-reveal-scale');
                } else {
                    el.classList.add('admin-reveal-up');
                }
            }

            // Subtle sibling stagger for cards in a grid row
            if (!prefersReduced) {
                const col = el.closest('[class*="col-"]');
                if (col && col.parentElement) {
                    const idx = Array.prototype.indexOf.call(col.parentElement.children, col);
                    if (idx > 0) {
                        el.style.transitionDelay = ((idx % 4) * 65) + 'ms';
                    }
                }
            }
        });

        if ('IntersectionObserver' in window) {
            const observer = new IntersectionObserver(function (entries, obs) {
                entries.forEach(function (entry) {
                    if (entry.isIntersecting) {
                        revealAdminEl(entry.target);
                        obs.unobserve(entry.target);
                    }
                });
            }, {
                root: null,
                rootMargin: '0px 0px -24px 0px',
                threshold: 0.04
            });

            const vh = window.innerHeight || document.documentElement.clientHeight;
            let initialCount = 0;

            targets.forEach(function (el) {
                const rect = el.getBoundingClientRect();
                if (rect.bottom < 0) {
                    revealAdminEl(el);
                } else if (rect.top < vh * 0.96 && rect.bottom > 0) {
                    const stagger = prefersReduced ? 0 : Math.min(initialCount, 6) * 55;
                    initialCount++;
                    setTimeout(function () { revealAdminEl(el); }, 30 + stagger);
                } else {
                    observer.observe(el);
                }
            });
        } else {
            targets.forEach(revealAdminEl);
        }

        // Reveal items inside Bootstrap tabs cleanly when user switches tabs
        document.querySelectorAll('[data-bs-toggle="tab"], [data-bs-toggle="pill"], [data-toggle="tab"], [data-toggle="pill"]').forEach(function (tabBtn) {
            if (tabBtn.dataset.adminTabReveal) return;
            tabBtn.dataset.adminTabReveal = '1';
            tabBtn.addEventListener('shown.bs.tab', function () {
                initAdminMotion();
            });
        });
    }

    function initAll() {
        initSidebar();
        initFullscreen();
        initClock();
        initPasswordToggle();
        initTabsCompat();
        initModalsAndAlertsCompat();
        initDropdownsCompat();
        initTooltips();
        initActiveScroll();
        initDeleteEngine();
        initAdminMotion();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAll);
    } else {
        initAll();
    }

    document.addEventListener('pjax:success', function () {
        initClock();
        initTabsCompat();
        initModalsAndAlertsCompat();
        initDropdownsCompat();
        initTooltips();
        initActiveScroll();
        initAdminMotion();
    });
})();
