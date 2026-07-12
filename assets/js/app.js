/* =====================================================================
   Lebanese University Scheduler — shared front-end helpers.
   Exposes a small `LU` namespace: toasts, AJAX with CSRF, form helpers.
   ===================================================================== */
(function (window, document) {
    'use strict';

    // BASE_URL + CSRF token are injected via <meta> tags by header.php / login.php
    const meta = (name) => {
        const el = document.querySelector(`meta[name="${name}"]`);
        return el ? el.getAttribute('content') : '';
    };

    const LU = {
        base: meta('app-base') || '',
        csrf: meta('csrf-token') || '',

        /** Build an app-relative URL. */
        url(path) {
            return this.base + '/' + String(path).replace(/^\/+/, '');
        },

        /** Toast notification. type: success | danger | warning | info */
        toast(message, type = 'success', timeout = 3800) {
            let stack = document.getElementById('toast-stack');
            if (!stack) {
                stack = document.createElement('div');
                stack.id = 'toast-stack';
                document.body.appendChild(stack);
            }
            const icons = {
                success: 'bi-check-circle-fill',
                danger: 'bi-x-octagon-fill',
                warning: 'bi-exclamation-triangle-fill',
                info: 'bi-info-circle-fill',
            };
            const el = document.createElement('div');
            el.className = `lu-toast t-${type}`;
            el.innerHTML =
                `<i class="bi ${icons[type] || icons.info} t-icon"></i>` +
                `<div class="flex-grow-1 small">${message}</div>` +
                `<button class="btn-close btn-close-sm ms-1" aria-label="Close"></button>`;
            el.querySelector('.btn-close').addEventListener('click', () => el.remove());
            stack.appendChild(el);
            if (timeout) setTimeout(() => el.remove(), timeout);
        },

        /**
         * POST JSON/form data to an app endpoint. Automatically attaches the
         * CSRF token (header + body). Returns the parsed JSON envelope.
         */
        async post(path, data = {}) {
            const body = new FormData();
            Object.entries(data).forEach(([k, v]) => body.append(k, v));
            body.append('csrf_token', this.csrf);

            const res = await fetch(this.url(path), {
                method: 'POST',
                headers: { 'X-CSRF-Token': this.csrf, 'X-Requested-With': 'XMLHttpRequest' },
                body,
            });
            let json;
            try { json = await res.json(); }
            catch { throw new Error('Unexpected server response.'); }
            return json;
        },

        /** GET JSON from an app endpoint (query params object). */
        async get(path, params = {}) {
            const qs = new URLSearchParams(params).toString();
            const res = await fetch(this.url(path) + (qs ? '?' + qs : ''), {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
            });
            return res.json();
        },

        /** Toggle a submit button into a loading state. */
        loading(btn, on, label = 'Working…') {
            if (!btn) return;
            if (on) {
                btn.dataset.orig = btn.innerHTML;
                btn.disabled = true;
                btn.innerHTML = `<span class="spinner-lu"></span> ${label}`;
            } else {
                btn.disabled = false;
                if (btn.dataset.orig) btn.innerHTML = btn.dataset.orig;
            }
        },
    };

    // Sidebar toggle for mobile (present from Phase 4 onward).
    document.addEventListener('click', (ev) => {
        if (ev.target.closest('[data-sidebar-toggle]')) {
            document.querySelector('.sidebar')?.classList.toggle('open');
        }
    });

    // Modals are authored inside .content, which runs a CSS transform animation.
    // A transformed ancestor becomes the containing block for the modal's
    // position:fixed, trapping it *below* Bootstrap's backdrop — so clicks hit
    // the backdrop and the page appears frozen. Relocating each modal to <body>
    // right before it opens guarantees correct positioning + clickability.
    document.addEventListener('show.bs.modal', (ev) => {
        if (ev.target && ev.target.parentNode !== document.body) {
            document.body.appendChild(ev.target);
        }
    });

    window.LU = LU;
})(window, document);
