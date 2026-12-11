// Admin top bar - search and notifications
// Works on every admin page that uses layouts/admin.blade.php

(function () {
    'use strict';

    // admin-guard.js gives us adminAuth (it adds the login token to API calls)
    if (!window.adminAuth) return;

    const api = window.adminAuth;
    const topbar = document.querySelector('.topbar');
    if (!topbar) return;

    const searchBox = topbar.querySelector('.search');
    const searchInput = searchBox ? searchBox.querySelector('input') : null;
    const bell = topbar.querySelector('button[aria-label="Notifications"]');

    const CLEARED_KEY = 'admin_notifications_cleared';

    function clean(text) {
        if (text == null) return '';
        return String(text)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function getId(record) {
        return String(record.id != null ? record.id : record._id);
    }

    function timeAgo(date) {
        const time = new Date(date).getTime();
        if (!date || isNaN(time)) return '';

        const mins = Math.round((Date.now() - time) / 60000);
        if (mins < 1) return 'just now';
        if (mins < 60) return mins + ' min ago';

        const hrs = Math.round(mins / 60);
        if (hrs < 24) return hrs + (hrs === 1 ? ' hr ago' : ' hrs ago');

        const days = Math.round(hrs / 24);
        return days + (days === 1 ? ' day ago' : ' days ago');
    }

    function niceDate(value) {
        if (!value) return '';
        const date = new Date(String(value).slice(0, 10) + 'T00:00:00');
        if (isNaN(date)) return String(value);
        return date.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });
    }

    async function getJson(url) {
        try {
            return await api.json(url);
        } catch (error) {
            return null;
        }
    }

    function inquiriesFrom(response) {
        return (response && response.data && Array.isArray(response.data.data)) ? response.data.data : [];
    }

    function bookingsFrom(response) {
        return (response && Array.isArray(response.data)) ? response.data : [];
    }

    function inquiryLink(inquiry) {
        const name = inquiry.client_name || '';
        const id = inquiry.id ?? inquiry._id;

        return '/admin/inquiries?search=' +
            encodeURIComponent(name) +
            '&open=' +
            encodeURIComponent(id);
    }

    function bookingLink(booking) {
        const search = booking.client_email || booking.client_name || '';
        return '/admin/booking?search=' + encodeURIComponent(search) + '&open=' + encodeURIComponent(getId(booking));
    }

    function goTo(link) {
        const url = new URL(link, window.location.origin);

        if (url.pathname === window.location.pathname) {
            const event = new CustomEvent('admin:open-record', {
                cancelable: true,
                detail: {
                    search: url.searchParams.get('search') || '',
                    open: url.searchParams.get('open') || ''
                }
            });

            const pageHandledIt = !window.dispatchEvent(event);

            if (pageHandledIt) {
                history.replaceState(null, '', url.pathname + url.search);
                return;
            }
        }

        window.location.href = url.pathname + url.search;
    }

    // =====================================================
    // SEARCH
    // =====================================================

    if (searchInput) {
        searchInput.removeAttribute('readonly');
        searchInput.removeAttribute('title');
        searchInput.placeholder = 'Search client name or email...';
        searchInput.setAttribute('aria-label', 'Search');
        searchInput.setAttribute('autocomplete', 'off');

        searchBox.classList.add('tb-search-wrap');

        const hint = document.createElement('kbd');
        hint.className = 'tb-kbd';
        hint.textContent = '/';
        searchBox.appendChild(hint);

        const resultsBox = document.createElement('div');
        resultsBox.className = 'tb-results';
        resultsBox.hidden = true;
        searchBox.appendChild(resultsBox);

        let resultLinks = [];
        let selected = -1;
        let timer = null;
        let searchCount = 0;

        function showResults() {
            resultsBox.hidden = false;
        }

        function hideResults() {
            resultsBox.hidden = true;
            selected = -1;
        }

        function selectResult(index) {
            resultLinks.forEach(function (link) { link.classList.remove('is-active'); });

            selected = index;
            if (resultLinks[index]) {
                resultLinks[index].classList.add('is-active');
                resultLinks[index].scrollIntoView({ block: 'nearest' });
            }
        }

        function openResult(link) {
            hideResults();
            searchInput.value = '';
            goTo(link.getAttribute('href'));
        }

        function resultRow(href, icon, title, subtitle) {
            return '<a class="tb-item" href="' + clean(href) + '">' +
                       '<i class="ti ' + icon + '"></i>' +
                       '<span><strong>' + clean(title) + '</strong><small>' + clean(subtitle) + '</small></span>' +
                   '</a>';
        }

        function resultGroup(title, rows) {
            if (rows.length === 0) return '';
            return '<p class="tb-group">' + title + '</p>' + rows.join('');
        }

        function showSearchResults(text, inquiries, bookings) {
            const inquiryRows = inquiries.map(function (inquiry) {
                const type = inquiry.inquiry_type || 'Inquiry';
                const status = (inquiry.status || '').replace('_', ' ');
                return resultRow(inquiryLink(inquiry), 'ti-mail', inquiry.client_name, type + ' · ' + status);
            });

            const bookingRows = bookings.map(function (booking) {
                let details = booking.session_type || 'Booking';
                if (booking.session_date) details += ' · ' + niceDate(booking.session_date);
                details += ' · ' + (booking.status || '');
                return resultRow(bookingLink(booking), 'ti-calendar-event', booking.client_name, details);
            });

            let html = resultGroup('Inquiries', inquiryRows) +
                       resultGroup('Bookings', bookingRows);

            if (html === '') {
                html = '<p class="tb-empty">No results for "' + clean(text) + '".</p>';
            }

            resultsBox.innerHTML = html;
            resultLinks = Array.from(resultsBox.querySelectorAll('.tb-item'));
            selected = -1;
            showResults();
        }

        async function search(text) {
            const thisSearch = ++searchCount;

            resultLinks = [];
            resultsBox.innerHTML = '<p class="tb-empty">Searching...</p>';
            showResults();

            const q = encodeURIComponent(text);
            const [inquiryResponse, bookingResponse] = await Promise.all([
                getJson('/api/admin/inquiries?per_page=5&search=' + q),
                getJson('/api/admin/bookings?search=' + q)
            ]);

            if (thisSearch !== searchCount) return;

            showSearchResults(
                text,
                inquiriesFrom(inquiryResponse),
                bookingsFrom(bookingResponse).slice(0, 5)
            );
        }

        function filterThisPage(text) {
            window.dispatchEvent(new CustomEvent('admin:filter', { detail: { search: text } }));
        }

        searchInput.addEventListener('input', function () {
            const text = searchInput.value.trim();
            clearTimeout(timer);
            searchCount++;

            if (text.length < 2) {
                resultLinks = [];
                resultsBox.innerHTML = '';
                hideResults();

                if (text.length === 0) filterThisPage('');
                return;
            }

            timer = setTimeout(function () {
                filterThisPage(text);
                search(text);
            }, 250);
        });

        searchInput.addEventListener('focus', function () {
            if (searchInput.value.trim().length >= 2 && resultsBox.innerHTML) {
                showResults();
            }
        });

        searchInput.addEventListener('keydown', function (event) {
            if (event.key === 'ArrowDown' && resultLinks.length) {
                event.preventDefault();
                showResults();
                selectResult(selected < resultLinks.length - 1 ? selected + 1 : 0);
            }
            else if (event.key === 'ArrowUp' && resultLinks.length) {
                event.preventDefault();
                selectResult(selected > 0 ? selected - 1 : resultLinks.length - 1);
            }
            else if (event.key === 'Enter') {
                event.preventDefault();
                const link = resultLinks[selected >= 0 ? selected : 0];
                if (link && !resultsBox.hidden) openResult(link);
            }
            else if (event.key === 'Escape') {
                hideResults();
            }
        });

        resultsBox.addEventListener('click', function (event) {
            const link = event.target.closest('.tb-item');
            if (!link) return;
            event.preventDefault();
            openResult(link);
        });

        document.addEventListener('click', function (event) {
            if (!searchBox.contains(event.target)) hideResults();
        });

        document.addEventListener('keydown', function (event) {
            const active = document.activeElement;
            const typing = active && (/^(INPUT|TEXTAREA|SELECT)$/.test(active.tagName) || active.isContentEditable);

            const slash = event.key === '/' && !typing;
            const ctrlK = (event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k';

            if (slash || ctrlK) {
                event.preventDefault();
                searchInput.focus();
                searchInput.select();
            }
        });
    }

    // =====================================================
    // NOTIFICATIONS
    // =====================================================

    if (bell) {
        bell.classList.add('icon-btn');
        bell.removeAttribute('title');
        bell.setAttribute('aria-expanded', 'false');

        const oldDot = bell.querySelector('.dot');
        if (oldDot) oldDot.hidden = true;

        const badge = document.createElement('span');
        badge.className = 'tb-badge';
        badge.hidden = true;
        bell.appendChild(badge);

        topbar.classList.add('tb-has-panel');

        const panel = document.createElement('section');
        panel.className = 'tb-panel';
        panel.hidden = true;
        panel.innerHTML =
            '<header>' +
                '<h2>Notifications</h2>' +
                '<button type="button" class="tb-mark" id="tb-mark">Clear all</button>' +
            '</header>' +
            '<div class="tb-list" id="tb-list"><p class="tb-empty">Loading...</p></div>' +
            '<footer>' +
                '<a href="/admin/inquiries">View all inquiries</a>' +
                '<a href="/admin/booking">View bookings</a>' +
            '</footer>';
        topbar.appendChild(panel);

        const list = panel.querySelector('#tb-list');
        const clearAllButton = panel.querySelector('#tb-mark');

        let notifications = [];

        function getCleared() {
            try {
                const saved = JSON.parse(localStorage.getItem(CLEARED_KEY));
                return Array.isArray(saved) ? saved : [];
            } catch (error) {
                return [];
            }
        }

        function saveCleared(keys) {
            const cleared = getCleared();
            keys.forEach(function (key) {
                if (!cleared.includes(key)) cleared.push(key);
            });

            try {
                localStorage.setItem(CLEARED_KEY, JSON.stringify(cleared.slice(-300)));
            } catch (error) {
            }
        }

        function stillUnread() {
            const cleared = getCleared();
            return notifications.filter(function (item) { return !cleared.includes(item.key); });
        }

        function updateBadge() {
            const count = stillUnread().length;
            badge.textContent = count > 9 ? '9+' : String(count);
            badge.hidden = count === 0;
            bell.setAttribute('aria-label', count > 0 ? 'Notifications, ' + count + ' unread' : 'Notifications');
        }

        function showNotifications() {
            const items = stillUnread();
            clearAllButton.hidden = items.length === 0;

            if (items.length === 0) {
                list.innerHTML = '<p class="tb-empty">You\'re all caught up.</p>';
                return;
            }

            list.innerHTML = items.map(function (item) {
                return '<a class="tb-note-item is-unread" data-key="' + clean(item.key) + '" href="' + clean(item.href) + '">' +
                           '<i class="ti ' + item.icon + '"></i>' +
                           '<span>' +
                               '<strong>' + clean(item.title) + '</strong>' +
                               '<small>' + clean(item.text) + '</small>' +
                               '<time>' + clean(timeAgo(item.date)) + '</time>' +
                           '</span>' +
                       '</a>';
            }).join('');
        }

        async function loadNotifications() {
            const [inquiryResponse, bookingResponse] = await Promise.all([
                getJson('/api/admin/inquiries?tab=new&per_page=8'),
                getJson('/api/admin/bookings?status=pending')
            ]);

            const fromInquiries = inquiriesFrom(inquiryResponse).map(function (inquiry) {
                const urgent = inquiry.priority === 'urgent';
                const name = inquiry.client_name || 'a client';

                return {
                    key: 'inq:' + getId(inquiry),
                    icon: urgent ? 'ti-alert-circle' : 'ti-mail',
                    title: (urgent ? 'Urgent inquiry from ' : 'New inquiry from ') + name,
                    text: inquiry.inquiry_type || 'Inquiry',
                    date: inquiry.created_at,
                    href: inquiryLink(inquiry)
                };
            });

            const fromBookings = bookingsFrom(bookingResponse).slice(0, 8).map(function (booking) {
                let details = booking.session_type || 'Session';
                if (booking.session_date) details += ' · ' + niceDate(booking.session_date);

                return {
                    key: 'bk:' + getId(booking),
                    icon: 'ti-calendar-plus',
                    title: 'Booking request from ' + (booking.client_name || 'a client'),
                    text: details,
                    date: booking.created_at,
                    href: bookingLink(booking)
                };
            });

            notifications = fromInquiries.concat(fromBookings)
                .sort(function (a, b) {
                    return (new Date(b.date).getTime() || 0) - (new Date(a.date).getTime() || 0);
                })
                .slice(0, 10);

            updateBadge();
            if (!panel.hidden) showNotifications();
        }

        function openPanel() {
            showNotifications();
            panel.hidden = false;
            bell.setAttribute('aria-expanded', 'true');
        }

        function closePanel() {
            panel.hidden = true;
            bell.setAttribute('aria-expanded', 'false');
        }

        bell.addEventListener('click', function (event) {
            event.stopPropagation();
            if (panel.hidden) openPanel();
            else closePanel();
        });

        clearAllButton.addEventListener('click', function () {
            saveCleared(stillUnread().map(function (item) { return item.key; }));
            updateBadge();
            showNotifications();
        });

        list.addEventListener('click', function (event) {
            const item = event.target.closest('.tb-note-item');
            if (!item) return;

            event.preventDefault();
            saveCleared([item.getAttribute('data-key')]);
            updateBadge();
            closePanel();
            goTo(item.getAttribute('href'));
        });

        document.addEventListener('click', function (event) {
            if (!panel.hidden && !panel.contains(event.target) && !bell.contains(event.target)) {
                closePanel();
            }
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && !panel.hidden) {
                closePanel();
                bell.focus();
            }
        });

        loadNotifications();

        setInterval(function () {
            if (!document.hidden) loadNotifications();
        }, 60000);

        document.addEventListener('visibilitychange', function () {
            if (!document.hidden) loadNotifications();
        });
    }
})();
