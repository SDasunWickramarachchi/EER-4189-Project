(function () {
    'use strict';

    // admin-guard.js creates window.adminAuth. If it is missing, the user is being sent to login.
    if (!window.adminAuth) { return; }
    var api = window.adminAuth;

    var $ = function (id) { return document.getElementById(id); };
    var COLORS = ['#2f4858', '#8a2f45', '#4f6675', '#b8cad6', '#6b8796', '#d9a5b0'];
    var data = null;
    var schedRange = 'week';
    var ledgerFilter = 'all';
    var trendUnit = 'monthly';

    // ---------- helpers ----------
    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }
    function pad(n) { n = Number(n) || 0; return n < 10 ? '0' + n : String(n); }
    function dayStr(d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); }
    function shortDate(iso) {
        if (!iso) return '';
        var d = new Date(iso.length === 10 ? iso + 'T00:00:00' : iso);
        return isNaN(d) ? iso : d.toLocaleDateString('en-GB', { day: '2-digit', month: 'short' }).replace(/ /, ' ');
    }
    function label(status) {
        return { pending: 'Pending', awaiting_retainer: 'Awaiting retainer', confirmed: 'Confirmed' }[status] || status;
    }

    // ---------- header ----------
    $('dash-date').textContent = new Date()
        .toLocaleDateString('en-GB', { weekday: 'long', day: '2-digit', month: 'short', year: 'numeric' })
        .toUpperCase();

    api.json('/api/admin/settings').then(function (res) {
        var name = res && res.data && res.data.studio_name;
        $('dash-name').textContent = name ? String(name).trim().split(' ')[0] : 'Ashan';
    }).catch(function () {
        $('dash-name').textContent = 'Ashan';
    });

    // ---------- cards ----------
    function card(name) { return document.querySelector('[data-card="' + name + '"]'); }
    function setCard(name, value, note, badge) {
        var c = card(name);
        c.classList.remove('is-loading', 'is-failed');
        c.querySelector('[data-value]').textContent = pad(value);
        if (note != null) c.querySelector('[data-note]').textContent = note;
        var b = c.querySelector('[data-badge]');
        if (b) { b.hidden = !badge; b.textContent = badge || ''; }
    }

    function untilText(iso) {
        if (!iso) return 'No upcoming shoots scheduled';
        var mins = Math.max(0, Math.round((new Date(iso) - new Date()) / 60000));
        var d = Math.floor(mins / 1440), h = Math.floor((mins % 1440) / 60), m = mins % 60;
        if (d > 0) return 'Next shoot in ' + d + 'd ' + h + 'hrs';
        return 'Next shoot in ' + h + 'hrs ' + m + 'min';
    }

    function renderCards(c) {
        setCard('new-inquiries', c.new_inquiries,
            c.new_last_24h ? '+' + c.new_last_24h + ' in the last 24 hours' : 'Waiting for a first reply',
            c.new_last_24h ? c.new_last_24h + ' new' : '');
        setCard('confirmed-bookings', c.confirmed_bookings, untilText(c.next_shoot_at));
        setCard('pending-bookings', c.pending_bookings,
            c.pending_bookings ? 'Awaiting your approval' : 'Nothing waiting for review');
        setCard('follow-ups', c.follow_ups_due, 'Open inquiries older than 24 hours',
            c.follow_ups_overdue ? c.follow_ups_overdue + ' overdue' : '');
    }

    // ---------- priority queue ----------
    function renderPriority(p) {
        var parts = [];
        if (p.urgent_open) parts.push(p.urgent_open + ' urgent ' + (p.urgent_open === 1 ? 'inquiry is' : 'inquiries are') + ' still open.');
        if (p.overdue) parts.push(p.overdue + ' follow-up' + (p.overdue === 1 ? ' is' : 's are') + ' more than 3 days old.');
        if (p.pending_clashes) parts.push(p.pending_clashes + ' pending request' + (p.pending_clashes === 1 ? ' clashes' : 's clash') + ' with a confirmed shoot.');
        $('priority').hidden = parts.length === 0;
        $('priority-msg').textContent = parts.join(' ');
    }

    // ---------- upcoming schedule ----------
    function schedMatches(row, range) {
        var today = new Date(), tomorrow = new Date();
        tomorrow.setDate(today.getDate() + 1);
        if (range === 'today') return row.date === dayStr(today);
        if (range === 'tomorrow') return row.date === dayStr(tomorrow);
        return true;
    }

    function renderSchedule() {
        var rows = data.upcoming;
        document.querySelectorAll('#sched-tabs button').forEach(function (b) {
            var r = b.dataset.range;
            b.querySelector('span').textContent = rows.filter(function (x) { return schedMatches(x, r); }).length;
            b.classList.toggle('is-active', r === schedRange);
        });

        var list = rows.filter(function (x) { return schedMatches(x, schedRange); });
        var today = dayStr(new Date());
        $('sched-body').innerHTML = list.length ? list.map(function (x) {
            var when = x.date === today ? (x.time || 'Today') : shortDate(x.date) + (x.time ? ' · ' + x.time.split(' to ')[0] : '');
            return '<tr>' +
                '<td>' + esc(x.title) + '<small>' + esc(x.client) + '</small></td>' +
                '<td>' + esc(when) + '<small>' + esc(x.location || '') + '</small></td>' +
                '<td><span class="pill pill-confirmed">' + esc(label(x.status)) + '</span></td>' +
                '</tr>';
        }).join('') : '<tr><td colspan="3" class="empty">No confirmed sessions for this period.</td></tr>';
    }

    // ---------- inquiries stream ----------
    function renderStream() {
        $('stream-count').textContent = data.stream_total;
        $('stream-all').textContent = 'View all ' + data.stream_total + ' open inquiries';
        $('stream-list').innerHTML = data.stream.length ? data.stream.map(function (x) {
            var tag = x.follow_up
                ? '<span class="tag tag-follow">Follow-up required</span>'
                : '<span class="tag">New</span>';
            if (x.priority === 'urgent') tag += ' <span class="tag tag-urgent">Urgent</span>';
            return '<li>' + tag + '<strong>' + esc(x.client) + '</strong><span class="sub">' + esc(x.detail) + '</span></li>';
        }).join('') : '<li class="empty">No open inquiries. All caught up!</li>';
    }

    // ---------- recently resolved ----------
    function renderResolved() {
        $('resolved-list').innerHTML = data.resolved.length ? data.resolved.map(function (x) {
            return '<li><div class="row"><span class="tag tag-' + esc(x.label.toLowerCase()) + '">' + esc(x.label) + '</span>' +
                '<time>' + esc(shortDate(x.at)) + '</time></div>' +
                '<strong>' + esc(x.name) + '</strong><span class="sub">' + esc(x.detail) + '</span></li>';
        }).join('') : '<li class="empty">Nothing resolved in the last 30 days.</li>';
    }

    // ---------- pending ledger ----------
    function ledgerMatches(x, f) {
        if (f === 'all') return true;
        if (f === 'clash') return x.clash;
        return x.status === f;
    }

    function renderLedger() {
        var rows = data.ledger;
        $('ledger-open').textContent = rows.length + ' OPEN';
        document.querySelectorAll('#ledger-tabs button').forEach(function (b) {
            var f = b.dataset.f;
            b.querySelector('span').textContent = rows.filter(function (x) { return ledgerMatches(x, f); }).length;
            b.classList.toggle('is-active', f === ledgerFilter);
        });

        var list = rows.filter(function (x) { return ledgerMatches(x, ledgerFilter); });
        $('ledger-body').innerHTML = list.length ? list.map(function (x) {
            var state = x.clash
                ? '<span class="pill pill-clash">Date clash</span>'
                : '<span class="pill pill-' + esc(x.status) + '">' + esc(label(x.status)) + '</span>';
            var sub = x.clash ? '<small class="warn">Overlaps a confirmed shoot</small>' : '<small>' + esc(x.type || '') + '</small>';
            var action = x.clash
                ? '<a class="btn btn-sm" href="/admin/booking">Resolve</a>'
                : '<button type="button" class="btn btn-sm" data-approve="' + esc(x.id) + '">Approve</button>';
            return '<tr><td>' + esc(x.client) + sub + '</td>' +
                '<td>' + esc(shortDate(x.date)) + (x.time ? '<small>' + esc(x.time) + '</small>' : '') + '</td>' +
                '<td>' + state + '</td><td class="right">' + action + '</td></tr>';
        }).join('') : '<tr><td colspan="4" class="empty">No pending requests.</td></tr>';
    }

    $('ledger-body').addEventListener('click', function (e) {
        var btn = e.target.closest('[data-approve]');
        if (!btn) return;
        var msg = $('ledger-msg');
        btn.disabled = true;
        btn.textContent = 'Saving...';
        msg.className = 'ledger-msg';
        msg.textContent = '';

        api.json('/api/admin/bookings/' + encodeURIComponent(btn.dataset.approve), {
            method: 'PUT', body: { status: 'confirmed' }
        }).then(function () {
            msg.textContent = 'Booking confirmed.';
            load();
        }).catch(function (err) {
            msg.className = 'ledger-msg is-error';
            msg.textContent = err.message || 'Could not confirm the booking.';
            btn.disabled = false;
            btn.textContent = 'Approve';
        });
    });

    // ---------- donut ----------
    function renderDonut() {
        var cats = data.categories, total = data.categories_total;
        $('donut-total').textContent = total;
        var svg = '<circle cx="21" cy="21" r="15.9" fill="none" stroke="#eef2f5" stroke-width="6"></circle>';
        var offset = 0;
        cats.forEach(function (c, i) {
            var pct = total ? c.count / total * 100 : 0;
            svg += '<circle cx="21" cy="21" r="15.9" fill="none" stroke="' + COLORS[i % COLORS.length] + '" stroke-width="6"' +
                ' stroke-dasharray="' + pct + ' ' + (100 - pct) + '" stroke-dashoffset="' + (-offset) + '"></circle>';
            offset += pct;
        });
        $('donut').innerHTML = svg;
        $('donut-legend').innerHTML = cats.map(function (c, i) {
            var pct = total ? Math.round(c.count / total * 100) : 0;
            return '<li><i style="background:' + COLORS[i % COLORS.length] + '"></i>' + esc(c.name) + '<b>' + pct + '%</b></li>';
        }).join('') || '<li class="empty">No bookings yet.</li>';
        $('top-yield').hidden = !cats.length;
        if (cats.length) $('top-yield-name').textContent = cats[0].name;
    }

    // ---------- trend chart (plain SVG) ----------
    function path(values, max, w, h, close) {
        var n = values.length, step = n > 1 ? w / (n - 1) : w;
        var pts = values.map(function (v, i) { return [i * step, h - (v / max) * (h - 20) - 4]; });
        var d = 'M' + pts[0][0] + ',' + pts[0][1];
        for (var i = 1; i < pts.length; i++) {
            var cx = (pts[i - 1][0] + pts[i][0]) / 2;
            d += ' C' + cx + ',' + pts[i - 1][1] + ' ' + cx + ',' + pts[i][1] + ' ' + pts[i][0] + ',' + pts[i][1];
        }
        return close ? d + ' L' + w + ',' + h + ' L0,' + h + ' Z' : d;
    }

    function renderTrend() {
        var t = data.trend[trendUnit];
        var w = 800, h = 260;
        var max = Math.max.apply(null, t.inquiries.concat(t.bookings, [1]));
        $('trend-chart').innerHTML =
            '<defs>' +
            '<linearGradient id="gi" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#2f4858" stop-opacity=".18"/><stop offset="1" stop-color="#2f4858" stop-opacity="0"/></linearGradient>' +
            '<linearGradient id="gb" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#8a2f45" stop-opacity=".18"/><stop offset="1" stop-color="#8a2f45" stop-opacity="0"/></linearGradient>' +
            '</defs>' +
            '<line x1="0" y1="' + (h - 1) + '" x2="' + w + '" y2="' + (h - 1) + '" stroke="#e3ebf1"/>' +
            '<path d="' + path(t.inquiries, max, w, h, true) + '" fill="url(#gi)"/>' +
            '<path d="' + path(t.bookings, max, w, h, true) + '" fill="url(#gb)"/>' +
            '<path d="' + path(t.inquiries, max, w, h) + '" fill="none" stroke="#2f4858" stroke-width="2.5" vector-effect="non-scaling-stroke"/>' +
            '<path d="' + path(t.bookings, max, w, h) + '" fill="none" stroke="#8a2f45" stroke-width="2.5" vector-effect="non-scaling-stroke"/>';
        $('trend-labels').innerHTML = t.labels.map(function (l, i) {
            return '<span>' + esc(i === t.labels.length - 1 ? 'NOW (' + l + ')' : l) + '</span>';
        }).join('');
        $('trend-sub').textContent = (trendUnit === 'monthly' ? 'Last 6 months' : 'Last 6 weeks') +
            ': inquiries received vs. bookings secured';
        document.querySelectorAll('#trend-tabs button').forEach(function (b) {
            b.classList.toggle('is-active', b.dataset.unit === trendUnit);
        });
    }

    // ---------- tab clicks ----------
    $('sched-tabs').addEventListener('click', function (e) {
        var b = e.target.closest('button'); if (!b || !data) return;
        schedRange = b.dataset.range; renderSchedule();
    });
    $('ledger-tabs').addEventListener('click', function (e) {
        var b = e.target.closest('button'); if (!b || !data) return;
        ledgerFilter = b.dataset.f; renderLedger();
    });
    $('trend-tabs').addEventListener('click', function (e) {
        var b = e.target.closest('button'); if (!b || !data) return;
        trendUnit = b.dataset.unit; renderTrend();
    });

    // ---------- load everything ----------
    function load() {
        $('dash-error').hidden = true;
        document.querySelectorAll('.card').forEach(function (c) { c.classList.add('is-loading'); });

        api.json('/api/admin/dashboard').then(function (res) {
            data = res.data;
            renderCards(data.cards);
            renderPriority(data.priority);
            renderSchedule();
            renderStream();
            renderResolved();
            renderLedger();
            renderDonut();
            renderTrend();
        }).catch(function (err) {
            document.querySelectorAll('.card').forEach(function (c) {
                c.classList.remove('is-loading');
                c.classList.add('is-failed');
            });
            $('dash-error-text').textContent = 'The dashboard could not be loaded. ' + (err.message || '');
            $('dash-error').hidden = false;
        });
    }

    $('dash-retry').addEventListener('click', load);
    load();
})();