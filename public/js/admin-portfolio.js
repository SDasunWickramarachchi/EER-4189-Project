/*
 * Admin > Portfolio screen.
 * Talks to Hemal's API:
 *   GET    /api/admin/portfolios                         list every album (draft and published)
 *   POST   /api/admin/portfolios                         create an album
 *   PUT    /api/admin/portfolios/{id}                    edit an album
 *   DELETE /api/admin/portfolios/{id}                    delete an album and its photos
 *   POST   /api/admin/portfolios/{id}/images             upload photos (images[])
 *   DELETE /api/admin/portfolios/{id}/images/{photoId}   remove one photo
 *   PUT    /api/admin/portfolios/{id}/cover              choose the cover photo
 * Requests go through window.adminAuth (admin-guard.js), which adds the login token.
 */
(function () {
    'use strict';

    var API = '/api/admin/portfolios';
    var DEFAULT_CATEGORIES = ['Wedding', 'Portrait', 'Maternity', 'New Born', 'Events'];
    var ALLOWED_TYPES = ['image/jpeg', 'image/png', 'image/webp'];
    var MAX_FILE_BYTES = 20 * 1024 * 1024;
    var BATCH_SIZE = 3; // photos per request, keeps each request small

    var state = { items: [], category: 'all', status: 'all', search: '', editingId: null };
    var toastTimer = null;

    function $(id) { return document.getElementById(id); }

    var els = {};
    ['pf-page', 'pf-new', 'pf-toast', 'pf-chips', 'pf-search', 'pf-status', 'pf-state', 'pf-grid',
     'pf-stat-total', 'pf-stat-published', 'pf-stat-draft', 'pf-stat-photos',
     'pf-modal', 'pf-modal-title', 'pf-form', 'pf-close', 'pf-cancel', 'pf-form-error', 'pf-form-msg',
     'pf-title', 'pf-category', 'pf-category-list', 'pf-date', 'pf-client', 'pf-location', 'pf-description', 'pf-featured',
     'pf-save', 'pf-save-draft', 'pf-delete',
     'pf-photos-note', 'pf-photos-tools', 'pf-drop', 'pf-file', 'pf-upload-status', 'pf-upload-failed', 'pf-photo-grid',
     'pf-confirm', 'pf-confirm-text', 'pf-confirm-yes', 'pf-confirm-no'
    ].forEach(function (id) { els[id] = $(id); });

    if (!els['pf-page']) { return; }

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

    function photosOf(item) {
        return listOf(item.photos).filter(function (p) { return p && p.id; });
    }

    function imageCount(item) {
        var photos = photosOf(item).length;
        return photos || listOf(item.images).length;
    }

    function statusOf(item) { return String(item.status || '').toLowerCase() === 'published' ? 'published' : 'draft'; }

    function dateOnly(value) {
        var m = /^(\d{4}-\d{2}-\d{2})/.exec(String(value || ''));
        return m ? m[1] : '';
    }

    function prettyDate(value) {
        var d = dateOnly(value);
        if (!d) { return ''; }
        var parts = d.split('-');
        var months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        return parseInt(parts[2], 10) + ' ' + months[parseInt(parts[1], 10) - 1] + ' ' + parts[0];
    }

    function coverUrl(item) {
        var photos = photosOf(item);
        for (var i = 0; i < photos.length; i++) {
            if (photos[i].url === item.cover_image) { return photos[i].thumb_url || photos[i].url; }
        }
        if (photos.length && !item.cover_image) { return photos[0].thumb_url || photos[0].url; }
        return item.cover_image || '';
    }

    function slugify(text) {
        return String(text).toLowerCase().normalize('NFKD').replace(/[̀-ͯ]/g, '')
            .replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 80) || 'album';
    }

    function uniqueSlug(title, ignoreId) {
        var base = slugify(title);
        var taken = {};
        state.items.forEach(function (item) { if (idOf(item) !== ignoreId) { taken[item.slug] = true; } });
        var slug = base;
        for (var n = 2; taken[slug]; n++) { slug = base + '-' + n; }
        return slug;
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
        if (els['pf-modal'].open) {
            var box = els['pf-form-msg'];
            box.textContent = message;
            box.className = 'pf-msg' + (isError ? ' is-error' : '');
            box.hidden = false;
            return;
        }
        var toast = els['pf-toast'];
        toast.textContent = message;
        toast.className = 'pf-toast' + (isError ? ' is-error' : '');
        toast.hidden = false;
        clearTimeout(toastTimer);
        toastTimer = setTimeout(function () { toast.hidden = true; }, 4500);
    }

    function setState(message, isError) {
        var box = els['pf-state'];
        if (!message) { box.hidden = true; return; }
        box.textContent = message;
        box.className = 'pf-state' + (isError ? ' is-error' : '');
        box.hidden = false;
    }

    function confirmBox(text, yesLabel) {
        return new Promise(function (resolve) {
            var dialog = els['pf-confirm'];
            els['pf-confirm-text'].textContent = text;
            els['pf-confirm-yes'].textContent = yesLabel || 'Delete';

            function done(result) {
                els['pf-confirm-yes'].removeEventListener('click', yes);
                els['pf-confirm-no'].removeEventListener('click', no);
                dialog.removeEventListener('cancel', no);
                if (dialog.open) { dialog.close(); }
                resolve(result);
            }
            function yes() { done(true); }
            function no() { done(false); }

            els['pf-confirm-yes'].addEventListener('click', yes);
            els['pf-confirm-no'].addEventListener('click', no);
            dialog.addEventListener('cancel', no);
            dialog.showModal();
        });
    }

    // ----------------------------------------------------------------- listing

    function categories() {
        var seen = {};
        state.items.forEach(function (item) { if (item.category) { seen[item.category] = true; } });
        return Object.keys(seen).sort(function (a, b) { return a.localeCompare(b); });
    }

    function visibleItems() {
        var term = state.search.trim().toLowerCase();
        return state.items.filter(function (item) {
            if (state.category !== 'all' && item.category !== state.category) { return false; }
            if (state.status !== 'all' && statusOf(item) !== state.status) { return false; }
            if (!term) { return true; }
            return [item.title, item.client_name, item.location, item.category].some(function (field) {
                return String(field || '').toLowerCase().indexOf(term) !== -1;
            });
        });
    }

    function renderStats() {
        var published = state.items.filter(function (i) { return statusOf(i) === 'published'; }).length;
        var photos = state.items.reduce(function (sum, i) { return sum + imageCount(i); }, 0);
        els['pf-stat-total'].textContent = state.items.length;
        els['pf-stat-published'].textContent = published;
        els['pf-stat-draft'].textContent = state.items.length - published;
        els['pf-stat-photos'].textContent = photos;
    }

    function renderChips() {
        var cats = categories();
        if (state.category !== 'all' && cats.indexOf(state.category) === -1) { state.category = 'all'; }

        var box = els['pf-chips'];
        box.textContent = '';

        function chip(label, value, count) {
            var active = state.category === value;
            var button = el('button', { type: 'button', class: 'pf-chip' + (active ? ' is-active' : ''), 'aria-pressed': active ? 'true' : 'false' },
                [document.createTextNode(label + ' '), el('b', { text: String(count) })]);
            button.addEventListener('click', function () { state.category = value; render(); });
            box.appendChild(button);
        }

        chip('All', 'all', state.items.length);
        cats.forEach(function (cat) {
            chip(cat, cat, state.items.filter(function (i) { return i.category === cat; }).length);
        });
    }

    function renderGrid() {
        var grid = els['pf-grid'];
        grid.textContent = '';

        var items = visibleItems();
        if (!state.items.length) {
            setState('No albums yet. Click "+ New album" to create the first one.');
            return;
        }
        if (!items.length) {
            setState('No albums match your filters.');
            return;
        }
        setState('');

        items.forEach(function (item) {
            var url = coverUrl(item);
            var status = statusOf(item);
            var count = imageCount(item);

            var cover = el('div', { class: 'pf-cover' }, [
                url ? el('img', { src: url, alt: '', loading: 'lazy' }) : el('span', { text: 'No photos yet' }),
                el('span', { class: 'pf-badge is-' + status, text: status === 'published' ? 'PUBLISHED' : 'DRAFT' }),
                el('span', { class: 'pf-count', text: count + (count === 1 ? ' photo' : ' photos') })
            ]);

            var meta = [item.client_name, prettyDate(item.project_date), item.location].filter(Boolean).join(' · ');

            var card = el('button', { type: 'button', class: 'pf-card', 'aria-label': 'Edit album ' + (item.title || '') }, [
                cover,
                el('div', { class: 'pf-card-body' }, [
                    el('span', { class: 'pf-pill', text: String(item.category || 'Uncategorised').toUpperCase() }),
                    el('h3', { class: 'pf-card-title', text: item.title || 'Untitled' }),
                    el('p', { class: 'pf-card-meta', text: meta || 'No client or date yet' })
                ])
            ]);
            card.addEventListener('click', function () { openModal(item); });
            grid.appendChild(card);
        });
    }

    function render() {
        renderStats();
        renderChips();
        renderGrid();
    }

    function load() {
        setState('Loading albums...');
        return api(API).then(function (res) {
            state.items = listOf(res.data);
            render();
        }).catch(function (err) {
            els['pf-grid'].textContent = '';
            setState('Could not load the albums: ' + err.message, true);
        });
    }

    // ------------------------------------------------------------------- modal

    function fillCategoryList() {
        var list = els['pf-category-list'];
        list.textContent = '';
        var all = DEFAULT_CATEGORIES.slice();
        categories().forEach(function (c) { if (all.indexOf(c) === -1) { all.push(c); } });
        all.forEach(function (c) { list.appendChild(el('option', { value: c })); });
    }

    function visibilityInputs() { return els['pf-form'].querySelectorAll('input[name="pf-visibility"]'); }

    function setVisibility(value) {
        Array.prototype.forEach.call(visibilityInputs(), function (input) { input.checked = input.value === value; });
    }

    function getVisibility() {
        var chosen = els['pf-form'].querySelector('input[name="pf-visibility"]:checked');
        return chosen ? chosen.value : 'published';
    }

    function clearErrors() {
        els['pf-form-error'].hidden = true;
        els['pf-form-msg'].hidden = true;
        Array.prototype.forEach.call(els['pf-form'].querySelectorAll('[data-error-for]'), function (node) { node.textContent = ''; });
        Array.prototype.forEach.call(els['pf-form'].querySelectorAll('.has-error'), function (node) { node.classList.remove('has-error'); });
    }

    function fieldError(name, message) {
        var map = { title: 'pf-title', category: 'pf-category', client_name: 'pf-client', location: 'pf-location',
                    project_date: 'pf-date', description: 'pf-description' };
        var holder = els['pf-form'].querySelector('[data-error-for="' + name + '"]');
        if (holder) { holder.textContent = message; }
        if (map[name]) { els[map[name]].classList.add('has-error'); }
        return Boolean(holder);
    }

    function showEditMode(item) {
        var editing = Boolean(item);
        els['pf-modal-title'].textContent = editing ? 'Edit album' : 'New album';
        els['pf-delete'].hidden = !editing;
        els['pf-photos-tools'].hidden = !editing;
        els['pf-photos-note'].hidden = editing && photosOf(item).length > 0;
        renderPhotos();
    }

    function openModal(item) {
        state.editingId = item ? idOf(item) : null;
        clearErrors();
        fillCategoryList();

        els['pf-title'].value = item ? (item.title || '') : '';
        els['pf-category'].value = item ? (item.category || '') : '';
        els['pf-date'].value = item ? dateOnly(item.project_date) : '';
        els['pf-client'].value = item ? (item.client_name || '') : '';
        els['pf-location'].value = item ? (item.location || '') : '';
        els['pf-description'].value = item ? (item.description || '') : '';
        els['pf-featured'].checked = item ? Boolean(item.is_featured) : false;
        setVisibility(item ? statusOf(item) : 'draft'); // a new album starts as a draft until you are ready
        els['pf-upload-status'].hidden = true;
        els['pf-upload-failed'].hidden = true;

        showEditMode(item);
        if (!els['pf-modal'].open) { els['pf-modal'].showModal(); }
        els['pf-title'].focus();
    }

    function closeModal() {
        if (els['pf-modal'].open) { els['pf-modal'].close(); }
    }

    function collect(statusOverride) {
        var title = els['pf-title'].value.trim();
        var existing = current();

        return {
            title: title,
            slug: existing && existing.slug ? existing.slug : uniqueSlug(title, state.editingId),
            category: els['pf-category'].value.trim(),
            client_name: els['pf-client'].value.trim() || null,
            location: els['pf-location'].value.trim() || null,
            project_date: els['pf-date'].value || null,
            description: els['pf-description'].value.trim() || null,
            is_featured: els['pf-featured'].checked,
            status: statusOverride || getVisibility()
        };
    }

    function validate(payload) {
        var ok = true;
        if (!payload.title) { fieldError('title', 'Please enter the album title.'); ok = false; }
        if (!payload.category) { fieldError('category', 'Please choose or type a category.'); ok = false; }
        return ok;
    }

    function setSaving(saving) {
        [els['pf-save'], els['pf-save-draft'], els['pf-delete']].forEach(function (b) { b.disabled = saving; });
        els['pf-save'].textContent = saving ? 'Saving...' : 'Save';
    }

    function save(statusOverride) {
        clearErrors();
        var payload = collect(statusOverride);
        if (!validate(payload)) { return; }

        var creating = !state.editingId;
        setSaving(true);

        var request = creating
            ? api(API, { method: 'POST', body: payload })
            : api(API + '/' + state.editingId, { method: 'PUT', body: payload });

        request.then(function (res) {
            var item = res.data;
            upsert(item);
            state.editingId = idOf(item);
            setVisibility(statusOf(item));
            render();
            showEditMode(item);
            flash(creating
                ? (statusOf(item) === 'draft' ? 'Album saved as a draft. You can add photos below.' : 'Album published. You can add photos below.')
                : (statusOf(item) === 'draft' ? 'Saved as a draft. It is hidden from the website.' : 'Saved. This album is visible on the website.'));
        }).catch(function (err) {
            var general = [];
            Object.keys(err.errors || {}).forEach(function (field) {
                var message = [].concat(err.errors[field])[0];
                if (!fieldError(field, message)) { general.push(message); }
            });
            var box = els['pf-form-error'];
            box.textContent = general.length ? general.join(' ') : (Object.keys(err.errors || {}).length ? 'Please fix the fields marked in red.' : err.message);
            box.hidden = false;
        }).then(function () { setSaving(false); });
    }

    function deleteAlbum() {
        var item = current();
        if (!item) { return; }
        var count = imageCount(item);
        confirmBox('Delete "' + (item.title || 'this album') + '"' + (count ? ' and its ' + count + ' photo(s)' : '') + '? This cannot be undone.', 'Delete album')
            .then(function (yes) {
                if (!yes) { return; }
                setSaving(true);
                return api(API + '/' + state.editingId, { method: 'DELETE' }).then(function () {
                    state.items = state.items.filter(function (i) { return idOf(i) !== state.editingId; });
                    state.editingId = null;
                    closeModal();
                    render();
                    flash('Album deleted.');
                }).catch(function (err) {
                    flash('Could not delete the album: ' + err.message, true);
                }).then(function () { setSaving(false); });
            });
    }

    // ------------------------------------------------------------------ photos

    function renderPhotos() {
        var grid = els['pf-photo-grid'];
        grid.textContent = '';
        var item = current();
        if (!item) { return; }

        var photos = photosOf(item);

        if (photos.length) {
            els['pf-photos-note'].hidden = true;
            photos.forEach(function (photo) {
                var isCover = photo.url === item.cover_image;
                var bar = el('div', { class: 'pf-photo-bar' });

                if (!isCover) {
                    var coverBtn = el('button', { type: 'button', text: 'Make cover', 'aria-label': 'Make this photo the cover' });
                    coverBtn.addEventListener('click', function () { makeCover(photo, figure); });
                    bar.appendChild(coverBtn);
                } else {
                    bar.appendChild(el('span'));
                }

                var removeBtn = el('button', { type: 'button', class: 'is-remove', text: 'Remove', 'aria-label': 'Remove this photo' });
                removeBtn.addEventListener('click', function () { removePhoto(photo, figure); });
                bar.appendChild(removeBtn);

                var figure = el('div', { class: 'pf-photo' + (isCover ? ' is-cover' : '') }, [
                    el('img', { src: photo.thumb_url || photo.url, alt: photo.original_name || 'Album photo', loading: 'lazy' }),
                    isCover ? el('span', { class: 'pf-cover-tag', text: 'COVER' }) : null,
                    bar
                ]);
                grid.appendChild(figure);
            });
            return;
        }

        var legacy = listOf(item.images);
        if (legacy.length) {
            els['pf-photos-note'].hidden = false;
            els['pf-photos-note'].textContent = 'These photos were added before the upload tool, so they cannot be removed here. You can still add new photos.';
            legacy.forEach(function (url) {
                grid.appendChild(el('div', { class: 'pf-photo' }, [el('img', { src: url, alt: 'Album photo', loading: 'lazy' })]));
            });
            return;
        }

        els['pf-photos-note'].hidden = false;
        els['pf-photos-note'].textContent = 'No photos yet. The first photo you add becomes the cover.';
    }

    function makeCover(photo, figure) {
        figure.classList.add('is-busy');
        api(API + '/' + state.editingId + '/cover', { method: 'PUT', body: { image_id: photo.id } })
            .then(function (res) {
                upsert(res.data);
                render();
                renderPhotos();
                flash('Cover photo updated.');
            })
            .catch(function (err) { figure.classList.remove('is-busy'); flash('Could not change the cover: ' + err.message, true); });
    }

    function removePhoto(photo, figure) {
        confirmBox('Remove this photo from the album? The file will be deleted.', 'Remove photo').then(function (yes) {
            if (!yes) { return; }
            figure.classList.add('is-busy');
            api(API + '/' + state.editingId + '/images/' + encodeURIComponent(photo.id), { method: 'DELETE' })
                .then(function (res) {
                    upsert(res.data);
                    render();
                    renderPhotos();
                    flash('Photo removed.');
                })
                .catch(function (err) { figure.classList.remove('is-busy'); flash('Could not remove the photo: ' + err.message, true); });
        });
    }

    /** Upload one batch. Resolves with {saved, failed[]}; never rejects. */
    function uploadBatch(files) {
        var form = new FormData();
        files.forEach(function (file) { form.append('images[]', file); });

        return window.adminAuth.fetch(API + '/' + state.editingId + '/images', { method: 'POST', body: form })
            .then(function (response) {
                return response.json().catch(function () { return {}; }).then(function (data) {
                    if (response.ok) {
                        upsert(data.data);
                        return { saved: listOf(data.uploaded).length, failed: listOf(data.failed).map(function (f) { return f.name + ': ' + f.reason; }) };
                    }
                    var reasons = listOf(data.failed).map(function (f) { return f.name + ': ' + f.reason; });
                    if (!reasons.length) {
                        var detail = Object.keys(data.errors || {}).map(function (k) { return [].concat(data.errors[k])[0]; })[0];
                        reasons = [files.map(function (f) { return f.name; }).join(', ') + ': ' + (detail || data.message || 'upload failed (' + response.status + ')')];
                    }
                    return { saved: 0, failed: reasons };
                });
            })
            .catch(function (err) {
                return { saved: 0, failed: [files.map(function (f) { return f.name; }).join(', ') + ': ' + err.message] };
            });
    }

    function uploadFiles(fileList) {
        if (!state.editingId || !fileList || !fileList.length) { return; }

        var failed = [];
        var valid = [];
        Array.prototype.forEach.call(fileList, function (file) {
            if (ALLOWED_TYPES.indexOf(file.type) === -1) { failed.push(file.name + ': only JPG, PNG or WebP photos are allowed.'); }
            else if (file.size > MAX_FILE_BYTES) { failed.push(file.name + ': larger than 20 MB.'); }
            else { valid.push(file); }
        });

        var status = els['pf-upload-status'];
        var list = els['pf-upload-failed'];
        list.hidden = true;
        list.textContent = '';

        function finish(saved) {
            els['pf-file'].value = '';
            els['pf-drop'].style.pointerEvents = '';
            status.textContent = saved ? saved + ' photo(s) uploaded.' : (valid.length ? '' : 'Nothing was uploaded.');
            status.hidden = !status.textContent;
            if (failed.length) {
                failed.forEach(function (line) { list.appendChild(el('li', { text: line })); });
                list.hidden = false;
            }
            render();
            renderPhotos();
        }

        if (!valid.length) { finish(0); return; }

        els['pf-drop'].style.pointerEvents = 'none';
        var batches = [];
        for (var i = 0; i < valid.length; i += BATCH_SIZE) { batches.push(valid.slice(i, i + BATCH_SIZE)); }

        var saved = 0;
        var done = 0;

        (function next(index) {
            if (index >= batches.length) { finish(saved); return; }
            status.textContent = 'Uploading photos ' + (done + 1) + '-' + (done + batches[index].length) + ' of ' + valid.length + '...';
            status.hidden = false;
            uploadBatch(batches[index]).then(function (result) {
                saved += result.saved;
                done += batches[index].length;
                failed = failed.concat(result.failed);
                next(index + 1);
            });
        })(0);
    }

    // ------------------------------------------------------------------ events

    els['pf-new'].addEventListener('click', function () { openModal(null); });
    els['pf-close'].addEventListener('click', closeModal);
    els['pf-cancel'].addEventListener('click', closeModal);
    els['pf-modal'].addEventListener('close', function () { state.editingId = null; render(); });

    // No <form> tag on purpose: the admin top bar leaves a form open, and browsers ignore a form nested inside another.
    els['pf-save'].addEventListener('click', function () { save(); });
    els['pf-form'].addEventListener('keydown', function (event) {
        if (event.key === 'Enter' && event.target.tagName === 'INPUT' && event.target.type !== 'file') { event.preventDefault(); save(); }
    });
    els['pf-save-draft'].addEventListener('click', function () { setVisibility('draft'); save('draft'); });
    els['pf-delete'].addEventListener('click', deleteAlbum);

    els['pf-search'].addEventListener('input', function () { state.search = this.value; renderGrid(); });
    els['pf-status'].addEventListener('change', function () { state.status = this.value; renderGrid(); });

    els['pf-file'].addEventListener('change', function () { uploadFiles(this.files); });
    ['dragenter', 'dragover'].forEach(function (name) {
        els['pf-drop'].addEventListener(name, function (event) { event.preventDefault(); this.classList.add('is-over'); });
    });
    ['dragleave', 'drop'].forEach(function (name) {
        els['pf-drop'].addEventListener(name, function (event) {
            event.preventDefault();
            this.classList.remove('is-over');
            if (name === 'drop') { uploadFiles(event.dataTransfer.files); }
        });
    });

    if (!window.adminAuth) {
        setState('Please sign in to manage the portfolio.', true);
        return;
    }

    load();
})();
