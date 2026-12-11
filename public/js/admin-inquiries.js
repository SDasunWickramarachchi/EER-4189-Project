/* Admin inquiry management */
(function () {
    'use strict';

    if (!window.adminAuth) {
        return;
    }

    const api = window.adminAuth;

    const STATUS_LABEL = {
        new: 'New inquiry',
        replied: 'Replied',
        in_review: 'In review',
        converted: 'Converted',
        archived: 'Archived'
    };

    const state = {
        tab: 'all',
        search: '',
        priority: '',
        page: 1,
        perPage: 10,
        lastPage: 1,
        total: 0,
        rows: [],
        open: {}
    };

    let requestCounter = 0;
    let toastTimer;
    let searchTimer;

    function getElement(id) {
        return document.getElementById(id);
    }

    // Helper functions

    function esc(value) {
        const characters = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#39;'
        };

        return String(value == null ? '' : value)
            .replace(/[&<>"']/g, function (character) {
                return characters[character];
            });
    }

    function idOf(inquiry) {
        return String(
            inquiry.id != null ? inquiry.id : inquiry._id
        );
    }

    function findRow(id) {
        return state.rows.find(function (row) {
            return idOf(row) === String(id);
        });
    }

    function ordinal(number) {
        const remainder = number % 100;

        if (remainder >= 11 && remainder <= 13) {
            return number + 'th';
        }

        switch (number % 10) {
            case 1:
                return number + 'st';
            case 2:
                return number + 'nd';
            case 3:
                return number + 'rd';
            default:
                return number + 'th';
        }
    }

    // Format dates

    function fmtSessionDate(value) {
        if (!value) {
            return '';
        }

        const match = /^(\d{4})-(\d{2})-(\d{2})/.exec(value);

        let date;

        if (match) {
            date = new Date(
                Number(match[1]),
                Number(match[2]) - 1,
                Number(match[3])
            );
        } else {
            date = new Date(value);
        }

        if (isNaN(date)) {
            return String(value);
        }

        return ordinal(date.getDate()) + ' ' +
            date.toLocaleDateString('en-GB', {
                month: 'long',
                year: 'numeric'
            });
    }

    function fmtReceived(value) {
        const date = new Date(value);

        if (!value || isNaN(date)) {
            return '';
        }

        const formattedDate = date.toLocaleDateString('en-GB', {
            day: '2-digit',
            month: 'short',
            year: 'numeric'
        });

        const formattedTime = date.toLocaleTimeString('en-US', {
            hour: '2-digit',
            minute: '2-digit'
        });

        return formattedDate + ' · ' + formattedTime;
    }

    function fmtDateTime(value) {
        const date = new Date(value);

        if (!value || isNaN(date)) {
            return '';
        }

        return date.toLocaleString('en-GB', {
            day: '2-digit',
            month: 'short',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });
    }

    function firstError(error) {
        const errors = error && error.errors
            ? error.errors
            : {};

        const keys = Object.keys(errors);

        if (keys.length && errors[keys[0]].length) {
            return errors[keys[0]][0];
        }

        return (error && error.message) || 'Something went wrong.';
    }

    // Display notifications

    function toast(message, isError) {
        const box = getElement('toast');

        box.textContent = message;
        box.classList.toggle('is-error', Boolean(isError));
        box.hidden = false;

        clearTimeout(toastTimer);

        toastTimer = setTimeout(function () {
            box.hidden = true;
        }, 3000);
    }

    // Load inquiry statistics

    async function loadSummary() {
        try {
            const response = await api.json(
                '/api/admin/inquiries/summary'
            );

            const data = response.data || {};
            const counts = data.counts || {};

            document.querySelectorAll('[data-count]')
                .forEach(function (element) {
                    const name = element.getAttribute('data-count');

                    element.textContent = counts[name] || 0;
                });

            const averageResponse = document.querySelector(
                '[data-stat="avg_response"]'
            );

            if (data.avg_response_hours == null) {
                averageResponse.textContent = '--';
            } else {
                averageResponse.textContent =
                    data.avg_response_hours + ' hrs';
            }

            document.querySelector(
                '[data-stat="conversion"]'
            ).textContent = (data.conversion_rate || 0) + '%';

            const booked = counts.converted || 0;

            const negotiating =
                (counts.new || 0) +
                (counts.replied_review || 0);

            const archived = counts.archived || 0;

            const total = booked + negotiating + archived;

            function percentage(number) {
                if (total === 0) {
                    return 0;
                }

                return (number / total) * 100;
            }

            getElement('vel-booked').style.width =
                percentage(booked) + '%';

            getElement('vel-nego').style.width =
                percentage(negotiating) + '%';

            getElement('vel-clear').style.width =
                percentage(archived) + '%';

            getElement('vel-n-booked').textContent = booked;
            getElement('vel-n-nego').textContent = negotiating;
            getElement('vel-n-clear').textContent = archived;

            getElement('vel-pct').textContent =
                Math.round(percentage(booked)) + '%';

            const weeklyInflow = data.weekly_inflow || 0;

            getElement('vel-inflow').textContent =
                '+' + weeklyInflow + ' New Brief' +
                (weeklyInflow === 1 ? '' : 's');

        } catch (error) {
            console.error('Could not load inquiry summary.', error);
        }
    }

    // Load inquiries

    async function loadList() {
        const currentRequest = ++requestCounter;

        const params = new URLSearchParams({
            tab: state.tab,
            page: state.page,
            per_page: state.perPage
        });

        if (state.search) {
            params.set('search', state.search);
        }

        if (state.priority) {
            params.set('priority', state.priority);
        }

        try {
            const response = await api.json(
                '/api/admin/inquiries?' + params.toString()
            );

            if (currentRequest !== requestCounter) {
                return;
            }

            const data = response.data || {};

            state.rows = data.data || [];
            state.lastPage = data.last_page || 1;
            state.total = data.total || 0;

            if (state.page > state.lastPage) {
                state.page = state.lastPage;

                loadList();
                return;
            }

            renderList(data);

        } catch (error) {
            if (currentRequest !== requestCounter) {
                return;
            }

            getElement('ci-list').innerHTML =
                '<p class="ci-empty">Could not load inquiries. ' +
                esc(error.message) +
                '</p>';

            getElement('ci-pager').hidden = true;
        }
    }

    // Display inquiry list

    function renderList(data) {
        const list = getElement('ci-list');

        if (state.rows.length > 0) {
            list.innerHTML = state.rows.map(cardHtml).join('');
        } else {
            list.innerHTML =
                '<p class="ci-empty">No inquiries found.</p>';
        }

        getElement('ci-pager').hidden =
            state.total <= state.perPage;

        if (state.total > 0) {
            getElement('ci-range').textContent =
                'Showing ' + data.from + '-' + data.to +
                ' of ' + state.total;
        } else {
            getElement('ci-range').textContent = '';
        }

        getElement('ci-prev').disabled = state.page <= 1;

        getElement('ci-next').disabled =
            state.page >= state.lastPage;
    }

    // Create inquiry card

    function cardHtml(inquiry) {
        const id = idOf(inquiry);

        const isOpen = Boolean(state.open[id]);
        const history = inquiry.history || [];

        const isConverted = inquiry.status === 'converted';
        const isArchived = inquiry.status === 'archived';

        const replyLabel = inquiry.status === 'new'
            ? 'Reply Via Email'
            : 'Send follow-up Email';

        let tag = '';
        let chips = '';

        if (inquiry.priority === 'urgent') {
            tag = '<span class="tag tag-urgent">Urgent priority</span>';
        } else if (inquiry.inquiry_type) {
            tag = `
                <span class="tag tag-type">
                    ${esc(inquiry.inquiry_type)}
                </span>
            `;
        }

        if (inquiry.location) {
            chips += `
                <span class="chip">
                    <i class="ti ti-map-pin" aria-hidden="true"></i>
                    ${esc(inquiry.location)}
                </span>
            `;
        }

        if (inquiry.session_date) {
            chips += `
                <span class="chip">
                    <i class="ti ti-calendar" aria-hidden="true"></i>
                    Date: ${esc(fmtSessionDate(inquiry.session_date))}
                </span>
            `;
        }

        if (!chips &&
            inquiry.inquiry_type &&
            inquiry.priority === 'urgent') {

            chips = `
                <span class="chip">
                    <i class="ti ti-tag" aria-hidden="true"></i>
                    ${esc(inquiry.inquiry_type)}
                </span>
            `;
        }

        const status = STATUS_LABEL[inquiry.status] || inquiry.status;

        const archiveLabel = isArchived
            ? 'Restore to New'
            : 'Archive';

        const archiveIcon = isArchived
            ? 'ti-archive-off'
            : 'ti-archive';

        const convertLabel = isConverted
            ? 'Converted'
            : 'Convert';

        return `
            <article class="ci-card" data-id="${esc(id)}">

                <div class="ci-card-top">

                    <div>
                        <div class="ci-name">

                            <h3>${esc(inquiry.client_name)}</h3>

                            <span class="st st-${esc(inquiry.status)}">
                                ${esc(status)}
                            </span>

                        </div>

                        ${tag}
                    </div>

                    <div class="ci-received">
                        <i class="ti ti-clock" aria-hidden="true"></i>

                        <span>
                            Received ${esc(fmtReceived(inquiry.created_at))}
                        </span>
                    </div>

                </div>

                <blockquote class="ci-message">
                    "${esc(inquiry.message)}"
                </blockquote>

                ${chips ? `<div class="ci-chips">${chips}</div>` : ''}

                <div class="ci-actions">

                    <div class="ci-actions-left">

                        <button
                            type="button"
                            class="ci-icon-btn"
                            data-act="archive"
                            title="${archiveLabel}"
                            aria-label="${archiveLabel}">

                            <i class="ti ${archiveIcon}" aria-hidden="true"></i>
                        </button>

                        <button
                            type="button"
                            class="ci-btn ci-btn-light"
                            data-act="convert"
                            ${isConverted ? 'disabled' : ''}>

                            <i class="ti ti-user-check" aria-hidden="true"></i>
                            ${convertLabel}
                        </button>

                        <a
                            class="ci-btn ci-btn-wine"
                            data-act="reply"
                            href="${esc(mailto(inquiry))}">

                            <i class="ti ti-mail-forward" aria-hidden="true"></i>
                            ${replyLabel}
                        </a>

                    </div>

                    <button
                        type="button"
                        class="ci-notes-btn"
                        data-act="notes"
                        aria-expanded="${isOpen}"
                        aria-controls="panel-${esc(id)}">

                        <i class="ti ti-file-text" aria-hidden="true"></i>

                        Notes and history

                        <span class="count">${history.length}</span>

                        <i class="ti ti-chevron-down" aria-hidden="true"></i>

                    </button>

                </div>

                ${isOpen ? panelHtml(inquiry) : ''}

            </article>
        `;
    }

    // Notes and history panel

    function panelHtml(inquiry) {
        const id = idOf(inquiry);

        const history = (inquiry.history || [])
            .slice()
            .reverse();

        function option(value, label, currentValue) {
            return `
                <option
                    value="${value}"
                    ${value === currentValue ? 'selected' : ''}>
                    ${label}
                </option>
            `;
        }

        let historyHtml = '';

        if (history.length > 0) {
            history.forEach(function (item) {
                const isNote = item.type === 'note';

                historyHtml += `
                    <li class="${isNote ? 'is-note' : ''}">

                        ${isNote ? '<strong>Note:</strong> ' : ''}

                        ${esc(item.text)}

                        <small>
                            ${esc(fmtDateTime(item.at))}
                        </small>

                    </li>
                `;
            });
        } else {
            historyHtml = '<li>No history yet.</li>';
        }

        let phoneHtml = '';

        if (inquiry.client_phone) {
            phoneHtml = `
                <br>
                <a href="tel:${esc(inquiry.client_phone)}">
                    ${esc(inquiry.client_phone)}
                </a>
            `;
        }

        return `
            <div class="ci-panel" id="panel-${esc(id)}">

                <div>

                    <h4>Client</h4>

                    <p class="ci-contact">

                        ${esc(inquiry.reference_number || '')}

                        <br>

                        <a href="mailto:${esc(inquiry.client_email)}">
                            ${esc(inquiry.client_email)}
                        </a>

                        ${phoneHtml}

                    </p>

                    <div class="ci-panel-controls">

                        <label>
                            Status

                            <select data-act="status">

                                ${option('new', 'New', inquiry.status)}
                                ${option('replied', 'Replied', inquiry.status)}
                                ${option('in_review', 'In review', inquiry.status)}
                                ${option('converted', 'Converted', inquiry.status)}
                                ${option('archived', 'Archived', inquiry.status)}

                            </select>

                        </label>

                        <label>
                            Priority

                            <select data-act="priority">

                                ${option('normal', 'Normal', inquiry.priority)}
                                ${option('urgent', 'Urgent', inquiry.priority)}

                            </select>

                        </label>

                    </div>

                    <h4>Add a note</h4>

                    <textarea
                        data-note
                        maxlength="1000"
                        placeholder="Write an internal note..."></textarea>

                    <p class="note-error" data-note-error hidden></p>

                    <div class="note-row">

                        <button
                            type="button"
                            class="ci-btn ci-btn-dark"
                            data-act="note">

                            Add note

                        </button>

                        <button
                            type="button"
                            class="ci-delete"
                            data-act="delete">

                            Delete inquiry

                        </button>

                    </div>

                </div>

                <div>

                    <h4>History</h4>

                    <ol class="ci-history">
                        ${historyHtml}
                    </ol>

                </div>

            </div>
        `;
    }

    // Email reply

    function mailto(inquiry) {
        const subject = 'Re: ' +
            (inquiry.inquiry_type || 'Your inquiry') +
            ' - Ashan Rumaiz Photography';

        const message = 'Hi ' +
            (inquiry.client_name || '') +
            ',\n\nThank you for contacting Ashan Rumaiz Photography.\n\n';

        return 'mailto:' +
            (inquiry.client_email || '') +
            '?subject=' + encodeURIComponent(subject) +
            '&body=' + encodeURIComponent(message);
    }

    // Update the selected inquiry card

    function updateRow(inquiry) {
        const id = idOf(inquiry);

        state.rows = state.rows.map(function (row) {
            if (idOf(row) === id) {
                return inquiry;
            }

            return row;
        });

        const card = document.querySelector(
            '.ci-card[data-id="' + CSS.escape(id) + '"]'
        );

        if (card) {
            card.outerHTML = cardHtml(inquiry);
        }
    }

    function refreshAll() {
        loadSummary();
        loadList();
    }

    // Update inquiry status

    async function setStatus(id, status, message) {
        try {
            const response = await api.json(
                '/api/admin/inquiries/' +
                encodeURIComponent(id) +
                '/status',
                {
                    method: 'PATCH',
                    body: {
                        status: status
                    }
                }
            );

            toast(message);

            if (state.tab !== 'all') {
                refreshAll();
            } else {
                updateRow(response.data);
                loadSummary();
            }

        } catch (error) {
            toast(firstError(error), true);

            const row = findRow(id);

            if (row) {
                updateRow(row);
            }
        }
    }

    // Inquiry actions

    getElement('ci-list').addEventListener(
        'click',
        async function (event) {

            const button = event.target.closest('[data-act]');

            if (!button) {
                return;
            }

            const card = button.closest('.ci-card');
            const id = card.getAttribute('data-id');
            const inquiry = findRow(id);
            const action = button.getAttribute('data-act');

            if (!inquiry ||
                action === 'status' ||
                action === 'priority') {

                return;
            }

            // Open notes and history

            if (action === 'notes') {
                state.open[id] = !state.open[id];

                card.outerHTML = cardHtml(inquiry);

                if (state.open[id]) {
                    try {
                        const response = await api.json(
                            '/api/admin/inquiries/' +
                            encodeURIComponent(id)
                        );

                        updateRow(response.data);

                    } catch (error) {
                        console.error('Could not load history.', error);
                    }
                }

                return;
            }

            // Archive or restore inquiry

            if (action === 'archive') {
                const isArchived = inquiry.status === 'archived';

                if (isArchived) {
                    setStatus(id, 'new', 'Inquiry restored.');
                } else {
                    setStatus(id, 'archived', 'Inquiry archived.');
                }

                return;
            }

            // Convert inquiry

            if (action === 'convert') {
                const confirmed = window.confirm(
                    'Mark ' + inquiry.client_name +
                    "'s inquiry as converted to a booking?"
                );

                if (!confirmed) {
                    return;
                }

                button.disabled = true;

                setStatus(
                    id,
                    'converted',
                    'Marked as converted.'
                );

                return;
            }

            // Reply to inquiry

            if (action === 'reply') {
                if (inquiry.status === 'new') {
                    setTimeout(function () {
                        setStatus(
                            id,
                            'replied',
                            'Marked as replied.'
                        );
                    }, 300);
                }

                return;
            }

            // Add internal note

            if (action === 'note') {
                const noteBox = card.querySelector('[data-note]');

                const errorBox = card.querySelector(
                    '[data-note-error]'
                );

                const note = noteBox.value.trim();

                errorBox.hidden = true;

                if (note.length < 2) {
                    errorBox.textContent =
                        'Please write at least 2 characters.';

                    errorBox.hidden = false;
                    noteBox.focus();

                    return;
                }

                button.disabled = true;

                try {
                    const response = await api.json(
                        '/api/admin/inquiries/' +
                        encodeURIComponent(id) +
                        '/notes',
                        {
                            method: 'POST',
                            body: {
                                text: note
                            }
                        }
                    );

                    updateRow(response.data);
                    toast('Note added.');

                } catch (error) {
                    errorBox.textContent = firstError(error);
                    errorBox.hidden = false;
                    button.disabled = false;
                }

                return;
            }

            // Delete inquiry

            if (action === 'delete') {
                const confirmed = window.confirm(
                    'Delete this inquiry permanently? This cannot be undone.'
                );

                if (!confirmed) {
                    return;
                }

                try {
                    await api.json(
                        '/api/admin/inquiries/' +
                        encodeURIComponent(id),
                        {
                            method: 'DELETE'
                        }
                    );

                    delete state.open[id];

                    toast('Inquiry deleted.');
                    refreshAll();

                } catch (error) {
                    toast(firstError(error), true);
                }
            }
        }
    );

    // Status and priority dropdowns

    getElement('ci-list').addEventListener(
        'change',
        async function (event) {

            const select = event.target.closest('select[data-act]');

            if (!select) {
                return;
            }

            const card = select.closest('.ci-card');

            const id = card.getAttribute('data-id');
            const inquiry = findRow(id);

            if (!inquiry) {
                return;
            }

            const action = select.getAttribute('data-act');

            const oldValue = action === 'status'
                ? inquiry.status
                : inquiry.priority;

            select.disabled = true;

            if (action === 'status') {
                setStatus(
                    id,
                    select.value,
                    'Status updated.'
                );

                return;
            }

            try {
                const response = await api.json(
                    '/api/admin/inquiries/' +
                    encodeURIComponent(id) +
                    '/priority',
                    {
                        method: 'PATCH',
                        body: {
                            priority: select.value
                        }
                    }
                );

                toast('Priority updated.');

                if (state.priority) {
                    refreshAll();
                } else {
                    updateRow(response.data);
                }

            } catch (error) {
                select.value = oldValue;
                select.disabled = false;

                toast(firstError(error), true);
            }
        }
    );

    // Inquiry tabs

    getElement('ci-tabs').addEventListener(
        'click',
        function (event) {

            const button = event.target.closest('[data-tab]');

            if (!button) {
                return;
            }

            state.tab = button.getAttribute('data-tab');
            state.page = 1;

            document.querySelectorAll('#ci-tabs [data-tab]')
                .forEach(function (tab) {
                    tab.classList.toggle(
                        'is-active',
                        tab === button
                    );
                });

            loadList();
        }
    );

    // Search inquiries

    getElement('ci-search').addEventListener(
        'input',
        function (event) {

            clearTimeout(searchTimer);

            const searchValue = event.target.value.trim();

            searchTimer = setTimeout(function () {
                state.search = searchValue;
                state.page = 1;

                loadList();
            }, 300);
        }
    );

    // Priority filter

    const filterButton = getElement('ci-filter-btn');
    const filterMenu = getElement('ci-filter-menu');

    filterButton.addEventListener('click', function () {
        filterMenu.hidden = !filterMenu.hidden;

        filterButton.setAttribute(
            'aria-expanded',
            String(!filterMenu.hidden)
        );
    });

    document.addEventListener('click', function (event) {

        if (!filterMenu.hidden &&
            !event.target.closest('.ci-filter')) {

            filterMenu.hidden = true;

            filterButton.setAttribute(
                'aria-expanded',
                'false'
            );
        }
    });

    filterMenu.addEventListener('change', function (event) {
        state.priority = event.target.value;
        state.page = 1;

        filterButton.classList.toggle(
            'is-on',
            Boolean(state.priority)
        );

        const filterLabel = getElement('ci-filter-label');

        if (state.priority === 'urgent') {
            filterLabel.textContent = 'Urgent';
        } else if (state.priority === 'normal') {
            filterLabel.textContent = 'Normal';
        } else {
            filterLabel.textContent = 'Filter';
        }

        filterMenu.hidden = true;

        filterButton.setAttribute(
            'aria-expanded',
            'false'
        );

        loadList();
    });

    // Pagination

    getElement('ci-prev').addEventListener('click', function () {

        if (state.page > 1) {
            state.page--;

            loadList();
            window.scrollTo(0, 0);
        }
    });

    getElement('ci-next').addEventListener('click', function () {

        if (state.page < state.lastPage) {
            state.page++;

            loadList();
            window.scrollTo(0, 0);
        }
    });

    // Manual inquiry popup

    const modal = getElement('intake-modal');
    const intakeForm = getElement('intake-form');
    const intakeError = getElement('intake-error');
    const saveButton = getElement('intake-save');

    function openIntake() {
        intakeForm.querySelectorAll('[name]')
            .forEach(function (input) {
                input.value = '';
            });

        intakeError.hidden = true;

        intakeForm.querySelectorAll('.is-invalid')
            .forEach(function (input) {
                input.classList.remove('is-invalid');
            });

        modal.hidden = false;

        intakeForm.querySelector(
            '[name="client_name"]'
        ).focus();
    }

    function closeIntake() {
        modal.hidden = true;

        getElement('intake-open').focus();
    }

    getElement('intake-open').addEventListener(
        'click',
        openIntake
    );

    getElement('intake-close').addEventListener(
        'click',
        closeIntake
    );

    getElement('intake-cancel').addEventListener(
        'click',
        closeIntake
    );

    modal.addEventListener('click', function (event) {
        if (event.target === modal) {
            closeIntake();
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && !modal.hidden) {
            closeIntake();
        }
    });

    // Save manual inquiry

    saveButton.addEventListener('click', async function () {

        intakeError.hidden = true;

        intakeForm.querySelectorAll('.is-invalid')
            .forEach(function (input) {
                input.classList.remove('is-invalid');
            });

        const formData = {};

        intakeForm.querySelectorAll('[name]')
            .forEach(function (input) {

                const value = input.value.trim();

                if (value !== '') {
                    formData[input.name] = value;
                }
            });

        saveButton.disabled = true;
        saveButton.textContent = 'Saving...';

        try {
            const response = await fetch('/api/inquiries', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify(formData)
            });

            let data = {};

            try {
                data = await response.json();
            } catch (error) {
                data = {};
            }

            if (response.ok) {
                closeIntake();

                const reference = data.data
                    ? data.data.reference_number || ''
                    : '';

                toast('Inquiry ' + reference + ' saved.');

                state.tab = 'all';
                state.page = 1;

                document.querySelectorAll('#ci-tabs [data-tab]')
                    .forEach(function (tab) {

                        const isActive =
                            tab.getAttribute('data-tab') === 'all';

                        tab.classList.toggle(
                            'is-active',
                            isActive
                        );
                    });

                refreshAll();

                return;
            }

            // Server validation errors

            if (response.status === 422 && data.errors) {

                const errorFields = Object.keys(data.errors);

                errorFields.forEach(function (name) {

                    const input = intakeForm.querySelector(
                        '[name="' + CSS.escape(name) + '"]'
                    );

                    if (input) {
                        input.classList.add('is-invalid');
                    }
                });

                const firstField = errorFields[0];

                const messages = data.errors[firstField];

                const message = Array.isArray(messages)
                    ? messages[0]
                    : messages;

                throw new Error(message);
            }

            if (response.status === 429) {
                throw new Error(
                    'Too many saves in a minute. Please wait a moment and try again.'
                );
            }

            throw new Error(
                data.message ||
                'The inquiry could not be saved.'
            );

        } catch (error) {

            if (error.message === 'Failed to fetch') {
                intakeError.textContent =
                    'Could not reach the server.';
            } else {
                intakeError.textContent = error.message;
            }

            intakeError.hidden = false;

        } finally {
            saveButton.disabled = false;
            saveButton.textContent = 'Save inquiry';
        }
    });

    // Load initial data

    refreshAll();

})();