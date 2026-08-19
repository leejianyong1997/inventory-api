/* Stockroom Console — no framework; talks to the /api endpoints,
   all mutable state lives in the `state` object below. */
(() => {
    'use strict';

    const TOKEN_KEY = 'inventory_token';

    const $ = (sel) => document.querySelector(sel);
    const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
    }[c]));

    const state = {
        token: localStorage.getItem(TOKEN_KEY),
        page: 1,
        perPage: 15,
        filters: { search: '', category_id: '', min_price: '', max_price: '', stock_level: '' },
        catQuery: '',   // applied categories search
        supQuery: '',   // applied suppliers search
        categories: [],
        suppliers: [],
        products: [],
        meta: null,
        editing: null,          // product being edited, or null for create
        editingCategory: null,  // category being edited, or null for create
        editingSupplier: null,  // supplier being edited, or null for create
        deleting: null,         // { kind, record } pending delete confirmation
    };

    /* ---------- api helper ---------- */
    async function api(path, options = {}) {
        const headers = { 'Accept': 'application/json', ...(options.headers || {}) };
        if (options.body) headers['Content-Type'] = 'application/json';
        if (state.token) headers['Authorization'] = 'Bearer ' + state.token;

        const res = await fetch('/api' + path, { ...options, headers });

        if (res.status === 401 && state.token) {
            signOut();
            throw new Error('unauthenticated');
        }
        const data = res.status === 204 ? null : await res.json().catch(() => null);
        if (!res.ok) {
            const err = new Error((data && data.message) || 'Request failed');
            err.status = res.status;
            err.errors = (data && data.errors) || {};
            throw err;
        }
        return data;
    }

    /* ---------- view switching ---------- */
    function showLogin() {
        $('#panel-view').classList.add('hidden');
        $('#login-view').classList.remove('hidden');
        $('#login-email').focus();
    }

    function showPanel() {
        $('#login-view').classList.add('hidden');
        $('#panel-view').classList.remove('hidden');
    }

    function signOut() {
        state.token = null;
        localStorage.removeItem(TOKEN_KEY);
        showLogin();
    }

    /* ---------- toast ---------- */
    let toastTimer;
    function toast(message, isError = false) {
        const el = $('#toast');
        el.textContent = message;
        el.classList.toggle('err', isError);
        el.classList.remove('hidden');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => el.classList.add('hidden'), 2400);
    }

    /* ---------- errors ---------- */
    function clearErrors(root) {
        root.querySelectorAll('[data-err]').forEach((el) => { el.textContent = ''; });
    }
    function showErrors(root, errors) {
        Object.entries(errors).forEach(([key, messages]) => {
            const field = key.startsWith('supplier_ids') ? 'supplier_ids' : key;
            const slot = root.querySelector(`[data-err="${field}"]`);
            if (slot) slot.textContent = messages[0];
        });
    }

    /* ---------- login ---------- */
    $('#login-form').addEventListener('submit', async (e) => {
        e.preventDefault();
        const form = $('#login-form');
        clearErrors(form);
        $('#login-btn').disabled = true;
        try {
            const data = await api('/login', {
                method: 'POST',
                body: JSON.stringify({
                    email: $('#login-email').value,
                    password: $('#login-password').value,
                }),
            });
            state.token = data.token;
            localStorage.setItem(TOKEN_KEY, data.token);
            $('#login-password').value = '';
            await enterPanel(data.user);
        } catch (err) {
            if (err.status === 422) showErrors(form, err.errors);
            else if (err.status === 429) toast('Too many attempts — wait a minute', true);
            else if (err.message !== 'unauthenticated') toast('Could not sign in', true);
        } finally {
            $('#login-btn').disabled = false;
        }
    });

    /* ---------- panel boot ---------- */
    async function enterPanel(user) {
        showPanel();
        $('#user-email').textContent = user ? user.email : '';
        await Promise.all([refreshCatalog(), loadProducts()]);
    }

    /* Re-fetch categories & suppliers and re-render what shows them. */
    async function refreshCatalog() {
        const [categories, suppliers] = await Promise.all([
            api('/categories'),
            api('/suppliers'),
        ]);
        state.categories = categories.data;
        state.suppliers = suppliers.data;
        renderCategoryOptions();
        renderCatalogRows();
    }

    function renderCategoryOptions() {
        const filterSel = $('#f-category');
        const formSel = $('#p-category');
        filterSel.length = 1; // keep "All"
        formSel.innerHTML = '<option value="">Select a category</option>';
        state.categories.forEach((c) => {
            filterSel.add(new Option(c.name, c.id));
            formSel.add(new Option(c.name, c.id));
        });

        // Rebuilding resets the selection; restore the applied filter.
        filterSel.value = state.filters.category_id;
        if (filterSel.value !== String(state.filters.category_id)) {
            filterSel.value = '';
            state.filters.category_id = '';
        }
    }

    function renderCatalogRows() {
        const catQuery = state.catQuery;
        const categories = state.categories.filter((c) => !catQuery
            || c.name.toLowerCase().includes(catQuery)
            || (c.description || '').toLowerCase().includes(catQuery));

        const catBody = $('#category-rows');
        catBody.innerHTML = '';
        categories.forEach((c) => {
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td><span class="prod-name">${esc(c.name)}</span></td>
                <td>${c.description ? `<div class="prod-desc" title="${esc(c.description)}">${esc(c.description)}</div>` : ''}</td>
                <td class="num"><span class="price">${c.products_count ?? 0}</span></td>
                <td>
                    <div class="row-actions">
                        <button class="btn btn-ghost" data-cat-edit="${c.id}">Edit</button>
                        <button class="btn btn-ghost" data-cat-delete="${c.id}">Delete</button>
                    </div>
                </td>`;
            catBody.appendChild(tr);
        });
        const catEmpty = $('#category-empty');
        catEmpty.innerHTML = catQuery
            ? '<div class="brand-empty">No matches</div>No categories match this search.'
            : '<div class="brand-empty">No categories</div>Add the first category.';
        catEmpty.classList.toggle('hidden', categories.length > 0);

        const supQuery = state.supQuery;
        const suppliers = state.suppliers.filter((s) => !supQuery
            || s.name.toLowerCase().includes(supQuery)
            || (s.email || '').toLowerCase().includes(supQuery)
            || (s.phone || '').toLowerCase().includes(supQuery));

        const supBody = $('#supplier-rows');
        supBody.innerHTML = '';
        suppliers.forEach((s) => {
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td><span class="prod-name">${esc(s.name)}</span></td>
                <td>${esc(s.email || '')}</td>
                <td>${esc(s.phone || '')}</td>
                <td class="num"><span class="price">${s.products_count ?? 0}</span></td>
                <td>
                    <div class="row-actions">
                        <button class="btn btn-ghost" data-sup-edit="${s.id}">Edit</button>
                        <button class="btn btn-ghost" data-sup-delete="${s.id}">Delete</button>
                    </div>
                </td>`;
            supBody.appendChild(tr);
        });
        const supEmpty = $('#supplier-empty');
        supEmpty.innerHTML = supQuery
            ? '<div class="brand-empty">No matches</div>No suppliers match this search.'
            : '<div class="brand-empty">No suppliers</div>Add the first supplier.';
        supEmpty.classList.toggle('hidden', suppliers.length > 0);
    }

    function applyCatalogSearch(stateKey, inputSel) {
        state[stateKey] = $(inputSel).value.trim().toLowerCase();
        renderCatalogRows();
    }
    $('#cat-filter-apply').addEventListener('click', () => applyCatalogSearch('catQuery', '#cat-search'));
    $('#cat-filter-reset').addEventListener('click', () => { $('#cat-search').value = ''; applyCatalogSearch('catQuery', '#cat-search'); });
    $('#cat-search').addEventListener('keydown', (e) => {
        if (e.key === 'Enter') applyCatalogSearch('catQuery', '#cat-search');
    });
    $('#sup-filter-apply').addEventListener('click', () => applyCatalogSearch('supQuery', '#sup-search'));
    $('#sup-filter-reset').addEventListener('click', () => { $('#sup-search').value = ''; applyCatalogSearch('supQuery', '#sup-search'); });
    $('#sup-search').addEventListener('keydown', (e) => {
        if (e.key === 'Enter') applyCatalogSearch('supQuery', '#sup-search');
    });

    /* ---------- tabs ---------- */
    document.querySelectorAll('[data-tab]').forEach((btn) => btn.addEventListener('click', () => {
        ['products', 'categories', 'suppliers'].forEach((t) => {
            $('#tab-' + t).classList.toggle('hidden', t !== btn.dataset.tab);
        });
        document.querySelectorAll('[data-tab]').forEach((b) => b.classList.toggle('active', b === btn));
    }));

    /* ---------- products ---------- */
    let loadSeq = 0; // drops out-of-order responses

    async function loadProducts() {
        const seq = ++loadSeq;
        $('#table-loading').classList.remove('hidden');
        $('#table-empty').classList.add('hidden');
        try {
            const params = new URLSearchParams({ page: state.page, per_page: state.perPage });
            Object.entries(state.filters).forEach(([k, v]) => { if (v !== '') params.set(k, v); });
            const data = await api('/products?' + params.toString());
            if (seq !== loadSeq) return; // superseded
            state.products = data.data;
            state.meta = data.meta;
            renderRows();
        } catch (err) {
            if (err.message !== 'unauthenticated') toast('Could not load products', true);
        } finally {
            if (seq === loadSeq) $('#table-loading').classList.add('hidden');
        }
    }

    /* Stock classification comes from the API (stock_level + low_stock_threshold). */
    const LEVELS = {
        out_of_stock: { cls: 'out', text: 'Out of stock' },
        low: { cls: 'low', text: 'Low' },
        in_stock: { cls: 'ok', text: 'In stock' },
    };

    function gaugeHtml(product) {
        const { cls, text } = LEVELS[product.stock_level] || LEVELS.in_stock;
        const threshold = product.low_stock_threshold;
        const filled = Math.min(product.stock, threshold);
        let cells = '';
        for (let i = 0; i < threshold; i++) {
            cells += `<i class="${i < filled ? 'fill' : ''}"></i>`;
        }
        return `
            <div class="stock-cell">
                <span class="stock-count">${product.stock}</span>
                <span class="gauge ${cls}" title="${product.stock} unit(s) — low threshold is ${threshold}">${cells}</span>
                <span class="level ${cls}">${text}</span>
            </div>`;
    }

    function renderRows() {
        const tbody = $('#product-rows');
        const empty = $('#table-empty');
        tbody.innerHTML = '';

        if (!state.products.length) {
            const hasFilters = Object.values(state.filters).some((v) => v !== '');
            empty.innerHTML = hasFilters
                ? '<div class="brand-empty">No matches</div>No products match these filters. <br><br><button class="btn btn-ghost" id="empty-reset">Clear filters</button>'
                : '<div class="brand-empty">Empty stockroom</div>No products yet — add the first one. <br><br><button class="btn btn-primary" id="empty-new">New product</button>';
            empty.classList.remove('hidden');
            const resetBtn = $('#empty-reset');
            if (resetBtn) resetBtn.addEventListener('click', resetFilters);
            const newBtn = $('#empty-new');
            if (newBtn) newBtn.addEventListener('click', () => openProductModal(null));
        } else {
            empty.classList.add('hidden');
            state.products.forEach((p) => {
                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td><span class="sku">${esc(p.sku)}</span></td>
                    <td>
                        <div class="prod-name">${esc(p.name)}</div>
                        ${p.description ? `<div class="prod-desc" title="${esc(p.description)}">${esc(p.description)}</div>` : ''}
                    </td>
                    <td>${esc(p.category ? p.category.name : '')}</td>
                    <td>${(p.suppliers || []).map((s) => `<span class="chip">${esc(s.name)}</span>`).join('')}</td>
                    <td class="num"><span class="price">${esc(p.formatted_price)}</span></td>
                    <td>${gaugeHtml(p)}</td>
                    <td>
                        <div class="row-actions">
                            <button class="btn btn-ghost" data-edit="${p.id}">Edit</button>
                            <button class="btn btn-ghost" data-delete="${p.id}">Delete</button>
                        </div>
                    </td>`;
                tbody.appendChild(tr);
            });
        }

        const m = state.meta;
        $('#page-info').textContent = m && m.total
            ? `Page ${m.current_page} of ${m.last_page} · ${m.total} product(s)`
            : '';
        $('#prev-btn').disabled = !m || m.current_page <= 1;
        $('#next-btn').disabled = !m || m.current_page >= m.last_page;
    }

    $('#product-rows').addEventListener('click', (e) => {
        const editBtn = e.target.closest('[data-edit]');
        const deleteBtn = e.target.closest('[data-delete]');
        if (editBtn) {
            const product = state.products.find((p) => p.id === Number(editBtn.dataset.edit));
            openProductModal(product);
        } else if (deleteBtn) {
            const product = state.products.find((p) => p.id === Number(deleteBtn.dataset.delete));
            openConfirm('product', product);
        }
    });

    $('#category-rows').addEventListener('click', (e) => {
        const editBtn = e.target.closest('[data-cat-edit]');
        const deleteBtn = e.target.closest('[data-cat-delete]');
        if (editBtn) {
            openCategoryModal(state.categories.find((c) => c.id === Number(editBtn.dataset.catEdit)));
        } else if (deleteBtn) {
            openConfirm('category', state.categories.find((c) => c.id === Number(deleteBtn.dataset.catDelete)));
        }
    });

    $('#supplier-rows').addEventListener('click', (e) => {
        const editBtn = e.target.closest('[data-sup-edit]');
        const deleteBtn = e.target.closest('[data-sup-delete]');
        if (editBtn) {
            openSupplierModal(state.suppliers.find((s) => s.id === Number(editBtn.dataset.supEdit)));
        } else if (deleteBtn) {
            openConfirm('supplier', state.suppliers.find((s) => s.id === Number(deleteBtn.dataset.supDelete)));
        }
    });

    /* ---------- filters & paging ---------- */
    function readFilters() {
        state.filters = {
            search: $('#f-search').value.trim(),
            category_id: $('#f-category').value,
            min_price: $('#f-min').value,
            max_price: $('#f-max').value,
            stock_level: $('#f-stock').value,
        };
    }
    function resetFilters() {
        $('#f-search').value = '';
        $('#f-category').value = '';
        $('#f-min').value = '';
        $('#f-max').value = '';
        $('#f-stock').value = '';
        readFilters();
        state.page = 1;
        loadProducts();
    }
    $('#filter-apply').addEventListener('click', () => { readFilters(); state.page = 1; loadProducts(); });
    $('#filter-reset').addEventListener('click', resetFilters);
    ['#f-search', '#f-min', '#f-max'].forEach((sel) => $(sel).addEventListener('keydown', (e) => {
        if (e.key === 'Enter') { readFilters(); state.page = 1; loadProducts(); }
    }));
    $('#prev-btn').addEventListener('click', () => { state.page = Math.max(1, state.page - 1); loadProducts(); });
    $('#next-btn').addEventListener('click', () => { state.page++; loadProducts(); });
    $('#per-page').addEventListener('change', (e) => {
        state.perPage = Number(e.target.value);
        state.page = 1;
        loadProducts();
    });

    /* ---------- product modal ---------- */
    function openProductModal(product) {
        state.editing = product;
        const form = $('#product-form');
        form.reset();
        clearErrors(form);
        $('#modal-title').textContent = product ? 'Edit product' : 'New product';
        $('#p-name').value = product ? product.name : '';
        $('#p-sku').value = product ? product.sku : '';
        $('#p-price').value = product ? product.price : '';
        $('#p-stock').value = product ? product.stock : '';
        $('#p-desc').value = product ? (product.description || '') : '';
        $('#p-category').value = product ? product.category_id : '';

        const chosen = new Set((product ? product.suppliers || [] : []).map((s) => s.id));
        $('#p-suppliers').innerHTML = state.suppliers.map((s) => `
            <label>
                <input type="checkbox" value="${s.id}" ${chosen.has(s.id) ? 'checked' : ''}>
                ${esc(s.name)}
            </label>`).join('') || '<span class="prod-desc">No suppliers yet</span>';

        $('#product-overlay').classList.remove('hidden');
        $('#p-name').focus();
    }

    $('#new-product-btn').addEventListener('click', () => openProductModal(null));

    /* Shared create/update submit flow for the three entity modals. */
    function bindEntityForm({ formSel, saveBtnSel, basePath, editingKey, buildPayload, afterSave }) {
        $(formSel).addEventListener('submit', async (e) => {
            e.preventDefault();
            const form = $(formSel);
            clearErrors(form);
            $(saveBtnSel).disabled = true;

            try {
                const editing = state[editingKey];
                if (editing) {
                    await api(basePath + '/' + editing.id, { method: 'PUT', body: JSON.stringify(buildPayload()) });
                    toast('Saved');
                } else {
                    await api(basePath, { method: 'POST', body: JSON.stringify(buildPayload()) });
                    toast('Created');
                }
                closeOverlays();
                await afterSave();
            } catch (err) {
                if (err.status === 422) showErrors(form, err.errors);
                else if (err.message !== 'unauthenticated') toast('Could not save', true);
            } finally {
                $(saveBtnSel).disabled = false;
            }
        });
    }

    bindEntityForm({
        formSel: '#product-form',
        saveBtnSel: '#save-btn',
        basePath: '/products',
        editingKey: 'editing',
        buildPayload: () => ({
            name: $('#p-name').value,
            sku: $('#p-sku').value,
            description: $('#p-desc').value || null,
            price: $('#p-price').value,
            stock: $('#p-stock').value,
            category_id: $('#p-category').value,
            supplier_ids: [...$('#p-suppliers').querySelectorAll('input:checked')].map((i) => Number(i.value)),
        }),
        afterSave: () => loadProducts(),
    });

    /* ---------- category modal ---------- */
    function openCategoryModal(category) {
        state.editingCategory = category;
        const form = $('#category-form');
        form.reset();
        clearErrors(form);
        $('#category-modal-title').textContent = category ? 'Edit category' : 'New category';
        $('#c-name').value = category ? category.name : '';
        $('#c-desc').value = category ? (category.description || '') : '';
        $('#category-overlay').classList.remove('hidden');
        $('#c-name').focus();
    }

    $('#new-category-btn').addEventListener('click', () => openCategoryModal(null));

    bindEntityForm({
        formSel: '#category-form',
        saveBtnSel: '#category-save-btn',
        basePath: '/categories',
        editingKey: 'editingCategory',
        buildPayload: () => ({
            name: $('#c-name').value,
            description: $('#c-desc').value || null,
        }),
        afterSave: () => Promise.all([refreshCatalog(), loadProducts()]),
    });

    /* ---------- supplier modal ---------- */
    function openSupplierModal(supplier) {
        state.editingSupplier = supplier;
        const form = $('#supplier-form');
        form.reset();
        clearErrors(form);
        $('#supplier-modal-title').textContent = supplier ? 'Edit supplier' : 'New supplier';
        $('#s-name').value = supplier ? supplier.name : '';
        $('#s-email').value = supplier ? (supplier.email || '') : '';
        $('#s-phone').value = supplier ? (supplier.phone || '') : '';
        $('#supplier-overlay').classList.remove('hidden');
        $('#s-name').focus();
    }

    $('#new-supplier-btn').addEventListener('click', () => openSupplierModal(null));

    bindEntityForm({
        formSel: '#supplier-form',
        saveBtnSel: '#supplier-save-btn',
        basePath: '/suppliers',
        editingKey: 'editingSupplier',
        buildPayload: () => ({
            name: $('#s-name').value,
            email: $('#s-email').value || null,
            phone: $('#s-phone').value || null,
        }),
        afterSave: () => Promise.all([refreshCatalog(), loadProducts()]),
    });

    /* ---------- delete confirm ---------- */
    const DELETE_NOTES = {
        product: 'The record is soft-deleted and can be restored from the database.',
        category: 'Only categories without products can be deleted.',
        supplier: 'The supplier is removed from every product. This cannot be undone.',
    };

    function openConfirm(kind, record) {
        state.deleting = { kind, record };
        $('#confirm-title').textContent = 'Delete ' + kind;
        $('#confirm-text').innerHTML =
            `Delete <strong>${esc(record.name)}</strong>` +
            (kind === 'product' ? `<span class="sku">${esc(record.sku)}</span>` : '') +
            `?<br><br>${DELETE_NOTES[kind]}`;
        $('#confirm-overlay').classList.remove('hidden');
        $('#confirm-delete-btn').focus();
    }

    $('#confirm-delete-btn').addEventListener('click', async () => {
        if (!state.deleting) return;
        const { kind, record } = state.deleting;
        const path = { product: '/products/', category: '/categories/', supplier: '/suppliers/' }[kind] + record.id;
        try {
            await api(path, { method: 'DELETE' });
            toast('Deleted');
            closeOverlays();
            if (kind === 'product') {
                if (state.products.length === 1 && state.page > 1) state.page--;
                await loadProducts();
            } else {
                await Promise.all([refreshCatalog(), loadProducts()]);
            }
        } catch (err) {
            if (err.status === 422) {
                closeOverlays();
                toast(err.message, true);
            } else if (err.message !== 'unauthenticated') {
                toast('Could not delete', true);
            }
        }
    });

    /* ---------- overlays ---------- */
    function closeOverlays() {
        $('#product-overlay').classList.add('hidden');
        $('#category-overlay').classList.add('hidden');
        $('#supplier-overlay').classList.add('hidden');
        $('#confirm-overlay').classList.add('hidden');
        state.editing = null;
        state.editingCategory = null;
        state.editingSupplier = null;
        state.deleting = null;
    }
    document.querySelectorAll('[data-close]').forEach((btn) => btn.addEventListener('click', closeOverlays));
    document.querySelectorAll('.overlay').forEach((ov) => ov.addEventListener('mousedown', (e) => {
        if (e.target === ov) closeOverlays();
    }));
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closeOverlays();
    });

    /* ---------- sign out ---------- */
    $('#signout-btn').addEventListener('click', signOut);

    /* ---------- boot ---------- */
    (async () => {
        if (!state.token) { showLogin(); return; }
        try {
            const user = await api('/user');
            await enterPanel(user);
        } catch {
            /* api() already switched to login on 401 */
            if (!$('#login-view').classList.contains('hidden')) return;
            showLogin();
        }
    })();
})();
