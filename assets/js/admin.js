/* =====================================================================
   Admin CRUD engine — reusable across every management page.
   Provides: client-side datatable (search + sort + pagination) and
   AJAX create / edit / delete wired through ajax/admin_crud.php.
   ===================================================================== */
(function () {
    'use strict';

    /* ---- Client-side datatable ------------------------------------- */
    function DataTable(table, opts) {
        const pageSize = opts.pageSize || 10;
        const tbody = table.tBodies[0];
        const allRows = Array.from(tbody.rows).filter(r => !r.dataset.empty);
        let filtered = allRows.slice();
        let page = 1;
        let sortCol = -1, sortDir = 1;

        const searchInput = opts.search ? document.querySelector(opts.search) : null;
        const pager = opts.pager ? document.querySelector(opts.pager) : null;

        function apply() {
            const q = (searchInput?.value || '').trim().toLowerCase();
            filtered = allRows.filter(r => !q || r.textContent.toLowerCase().includes(q));
            if (sortCol >= 0) {
                filtered.sort((a, b) => {
                    const av = a.cells[sortCol]?.dataset.sort ?? a.cells[sortCol]?.textContent.trim() ?? '';
                    const bv = b.cells[sortCol]?.dataset.sort ?? b.cells[sortCol]?.textContent.trim() ?? '';
                    const an = parseFloat(av), bn = parseFloat(bv);
                    const cmp = (!isNaN(an) && !isNaN(bn)) ? an - bn : av.localeCompare(bv);
                    return cmp * sortDir;
                });
            }
            const pages = Math.max(1, Math.ceil(filtered.length / pageSize));
            if (page > pages) page = pages;
            allRows.forEach(r => (r.style.display = 'none'));
            filtered.slice((page - 1) * pageSize, page * pageSize).forEach(r => (r.style.display = ''));
            renderEmpty();
            renderPager(pages);
        }

        function renderEmpty() {
            let er = tbody.querySelector('tr[data-empty]');
            if (!er) {
                er = tbody.insertRow();
                er.dataset.empty = '1';
                const td = er.insertCell();
                td.colSpan = table.tHead.rows[0].cells.length;
                td.className = 'text-center text-muted py-4';
                td.textContent = 'No matching records.';
            }
            er.style.display = filtered.length ? 'none' : '';
        }

        function renderPager(pages) {
            if (!pager) return;
            if (pages <= 1) { pager.innerHTML = ''; return; }
            let html = '';
            const btn = (p, label, dis, act) =>
                `<li class="page-item ${dis ? 'disabled' : ''} ${act ? 'active' : ''}">
                    <button class="page-link" data-page="${p}">${label}</button></li>`;
            html += btn(page - 1, '&laquo;', page === 1, false);
            for (let p = 1; p <= pages; p++) {
                if (p === 1 || p === pages || Math.abs(p - page) <= 1) html += btn(p, p, false, p === page);
                else if (Math.abs(p - page) === 2) html += `<li class="page-item disabled"><span class="page-link">…</span></li>`;
            }
            html += btn(page + 1, '&raquo;', page === pages, false);
            pager.innerHTML = html;
            pager.querySelectorAll('button[data-page]').forEach(b =>
                b.addEventListener('click', () => { page = parseInt(b.dataset.page); apply(); }));
        }

        searchInput?.addEventListener('input', () => { page = 1; apply(); });
        Array.from(table.tHead.rows[0].cells).forEach((th, i) => {
            if (th.dataset.sort === 'false') return;
            th.style.cursor = 'pointer';
            th.addEventListener('click', () => {
                sortDir = (sortCol === i) ? -sortDir : 1;
                sortCol = i;
                Array.from(table.tHead.rows[0].cells).forEach(c => c.querySelector('.sort-caret')?.remove());
                const caret = document.createElement('i');
                caret.className = 'bi sort-caret ms-1 ' + (sortDir === 1 ? 'bi-caret-up-fill' : 'bi-caret-down-fill');
                caret.style.fontSize = '.7rem';
                th.appendChild(caret);
                apply();
            });
        });

        apply();
    }

    /* ---- Form fill helper ------------------------------------------ */
    function fillForm(form, data) {
        form.reset();
        // clear checkboxes first
        form.querySelectorAll('input[type=checkbox]').forEach(c => (c.checked = false));
        Object.entries(data).forEach(([key, val]) => {
            const multi = form.querySelectorAll(`[name="${key}[]"]`);
            if (multi.length && Array.isArray(val)) {
                const set = new Set(val.map(String));
                multi.forEach(el => { if (set.has(el.value)) el.checked = true; });
                return;
            }
            const el = form.elements[key];
            if (!el) return;
            if (el.type === 'checkbox') el.checked = !!(+val || val === true);
            else el.value = val ?? '';
        });
    }

    /* ---- Wire everything on load ----------------------------------- */
    document.addEventListener('DOMContentLoaded', function () {

        // Datatables (any table with data-datatable)
        document.querySelectorAll('table[data-datatable]').forEach(t =>
            DataTable(t, {
                pageSize: parseInt(t.dataset.pageSize) || 10,
                search: t.dataset.search,
                pager: t.dataset.pager,
            }));

        // Add buttons: reset the target form + open modal
        document.querySelectorAll('[data-add]').forEach(btn => btn.addEventListener('click', () => {
            const form = document.querySelector(btn.dataset.add);
            if (!form) return;
            fillForm(form, {});
            form.elements['id'] && (form.elements['id'].value = '');
            const titleEl = document.querySelector(form.dataset.title);
            if (titleEl) titleEl.textContent = btn.dataset.addTitle || 'Add new';
        }));

        // Edit buttons: fill the form with row JSON
        document.querySelectorAll('[data-edit]').forEach(btn => btn.addEventListener('click', () => {
            const form = document.querySelector(btn.dataset.target);
            if (!form) return;
            let data = {};
            try { data = JSON.parse(btn.dataset.edit); } catch (e) {}
            fillForm(form, data);
            const titleEl = document.querySelector(form.dataset.title);
            if (titleEl) titleEl.textContent = btn.dataset.editTitle || 'Edit';
        }));

        // CRUD form submit
        document.querySelectorAll('form.crud-form').forEach(form => form.addEventListener('submit', async function (e) {
            e.preventDefault();
            const btn = form.querySelector('[type=submit]');
            LU.loading(btn, true, 'Saving…');
            const data = {};
            new FormData(form).forEach((v, k) => {
                if (k.endsWith('[]')) { (data[k] ??= []).push(v); }
                else data[k] = v;
            });
            data.entity = form.dataset.entity;
            data.action = 'save';
            try {
                const res = await LU.post('ajax/admin_crud.php', flatten(data));
                LU.loading(btn, false);
                if (res.success) {
                    sessionStorage.setItem('lu_flash', JSON.stringify({ m: res.message, t: 'success' }));
                    // Some saves (e.g. course create) return a redirect target.
                    if (res.data && res.data.redirect) { window.location.href = res.data.redirect; }
                    else location.reload();
                } else {
                    LU.toast(res.message || 'Could not save.', 'danger');
                }
            } catch (err) { LU.loading(btn, false); LU.toast('Server error. Please retry.', 'danger'); }
        }));

        // Delete buttons
        document.querySelectorAll('[data-delete]').forEach(btn => btn.addEventListener('click', async function () {
            const name = btn.dataset.name || 'this record';
            if (!confirm(`Delete ${name}? This cannot be undone.`)) return;
            try {
                const res = await LU.post('ajax/admin_crud.php', {
                    entity: btn.dataset.entity, action: 'delete', id: btn.dataset.id,
                });
                if (res.success) {
                    sessionStorage.setItem('lu_flash', JSON.stringify({ m: res.message, t: 'success' }));
                    location.reload();
                } else LU.toast(res.message || 'Could not delete.', 'danger');
            } catch (e) { LU.toast('Server error. Please retry.', 'danger'); }
        }));

        // Show any post-reload flash
        const f = sessionStorage.getItem('lu_flash');
        if (f) { sessionStorage.removeItem('lu_flash'); try { const o = JSON.parse(f); LU.toast(o.m, o.t); } catch (e) {} }
    });

    // FormData with []-arrays -> repeated keys for LU.post
    function flatten(data) {
        const out = {};
        Object.entries(data).forEach(([k, v]) => {
            if (Array.isArray(v)) v.forEach((val, i) => (out[`${k.replace(/\[\]$/, '')}[${i}]`] = val));
            else out[k] = v;
        });
        return out;
    }

    window.LU = window.LU || {};
    window.LU.DataTable = DataTable;
})();
