(function () {
    'use strict';

    // admin-guard.js creates window.adminAuth. If it is missing, the user is being sent to login.
    if (!window.adminAuth) { return; }
    var api = window.adminAuth;

    var STATUS_LABEL = {
        new: 'New', replied: 'Replied', in_review: 'In review',
        converted: 'Converted', archived: 'Archived'
    };

    var state = {
        tab: 'all', search: '', priority: '',
        page: 1, perPage: 10, lastPage: 1, total: 0,
        rows: [], current: null
    };
    var requestCounter = 0;   // used to ignore old responses when the user types fast

    function $(id) { return document.getElementById(id); }

    // ---------- helpers ----------
    function esc(value) {
        return String(value == null ? '' : value).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    function idOf(inq) { return inq.id != null ? inq.id : inq._id; }

    function fmtDate(value) {
        if (!value) { return '--'; }
        var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(value);
        var d = m ? new Date(+m[1], +m[2] - 1, +m[3]) : new Date(value);
        if (isNaN(d)) { return String(value); }
        return d.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });
    }

    function fmtDateTime(value) {
        var d = new Date(value);
        if (!value || isNaN(d)) { return ''; }
        return d.toLocaleString('en-GB', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
    }

    function firstError(err) {
        var errors = err && err.errors ? err.errors : {};
        var keys = Object.keys(errors);
        if (keys.length && errors[keys[0]].length) { return errors[keys[0]][0]; }
        return (err && err.message) || 'Something went wrong.';
    }

    var toastTimer;
    function toast(message, isError) {
        var box = $('toast');
        box.textContent = message;
        box.classList.toggle('is-error', !!isError);
        box.hidden = false;
        clearTimeout(toastTimer);
        toastTimer = setTimeout(function () { box.hidden = true; }, 3000);
    }

    function pill(kind, label) {
        return '<span class="pill pill-' + esc(kind) + '">' + esc(label) + '</span>';
    }

    // ---------- summary: tab counts + small stats ----------
    function loadSummary() {
        api.json('/api/admin/inquiries/summary').then(function (res) {
            var d = res.data || {};
            var counts = d.counts || {};

            document.querySelectorAll('[data-count]').forEach(function (el) {
                el.textContent = counts[el.getAttribute('data-count')] || 0;
            });

            document.querySelector('[data-stat="weekly_inflow"]').textContent = d.weekly_inflow || 0;
            document.querySelector('[data-stat="avg_response"]').textContent =
                d.avg_response_hours == null ? '--' : d.avg_response_hours + ' h';
            document.querySelector('[data-stat="conversion"]').textContent = (d.conversion_rate || 0) + '%';
        }).catch(function () {});
    }

    // ---------- list ----------
    function loadList() {
        var myRequest = ++requestCounter;
        var params = new URLSearchParams({ tab: state.tab, page: state.page, per_page: state.perPage });
        if (state.search)   { params.set('search', state.search); }
        if (state.priority) { params.set('priority', state.priority); }

        api.json('/api/admin/inquiries?' + params.toString()).then(function (res) {
            if (myRequest !== requestCounter) { return; }

            var p = res.data || {};
            state.rows = p.data || [];
            state.lastPage = p.last_page || 1;
            state.total = p.total || 0;

            // e.g. we deleted the last row of the last page
            if (state.page > state.lastPage) {
                state.page = state.lastPage;
                loadList();
                return;
            }
            renderRows(p);
        }).catch(function (err) {
            if (myRequest !== requestCounter) { return; }
            $('inq-body').innerHTML = '<tr><td colspan="7" class="inq-empty">Could not load inquiries. ' + esc(err.message) + '</td></tr>';
        });
    }

    function renderRows(p) {
        var body = $('inq-body');

        if (!state.rows.length) {
            body.innerHTML = '<tr><td colspan="7" class="inq-empty">No inquiries found.</td></tr>';
        } else {
            body.innerHTML = state.rows.map(function (inq) {
                return '<tr data-id="' + esc(idOf(inq)) + '">' +
                    '<td>' + esc(inq.reference_number) + '</td>' +
                    '<td>' + esc(inq.client_name) + '<small>' + esc(inq.client_email) + '</small></td>' +
                    '<td>' + esc(inq.inquiry_type || '--') + '</td>' +
                    '<td>' + esc(fmtDate(inq.session_date)) + '</td>' +
                    '<td>' + pill(inq.status, STATUS_LABEL[inq.status] || inq.status) + '</td>' +
                    '<td>' + pill(inq.priority, inq.priority === 'urgent' ? 'Urgent' : 'Normal') + '</td>' +
                    '<td>' + esc(fmtDate(inq.created_at)) + '</td>' +
                '</tr>';
            }).join('');
        }

        $('inq-range').textContent = state.total
            ? 'Showing ' + p.from + '-' + p.to + ' of ' + state.total
            : '';
        $('inq-prev').disabled = state.page <= 1;
        $('inq-next').disabled = state.page >= state.lastPage;
    }

    function refreshAll() { loadSummary(); loadList(); }

    // ---------- tabs, search, filter, paging ----------
    $('inq-tabs').addEventListener('click', function (e) {
        var btn = e.target.closest('[data-tab]');
        if (!btn) { return; }
        state.tab = btn.getAttribute('data-tab');
        state.page = 1;
        document.querySelectorAll('#inq-tabs [data-tab]').forEach(function (b) {
            b.classList.toggle('is-active', b === btn);
        });
        loadList();
    });

    var searchTimer;
    $('inq-search').addEventListener('input', function (e) {
        clearTimeout(searchTimer);
        var value = e.target.value.trim();
        searchTimer = setTimeout(function () {
            state.search = value;
            state.page = 1;
            loadList();
        }, 300);
    });

    $('inq-priority').addEventListener('change', function (e) {
        state.priority = e.target.value;
        state.page = 1;
        loadList();
    });

    $('inq-prev').addEventListener('click', function () { if (state.page > 1) { state.page--; loadList(); } });
    $('inq-next').addEventListener('click', function () { if (state.page < state.lastPage) { state.page++; loadList(); } });

    // ---------- detail drawer ----------
    function openDrawer(id) {
        var row = state.rows.filter(function (r) { return String(idOf(r)) === String(id); })[0];
        if (row) { fillDrawer(row); }
        $('drawer').hidden = false;
        $('drawer-backdrop').hidden = false;

        // get the freshest copy (full history) from the server
        api.json('/api/admin/inquiries/' + encodeURIComponent(id)).then(function (res) {
            if (state.current && String(idOf(state.current)) === String(id)) { fillDrawer(res.data); }
        }).catch(function (err) { toast(firstError(err), true); });
    }

    function closeDrawer() {
        $('drawer').hidden = true;
        $('drawer-backdrop').hidden = true;
        state.current = null;
    }

    function fillDrawer(inq) {
        state.current = inq;

        $('d-ref').textContent = inq.reference_number || '';
        $('d-name').textContent = inq.client_name || '';
        $('d-email').textContent = inq.client_email || '--';
        $('d-phone').textContent = inq.client_phone || '--';
        $('d-type').textContent = inq.inquiry_type || '--';
        $('d-location').textContent = inq.location || '--';
        $('d-session').textContent = fmtDate(inq.session_date);
        $('d-received').textContent = fmtDateTime(inq.created_at) || '--';
        $('d-message').textContent = inq.message || '';
        $('d-status').value = inq.status;
        $('d-priority').value = inq.priority;

        var history = (inq.history || []).slice().reverse();   // newest first
        $('d-history').innerHTML = history.length
            ? history.map(function (h) {
                return '<li class="' + (h.type === 'note' ? 'is-note' : '') + '">' +
                    (h.type === 'note' ? '<strong>Note:</strong> ' : '') + esc(h.text) +
                    '<small>' + esc(fmtDateTime(h.at)) + '</small></li>';
            }).join('')
            : '<li>No history yet.</li>';
    }

    $('inq-body').addEventListener('click', function (e) {
        var tr = e.target.closest('tr[data-id]');
        if (tr) { openDrawer(tr.getAttribute('data-id')); }
    });
    $('d-close').addEventListener('click', closeDrawer);
    $('drawer-backdrop').addEventListener('click', closeDrawer);
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { closeDrawer(); } });

    // ---------- drawer actions ----------
    function sendUpdate(url, method, payload, selectEl, oldValue, okMessage) {
        selectEl && (selectEl.disabled = true);
        return api.json(url, { method: method, body: payload }).then(function (res) {
            fillDrawer(res.data);
            toast(okMessage);
            refreshAll();
        }).catch(function (err) {
            if (selectEl) { selectEl.value = oldValue; }
            toast(firstError(err), true);
        }).finally(function () {
            selectEl && (selectEl.disabled = false);
        });
    }

    $('d-status').addEventListener('change', function (e) {
        if (!state.current) { return; }
        sendUpdate('/api/admin/inquiries/' + encodeURIComponent(idOf(state.current)) + '/status',
            'PATCH', { status: e.target.value }, e.target, state.current.status, 'Status updated.');
    });

    $('d-priority').addEventListener('change', function (e) {
        if (!state.current) { return; }
        sendUpdate('/api/admin/inquiries/' + encodeURIComponent(idOf(state.current)) + '/priority',
            'PATCH', { priority: e.target.value }, e.target, state.current.priority, 'Priority updated.');
    });

    $('d-note-add').addEventListener('click', function () {
        if (!state.current) { return; }
        var box = $('d-note'), err = $('d-note-error'), btn = $('d-note-add');
        var text = box.value.trim();

        err.hidden = true;
        if (text.length < 2) {
            err.textContent = 'Please write at least 2 characters.';
            err.hidden = false;
            return;
        }

        btn.disabled = true;
        api.json('/api/admin/inquiries/' + encodeURIComponent(idOf(state.current)) + '/notes', {
            method: 'POST', body: { text: text }
        }).then(function (res) {
            box.value = '';
            fillDrawer(res.data);
            toast('Note added.');
            loadList();
        }).catch(function (e) {
            err.textContent = firstError(e);
            err.hidden = false;
        }).finally(function () { btn.disabled = false; });
    });

    $('d-delete').addEventListener('click', function () {
        if (!state.current) { return; }
        if (!window.confirm('Delete this inquiry permanently? This cannot be undone.')) { return; }

        api.json('/api/admin/inquiries/' + encodeURIComponent(idOf(state.current)), { method: 'DELETE' })
            .then(function () {
                closeDrawer();
                toast('Inquiry deleted.');
                refreshAll();
            })
            .catch(function (err) { toast(firstError(err), true); });
    });

    // ---------- start ----------
    refreshAll();
})();