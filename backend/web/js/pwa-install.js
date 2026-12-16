/**
 * PWA Registration & Install App Controller (Backend SIAKAD)
 * Follows Modern Web Guidance (`install-web-app`):
 * - Uses navigator.install() when supported, falling back to beforeinstallprompt
 * - Keeps Install button hidden until an install mechanism is actually available
 * - Uses aria-disabled instead of disabled so focus is preserved
 * - Discards single-use beforeinstallprompt before awaiting userChoice
 */
(function () {
  'use strict';

  const isStandalone = () =>
    window.matchMedia('(display-mode: standalone)').matches ||
    window.matchMedia('(display-mode: minimal-ui)').matches ||
    window.matchMedia('(display-mode: window-controls-overlay)').matches ||
    window.navigator.standalone === true;

  // 0. Keep all in-app navigation inside the current PWA window (never spawn a new browser tab)
  function bindStandaloneSameTabNavigation() {
    if (!isStandalone()) return;

    document.addEventListener('click', (event) => {
      if (event.defaultPrevented) return;
      if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
        return;
      }

      const link = event.target && event.target.closest ? event.target.closest('a[href]') : null;
      if (!link) return;

      const rawHref = (link.getAttribute('href') || '').trim();
      if (
        !rawHref ||
        rawHref.startsWith('#') ||
        rawHref.startsWith('javascript:') ||
        rawHref.startsWith('mailto:') ||
        rawHref.startsWith('tel:') ||
        link.hasAttribute('download') ||
        link.hasAttribute('data-method') ||
        link.hasAttribute('data-confirm') ||
        link.hasAttribute('data-bs-toggle') ||
        link.hasAttribute('data-toggle') ||
        link.dataset.pwaExternal === '1'
      ) {
        return;
      }

      let targetUrl;
      try {
        targetUrl = new URL(link.href, window.location.href);
      } catch (e) {
        return;
      }

      // Only intercept same-origin HTTP/HTTPS links (external links like wa.me / Google Maps remain untouched)
      if (targetUrl.origin !== window.location.origin) {
        return;
      }

      // Keep same-origin navigation inside the active PWA window/tab
      event.preventDefault();
      window.location.assign(targetUrl.href);
    }, false);
  }
  bindStandaloneSameTabNavigation();

  // 1. Register Service Worker cleanly without interfering with sessions/login/routing
  if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
      const swUrl = document.documentElement.dataset.swUrl || './sw.js';
      const swScope = document.documentElement.dataset.swScope || './';
      navigator.serviceWorker.register(swUrl, { scope: swScope }).catch((err) => {
        console.warn('[PWA] Service Worker registration skipped/failed:', err);
      });
    });
  }

  // 2. Install App button wiring
  let deferredInstallPrompt = undefined;
  const supportsWebInstall = typeof Navigator !== 'undefined' && typeof Navigator.prototype.install === 'function';

  function getInstallButtons() {
    return Array.from(document.querySelectorAll('[data-pwa-install-btn]'));
  }

  function setStatus(msg) {
    const el = document.getElementById('pwa-install-status');
    if (el) el.textContent = msg;
  }

  function updateButtonsVisibility(visible) {
    const show = Boolean(visible) && !isStandalone();
    getInstallButtons().forEach((btn) => {
      btn.hidden = !show;
    });
  }

  window.addEventListener('beforeinstallprompt', (event) => {
    event.preventDefault();
    deferredInstallPrompt = event;
    if (!supportsWebInstall) {
      updateButtonsVisibility(true);
    }
  });

  window.addEventListener('appinstalled', () => {
    deferredInstallPrompt = undefined;
    updateButtonsVisibility(false);
    setStatus('Aplikasi SIAKAD berhasil diinstal di perangkat Anda.');
  });

  function bindInstallHandlers() {
    if (supportsWebInstall && !isStandalone()) {
      updateButtonsVisibility(true);
    } else if (deferredInstallPrompt && !isStandalone()) {
      updateButtonsVisibility(true);
    }

    getInstallButtons().forEach((btn) => {
      if (btn.dataset.pwaBound === '1') return;
      btn.dataset.pwaBound = '1';

      btn.addEventListener('click', async () => {
        if (btn.getAttribute('aria-disabled') === 'true') {
          return;
        }
        btn.setAttribute('aria-disabled', 'true');

        try {
          if (supportsWebInstall) {
            await navigator.install();
            setStatus('Aplikasi SIAKAD berhasil diinstal atau dibuka.');
            updateButtonsVisibility(false);
          } else if (deferredInstallPrompt) {
            const promptEvent = deferredInstallPrompt;
            deferredInstallPrompt = undefined;
            await promptEvent.prompt();
            const { outcome } = await promptEvent.userChoice;
            setStatus(outcome === 'accepted' ? 'Aplikasi SIAKAD berhasil diinstal.' : 'Instalasi dibatalkan.');
            if (!deferredInstallPrompt) {
              updateButtonsVisibility(false);
            }
          }
        } catch (error) {
          if (error && error.name === 'AbortError') {
            setStatus('Instalasi dibatalkan.');
          } else {
            setStatus('Instalasi tidak dapat dimulai.');
            console.error('[PWA] Install error:', error);
          }
        } finally {
          btn.removeAttribute('aria-disabled');
        }
      });
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', bindInstallHandlers);
  } else {
    bindInstallHandlers();
  }
})();
