@extends('layouts.admin')

@section('title', 'Manage Packages')

@push('styles')
<style>
    .pkg-page { padding: 0.25rem 0 2rem; }
    .pkg-head { margin-bottom: 1.5rem; }
    .pkg-head h1 { font-family: 'Source Serif 4', Georgia, serif; font-size: 1.75rem; font-weight: 500; color: #0f172a; margin-bottom: 0.25rem; }
    .pkg-head p { color: #64748b; font-size: 0.875rem; }
    .pkg-grid { display: grid; grid-template-columns: 1fr 340px; gap: 1.5rem; align-items: start; }
    @media (max-width: 1024px) { .pkg-grid { grid-template-columns: 1fr; } }
    .pkg-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 1.25rem; overflow-x: auto; }
    .pkg-table { width: 100%; min-width: 540px; border-collapse: collapse; font-size: 0.875rem; }
    .pkg-table th { text-align: left; font-size: 0.7rem; letter-spacing: 0.06em; text-transform: uppercase; color: #64748b; padding: 0.65rem 0.75rem; border-bottom: 1px solid #e2e8f0; }
    .pkg-table td { padding: 0.9rem 0.75rem; border-bottom: 1px solid #f1f5f9; vertical-align: middle; color: #0f172a; }
    .pkg-badge { display: inline-flex; align-items: center; gap: 0.3rem; padding: 0.25rem 0.65rem; border-radius: 999px; font-size: 0.72rem; font-weight: 600; letter-spacing: 0.03em; }
    .pkg-badge.standard { background: #f1f5f9; color: #475569; }
    .pkg-badge.featured { background: #fce7f3; color: #9d174d; }
    .pkg-actions { display: flex; align-items: center; gap: 0.75rem; }
    .pkg-link-btn { background: none; border: none; color: #334155; font-size: 0.82rem; font-weight: 500; cursor: pointer; padding: 0; }
    .pkg-link-btn:hover { color: #0f172a; text-decoration: underline; }
    .pkg-icon-btn { background: none; border: none; color: #64748b; cursor: pointer; font-size: 1rem; padding: 0.2rem; }
    .pkg-icon-btn:hover { color: #b91c1c; }
    .pkg-add-btn { background: #672635; color: #fff; border: none; border-radius: 8px; padding: 0.6rem 1.1rem; font-size: 0.85rem; font-weight: 600; cursor: pointer; margin-bottom: 1rem; }
    .pkg-add-btn:hover { background: #521d29; }
    .pkg-panel h2 { font-family: 'Source Serif 4', Georgia, serif; font-size: 1.25rem; font-weight: 500; margin-bottom: 1rem; color: #0f172a; }
    .pkg-field { display: flex; flex-direction: column; gap: 0.35rem; margin-bottom: 0.9rem; }
    .pkg-field label { font-size: 0.78rem; color: #475569; font-weight: 500; }
    .pkg-field input, .pkg-field select, .pkg-field textarea { width: 100%; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0.55rem 0.75rem; font-size: 0.875rem; font-family: inherit; color: #0f172a; background: #fff; }
    .pkg-field textarea { min-height: 74px; resize: vertical; }
    .pkg-form-actions { display: flex; gap: 0.65rem; margin-top: 1.1rem; }
    .pkg-save-btn { flex: 1; background: #672635; color: #fff; border: none; border-radius: 8px; padding: 0.65rem 1rem; font-size: 0.85rem; font-weight: 600; cursor: pointer; }
    .pkg-save-btn:disabled { opacity: 0.6; cursor: not-allowed; }
    .pkg-cancel-btn { background: #f1f5f9; color: #334155; border: none; border-radius: 8px; padding: 0.65rem 1rem; font-size: 0.85rem; font-weight: 500; cursor: pointer; }
    .pkg-toast { margin-bottom: 1rem; padding: 0.65rem 0.9rem; border-radius: 8px; font-size: 0.85rem; background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; }
    .pkg-toast.error { background: #fef2f2; color: #991b1b; border-color: #fecaca; }
</style>
@endpush

@section('content')
<div class="pkg-page" id="admin-packages-app">
    <div class="pkg-head">
        <h1>Manage Packages</h1>
        <p>Configure your studio's offerings packages and public visibility. All packages sync directly with client packages &amp; booking calendars.</p>
    </div>

    <div id="pkg-toast" class="pkg-toast" hidden></div>

    <div class="pkg-grid">
        <div class="pkg-card">
            <table class="pkg-table">
                <thead>
                    <tr>
                        <th>SERVICES</th>
                        <th>PACKAGE NAME</th>
                        <th>PACKAGE INCLUDE</th>
                        <th>FEATURES</th>
                        <th>ACTION</th>
                    </tr>
                </thead>
                <tbody id="pkg-tbody">
                    <tr><td colspan="5" style="color:#64748b;">Loading packages...</td></tr>
                </tbody>
            </table>
        </div>

        <div>
            <button type="button" class="pkg-add-btn" id="pkg-add-btn">+ Add Package</button>

            <div class="pkg-card pkg-panel">
                <h2 id="pkg-form-title">Edit Package</h2>

                <form id="pkg-form">
                    <div class="pkg-field">
                        <label for="pkg-service">Service Name</label>
                        <select id="pkg-service" name="service_id">
                            <option value="">General / All Services</option>
                        </select>
                    </div>

                    <div class="pkg-field">
                        <label for="pkg-name">Package Name</label>
                        <input type="text" id="pkg-name" name="name" placeholder="e.g. Package 01" required>
                    </div>

                    <div class="pkg-field">
                        <label for="pkg-price">Price (LKR)</label>
                        <input type="number" id="pkg-price" name="price" min="0" step="0.01" value="0" required>
                    </div>

                    <div class="pkg-field">
                        <label for="pkg-includes">Includes &amp; Deliverables</label>
                        <textarea id="pkg-includes" name="description" placeholder="Photoshoot Only, 12X18 Frames..."></textarea>
                    </div>

                    <div class="pkg-field">
                        <label for="pkg-featured">Features</label>
                        <select id="pkg-featured" name="is_featured">
                            <option value="0">Standard</option>
                            <option value="1">Featured</option>
                        </select>
                    </div>

                    <div class="pkg-form-actions">
                        <button type="submit" class="pkg-save-btn" id="pkg-save-btn">Save Changes</button>
                        <button type="button" class="pkg-cancel-btn" id="pkg-cancel-btn">Cancel</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    'use strict';
    var packages = [];
    var services = [];
    var editingId = null;

    var tbody = document.getElementById('pkg-tbody');
    var serviceSelect = document.getElementById('pkg-service');
    var nameInput = document.getElementById('pkg-name');
    var priceInput = document.getElementById('pkg-price');
    var includesInput = document.getElementById('pkg-includes');
    var featuredSelect = document.getElementById('pkg-featured');
    var formTitle = document.getElementById('pkg-form-title');
    var saveBtn = document.getElementById('pkg-save-btn');
    var toast = document.getElementById('pkg-toast');

    function apiFetch(url, opts) {
        return window.adminAuth ? window.adminAuth.fetch(url, opts) : fetch(url, opts);
    }

    function showToast(msg, isError) {
        toast.textContent = msg;
        toast.className = 'pkg-toast' + (isError ? ' error' : '');
        toast.hidden = false;
        setTimeout(function () { toast.hidden = true; }, 3500);
    }

    function serviceNameFor(id) {
        if (!id) return 'General';
        var found = services.find(function (s) { return String(s._id || s.id) === String(id); });
        return found ? found.name : id;
    }

    function slugify(str) {
        return String(str || '').toLowerCase().trim().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '') || ('pkg-' + Date.now());
    }

    function renderTable() {
        if (!packages.length) {
            tbody.innerHTML = '<tr><td colspan="5" style="color:#64748b;">No packages found. Click "+ Add Package" to create one.</td></tr>';
            return;
        }
        tbody.innerHTML = packages.map(function (pkg) {
            var id = pkg._id || pkg.id;
            var badge = pkg.is_featured
                ? '<span class="pkg-badge featured"><i class="ti ti-star"></i> FEATURED</span>'
                : '<span class="pkg-badge standard">STANDARD</span>';
            var inc = pkg.description || (Array.isArray(pkg.features) ? pkg.features.join('<br>') : '-');
            return '<tr>' +
                '<td>' + escapeHtml(serviceNameFor(pkg.service_id)) + '</td>' +
                '<td>' + escapeHtml(pkg.name || '') + '</td>' +
                '<td>' + inc + '</td>' +
                '<td>' + badge + '</td>' +
                '<td class="pkg-actions">' +
                    '<button type="button" class="pkg-link-btn" data-edit="' + id + '">Edit</button>' +
                    '<button type="button" class="pkg-icon-btn" data-del="' + id + '" aria-label="Delete"><i class="ti ti-trash"></i></button>' +
                '</td>' +
            '</tr>';
        }).join('');
    }

    function escapeHtml(s) {
        return String(s).replace(/[&<>"']/g, function (c) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
        });
    }

    function resetForm(pkg) {
        if (pkg) {
            editingId = pkg._id || pkg.id;
            formTitle.textContent = 'Edit Package';
            serviceSelect.value = pkg.service_id || '';
            nameInput.value = pkg.name || '';
            priceInput.value = pkg.price != null ? pkg.price : 0;
            includesInput.value = pkg.description || (Array.isArray(pkg.features) ? pkg.features.join(', ') : '');
            featuredSelect.value = pkg.is_featured ? '1' : '0';
        } else {
            editingId = null;
            formTitle.textContent = 'Add Package';
            serviceSelect.value = '';
            nameInput.value = '';
            priceInput.value = 0;
            includesInput.value = '';
            featuredSelect.value = '0';
        }
    }

    function loadAll() {
        Promise.all([
            fetch('/api/services').then(function (r) { return r.json(); }).catch(function () { return {}; }),
            apiFetch('/api/admin/packages').then(function (r) { return r.json(); })
        ]).then(function (results) {
            var svcRes = results[0] || {};
            services = Array.isArray(svcRes.data) ? svcRes.data : [];
            serviceSelect.innerHTML = '<option value="">General / All Services</option>' +
                services.map(function (s) {
                    var sid = s._id || s.id;
                    return '<option value="' + escapeHtml(sid) + '">' + escapeHtml(s.name) + '</option>';
                }).join('');

            var pkgRes = results[1] || {};
            packages = Array.isArray(pkgRes.data) ? pkgRes.data : [];
            renderTable();
            if (packages.length && !editingId) {
                resetForm(packages[0]);
            }
        }).catch(function () {
            tbody.innerHTML = '<tr><td colspan="5" style="color:#b91c1c;">Failed to load packages.</td></tr>';
        });
    }

    tbody.addEventListener('click', function (e) {
        var editBtn = e.target.closest('[data-edit]');
        if (editBtn) {
            var id = editBtn.getAttribute('data-edit');
            var pkg = packages.find(function (p) { return String(p._id || p.id) === String(id); });
            if (pkg) resetForm(pkg);
            return;
        }
        var delBtn = e.target.closest('[data-del]');
        if (delBtn) {
            var did = delBtn.getAttribute('data-del');
            if (!confirm('Delete this package?')) return;
            apiFetch('/api/admin/packages/' + did, { method: 'DELETE' })
                .then(function (r) { return r.json(); })
                .then(function () {
                    showToast('Package deleted.');
                    if (String(editingId) === String(did)) resetForm(null);
                    loadAll();
                })
                .catch(function () { showToast('Delete failed.', true); });
        }
    });

    document.getElementById('pkg-add-btn').addEventListener('click', function () {
        resetForm(null);
    });

    document.getElementById('pkg-cancel-btn').addEventListener('click', function () {
        resetForm(packages[0] || null);
    });

    document.getElementById('pkg-form').addEventListener('submit', function (e) {
        e.preventDefault();
        saveBtn.disabled = true;
        var payload = {
            service_id: serviceSelect.value || null,
            name: nameInput.value.trim(),
            slug: slugify(nameInput.value),
            price: Number(priceInput.value || 0),
            description: includesInput.value.trim(),
            is_featured: featuredSelect.value === '1',
            status: 'active'
        };
        var url = editingId ? '/api/admin/packages/' + editingId : '/api/admin/packages';
        var method = editingId ? 'PUT' : 'POST';

        apiFetch(url, {
            method: method,
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
            body: JSON.stringify(payload)
        })
        .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, data: d }; }); })
        .then(function (res) {
            saveBtn.disabled = false;
            if (!res.ok) {
                showToast((res.data && res.data.message) || 'Failed to save package.', true);
                return;
            }
            showToast(res.data.message || 'Package saved.');
            loadAll();
        })
        .catch(function () {
            saveBtn.disabled = false;
            showToast('Network error saving package.', true);
        });
    });

    loadAll();
})();
</script>
@endpush
