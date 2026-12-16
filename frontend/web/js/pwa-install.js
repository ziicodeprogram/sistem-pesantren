/**
 * PWA Service Worker Registration (Frontend)
 * Tombol Install App khusus ditampilkan di Backend SIAKAD saja.
 */
(function () {
  'use strict';

  const isStandalone = () =>
    window.matchMedia('(display-mode: standalone)').matches ||
    window.matchMedia('(display-mode: minimal-ui)').matches ||
    window.matchMedia('(display-mode: window-controls-overlay)').matches ||
    window.navigator.standalone === true;

  // Keep all same-origin navigation inside the current PWA window (never open a new browser tab)
  if (isStandalone()) {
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

      if (targetUrl.origin !== window.location.origin) {
        return;
      }

      event.preventDefault();
      window.location.assign(targetUrl.href);
    }, false);
  }

  // Register Service Worker cleanly without blocking page load
  if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
      const swUrl = document.documentElement.dataset.swUrl || './sw.js';
      const swScope = document.documentElement.dataset.swScope || './';
      navigator.serviceWorker.register(swUrl, { scope: swScope }).catch((err) => {
        console.warn('[PWA] Service Worker registration skipped/failed:', err);
      });
    });
  }
})();
