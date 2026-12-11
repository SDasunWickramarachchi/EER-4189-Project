/*
 * Admin > Reviews screen (client testimonials).
 * Talks to Hemal's API:
 *   GET    /api/admin/testimonials          every review: pending, approved and rejected
 *   POST   /api/admin/testimonials          add a review by hand
 *   PUT    /api/admin/testimonials/{id}     edit a review, or approve / reject it (status)
 *   DELETE /api/admin/testimonials/{id}     delete a review
 * Requests go through window.adminAuth (admin-guard.js), which adds the login token.
 * Only "approved" reviews are shown on the public website.
 */
(function () {
    'use strict';

    var API = '/api/admin/testimonials';
    var TABS = [['pending', 'Pending'], ['approved', 'Approved'], ['rejected', 'Rejected'], ['all', 'All']];
    var STATUS_LABEL = { pending: 'PENDING', approved: 'APPROVED', rejected: 'REJECTED' };

    var state = { items: [], tab: 'pending', search: '', editingId: null, tabChosen: false };
    var toastTimer = null;

    function $(id) { return document.getElementById(id); }

    var els = {};
    ['rv-page', 'rv-new', 'rv-google', 'rv-toast', 'rv-tabs', 'rv-search', 'rv-state', 'rv-list',
     'rv-modal', 'rv-modal-title', 'rv-form', 'rv-close', 'rv-cancel', 'rv-form-error', 'rv-save',
     'rv-name', 'rv-email', 'rv-rating', 'rv-status', 'rv-message',
     'rv-confirm', 'rv-confirm-text', 'rv-confirm-yes', 'rv-confirm-no'
    ].forEach(function (id) { els[id] = $(id); });

    if (!els['rv-page']) { return; }

    // ---------------------------------------------------------------- helpers

    function el(tag, attrs, children) {
        var node = document.createElement(tag);
        Object.keys(attrs || {}).forEach(function (key) {
            if (key === 'text') { node.textContent = attrs[key]; }
            else if (key === 'class') { node.className = attrs[key]; }
            else { node.setAttribute(key, attrs[key]); }
        });
        (children || []).forEach(function (child) { if (child) { node.appendChild(child); } });
        return node;
    }

    function idOf(item) {
        var id = item && (item.id || item._id);
        return id && typeof id === 'object' ? (id.$oid || '') : (id || '');
    }

    function listOf(value) { return Array.isArray(value) ? value : []; }

    function statusOf(item) {
        var s = String(item.status || '').toLowerCase();
        return STATUS_LABEL[s] ? s : 'pending';
    }

    function prettyDate(value) {
        var m = /^(\d{4})-(\d{2})-(\d{2})/.exec(String(value || ''));
        if (!m) { return ''; }
        var months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        return parseInt(m[3], 10) + ' ' + months[parseInt(m[2], 10) - 1] + ' ' + m[1];
    }

    function current() {
        return state.items.filter(function (item) { return idOf(item) === state.editingId; })[0] || null;
    }

    function upsert(item) {
        var id = idOf(item);
        var found = false;
        state.items = state.items.map(function (old) {
            if (idOf(old) === id) { found = true; return item; }
            return old;
        });
        if (!found) { state.items.unshift(item); }
    }

    function api(url, options) {
        if (!window.adminAuth) { return Promise.reject(new Error('You are not signed in.')); }
        return window.adminAuth.json(url, options);
    }

    function flash(message, isError) {
        var toast = els['rv-toast'];
        toast.textContent = message;
        toast.className = 'rv-toast' + (isError ? ' is-error' : '');
        toast.hidden = false;
        clearTimeout(toastTimer);
        toastTimer = setTimeout(function () { toast.hidden = true; }, 4500);
    }

    function setState(message, isError) {
        var box = els['rv-state'];
        if (!message) { box.hidden = true; return; }
        box.textContent = message;
        box.className = 'rv-state' + (isError ? ' is-error' : '');
        box.hidden = false;
    }

    function confirmBox(text) {
        return new Promise(function (resolve) {
            var dialog = els['rv-confirm'];
            els['rv-confirm-text'].textContent = text;

            function done(result) {
                els['rv-confirm-yes'].removeEventListener('click', yes);
                els['rv-confirm-no'].removeEventListener('click', no);
                dialog.removeEventListener('cancel', no);
                if (dialog.open) { dialog.close(); }
                resolve(result);
            }
            function yes() { done(true); }
            function no() { done(false); }

            els['rv-confirm-yes'].addEventListener('click', yes);
            els['rv-confirm-no'].addEventListener('click', no);
            dialog.addEventListener('cancel', no);
            dialog.showModal();
        });
    }

    // ----------------------------------------------------------------- listing

    function countFor(tab) {
        return tab === 'all' ? state.items.length : state.items.filter(function (i) { return statusOf(i) === tab; }).length;
    }

    function visibleItems() {
        var term = state.search.trim().toLowerCase();
        return state.items.filter(function (item) {
            if (state.tab !== 'all' && statusOf(item) !== state.tab) { return false; }
            if (!term) { return true; }
            return [item.customer_name, item.customer_email, item.message].some(function (field) {
                return String(field || '').toLowerCase().indexOf(term) !== -1;
            });
        });
    }

    function renderTabs() {
        var box = els['rv-tabs'];
        box.textContent = '';
        TABS.forEach(function (tab) {
            var count = countFor(tab[0]);
            var active = state.tab === tab[0];
            var button = el('button', {
                type: 'button',
                class: 'rv-tab' + (active ? ' is-active' : '') + (tab[0] === 'pending' && count ? ' has-pending' : ''),
                'aria-pressed': active ? 'true' : 'false'
            }, [document.createTextNode(tab[1] + ' '), el('b', { text: String(count) })]);
            button.addEventListener('click', function () { state.tab = tab[0]; state.tabChosen = true; render(); });
            box.appendChild(button);
        });
    }

    function stars(rating) {
        var n = Math.max(0, Math.min(5, parseInt(rating, 10) || 0));
        var wrap = el('span', { class: 'rv-stars', role: 'img', 'aria-label': n + ' out of 5 stars' });
        wrap.appendChild(document.createTextNode('★'.repeat(n)));
        wrap.appendChild(el('span', { class: 'is-off', text: '★'.repeat(5 - n) }));
        return wrap;
    }

    function actionButton(label, cls, handler) {
        var button = el('button', { type: 'button', class: 'rv-btn ' + cls, text: label });
        button.addEventListener('click', function () { handler(button); });
        return button;
    }

    function renderList() {
        var list = els['rv-list'];
        list.textContent = '';

        if (!state.items.length) {
            setState('No reviews yet. When a client sends one from the website it will appear here, waiting for your approval.');
            return;
        }

        var items = visibleItems();
        if (!items.length) {
            setState(state.search ? 'No reviews match your search.' : 'Nothing here. ' + (state.tab === 'pending' ? 'No reviews are waiting for approval.' : 'No reviews with this status.'));
            return;
        }
        setState('');

        items.forEach(function (item) {
            var status = statusOf(item);
            var who = el('p', { class: 'rv-who' }, [
                el('strong', { text: item.customer_name || 'Anonymous' }),
                document.createTextNode(' · ' + (item.source === 'google' ? 'from Google' : (item.customer_email || 'no email')) + (item.created_at ? ' · ' + prettyDate(item.created_at) : ''))
            ]);

            var actions = el('div', { class: 'rv-actions' });
            if (status !== 'approved') { actions.appendChild(actionButton('Approve', 'rv-btn-ok', function (b) { setStatus(item, 'approved', b); })); }
            if (status !== 'rejected') { actions.appendChild(actionButton('Reject', 'rv-btn-light', function (b) { setStatus(item, 'rejected', b); })); }
            actions.appendChild(actionButton('Edit', 'rv-btn-light', function () { openModal(item); }));
            actions.appendChild(actionButton('Delete', 'rv-btn-danger', function () { removeReview(item); }));

            list.appendChild(el('article', { class: 'rv-card is-' + status }, [
                el('div', { class: 'rv-card-top' }, [stars(item.rating), el('span', { class: 'rv-badge is-' + status, text: STATUS_LABEL[status] })]),
                el('p', { class: 'rv-quote', text: item.message || '' }),
                who,
                actions
            ]));
        });
    }

    function render() {
        renderTabs();
        renderList();
    }

    function load() {
        setState('Loading reviews...');
        return api(API).then(function (res) {
            state.items = listOf(res.data);
            // Open on "Pending" when something is waiting, otherwise on "All".
            if (!state.tabChosen) { state.tab = countFor('pending') ? 'pending' : 'all'; }
            render();
        }).catch(function (err) {
            els['rv-list'].textContent = '';
            setState('Could not load the reviews: ' + err.message, true);
        });
    }

    // ----------------------------------------------------------- quick actions

    function setStatus(item, status, button) {
        button.disabled = true;
        api(API + '/' + idOf(item), { method: 'PUT', body: { status: status } })
            .then(function (res) {
                upsert(res.data);
                render();
                flash(status === 'approved' ? 'Approved. It now shows on the website.' : 'Rejected. It stays hidden.');
            })
            .catch(function (err) {
                button.disabled = false;
                flash('Could not update the review: ' + err.message, true);
            });
    }

    function removeReview(item) {
        confirmBox('Delete the review from ' + (item.customer_name || 'this client') + '? This cannot be undone.').then(function (yes) {
            if (!yes) { return; }
            api(API + '/' + idOf(item), { method: 'DELETE' })
                .then(function () {
                    state.items = state.items.filter(function (i) { return idOf(i) !== idOf(item); });
                    render();
                    flash('Review deleted.');
                })
                .catch(function (err) { flash('Could not delete the review: ' + err.message, true); });
        });
    }

    // ------------------------------------------------------------------- modal

    function clearErrors() {
        els['rv-form-error'].hidden = true;
        Array.prototype.forEach.call(els['rv-form'].querySelectorAll('[data-error-for]'), function (node) { node.textContent = ''; });
        Array.prototype.forEach.call(els['rv-form'].querySelectorAll('.has-error'), function (node) { node.classList.remove('has-error'); });
    }

    function fieldError(name, message) {
        var map = { customer_name: 'rv-name', customer_email: 'rv-email', rating: 'rv-rating', status: 'rv-status', message: 'rv-message' };
        var holder = els['rv-form'].querySelector('[data-error-for="' + name + '"]');
        if (holder) { holder.textContent = message; }
        if (map[name]) { els[map[name]].classList.add('has-error'); }
        return Boolean(holder);
    }

    function openModal(item) {
        state.editingId = item ? idOf(item) : null;
        clearErrors();
        els['rv-modal-title'].textContent = item ? 'Edit review' : 'Add review';
        els['rv-name'].value = item ? (item.customer_name || '') : '';
        els['rv-email'].value = item ? (item.customer_email || '') : '';
        els['rv-rating'].value = String(item ? (parseInt(item.rating, 10) || 5) : 5);
        els['rv-status'].value = item ? statusOf(item) : 'approved';
        els['rv-message'].value = item ? (item.message || '') : '';
        els['rv-modal'].showModal();
        els['rv-name'].focus();
    }

    function closeModal() {
        if (els['rv-modal'].open) { els['rv-modal'].close(); }
    }

    function setSaving(saving) {
        els['rv-save'].disabled = saving;
        els['rv-save'].textContent = saving ? 'Saving...' : 'Save';
    }

    function save() {
        clearErrors();

        var payload = {
            customer_name: els['rv-name'].value.trim(),
            customer_email: els['rv-email'].value.trim() || null,
            rating: parseInt(els['rv-rating'].value, 10),
            message: els['rv-message'].value.trim(),
            status: els['rv-status'].value
        };

        var ok = true;
        if (!payload.customer_name) { fieldError('customer_name', 'Please enter the client name.'); ok = false; }
        if (!payload.message) { fieldError('message', 'Please enter the review text.'); ok = false; }
        if (payload.customer_email && !els['rv-email'].validity.valid) { fieldError('customer_email', 'Please enter a valid email address, or leave it empty.'); ok = false; }
        if (!ok) { return; }

        var editing = Boolean(state.editingId);
        setSaving(true);

        (editing
            ? api(API + '/' + state.editingId, { method: 'PUT', body: payload })
            : api(API, { method: 'POST', body: payload })
        ).then(function (res) {
            upsert(res.data);
            closeModal();
            // Show the tab the review is in, so the admin sees the result.
            state.tab = statusOf(res.data);
            state.tabChosen = true;
            render();
            flash(editing ? 'Review updated.' : 'Review added.');
        }).catch(function (err) {
            var general = [];
            Object.keys(err.errors || {}).forEach(function (field) {
                var message = [].concat(err.errors[field])[0];
                if (!fieldError(field, message)) { general.push(message); }
            });
            var box = els['rv-form-error'];
            box.textContent = general.length ? general.join(' ') : (Object.keys(err.errors || {}).length ? 'Please fix the fields marked in red.' : err.message);
            box.hidden = false;
        }).then(function () { setSaving(false); });
    }

    // ------------------------------------------------------------------ events

    els['rv-new'].addEventListener('click', function () { openModal(null); });

    // Import the latest reviews from Google (they arrive as Pending).
    els['rv-google'].addEventListener('click', function () {
        var button = els['rv-google'];
        button.disabled = true;
        button.textContent = 'Importing...';
        api(API + '/import-google', { method: 'POST', body: {} })
            .then(function (res) {
                flash(res.message || 'Import finished.');
                state.tabChosen = false;
                return load();
            })
            .catch(function (err) { flash('Google import failed: ' + err.message, true); })
            .then(function () { button.disabled = false; button.textContent = 'Import from Google'; });
    });
    els['rv-close'].addEventListener('click', closeModal);
    els['rv-cancel'].addEventListener('click', closeModal);
    els['rv-modal'].addEventListener('close', function () { state.editingId = null; });
    // No <form> tag on purpose: the admin top bar leaves a form open, and browsers ignore a form nested inside another.
    els['rv-save'].addEventListener('click', function () { save(); });
    els['rv-form'].addEventListener('keydown', function (event) {
        if (event.key === 'Enter' && event.target.tagName === 'INPUT') { event.preventDefault(); save(); }
    });
    els['rv-search'].addEventListener('input', function () { state.search = this.value; renderList(); });

    if (!window.adminAuth) {
        setState('Please sign in to manage reviews.', true);
        return;
    }

    load();
})();
